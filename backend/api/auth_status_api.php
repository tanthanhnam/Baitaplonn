<?php
// File: backend/api/auth_status_api.php
// Chức năng: Kiểm tra trạng thái đăng nhập của người dùng và trả về thông tin nếu đã đăng nhập.

ini_set('display_errors', 1);
error_reporting(E_ALL);

// ... code còn lại của file
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
// Cho phép gửi cookie/session
header("Access-Control-Allow-Credentials: true"); 

// Xử lý preflight request của CORS
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Bắt đầu session để có thể đọc được `$_SESSION`
session_start();

// Mặc định là người dùng chưa đăng nhập
$response = [
    'status' => true,
    'loggedIn' => false,
    'user' => null
];

// Kiểm tra xem session 'user_id' có tồn tại không
if (isset($_SESSION['user_id'])) {
    try {
        // Nếu có session, kết nối DB để lấy thông tin mới nhất của người dùng
        require_once __DIR__ . '/../config/db.php';
        require_once __DIR__ . '/../models/UserModel.php';

        $database = new Database();
        $db = $database->getConnection();
        
        if ($db) {
            $userModel = new UserModel($db);
            // Dùng ID từ session để tìm người dùng
            $user_id_from_session = $_SESSION['user_id'];
            $currentUser = $userModel->findById($user_id_from_session);

            if ($currentUser) {
                // Nếu tìm thấy người dùng, cập nhật response
                $response['loggedIn'] = true;
                // Không bao giờ trả về mật khẩu
                unset($currentUser['mat_khau']); 
                $response['user'] = $currentUser;
            } else {
                // Nếu user_id trong session không còn tồn tại trong DB, hủy session
                session_destroy();
            }
        }
    } catch (Throwable $e) {
        // Nếu có lỗi khi kết nối DB hoặc truy vấn, không làm gì cả,
        // response sẽ giữ nguyên trạng thái 'loggedIn' => false
        error_log("Auth Status API Error: " . $e->getMessage());
    }
}

// Luôn trả về một response JSON hợp lệ
http_response_code(200);
echo json_encode($response);
?>