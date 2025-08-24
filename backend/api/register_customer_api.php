<?php
// File: backend/api/register_customer_api.php
// API này chỉ dùng để đăng ký tài khoản cho khách hàng.

// --- Cấu hình Headers ---
// Luôn đặt các header này ở đầu file
//ini_set('display_errors', 1);
//error_reporting(E_ALL);
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *"); // Cho phép truy cập từ mọi nguồn
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

// --- Xử lý CORS Preflight Request ---
// Trình duyệt sẽ gửi một request OPTIONS trước request POST thực sự
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// --- Cấu hình Error Reporting để gỡ lỗi ---
error_reporting(E_ALL);
ini_set('display_errors', 0); // Tắt hiển thị lỗi trực tiếp ra màn hình (để không phá vỡ JSON)
ini_set('log_errors', 1);     // Bật ghi lỗi vào file log của server
// Bạn có thể đặt đường dẫn file log: ini_set('error_log', '/path/to/your/php-error.log');


// --- Bọc toàn bộ logic trong try-catch để đảm bảo luôn trả về JSON ---
try {
    // --- BƯỚC 1: INCLUDE CÁC FILE CẦN THIẾT ---
    // Đảm bảo các đường dẫn này chính xác 100%
    require_once __DIR__ . '/../config/db.php';
    require_once __DIR__ . '/../controllers/AuthController.php';

    // --- BƯỚC 2: KẾT NỐI CƠ SỞ DỮ LIỆU ---
    $database = new Database();
    $db = $database->getConnection();

    // Kiểm tra kết nối CSDL
    if (!$db) {
        // Ném ra một Exception để khối catch bên dưới bắt được
        throw new Exception("Lỗi kết nối đến cơ sở dữ liệu. Vui lòng kiểm tra file config/db.php.");
    }

    // --- BƯỚC 3: KHỞI TẠO CONTROLLER ---
    $authController = new AuthController($db);

    // --- BƯỚC 4: LẤY VÀ KIỂM TRA DỮ LIỆU ĐẦU VÀO ---
    $data = json_decode(file_get_contents("php://input"), true);

    // Kiểm tra xem dữ liệu có phải là JSON hợp lệ không
    if (json_last_error() !== JSON_ERROR_NONE || !$data) {
        http_response_code(400); // 400 Bad Request
        // Luôn echo ra JSON hợp lệ
        echo json_encode([
            'status' => false, 
            'message' => 'Dữ liệu gửi lên không hợp lệ hoặc không phải định dạng JSON.'
        ]);
        exit();
    }
    
    // --- BƯỚC 5: GỌI HÀM XỬ LÝ VÀ TRẢ VỀ KẾT QUẢ ---
    // Gọi hàm registerUser với vai trò được gán cứng là 'customer'
    $result = $authController->registerUser($data, 'customer');

    // Dựa vào kết quả từ controller để đặt HTTP status code
    http_response_code($result['status'] ? 201 : 400); // 201 Created hoặc 400 Bad Request
    
    // Luôn echo ra kết quả dưới dạng JSON
    echo json_encode($result, JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) { // Dùng Throwable để bắt cả Error (vd: sai require) và Exception
    // Bất kể lỗi gì xảy ra, chúng ta đều trả về một JSON báo lỗi
    http_response_code(500); // 500 Internal Server Error
    echo json_encode([
        'status' => false, 
        'message' => 'Đã có lỗi nghiêm trọng xảy ra ở máy chủ.',
        // Các thông tin dưới đây chỉ nên có khi đang trong môi trường phát triển
        'error_detail' => $e->getMessage(), 
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ],JSON_UNESCAPED_UNICODE);
}
?>