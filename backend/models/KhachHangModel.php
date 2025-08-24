<?php
// File: backend/models/KhachHangModel.php

class KhachHangModel {
    private $conn;
    private $table_name = "khachhang";
    private $table_datlich = "datlich";

    public function __construct($db) {
        if (!$db || !($db instanceof PDO)) {
            throw new Exception("Lỗi KhachHangModel: Kết nối CSDL không hợp lệ.", 503);
        }
        $this->conn = $db;
    }

    /**
     * Lấy danh sách khách hàng với các thông tin TÍNH TOÁN ĐỘNG
     * @param string $searchTerm Từ khóa tìm kiếm
     * @return array|false
     */
    public function getAllWithStats($searchTerm = '') {
        // Câu truy vấn này sẽ JOIN với một subquery để tính toán các chỉ số
        $query = "SELECT 
                    kh.id_khachhang, 
                    kh.ten_khach_hang, 
                    kh.so_dien_thoai, 
                    kh.email, 
                    kh.phan_loai_kh,
                    kh.ngay_sinh,
                    kh.ghi_chu_khach_hang,
                    -- Dùng COALESCE để nếu khách chưa có lịch nào thì trả về 0
                    COALESCE(booking_stats.total_spent, 0) AS tong_chi_tieu, 
                    booking_stats.last_visit_date AS lan_den_cuoi
                  FROM " . $this->table_name . " AS kh
                  LEFT JOIN (
                      -- Subquery này tính tổng chi tiêu và ngày đến cuối cho mỗi khách hàng
                      SELECT 
                          id_khachhang_vang_lai,
                          -- Tính tổng tiền chỉ cho các lịch đã hoàn thành
                          SUM(CASE WHEN trang_thai_dat_lich = 'Đã hoàn thành' THEN gia_tien_dat ELSE 0 END) AS total_spent,
                          -- Lấy ngày hẹn gần nhất không phân biệt trạng thái
                          MAX(ngay_hen) AS last_visit_date
                      FROM " . $this->table_datlich . "
                      WHERE id_khachhang_vang_lai IS NOT NULL
                      GROUP BY id_khachhang_vang_lai
                  ) AS booking_stats ON kh.id_khachhang = booking_stats.id_khachhang_vang_lai";

        $params = [];
        if (!empty($searchTerm)) {
            $query .= " WHERE (kh.ten_khach_hang LIKE :searchTerm OR kh.so_dien_thoai LIKE :searchTerm OR kh.email LIKE :searchTerm)";
            $params[':searchTerm'] = '%' . $searchTerm . '%';
        }
        
        $query .= " ORDER BY kh.id_khachhang DESC";

        try {
            $stmt = $this->conn->prepare($query);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("KhachHangModel::getAllWithStats Error: " . $e->getMessage());
            return false;
        }
    }
    /**
     * Lấy thông tin chi tiết của một khách hàng bằng ID.
     * @param int $id_khachhang
     * @return array|false
     */
    public function getById($id_khachhang) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id_khachhang = :id_khachhang LIMIT 1";
        try {
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id_khachhang", $id_khachhang, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("SQL Error in KhachHangModel::getById($id_khachhang): " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Tạo một khách hàng mới.
     * @param array $data - Dữ liệu khách hàng.
     * @return array - Kết quả gồm status, message, và id (nếu thành công).
     */
    public function create($data) {
        if (empty($data['ten_khach_hang']) || empty($data['so_dien_thoai'])) {
            return ['status' => false, 'message' => "Tên và số điện thoại là bắt buộc."];
        }

        $query = "INSERT INTO " . $this->table_name . "
                  SET ten_khach_hang=:ten_khach_hang,
                      so_dien_thoai=:so_dien_thoai,
                      email=:email,
                      ngay_sinh=:ngay_sinh,
                      phan_loai_kh=:phan_loai_kh,
                      ghi_chu_khach_hang=:ghi_chu_khach_hang,
                      id_user_lien_ket=:id_user_lien_ket";
        try {
            $stmt = $this->conn->prepare($query);

            // Sanitize và chuẩn bị dữ liệu
            $ten_khach_hang = htmlspecialchars(strip_tags(trim($data['ten_khach_hang'])));
            $so_dien_thoai  = htmlspecialchars(strip_tags(trim($data['so_dien_thoai'])));
            $email          = !empty($data['email']) ? htmlspecialchars(strip_tags(trim($data['email']))) : null;
            $ngay_sinh      = !empty($data['ngay_sinh']) ? $data['ngay_sinh'] : null;
            $phan_loai_kh   = $data['phan_loai_kh'] ?? 'Thường';
            $ghi_chu        = $data['ghi_chu_khach_hang'] ?? null;
            $id_user        = isset($data['id_user_lien_ket']) ? (int)$data['id_user_lien_ket'] : null;

            $stmt->bindParam(":ten_khach_hang", $ten_khach_hang);
            $stmt->bindParam(":so_dien_thoai", $so_dien_thoai);
            $stmt->bindParam(":email", $email);
            $stmt->bindParam(":ngay_sinh", $ngay_sinh);
            $stmt->bindParam(":phan_loai_kh", $phan_loai_kh);
            $stmt->bindParam(":ghi_chu_khach_hang", $ghi_chu);
            $stmt->bindParam(":id_user_lien_ket", $id_user, $id_user ? PDO::PARAM_INT : PDO::PARAM_NULL);

            if ($stmt->execute()) {
                return ['status' => true, 'id' => (int)$this->conn->lastInsertId(), 'message' => 'Tạo khách hàng mới thành công.'];
            }
        } catch (PDOException $e) {
            error_log("SQL Error in KhachHangModel::create(): " . $e->getMessage());
            if (isset($e->errorInfo[1]) && $e->errorInfo[1] == 1062) { // Lỗi trùng lặp
                return ['status' => false, 'message' => 'Số điện thoại hoặc Email đã tồn tại.'];
            }
            return ['status' => false, 'message' => 'Lỗi CSDL khi tạo khách hàng.'];
        }
        return ['status' => false, 'message' => 'Lỗi không xác định khi tạo khách hàng.'];
    }

    /**
     * Cập nhật thông tin khách hàng.
     * @param int $id_khachhang
     * @param array $data - Dữ liệu cần cập nhật.
     * @return array - Kết quả gồm status và message.
     */
    public function update($id_khachhang, $data) {
        if (!$this->getById($id_khachhang)) {
            return ['status' => false, 'message' => "Không tìm thấy khách hàng để cập nhật."];
        }

        // Xây dựng câu lệnh UPDATE động
        $fieldsToUpdate = [];
        $params = [':id_khachhang' => $id_khachhang];

        // Chỉ thêm các trường có trong $data vào câu lệnh
        if (isset($data['ten_khach_hang'])) { $fieldsToUpdate[] = "ten_khach_hang = :ten_khach_hang"; $params[':ten_khach_hang'] = trim($data['ten_khach_hang']); }
        if (isset($data['so_dien_thoai']))  { $fieldsToUpdate[] = "so_dien_thoai = :so_dien_thoai";   $params[':so_dien_thoai'] = trim($data['so_dien_thoai']); }
        if (isset($data['email']))          { $fieldsToUpdate[] = "email = :email";               $params[':email'] = trim($data['email']); }
        if (isset($data['ngay_sinh']))      { $fieldsToUpdate[] = "ngay_sinh = :ngay_sinh";         $params[':ngay_sinh'] = $data['ngay_sinh'] ?: null; }
        if (isset($data['phan_loai_kh']))   { $fieldsToUpdate[] = "phan_loai_kh = :phan_loai_kh";     $params[':phan_loai_kh'] = $data['phan_loai_kh']; }
        if (isset($data['ghi_chu_khach_hang'])) { $fieldsToUpdate[] = "ghi_chu_khach_hang = :ghi_chu_khach_hang"; $params[':ghi_chu_khach_hang'] = $data['ghi_chu_khach_hang']; }
        
        if (empty($fieldsToUpdate)) {
            return ['status' => true, 'message' => 'Không có thông tin nào được thay đổi.'];
        }

        $query = "UPDATE " . $this->table_name . " SET " . implode(", ", $fieldsToUpdate) . " WHERE id_khachhang = :id_khachhang";

        try {
            $stmt = $this->conn->prepare($query);
            if ($stmt->execute($params)) {
                return ['status' => true, 'message' => 'Cập nhật thông tin khách hàng thành công.'];
            }
        } catch (PDOException $e) {
            error_log("SQL Error in KhachHangModel::update($id_khachhang): " . $e->getMessage());
            if (isset($e->errorInfo[1]) && $e->errorInfo[1] == 1062) {
                return ['status' => false, 'message' => 'Lỗi: Số điện thoại hoặc Email đã được sử dụng bởi khách hàng khác.'];
            }
            return ['status' => false, 'message' => 'Lỗi CSDL khi cập nhật khách hàng.'];
        }
        return ['status' => false, 'message' => 'Lỗi không xác định khi cập nhật.'];
    }

    /**
     * Xóa một khách hàng khỏi CSDL.
     * @param int $id_khachhang
     * @return array - Kết quả gồm status và message.
     */
    public function delete($id_khachhang) {
        if (!$this->getById($id_khachhang)) {
            return ['status' => false, 'message' => "Không tìm thấy khách hàng để xóa."];
        }

        $query = "DELETE FROM " . $this->table_name . " WHERE id_khachhang = :id_khachhang";
        try {
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id_khachhang", $id_khachhang, PDO::PARAM_INT);
            
            if ($stmt->execute()) {
                return ['status' => $stmt->rowCount() > 0, 'message' => 'Xóa khách hàng thành công.'];
            }
        } catch (PDOException $e) {
            error_log("SQL Error in KhachHangModel::delete($id_khachhang): " . $e->getMessage());
            if (isset($e->errorInfo[1]) && $e->errorInfo[1] == 1451) { // Lỗi khóa ngoại
                return ['status' => false, 'message' => "Không thể xóa khách hàng này vì đã có lịch hẹn liên quan."];
            }
            return ['status' => false, 'message' => "Lỗi CSDL khi xóa khách hàng."];
        }
        return ['status' => false, 'message' => 'Lỗi không xác định khi xóa.'];
    }

    /**
     * Tìm khách hàng bằng SĐT, nếu không có thì tạo mới.
     * Dùng cho việc tạo/cập nhật lịch hẹn nhanh.
     * @param array $data - Chứa 'ten_khach_hang' và 'so_dien_thoai'.
     * @return array - Kết quả gồm status và id.
     */
    public function findOrCreate($data) {
        if (empty($data['so_dien_thoai'])) {
            return ['status' => false, 'message' => 'Số điện thoại là bắt buộc để tìm hoặc tạo khách hàng.'];
        }

        try {
            $query_find = "SELECT id_khachhang FROM " . $this->table_name . " WHERE so_dien_thoai = :so_dien_thoai LIMIT 1";
            $stmt_find = $this->conn->prepare($query_find);
            $stmt_find->bindParam(':so_dien_thoai', $data['so_dien_thoai']);
            $stmt_find->execute();
            $existing = $stmt_find->fetch(PDO::FETCH_ASSOC);

            if ($existing) {
                // Nếu đã tồn tại, chỉ cập nhật tên và email nếu chúng được cung cấp
                $this->update($existing['id_khachhang'], $data);
                return ['status' => true, 'id' => (int)$existing['id_khachhang']];
            } else {
                // Nếu chưa tồn tại, tạo mới
                return $this->create($data);
            }
        } catch (Exception $e) {
            error_log("KhachHangModel::findOrCreate Exception: " . $e->getMessage());
            return ['status' => false, 'message' => 'Lỗi hệ thống khi xử lý khách hàng.'];
        }
    }
     public function getDashboardStats() {
        try {
            $today = date('Y-m-d');
            $first_day_of_month = date('Y-m-01');
            $last_day_of_month = date('Y-m-t');

            $query = "
                SELECT
                    -- 1. Lịch hẹn hôm nay
                    COUNT(CASE WHEN ngay_hen = :today THEN 1 END) as today_appointments,
                    
                    -- 2. Lịch hẹn chờ xác nhận hôm nay
                    COUNT(CASE WHEN ngay_hen = :today AND trang_thai_dat_lich = 'Chờ xác nhận' THEN 1 END) as pending_today,

                    -- 3. Doanh thu hôm nay (chỉ tính lịch đã hoàn thành)
                    SUM(CASE WHEN ngay_hen = :today AND trang_thai_dat_lich = 'Đã hoàn thành' THEN gia_tien_dat ELSE 0 END) as today_revenue,
                    
                    -- 4. Doanh thu tháng này
                    SUM(CASE WHEN ngay_hen BETWEEN :first_day AND :last_day AND trang_thai_dat_lich = 'Đã hoàn thành' THEN gia_tien_dat ELSE 0 END) as month_revenue,
                    
                    -- 5. Top dịch vụ được đặt nhiều nhất trong tháng
                    (SELECT ten_dich_vu_dat FROM datlich WHERE ngay_hen BETWEEN :first_day AND :last_day GROUP BY ten_dich_vu_dat ORDER BY COUNT(id_datlich) DESC LIMIT 1) as top_service_month

                FROM " . $this->table_name;
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':today', $today);
            $stmt->bindParam(':first_day', $first_day_of_month);
            $stmt->bindParam(':last_day', $last_day_of_month);
            $stmt->execute();

            return $stmt->fetch(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            error_log("DatLichModel::getDashboardStats Error: " . $e->getMessage());
            return false;
        }
    }
}