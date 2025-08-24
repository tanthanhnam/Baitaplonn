<?php
// Đảm bảo đường dẫn này đúng với vị trí file Admin.php
require_once __DIR__ . '/../models/Admin.php';

class AdminController {
    private $adminModel; // Hoặc $admin

    public function __construct($db_connection) {
        // Khởi tạo đối tượng Model với kết nối CSDL
        $this->adminModel = new Admin($db_connection);
    }

    /**
     * Xử lý logic đăng nhập của admin.
     *
     * @param string $username Tên đăng nhập từ form.
     * @param string $password_plaintext Mật khẩu dạng plaintext từ form.
     * @return array Mảng chứa trạng thái và thông báo.
     */
    public function login($username, $password_plaintext) {
        // Lấy thông tin admin từ CSDL dựa vào username
        $admin_data_from_db = $this->adminModel->getAdminByUsername($username);

        if ($admin_data_from_db) {
            // Tìm thấy người dùng, bây giờ xác minh mật khẩu
            // $admin_data_from_db['password'] là mật khẩu đã hash từ CSDL
            if (password_verify($password_plaintext, $admin_data_from_db['password'])) {
                // Mật khẩu chính xác! Đăng nhập thành công.

                // Session đã được khởi tạo ở login_api.php, không cần session_start() ở đây.
                // Lưu thông tin cần thiết vào session
                $_SESSION['admin_id'] = $admin_data_from_db['id'];
                $_SESSION['admin_username'] = $admin_data_from_db['username'];
                $_SESSION['admin_loggedin'] = true; // Cờ báo đã đăng nhập

                // (Tùy chọn) Xử lý "Ghi nhớ tôi" nếu có
                // if (isset($_POST['remember']) && $_POST['remember'] == 'on') {
                //     $this->handleRememberMe($admin_data_from_db['id']);
                // }

                return ['status' => 'success', 'message' => 'Đăng nhập thành công!'];
            } else {
                // Sai mật khẩu
                return ['status' => 'error', 'message' => 'Tên đăng nhập hoặc mật khẩu không chính xác.'];
            }
        } else {
            // Không tìm thấy username trong CSDL
            return ['status' => 'error', 'message' => 'Tên đăng nhập hoặc mật khẩu không chính xác.'];
        }
    }

    /**
     * (Tùy chọn) Xử lý logic "Ghi nhớ tôi".
     * Tạo token, lưu vào cookie và CSDL.
     */
    // private function handleRememberMe($admin_id) {
    //     // Tạo một token ngẫu nhiên, an toàn
    //     $token_value = bin2hex(random_bytes(32)); // Token sẽ được gửi cho client
    //     $expiry_time = time() + (86400 * 30); // Cookie hết hạn sau 30 ngày

    //     // Thiết lập cookie cho client
    //     // Tham số cuối (httponly) nên là true để tăng bảo mật
    //     setcookie('admin_remember_token', $token_value, $expiry_time, "/", "", isset($_SERVER["HTTPS"]), true);

    //     // Lưu token đã hash vào CSDL (KHÔNG lưu token gốc)
    //     $this->adminModel->updateRememberToken($admin_id, $token_value);
    // }
}
?>