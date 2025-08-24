<?php
class UserModel {
    private $conn;
    private $table_name = "users";
    private $khachhang_table = "khachhang";

    public function __construct($db) {
        if (!$db) {
            error_log("FATAL ERROR: Database connection is null in UserModel constructor.");
        }
        $this->conn = $db;
    }
    // Thêm hàm này vào file UserModel.php của bạn
public function findAdmin() {
    // Tìm admin đầu tiên trong CSDL, ưu tiên ID nhỏ nhất
    $query = "SELECT * FROM " . $this->table_name . " WHERE role = 'admin' ORDER BY id_user ASC LIMIT 1";
    
    try {
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("UserModel::findAdmin Error: " . $e->getMessage());
        return false;
    }
}

    public function register($data) {
        if (!isset($data['email']) || !isset($data['ho_ten']) || !isset($data['mat_khau'])) {
            error_log("UserModel::register() - ERROR: Missing required data keys (email, ho_ten, mat_khau).");
            return "ERROR_MISSING_REQUIRED_FIELDS";
        }
        if (empty(trim($data['email'])) || empty(trim($data['ho_ten'])) || empty(trim($data['mat_khau']))) {
            error_log("UserModel::register() - ERROR: Required fields (email, ho_ten, mat_khau) are empty.");
            return "ERROR_EMPTY_REQUIRED_FIELDS";
        }

        $email_to_check = trim($data['email']);
        $phone_to_check = isset($data['so_dien_thoai']) && !empty(trim($data['so_dien_thoai'])) ? trim($data['so_dien_thoai']) : null;
        $existingUser = $this->findByEmailOrPhone($email_to_check, $phone_to_check);

        if ($existingUser) {
            error_log("UserModel::register() - ERROR: User already exists.");
            return "ERROR_USER_EXISTS";
        }

        $query = "INSERT INTO " . $this->table_name . "
                  SET ho_ten = :ho_ten,
                      email = :email,
                      so_dien_thoai = :so_dien_thoai,
                      mat_khau = :mat_khau,
                      role = :role,
                      ngay_tao = NOW()";

        try {
            $stmt = $this->conn->prepare($query);

            $ho_ten = htmlspecialchars(strip_tags(trim($data['ho_ten'])));
            $email = htmlspecialchars(strip_tags(trim($data['email'])));
            $so_dien_thoai = ($phone_to_check) ? htmlspecialchars(strip_tags($phone_to_check)) : null;
            $mat_khau_hashed = password_hash(trim($data['mat_khau']), PASSWORD_BCRYPT);
            $role = $data['role'] ?? 'customer';

            $stmt->bindParam(":ho_ten", $ho_ten);
            $stmt->bindParam(":email", $email);
            $stmt->bindParam(":so_dien_thoai", $so_dien_thoai, $so_dien_thoai ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $stmt->bindParam(":mat_khau", $mat_khau_hashed);
            $stmt->bindParam(":role", $role);

            if ($stmt->execute()) {
                $newUserId = $this->conn->lastInsertId();
                if ($newUserId && is_numeric($newUserId) && $newUserId > 0) {
                    $this->autoLinkWithKhachHang($newUserId, $email, $so_dien_thoai);
                    return $newUserId;
                } else {
                    return false;
                }
            } else {
                $errorInfo = $stmt->errorInfo();
                error_log("UserModel::register() - SQL execute FAILED: " . $errorInfo[2]);
                return false;
            }
        } catch (PDOException $e) {
            error_log("UserModel::register() - PDOException: " . $e->getMessage());
            if (isset($e->errorInfo) && $e->errorInfo[1] == 1062) {
                return "ERROR_USER_EXISTS";
            }
            return false;
        }
        return false;
    }

    public function findByEmailOrPhone($email = null, $phone = null) {
        if (empty(trim($email ?? '')) && empty(trim($phone ?? ''))) {
            return null;
        }

        $query_parts = [];
        $params = [];

        if (!empty(trim($email ?? ''))) {
            $query_parts[] = "email = :email";
            $params[':email'] = trim($email);
        }
        if (!empty(trim($phone ?? ''))) {
            $query_parts[] = "so_dien_thoai = :so_dien_thoai";
            $params[':so_dien_thoai'] = trim($phone);
        }

        if (empty($query_parts)) {
            return null;
        }

        $query = "SELECT * FROM " . $this->table_name . " WHERE " . implode(" OR ", $query_parts) . " LIMIT 1";
        
        try {
            $stmt = $this->conn->prepare($query);
            $stmt->execute($params);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("UserModel::findByEmailOrPhone() - PDOException: " . $e->getMessage());
            return null;
        }
    }

    public function findById($id_user) {
        if (!is_numeric($id_user) || $id_user <= 0) {
            return null;
        }
        $query = "SELECT id_user, ho_ten, email, so_dien_thoai, anh_dai_dien, role FROM " . $this->table_name . " WHERE id_user = :id_user LIMIT 1";
        try {
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id_user", $id_user, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("UserModel::findById() - PDOException: " . $e->getMessage());
            return null;
        }
    }

    private function autoLinkWithKhachHang($userId, $email, $phone) {
        if (empty(trim($email ?? '')) && empty(trim($phone ?? ''))) {
            return;
        }

        $params_kh = [];
        $kh_query_parts = [];

        if (!empty(trim($email ?? ''))) {
            $kh_query_parts[] = "LOWER(email) = LOWER(:email_kh)";
            $params_kh[':email_kh'] = trim($email);
        }
        if (!empty(trim($phone ?? ''))) {
            $kh_query_parts[] = "so_dien_thoai = :phone_kh";
            $params_kh[':phone_kh'] = trim($phone);
        }
        
        if (empty($kh_query_parts)) {
            return;
        }

        $query_find_kh = "SELECT id_khachhang, ten_khach_hang, so_dien_thoai, email FROM " . $this->khachhang_table . " WHERE " . implode(" OR ", $kh_query_parts) . " ORDER BY id_khachhang DESC LIMIT 1";
        
        try {
            $stmt_kh = $this->conn->prepare($query_find_kh);
            $stmt_kh->execute($params_kh);
            $khachhang_record = $stmt_kh->fetch(PDO::FETCH_ASSOC);

            if ($khachhang_record) {
                $user_current_data = $this->findById($userId);
                $updates_for_user = [];

                if ($user_current_data) {
                    if (empty(trim($user_current_data['ho_ten'] ?? '')) && !empty(trim($khachhang_record['ten_khach_hang'] ?? ''))) {
                        $updates_for_user['ho_ten'] = trim($khachhang_record['ten_khach_hang']);
                    }
                    if (empty(trim($user_current_data['so_dien_thoai'] ?? '')) && !empty(trim($khachhang_record['so_dien_thoai'] ?? ''))) {
                        $updates_for_user['so_dien_thoai'] = trim($khachhang_record['so_dien_thoai']);
                    }
                    if (empty(trim($user_current_data['email'] ?? '')) && !empty(trim($khachhang_record['email'] ?? ''))) {
                        $kh_email_to_check = trim($khachhang_record['email']);
                        $check_email_conflict_stmt = $this->conn->prepare("SELECT id_user FROM " . $this->table_name . " WHERE LOWER(email) = LOWER(:email_check) AND id_user != :current_user_id LIMIT 1");
                        $check_email_conflict_stmt->bindParam(":email_check", $kh_email_to_check);
                        $check_email_conflict_stmt->bindParam(":current_user_id", $userId, PDO::PARAM_INT);
                        $check_email_conflict_stmt->execute();
                        if (!$check_email_conflict_stmt->fetch()) {
                             $updates_for_user['email'] = $kh_email_to_check;
                        }
                    }

                    if (!empty($updates_for_user)) {
                        $set_clauses = [];
                        $update_params_execute = [];
                        foreach ($updates_for_user as $key => $value) {
                            $set_clauses[] = "$key = :$key";
                            $update_params_execute[":$key"] = $value;
                        }
                        $update_params_execute[":id_user"] = $userId;

                        $query_update_user = "UPDATE " . $this->table_name . " SET " . implode(", ", $set_clauses) . " WHERE id_user = :id_user";
                        $stmt_update_user = $this->conn->prepare($query_update_user);
                        $stmt_update_user->execute($update_params_execute);
                    }
                }
            }
        } catch (PDOException $e) {
            error_log("UserModel::autoLinkWithKhachHang() - PDOException: " . $e->getMessage());
        }
    }

    public function updateUserOnlineStatus($userId, $isOnline) {
        // ...
    }
}