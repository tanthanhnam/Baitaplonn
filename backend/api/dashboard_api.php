<?php
// File: backend/api/dashboard_api.php
ini_set('display_errors', 1); error_reporting(E_ALL);
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Credentials: true");

// ... Nạp các file cần thiết theo đúng thứ tự ...
require_once __DIR__ . '/../init.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    $controller = new DashboardController($db);
    
    $action = $_GET['action'] ?? null;
    $response = [];

    if ($action == 'get_stats') {
        $response = $controller->getOverallStats();
    } else {
        $response = ['status' => false, 'message' => 'Hành động không hợp lệ.'];
    }

    echo json_encode($response, JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => false, 'message' => 'Lỗi hệ thống: ' . $e->getMessage()]);
}
?>