<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/middleware/auth.php';
require_once __DIR__ . '/controllers/UserController.php';
require_once __DIR__ . '/controllers/StoreController.php';
require_once __DIR__ . '/controllers/BookingController.php';
require_once __DIR__ . '/controllers/OrderController.php';
require_once __DIR__ . '/controllers/PayController.php';

$action = $_GET['action'] ?? '';
if (empty($action)) {
    echo json_encode(['code' => 400, 'msg' => '缺少action参数'], JSON_UNESCAPED_UNICODE);
    exit;
}

$db = DB::getInstance();
$parts = explode('.', $action);
if (count($parts) !== 2) {
    echo json_encode(['code' => 400, 'msg' => 'action格式错误'], JSON_UNESCAPED_UNICODE);
    exit;
}

$controller = $parts[0];
$method = $parts[1];

$map = [
    'user' => new UserController($db),
    'store' => new StoreController($db),
    'booking' => new BookingController($db),
    'order' => new OrderController($db),
    'pay' => new PayController($db),
];

if (!isset($map[$controller])) {
    echo json_encode(['code' => 400, 'msg' => '控制器不存在'], JSON_UNESCAPED_UNICODE);
    exit;
}

$controllerObj = $map[$controller];
if (!method_exists($controllerObj, $method)) {
    echo json_encode(['code' => 400, 'msg' => '方法不存在'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $result = $controllerObj->$method();
    echo json_encode($result, JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    echo json_encode(['code' => 500, 'msg' => '服务器错误: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
