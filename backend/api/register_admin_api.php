<?php
// File: backend/api/auth_api.php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header("Access-Control-Allow-Origin: *"); // Cho phép từ mọi nguồn, nên giới hạn ở production
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS"); // Cho phép POST, GET (cho check status), OPTIONS
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");
header("Access-Control-Allow-Credentials: true"); // Quan trọng nếu dùng session với fetch từ domain khác

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../controllers/AuthController.php';

$database_obj = new Database();
$db_connection = $database_obj->getConnection();

if (!$db_connection) {
    http_response_code(503);
    echo json_encode(['status' => false, 'message' => 'API Auth Error: Không thể kết nối đến cơ sở dữ liệu.']);
    exit();
}

$authController = new AuthController($db_connection);

// Xác định action từ query parameter
$action = isset($_GET['action']) ? $_GET['action'] : null;

// Lấy dữ liệu từ body của request (thường là JSON từ frontend)
$request_data = json_decode(file_get_contents("php://input"), true) ?? [];
// Nếu không có JSON, thử lấy từ $_POST (cho form submit truyền thống, ít dùng với API hiện đại)
if (empty($request_data) && !empty($_POST)) {
    $request_data = $_POST;
}


$response = ['status' => false, 'message' => 'Hành động không hợp lệ.'];
$http_status_code = 400;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if ($action == 'register') {
        $response = $authController->registerUser($request_data);
        if ($response['status']) $http_status_code = 201; // Created
        else $http_status_code = (strpos($response['message'] ?? '', 'bắt buộc') !== false || strpos($response['message'] ?? '', 'hợp lệ') !== false || strpos($response['message'] ?? '', 'đã được sử dụng') !== false) ? 400 : 500;
    } elseif ($action == 'login') {
        $response = $authController->loginUser($request_data);
        if ($response['status']) $http_status_code = 200;
        else $http_status_code = (strpos($response['message'] ?? '', 'chính xác') !== false) ? 401 : 400; // 401 Unauthorized
    } elseif ($action == 'logout') {
        $response = $authController->logoutUser();
        if ($response['status']) $http_status_code = 200;
        else $http_status_code = 500;
    }
} elseif ($_SERVER['REQUEST_METHOD'] == 'GET') {
    if ($action == 'check_auth_status') {
        $response = $authController->checkAuthStatus();
        $http_status_code = 200;
    }
}


http_response_code($http_status_code);
echo json_encode($response);
exit();
?>