<?php
// File: backend/api/khachhang_api.php (PHIÊN BẢN ĐÃ SỬA)

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') { http_response_code(200); exit(); }

try {
    define('BACKEND_ROOT', dirname(__DIR__));
    require_once BACKEND_ROOT . '/config/db.php';
    require_once BACKEND_ROOT . '/models/KhachHangModel.php';
    require_once BACKEND_ROOT . '/controllers/KhachHangController.php';

    $database = new Database();
    $db = $database->getConnection();
    $controller = new KhachHangController($db);
} catch (Throwable $e) {
    http_response_code(503);
    echo json_encode(['status' => false, 'message' => 'Lỗi khởi tạo hệ thống khách hàng: ' . $e->getMessage()]);
    exit();
}

$action = $_GET['action'] ?? $_POST['action'] ?? null;
$id = filter_var($_GET['id'] ?? $_POST['id'] ?? null, FILTER_VALIDATE_INT);
$response = ['status' => false, 'message' => 'Hành động không được hỗ trợ.'];
$http_code = 400;

try {
    $data = $_POST; // Luôn dùng $_POST vì JS gửi FormData

    switch ($action) {
        case 'list_all':
            $response = $controller->listAll($_GET);
            break;
        case 'get_one':
            if (!$id) throw new InvalidArgumentException("Thiếu ID khách hàng.");
            $response = $controller->getOne($id);
            break;
        case 'create': // SỬA TÊN ACTION
            $response = $controller->create($data);
            break;
        case 'update': // SỬA TÊN ACTION
            if (!$id) throw new InvalidArgumentException("Thiếu ID khách hàng để cập nhật.");
            $response = $controller->update($id, $data);
            break;
        case 'delete': // SỬA TÊN ACTION
             if (!$id) throw new InvalidArgumentException("Thiếu ID khách hàng để xóa.");
            $response = $controller->delete($id);
            break;
        default:
            // Giữ nguyên response mặc định
            break;
    }

    $http_code = $response['http_code'] ?? ($response['status'] ? 200 : 400);

} catch (InvalidArgumentException $e) {
    $http_code = 400;
    $response = ['status' => false, 'message' => $e->getMessage()];
} catch (Throwable $e) {
    error_log("KhachHang API Error: " . $e->getMessage());
    $http_code = 500;
    $response = ['status' => false, 'message' => 'Đã có lỗi xảy ra ở phía máy chủ.'];
}

unset($response['http_code']);
http_response_code($http_code);
echo json_encode($response, JSON_UNESCAPED_UNICODE);
?>