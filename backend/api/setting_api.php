<?php
// File: backend/api/setting_api.php
ini_set('display_errors', 1); error_reporting(E_ALL);
// ... Các header CORS ...
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') { exit(); }

try {
    require_once __DIR__ . '/../config/db.php';
    require_once __DIR__ . '/../controllers/SettingController.php';
    $database = new Database();
    $db = $database->getConnection();
    $controller = new SettingController($db);
} catch (Exception $e) { /* ... xử lý lỗi khởi tạo ... */ }

$action = $_GET['action'] ?? null;
$response = ['status' => false, 'message' => 'Hành động không hợp lệ.'];
$http_code = 400;

switch ($_SERVER['REQUEST_METHOD']) {
    case 'GET':
        if ($action == 'get_all') {
            $response = $controller->getAllSettings();
        }
        break;
    case 'POST':
        if ($action == 'update_all') {
            $response = $controller->updateAllSettings($_POST, $_FILES);
        }
        break;
    // ... các case khác
}
// ... phần trả về response ...
if (isset($response['status']) && $response['status']) $http_code = 200;
http_response_code($http_code);
echo json_encode($response, JSON_UNESCAPED_UNICODE);
?>