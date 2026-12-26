<?php
declare(strict_types=1);

final readonly class Sale
{
    public function __construct(
        public string $lineId,
        public string $sku,
        public int $quantity,
    ) {
        if (!preg_match('/^[A-Za-z0-9:_-]{1,80}$/D', $lineId)
            || !preg_match('/^[A-Z0-9-]{1,40}$/D', $sku)
            || $quantity < 1 || $quantity > 1000000) {
            throw new InvalidArgumentException('Invalid order line');
        }
    }

    public static function parse(array $row): self
    {
        if (!is_string($row['line_id'] ?? null) || !is_string($row['sku'] ?? null)
            || !is_int($row['quantity'] ?? null)) {
            throw new InvalidArgumentException('Expected line_id, sku and integer quantity');
        }
        return new self($row['line_id'], $row['sku'], $row['quantity']);
    }
}

function connect(): mysqli
{
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $db = new mysqli(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASSWORD'),
        getenv('DB_NAME'), (int) (getenv('DB_PORT') ?: 3306));
    $db->set_charset('utf8mb4');
    return $db;
}

function recordSale(mysqli $db, Sale $sale): string
{
    $db->begin_transaction();
    try {
        // Claim the external ID first. Concurrent deliveries wait on the unique key.
        try {
            $db->execute_query('INSERT INTO sales (line_id, sku, quantity) VALUES (?, ?, ?)',
                [$sale->lineId, $sale->sku, $sale->quantity]);
        } catch (mysqli_sql_exception $error) {
            if ($error->getCode() !== 1062) {
                throw $error;
            }
            $existing = $db->execute_query('SELECT sku, quantity FROM sales WHERE line_id = ?',
                [$sale->lineId])->fetch_assoc();
            if (!$existing || $existing['sku'] !== $sale->sku
                || (int) $existing['quantity'] !== $sale->quantity) {
                throw new DomainException('Order line ID reused with different data');
            }
            $db->rollback();
            return 'duplicate';
        }

        // A single conditional write prevents two buyers from taking the last unit.
        $db->execute_query(
            'UPDATE inventory SET available = available - ? WHERE sku = ? AND available >= ?',
            [$sale->quantity, $sale->sku, $sale->quantity]
        );
        if ($db->affected_rows !== 1) {
            throw new DomainException('Unknown SKU or insufficient stock');
        }
        $db->commit();
        return 'applied';
    } catch (Throwable $error) {
        $db->rollback();
        throw $error;
    }
}
