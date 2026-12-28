<?php
declare(strict_types=1);

require __DIR__ . '/Inventory.php';

function check(bool $ok, string $label): void
{
    if (!$ok) {
        throw new RuntimeException($label);
    }
    echo "PASS $label\n";
}

function rejects(callable $fn, string $type): bool
{
    try {
        $fn();
    } catch (Throwable $e) {
        if ($e instanceof $type) {
            return true;
        }
        throw $e;
    }
    return false;
}

foreach ([0, -1, 1.5, '1', null, true, 1000001] as $bad) {
    check(rejects(fn() => Sale::parse(['line_id'=>'a', 'sku'=>'A', 'quantity'=>$bad]),
        InvalidArgumentException::class), 'reject ' . json_encode($bad));
}

$sku = 'TEST-' . strtoupper(bin2hex(random_bytes(5)));
$db = connect();
$db->execute_query('INSERT INTO inventory (sku, available) VALUES (?, 3)', [$sku]);
$stock = fn() => (int) $db->execute_query('SELECT available FROM inventory WHERE sku = ?', [$sku])->fetch_row()[0];
try {
    $sale = new Sale($sku, $sku, 2);
    check(recordSale($db, $sale) === 'applied' && $stock() === 1, 'sale');
    check(recordSale($db, $sale) === 'duplicate' && $stock() === 1, 'replay');
    check(rejects(fn() => recordSale($db, new Sale($sku, $sku, 1)), DomainException::class), 'conflicting retry');
    $large = new Sale("$sku:2", $sku, 2);
    check(rejects(fn() => recordSale($db, $large), DomainException::class) && $stock() === 1, 'oversell');
    $db->execute_query('UPDATE inventory SET available = 3 WHERE sku = ?', [$sku]);
    check(recordSale($db, $large) === 'applied' && $stock() === 1, 'retry after restock');

    // Separate connections race for the last unit.
    $workers = [];
    for ($i = 0; $i < 8; $i++) {
        $workers[] = proc_open([PHP_BINARY, __DIR__ . '/worker.php', $sku, (string)$i], [], $pipes);
    }
    $statuses = array_map('proc_close', $workers);
    sort($statuses);
    check($statuses === [0,2,2,2,2,2,2,2] && $stock() === 0, 'one winner among eight buyers');
} finally {
    $db->execute_query('DELETE FROM sales WHERE sku = ?', [$sku]);
    $db->execute_query('DELETE FROM inventory WHERE sku = ?', [$sku]);
}
