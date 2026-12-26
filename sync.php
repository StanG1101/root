<?php
declare(strict_types=1);

require __DIR__ . '/Inventory.php';

try {
    $url = getenv('MARKET_URL') ?: 'http://market:8080/orders.json';
    $context = stream_context_create(['http' => ['timeout' => 5, 'follow_location' => 0]]);
    $body = @file_get_contents($url, false, $context, 0, 1048577);
    if ($body === false || strlen($body) > 1048576) {
        throw new RuntimeException('Cannot read marketplace feed within limits');
    }
    $rows = json_decode($body, false, 32, JSON_THROW_ON_ERROR);
    if (!is_array($rows)) {
        throw new RuntimeException('Expected a list of sales');
    }
    $db = connect();
    foreach ($rows as $index => $row) {
        if (!$row instanceof stdClass) {
            throw new InvalidArgumentException("Invalid row at index $index");
        }
        $sale = Sale::parse((array) $row);
        printf("%s %s\n", $sale->lineId, recordSale($db, $sale));
    }
} catch (Throwable $error) {
    fwrite(STDERR, ($error instanceof mysqli_sql_exception ? 'Database failure' : $error->getMessage()) . PHP_EOL);
    exit(1);
}
