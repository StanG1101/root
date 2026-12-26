<?php
declare(strict_types=1);

require __DIR__ . '/Inventory.php';
try {
    recordSale(connect(), new Sale($argv[1] . ':race:' . $argv[2], $argv[1], 1));
} catch (DomainException $e) {
    exit(2);
}
