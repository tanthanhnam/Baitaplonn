<?php
// File: backend/models/DatLichModel.php (PHIÊN BẢN HOÀN CHỈNH)

class DatLichModel {
    private $conn;
    private $table_name = "datlich";
    private $table_nhanvien = "nhanvien";

    public function __construct($db_connection_param) {
        if (!$db_connection_param || !($db_connection_param instanceof PDO)) {
            throw new Exception("Lỗi DatLichModel: Kết nối CSDL không hợp lệ.", 503);
        }
        $this->conn = $db_connection_param;
    }

    /**
     * Lấy danh sách lịch hẹn cho trang quản trị, hỗ trợ lọc đa dạng.
     */
    public function getAllBookingsForAdmin($filters = []) {
        $query = "SELECT 
                    dl.id_datlich, dl.ten_khach_hang, dl.so_dien_thoai, dl.ten_dich_vu_dat,
                    dl.ngay_hen, dl.gio_hen, dl.gia_tien_dat, dl.ghi_chu,
                    dl.trang_thai_dat_lich, dl.id_nhanvien_phutrach,
                    nv.ten_nv AS ten_nhanvien_phutrach
                  FROM " . $this->table_name . " AS dl
                  LEFT JOIN " . $this->table_nhanvien . " AS nv ON dl.id_nhanvien_phutrach = nv.id";
        
        $where_clauses = [];
        $params = [];

        if (!empty($filters['ngay_hen'])) {
            $where_clauses[] = "dl.ngay_hen = :ngay_hen";
            $params[':ngay_hen'] = $filters['ngay_hen'];
        }
        
        if (!empty($filters['trang_thai_dat_lich'])) { 
            $where_clauses[] = "dl.trang_thai_dat_lich = :trang_thai";
            $params[':trang_thai'] = $filters['trang_thai_dat_lich'];
        }
        
        if (!empty($filters['search_customer'])) {
            $searchTerm = '%' . $filters['search_customer'] . '%';
            $where_clauses[] = "(dl.ten_khach_hang LIKE :search OR dl.so_dien_thoai LIKE :search)";
            $params[':search'] = $searchTerm;
        }

        if (!empty($filters['khachhang_id'])) {
            $where_clauses[] = "dl.id_khachhang_vang_lai = :kh_id";
            $params[':kh_id'] = $filters['khachhang_id'];
        }

        if (!empty($where_clauses)) {
            $query .= " WHERE " . implode(' AND ', $where_clauses);
        }
        $query .= " ORDER BY dl.ngay_hen DESC, dl.gio_hen DESC";

        try {
            $stmt = $this->conn->prepare($query);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            error_log("getAllBookingsForAdmin Error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Tạo một bản ghi lịch hẹn mới.
     */
    public function createBooking($data) {
        $sql = "INSERT INTO " . $this->table_name . " (
                    id_user_dat_lich, id_khachhang_vang_lai,
                    ten_khach_hang, so_dien_thoai, email_khach_hang,
                    id_service_dat, ten_dich_vu_dat, gia_tien_dat, thoi_gian_dat_uoc_tinh,
                    ngay_hen, gio_hen, ghi_chu, trang_thai_dat_lich,
                    id_nhanvien_phutrach,
                    ngay_tao_dat_lich, ngay_cap_nhat_dat_lich
                ) VALUES (
                    :id_user_dat_lich, :id_khachhang_vang_lai,
                    :ten_khach_hang, :so_dien_thoai, :email_khach_hang,
                    :id_service_dat, :ten_dich_vu_dat, :gia_tien_dat, :thoi_gian_dat_uoc_tinh,
                    :ngay_hen, :gio_hen, :ghi_chu, :trang_thai_dat_lich,
                    :id_nhanvien_phutrach,
                    NOW(), NOW()
                )";

        try {
            $stmt = $this->conn->prepare($sql);
            $id_user = !empty($data['id_user_dat_lich']) ? (int)$data['id_user_dat_lich'] : null;
            $id_kh_vang_lai = !empty($data['id_khachhang_vang_lai']) ? (int)$data['id_khachhang_vang_lai'] : null;
            $id_nhanvien = !empty($data['id_nhanvien_phutrach']) ? (int)$data['id_nhanvien_phutrach'] : null;

            $stmt->bindParam(":id_user_dat_lich", $id_user, PDO::PARAM_INT);
            $stmt->bindParam(":id_khachhang_vang_lai", $id_kh_vang_lai, PDO::PARAM_INT);
            $stmt->bindParam(":ten_khach_hang", $data['ten_khach_hang']);
            $stmt->bindParam(":so_dien_thoai", $data['so_dien_thoai']);
            $stmt->bindParam(":email_khach_hang", $data['email_khach_hang']);
            $stmt->bindParam(":id_service_dat", $data['id_service_dat'], PDO::PARAM_INT);
            $stmt->bindParam(":ten_dich_vu_dat", $data['ten_dich_vu_dat']);
            $stmt->bindParam(":gia_tien_dat", $data['gia_tien_dat']);
            $stmt->bindParam(":thoi_gian_dat_uoc_tinh", $data['thoi_gian_dat_uoc_tinh'], PDO::PARAM_INT);
            $stmt->bindParam(":ngay_hen", $data['ngay_hen']);
            $stmt->bindParam(":gio_hen", $data['gio_hen']);
            $stmt->bindParam(":ghi_chu", $data['ghi_chu']);
            $stmt->bindParam(":trang_thai_dat_lich", $data['trang_thai_dat_lich']);
            $stmt->bindParam(":id_nhanvien_phutrach", $id_nhanvien, PDO::PARAM_INT);

            if ($stmt->execute()) {
                return ['status' => true, 'id' => $this->conn->lastInsertId()];
            }
            return ['status' => false, 'message' => "Lỗi SQL: " . ($stmt->errorInfo()[2] ?? 'Không rõ')];
        } catch (PDOException $e) {
            return ['status' => false, 'message' => "Lỗi PDO: " . $e->getMessage()];
        }
    }
    
    /**
     * Cập nhật một bản ghi lịch hẹn bởi Admin.
     */
    public function updateBookingByAdmin($id_datlich, $data) {
        $query = "UPDATE " . $this->table_name . "
                  SET ten_khach_hang = :ten_khach_hang,
                      so_dien_thoai = :so_dien_thoai,
                      id_service_dat = :id_service_dat,
                      ten_dich_vu_dat = :ten_dich_vu_dat,
                      gia_tien_dat = :gia_tien_dat,
                      thoi_gian_dat_uoc_tinh = :thoi_gian_dat_uoc_tinh,
                      ngay_hen = :ngay_hen,
                      gio_hen = :gio_hen,
                      ghi_chu = :ghi_chu,
                      trang_thai_dat_lich = :trang_thai_dat_lich,
                      ngay_cap_nhat_dat_lich = NOW()
                  WHERE id_datlich = :id_datlich_param";
        try {
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":ten_khach_hang", $data['ten_khach_hang']);
            $stmt->bindParam(":so_dien_thoai", $data['so_dien_thoai']);
            $stmt->bindParam(":id_service_dat", $data['id_service_dat'], PDO::PARAM_INT);
            $stmt->bindParam(":ten_dich_vu_dat", $data['ten_dich_vu_dat']);
            $stmt->bindParam(":gia_tien_dat", $data['gia_tien_dat']);
            $stmt->bindParam(":thoi_gian_dat_uoc_tinh", $data['thoi_gian_dat_uoc_tinh'], PDO::PARAM_INT);
            $stmt->bindParam(":ngay_hen", $data['ngay_hen']);
            $stmt->bindParam(":gio_hen", $data['gio_hen']);
            $stmt->bindParam(":ghi_chu", $data['ghi_chu']);
            $stmt->bindParam(":trang_thai_dat_lich", $data['trang_thai_dat_lich']);
            $stmt->bindParam(":id_datlich_param", $id_datlich, PDO::PARAM_INT);

            if ($stmt->execute()) {
                return ['status' => true, 'message' => 'Cập nhật lịch hẹn thành công.'];
            }
            return ['status' => false, 'message' => 'Lỗi SQL khi cập nhật.'];
        } catch (PDOException $e) {
            return ['status' => false, 'message' => "Lỗi PDO khi cập nhật: " . $e->getMessage()];
        }
    }

    /**
     * Lấy chi tiết một lịch hẹn bằng ID.
     */
    public function getBookingByIdForAdmin($id_datlich) {
        $query = "SELECT dl.*, nv.ten_nv as ten_nhanvien_phutrach
                  FROM " . $this->table_name . " dl
                  LEFT JOIN " . $this->table_nhanvien . " nv ON dl.id_nhanvien_phutrach = nv.id
                  WHERE dl.id_datlich = :id_datlich";
        try {
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id_datlich", $id_datlich, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("getBookingByIdForAdmin PDOException: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Xóa một lịch hẹn bằng ID.
     */
    public function deleteBookingById($id_datlich) {
        $sql = "DELETE FROM " . $this->table_name . " WHERE id_datlich = :id_datlich";
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(":id_datlich", $id_datlich, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            return false;
        }
    }

    /**
     * Gán nhân viên cho một lịch hẹn.
     */
    public function assignEmployeeToBooking($id_datlich, $id_nhanvien) {
        $id_nhanvien_to_set = (empty($id_nhanvien) || $id_nhanvien == 0) ? null : (int)$id_nhanvien;
        $sql = "UPDATE " . $this->table_name . " SET id_nhanvien_phutrach = :id_nhanvien, ngay_cap_nhat_dat_lich = NOW() WHERE id_datlich = :id_datlich";
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':id_nhanvien', $id_nhanvien_to_set, PDO::PARAM_INT);
            $stmt->bindParam(':id_datlich', $id_datlich, PDO::PARAM_INT);
            $stmt->execute();
            return ['status' => true, 'message' => 'Phân công nhân viên thành công.'];
        } catch (PDOException $e) {
            return ['status' => false, 'message' => 'Lỗi PDO khi phân công: ' . $e->getMessage()];
        }
    }

    /**
     * Cập nhật trạng thái của một lịch hẹn.
     */
    public function updateBookingStatus($bookingId, $status) {
        $sql = "UPDATE " . $this->table_name . " SET trang_thai_dat_lich = :status WHERE id_datlich = :id";
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->bindParam(':status', $status);
            $stmt->bindParam(':id', $bookingId, PDO::PARAM_INT);
            $stmt->execute();
            return ['status' => true, 'message' => 'Cập nhật trạng thái thành công.'];
        } catch (PDOException $e) {
            return ['status' => false, 'message' => 'Lỗi SQL khi cập nhật trạng thái.'];
        }
    }
}
?>