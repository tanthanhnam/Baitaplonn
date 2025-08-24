<?php
// File: backend/config/db.php (Ví dụ)
class Database {
    private $host = "localhost";
    private $db_name = "booking3"; // Đảm bảo đúng tên DB
    private $username = "root";
    private $password = "";      // Đảm bảo đúng mật khẩu
    public $conn;

    public function getConnection() {
        $this->conn = null; // Reset trước mỗi lần thử kết nối
        error_log("Database::getConnection() - Attempting to connect..."); // DEBUG
        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4",
                $this->username,
                $this->password
            );
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_EMULATE_PREPARES, false); // Tốt cho bảo mật
            error_log("Database::getConnection() - Connection successful. PDO object created."); // DEBUG
        } catch(PDOException $exception) {
            error_log("Database::getConnection() - PDOException: " . $exception->getMessage()); // DEBUG
            // Ném lại exception để tầng gọi có thể bắt
            throw $exception;
        }
        // Kiểm tra lại một lần nữa trước khi trả về
        if ($this->conn === null) {
            error_log("Database::getConnection() - CRITICAL: Connection is still null after try-catch."); // DEBUG
            throw new Exception("Failed to establish database connection for unknown reasons.", 503);
        }
        return $this->conn;
    }
}
?>