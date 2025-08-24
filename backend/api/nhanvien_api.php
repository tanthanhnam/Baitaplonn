<?php
// File: backend/api/nhanvien_api.php

ini_set('display_errors', 1);
error_reporting(E_ALL);

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// --- KHỞI TẠO HỆ THỐNG ---
try {
    require_once __DIR__ . '/../config/db.php';
    require_once __DIR__ . '/../controllers/NhanVienController.php';

    $database = new Database();
    $db = $database->getConnection();
    $controller = new NhanVienController($db);
} catch (Exception $e) {
    http_response_code(503); // Service Unavailable
    echo json_encode(['status' => false, 'message' => 'Lỗi khởi tạo hệ thống: ' . $e->getMessage()]);
    exit();
}

// --- ĐIỀU HƯỚNG YÊU CẦU (ROUTING) ---
$action = $_GET['action'] ?? null;
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

$response = ['status' => false, 'message' => 'Hành động không hợp lệ.'];
$http_code = 400; // Bad Request

try {
    switch ($_SERVER['REQUEST_METHOD']) {
        case 'GET':
            if ($action == 'get_all') {
                $response = $controller->getAllStaff();
            } elseif ($action == 'get_one' && $id) {
                $response = $controller->getStaffById($id);
            } else {
                $response['message'] = 'Action GET không hợp lệ hoặc thiếu ID.';
            }
            break;

        case 'POST': // Dùng cho cả Thêm và Sửa
            if ($action == 'add_staff') {
                $response = $controller->addStaff($_POST, $_FILES);
            } elseif ($action == 'update_staff') {
                $staffIdToUpdate = isset($_POST['staffId']) ? (int)$_POST['staffId'] : 0;
                if ($staffIdToUpdate > 0) {
                    $response = $controller->updateStaff($staffIdToUpdate, $_POST, $_FILES);
                } else {
                    $response['message'] = 'Thiếu ID nhân viên để cập nhật.';
                }
            } else {
                $response['message'] = "Action POST '{$action}' không hợp lệ.";
            }
            break;

        case 'DELETE':
            if ($action == 'delete_staff' && $id) {
                $response = $controller->deleteStaff($id);
            } else {
                $response['message'] = 'Action DELETE không hợp lệ hoặc thiếu ID.';
            }
            break;
            
        default:
            $response['message'] = 'Phương thức HTTP không được hỗ trợ.';
            $http_code = 405; // Method Not Allowed
            break;
    }
} catch (Exception $e) {
    error_log("NhanVien API Error: " . $e->getMessage());
    $response = ['status' => false, 'message' => 'Đã có lỗi xảy ra ở phía máy chủ.'];
    $http_code = 500; // Internal Server Error
}


// --- TRẢ VỀ KẾT QUẢ ---
if (isset($response['status'])) {
    if ($response['status']) {
        if ($_SERVER['REQUEST_METHOD'] == 'POST' && $action == 'add_staff') {
            $http_code = 201; // Created
        } else {
            $http_code = 200; // OK
        }
    } else {
        $http_code = $response['http_code'] ?? 400;
    }
}
if(isset($response['http_code'])) unset($response['http_code']);


http_response_code($http_code);
echo json_encode($response, JSON_UNESCAPED_UNICODE);
exit();
?>