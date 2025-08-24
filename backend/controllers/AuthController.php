<?php
// File: backend/controllers/AuthController.php

// Nạp các model cần thiết ở đầu file. Controller này cần cả hai.
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../models/ChatModel.php';

class AuthController {
    private $userModel;
    private $chatModel;

    public function __construct($db_connection) {
        $this->userModel = new UserModel($db_connection);
        $this->chatModel = new ChatModel($db_connection);
    }

    // =========================================================================
    // === HÀM ĐĂNG KÝ (Đầy đủ) ===
    // =========================================================================
    public function registerUser($postData) {
        // Lấy dữ liệu từ form, trim để loại bỏ khoảng trắng thừa
        $fullName = trim($postData['registerFullName'] ?? '');
        $email = trim($postData['registerEmail'] ?? '');
        $phone = trim($postData['registerPhone'] ?? '');
        $password = $postData['registerPassword'] ?? '';

        // --- Kiểm tra dữ liệu đầu vào ---
        if (empty($fullName) || empty($email) || empty($password)) {
            return ['status' => false, 'message' => 'Họ tên, email và mật khẩu là các trường bắt buộc.'];
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['status' => false, 'message' => 'Địa chỉ email không hợp lệ.'];
        }
        if (strlen($password) < 6) {
            return ['status' => false, 'message' => 'Mật khẩu phải có ít nhất 6 ký tự.'];
        }
        
        // --- Chuẩn bị dữ liệu để đăng ký ---
        // Vai trò 'role' sẽ được mặc định là 'customer' trong UserModel nếu không được cung cấp
        $dataToRegister = [
            'ho_ten' => $fullName,
            'email' => $email,
            'so_dien_thoai' => !empty($phone) ? $phone : null,
            'mat_khau' => $password,
            'role' => $defaultRole 
        ];

        // --- Gọi Model để thực hiện đăng ký ---
        $result = $this->userModel->register($dataToRegister);

        // --- Xử lý kết quả trả về từ Model ---
        if ($result > 0) { // Model trả về ID của user mới nếu thành công
            return ['status' => true, 'message' => 'Đăng ký tài khoản thành công! Vui lòng đăng nhập.'];
        } elseif ($result === "ERROR_USER_EXISTS") {
            return ['status' => false, 'message' => 'Email hoặc số điện thoại này đã được đăng ký.'];
        } else {
            // Ghi log lỗi để debug phía server
            error_log("AuthController::registerUser - Lỗi không xác định từ UserModel.");
            return ['status' => false, 'message' => 'Đăng ký không thành công do lỗi hệ thống. Vui lòng thử lại.'];
        }
    }

    // =========================================================================
    // === HÀM ĐĂNG NHẬP (Đầy đủ và linh hoạt cho cả Admin/Customer) ===
    // =========================================================================
    public function loginUser($postData) {
        $identifier = trim($postData['loginIdentifier'] ?? '');
        $password = $postData['loginPassword'] ?? '';

        if (empty($identifier) || empty($password)) {
            return ['status' => false, 'message' => 'Vui lòng nhập đầy đủ thông tin đăng nhập.'];
        }

        // Tìm người dùng bằng email hoặc số điện thoại
        $user = $this->userModel->findByEmailOrPhone($identifier);

        // Xác thực mật khẩu
        if ($user && password_verify($password, $user['mat_khau'])) {
            // Nếu đúng, bắt đầu session
            $this->startUserSession($user);

            // Xác định URL chuyển hướng dựa trên vai trò
            $redirectUrl = null;
            if (isset($user['role']) && ($user['role'] === 'admin' || $user['role'] === 'staff')) {
                // Chỉ Admin hoặc Staff mới được chuyển hướng đến trang dashboard
                $redirectUrl = 'admin/dashboard.html';
            }
            
            // Trả về kết quả thành công
            return [
                'status' => true, 
                'message' => 'Đăng nhập thành công!', 
                'redirectUrl' => $redirectUrl // Client sẽ dùng thông tin này
            ];
        } else {
            // Nếu sai thông tin
            return ['status' => false, 'message' => 'Email/SĐT hoặc mật khẩu không chính xác.'];
        }
    }

    // =========================================================================
    // === HÀM KIỂM TRA TRẠNG THÁI ĐĂNG NHẬP (Đầy đủ) ===
    // =========================================================================
    public function checkAuthStatus() {
        if (session_status() == PHP_SESSION_NONE) {
           @session_start();
        }

        if (isset($_SESSION['user_id'])) {
            // Lấy thông tin mới nhất từ DB để đảm bảo tài khoản còn tồn tại và hợp lệ
            $freshUserInfo = $this->userModel->findById($_SESSION['user_id']);
            
            if ($freshUserInfo) {
                // Cập nhật lại session với thông tin mới nhất
                $this->startUserSession($freshUserInfo); 
                
                // Xóa mật khẩu trước khi gửi về client
                unset($freshUserInfo['mat_khau']);
                
                // Nếu người dùng là khách hàng, tìm ID cuộc trò chuyện của họ
                $conversation_id = null;
                if ($freshUserInfo['role'] === 'customer') {
                    $conversation_id = $this->chatModel->findConversationByCustomerId($freshUserInfo['id_user']);
                }

                return [
                    'status' => true, 
                    'loggedIn' => true, 
                    'user' => $freshUserInfo,
                    'conversation_id' => $conversation_id // Sẽ là null nếu là admin hoặc chưa có chat
                ];
            }
        }
        
        // Mặc định trả về chưa đăng nhập
        return ['status' => true, 'loggedIn' => false, 'user' => null];
    }
    
    // =========================================================================
    // === HÀM ĐĂNG XUẤT (Đầy đủ) ===
    // =========================================================================
    public function logoutUser() {
        if (session_status() == PHP_SESSION_NONE) {
            @session_start();
        }
        
        // Hủy session một cách an toàn
        $_SESSION = array();
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        @session_destroy();
        return ['status' => true, 'message' => 'Đăng xuất thành công.'];
    }

    // =========================================================================
    // === HÀM HỖ TRỢ (PRIVATE) ===
    // =========================================================================
    private function startUserSession($user) {
        if (session_status() == PHP_SESSION_NONE) {
            @session_start();
        }
        // Tạo mới ID session mỗi lần đăng nhập để tăng cường bảo mật (chống session fixation)
        session_regenerate_id(true);
        
        // Lưu các thông tin cần thiết vào session
        $_SESSION['user_id'] = $user['id_user'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['ho_ten'] = $user['ho_ten'];
    }
}