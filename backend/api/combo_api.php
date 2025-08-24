<?php
// File: backend/api/combo_api.php

// Cho phép tất cả các domain truy cập (cho môi trường phát triển)
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// Báo lỗi đầy đủ để debug
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Bao gồm các file cần thiết
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../controllers/ComboPackageController.php';

// Xử lý các yêu cầu OPTIONS (preflight requests cho CORS)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$database = new Database();
$db = $database->getConnection();

$controller = new ComboPackageController($db);

$request_method = $_SERVER["REQUEST_METHOD"];
$action = $_GET['action'] ?? '';

$response = ['status' => false, 'message' => 'Yêu cầu không hợp lệ.'];
$http_code = 400; // Bad Request mặc định

try {
    switch ($request_method) {
        case 'GET':
            if ($action == 'list_combos') {
                $result = $controller->listAllCombos();
                $response = $result;
                $http_code = $result['http_code'] ?? 200;
            } elseif ($action == 'get_combo' && isset($_GET['id'])) {
                $id = (int)$_GET['id'];
                $result = $controller->getCombo($id);
                $response = $result;
                $http_code = $result['http_code'] ?? 200;
            } else {
                $response = ['status' => false, 'message' => 'Hành động GET không hợp lệ hoặc thiếu ID.', 'http_code' => 400];
                $http_code = 400;
            }
            break;

        case 'POST':
            if ($action == 'add_combo') {
                // Khi gửi FormData có file, $_POST chứa các trường text, $_FILES chứa các trường file
                $data = $_POST;
                $files = $_FILES;
                $result = $controller->createCombo($data, $files);
                $response = $result;
                $http_code = $result['http_code'] ?? 201;
            } else {
                $response = ['status' => false, 'message' => 'Hành động POST không hợp lệ.', 'http_code' => 400];
                $http_code = 400;
            }
            break;

        case 'PUT':
            // Với PUT, dữ liệu thường đến từ php://input. Nếu có file upload, cần xử lý đặc biệt hơn.
            // Tuy nhiên, frontend của bạn dùng POST cho update với FormData, nên dùng POST ở đây.
            // Nếu bạn vẫn muốn dùng PUT, hãy chuyển dữ liệu từ php://input và $_FILES một cách thủ công.
            // Tạm thời, tôi sẽ giả định update cũng đến qua POST action.
            if ($action == 'update_combo' && isset($_GET['id'])) {
                $id = (int)$_GET['id'];
                // Đối với FormData với phương thức POST mô phỏng PUT, dữ liệu text nằm trong $_POST
                $data = $_POST;
                $files = $_FILES;
                $result = $controller->updateCombo($id, $data, $files);
                $response = $result;
                $http_code = $result['http_code'] ?? 200;
            } else {
                $response = ['status' => false, 'message' => 'Hành động PUT không hợp lệ hoặc thiếu ID.', 'http_code' => 400];
                $http_code = 400;
            }
            break;

        case 'DELETE':
            if ($action == 'delete_combo' && isset($_GET['id'])) {
                $id = (int)$_GET['id'];
                $result = $controller->deleteCombo($id);
                $response = $result;
                $http_code = $result['http_code'] ?? 200;
            } else {
                $response = ['status' => false, 'message' => 'Hành động DELETE không hợp lệ hoặc thiếu ID.', 'http_code' => 400];
                $http_code = 400;
            }
            break;

        default:
            $response = ['status' => false, 'message' => 'Phương thức yêu cầu không được hỗ trợ.', 'http_code' => 405];
            $http_code = 405; // Method Not Allowed
            break;
    }
} catch (Exception $e) {
    error_log("API Error in combo_api.php: " . $e->getMessage());
    $response = ['status' => false, 'message' => 'Đã xảy ra lỗi máy chủ nội bộ.', 'error' => $e->getMessage(), 'http_code' => 500];
    $http_code = 500;
}

http_response_code($http_code);
echo json_encode($response);
exit();