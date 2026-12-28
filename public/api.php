<?php
declare(strict_types=1);
require dirname(__DIR__) . '/Inventory.php';

header('Content-Type: application/json');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function respond(array $body, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($body, JSON_THROW_ON_ERROR);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST'
    || ($_SERVER['HTTP_X_STOCKFLOW'] ?? '') !== '1'
    || (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 2048) {
    respond(['error' => 'Invalid request'], 400);
}

try {
    $request = json_decode(file_get_contents('php://input', false, null, 0, 2049), true, 8, JSON_THROW_ON_ERROR);
    $action = $request['action'] ?? '';
    if (!in_array($action, ['state','reset','last','sale'], true)) {
        throw new InvalidArgumentException();
    }
    $db = connect();
    session_name('stockflow');
    session_start(['use_strict_mode'=>1, 'cookie_httponly'=>1, 'cookie_samesite'=>'Strict',
        'cookie_secure'=>getenv('HTTPS_ONLY') === '1', 'cookie_path'=>dirname($_SERVER['SCRIPT_NAME'])]);
    if (!isset($_SESSION['scope']) || time() >= ($_SESSION['expires'] ?? 0) || $action === 'reset' || $action === 'last') {
        $scope = strtoupper(bin2hex(random_bytes(12))) . '-';
        $initial = ['SW-24' => $action === 'last' ? 1 : 5, 'AP-6' => 2];
        $db->execute_query('INSERT INTO inventory (sku,available) VALUES (?,?),(?,?)',
            [$scope.'SW-24',$initial['SW-24'],$scope.'AP-6',2]);
        $_SESSION = ['scope'=>$scope, 'initial'=>$initial, 'expires'=>time()+86400];
    }
    $scope = $_SESSION['scope'];
    $initial = $_SESSION['initial'];
    // Release the PHP session lock before requests compete for the same product.
    session_write_close();
    $result = null;
    if ($action === 'sale') {
        $sale = Sale::parse($request);
        if (!isset($initial[$sale->sku]) || strlen($sale->lineId) > 55) {
            throw new InvalidArgumentException();
        }
        try {
            $result = recordSale($db, new Sale($scope.$sale->lineId, $scope.$sale->sku, $sale->quantity));
        } catch (DomainException $e) {
            $result = str_starts_with($e->getMessage(), 'Order line') ? 'conflict' : 'insufficient';
        }
    }
    $stock = [];
    $rows = $db->execute_query('SELECT sku,available FROM inventory WHERE sku IN (?,?) ORDER BY sku DESC',
        [$scope.'SW-24',$scope.'AP-6']);
    foreach ($rows as $row) {
        $stock[substr($row['sku'], strlen($scope))] = (int) $row['available'];
    }
    if (count($stock) !== 2) {
        respond(['error'=>'Reset session'], 409);
    }
    respond(compact('stock','initial','result'));
} catch (JsonException|InvalidArgumentException $e) {
    respond(['error'=>'Invalid order line'], 422);
} catch (Throwable $e) {
    error_log('StockFlow request failed: '.get_class($e).' '.$e->getCode());
    respond(['error'=>'Service unavailable'], 503);
}
