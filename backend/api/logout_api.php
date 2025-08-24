<?php
// ==========================================================
// === BƯỚC 1: THÊM 2 DÒNG NÀY LÊN ĐẦU FILE ĐỂ DEBUG ===
ini_set('display_errors', 1);
error_reporting(E_ALL);
// ==========================================================


// --- Cấu hình Headers ---
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Credentials: true");

// --- Xử lý CORS Preflight Request ---
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    // In ra thông báo để biết code đã chạy đến đây
    echo json_encode(["message" => "CORS preflight request handled."]);
    exit();
}

// In ra thông báo để biết code đã chạy qua phần header
// echo "Code đã chạy qua phần header.\n"; // Bạn có thể bỏ comment dòng này để test từng bước

// --- Bọc logic trong try-catch ---
try {
    // In ra thông báo để biết code đã vào khối try
    // echo "Đang vào khối try...\n";

    session_start();
    
    $_SESSION = array();

    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }

    session_destroy();

    // In ra thông báo cuối cùng trước khi trả về JSON
    // echo "Chuẩn bị trả về JSON thành công.\n";

    echo json_encode([
        'status' => true,
        'message' => 'Đăng xuất thành công!'
    ]);

} catch (Throwable $e) {
    // Nếu có lỗi, khối này sẽ được thực thi
    http_response_code(500); 
    echo json_encode([
        'status' => false,
        'message' => 'Có lỗi xảy ra trong quá trình đăng xuất.',
        'error_detail' => $e->getMessage()
    ]);
}
?>