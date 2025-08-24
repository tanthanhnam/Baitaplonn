<?php
// File: backend/api/datlich_api.php

// Cấu hình báo lỗi và Headers
ini_set('display_errors', 0); // Tắt hiển thị lỗi trực tiếp (an toàn cho production)
error_reporting(E_ALL); // Bật ghi log tất cả các loại lỗi
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *"); // Cân nhắc giới hạn lại domain của bạn khi deploy
header("Access-Control-Allow-Methods: GET, POST, DELETE, PUT, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Access-Control-Allow-Credentials: true"); // Rất quan trọng cho việc gửi session

// Xử lý request OPTIONS (pre-flight request) của trình duyệt
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Khối try-catch để bắt lỗi khởi tạo
try {
    define('BACKEND_ROOT', dirname(__DIR__));
    require_once BACKEND_ROOT . '/config/db.php';
    require_once BACKEND_ROOT . '/models/DatLichModel.php';
    require_once BACKEND_ROOT . '/models/ServiceModel.php';
    require_once BACKEND_ROOT . '/models/KhachHangModel.php';
    require_once BACKEND_ROOT . '/models/UserModel.php';
    require_once BACKEND_ROOT . '/models/ChatModel.php'; // Giả sử bạn có model này
    require_once BACKEND_ROOT . '/models/PaymentModel.php'; // Giả sử bạn có model này
    require_once BACKEND_ROOT . '/controllers/ChatController.php'; // Giả sử bạn có controller này
    require_once BACKEND_ROOT . '/controllers/DatLichController.php';

    $database = new Database();
    $db = $database->getConnection();
    $controller = new DatLichController($db);
} catch (Throwable $e) {
    http_response_code(503); // Service Unavailable
    error_log('Lỗi khởi tạo API datlich: ' . $e->getMessage());
    echo json_encode(['status' => false, 'message' => 'Lỗi khởi tạo hệ thống. Vui lòng thử lại sau.']);
    exit();
}

// Lấy action và id từ request
$action = $_GET['action'] ?? $_POST['action'] ?? null;
$id = filter_var($_GET['id'] ?? $_POST['id'] ?? null, FILTER_VALIDATE_INT);

// Response mặc định nếu không có action nào khớp
$response = ['status' => false, 'message' => 'Hành động không được hỗ trợ.'];
$http_code = 400; // Bad Request

try {
    // Ưu tiên đọc dữ liệu JSON từ body, nếu không có thì mới dùng $_POST
    $inputData = json_decode(file_get_contents("php://input"), true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        $inputData = $_POST;
    }

    // Điều hướng request dựa trên action
    switch ($action) {
        // --- CÁC ACTION CỦA ADMIN ---
        case 'list_all':
            $response = $controller->getAllBookings($_GET);
            break;
        case 'get_one':
            if (!$id) throw new InvalidArgumentException("Thiếu ID lịch hẹn.");
            $response = $controller->getBookingById($id);
            break;
        case 'add_booking':
            $response = $controller->addBooking($inputData);
            break;
        case 'update_booking':
            if (!$id) throw new InvalidArgumentException("Thiếu ID lịch hẹn.");
            $response = $controller->updateBooking($id, $inputData);
            break;
        case 'delete_booking':
            if (!$id) throw new InvalidArgumentException("Thiếu ID lịch hẹn.");
            $response = $controller->deleteBooking($id);
            break;
        case 'assign_staff':
            $response = $controller->assignStaffToBooking($inputData);
            break;
        case 'complete_and_pay':
            $response = $controller->completeAndPayBooking($inputData);
            break;

        // --- CÁC ACTION CỦA KHÁCH HÀNG ---
        case 'get_by_customer':
            $customerId = filter_var($_GET['khachhang_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$customerId) throw new InvalidArgumentException("Thiếu ID khách hàng.");
            $response = $controller->getBookingHistoryByCustomer($customerId);
            break;
            
        case 'customer_create_booking':
            // Hàm này sẽ tự lấy user_id từ session, nên chỉ cần truyền $inputData
            $response = $controller->createBookingFromCustomer($inputData);
            break;
        
        default:
            // Nếu không khớp action nào, giữ nguyên response mặc định ở trên
            break;
    }

    // Xác định HTTP status code dựa trên kết quả
    $http_code = $response['http_code'] ?? ($response['status'] ? 200 : 400);

} catch (InvalidArgumentException $e) {
    // Bắt lỗi thiếu tham số
    $http_code = 400;
    $response = ['status' => false, 'message' => $e->getMessage()];
} catch (Throwable $e) {
    // Bắt tất cả các lỗi khác
    error_log("Lỗi API datlich: " . $e->getMessage() . " in " . $e->getFile() . " on line " . $e->getLine());
    $http_code = 500;
    $response = ['status' => false, 'message' => 'Đã có lỗi xảy ra ở phía máy chủ.'];
}

// Dọn dẹp và trả về kết quả
unset($response['http_code']);
http_response_code($http_code);
echo json_encode($response, JSON_UNESCAPED_UNICODE);
?>