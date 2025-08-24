<?php
class Admin {
    private $conn; // PDO connection

    public function __construct($db_connection) {
        $this->conn = $db_connection;
    }

    /**
     * Lấy thông tin admin dựa trên username.
     *
     * @param string $username
     * @return array|null
     */
    public function getAdminByUsername($username) {
        if ($this->conn === null) {
            error_log("Admin Model: Kết nối CSDL là null.");
            return null;
        }

        $sql = "SELECT id, username, password FROM admin_dangnhap WHERE username = :username LIMIT 1";

        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':username', $username, PDO::PARAM_STR);
            $stmt->execute();

            $adminData = $stmt->fetch(PDO::FETCH_ASSOC);
            return $adminData ?: null;
        } catch (PDOException $e) {
            error_log("Admin Model: Lỗi khi thực thi SQL: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Cập nhật remember_token cho admin.
     *
     * @param int $admin_id
     * @param string|null $token
     * @return bool
     */
    public function updateRememberToken($admin_id, $token = null) {
        if ($this->conn === null) {
            error_log("Admin Model: Kết nối CSDL là null khi cập nhật token.");
            return false;
        }

        $hashed_token_for_db = $token !== null ? password_hash($token, PASSWORD_DEFAULT) : null;

        $sql = "UPDATE admin_dangnhap SET remember_token = :token WHERE id = :id";

        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':token', $hashed_token_for_db, PDO::PARAM_STR);
            $stmt->bindParam(':id', $admin_id, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Admin Model: Lỗi khi update token: " . $e->getMessage());
            return false;
        }
    }
}
?>
