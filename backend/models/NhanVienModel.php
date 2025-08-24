<?php
// File: backend/models/NhanVienModel.php
// Đã sửa lại theo đúng phong cách code gốc của bạn.

class NhanVienModel {
    private $conn;
    // SỬA LỖI: Tên bảng phải là "nhanvien"
    private $table = "nhanvien"; 

    public function __construct($db) {
        $this->conn = $db;
    }

    // Thêm nhân viên
    public function createNhanVien($data) {
        // SỬA LỖI: Thêm 2 cột ngay_tao, ngay_cap_nhat
        $query = "INSERT INTO $this->table (ma_nv, ten_nv, sdt_nv, email_nv, chuc_vu, chuyen_mon, ngay_vao_lam, trang_thai, anh_dai_dien, ghi_chu, ngay_tao, ngay_cap_nhat)
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";
        $stmt = $this->conn->prepare($query);
        // SỬA LỖI: Đảm bảo các giá trị được truyền vào khớp với các cột
        return $stmt->execute([
            $data['ma_nv'] ?? null,
            $data['ten_nv'] ?? null,
            $data['sdt_nv'] ?? null,
            $data['email_nv'] ?? null,
            $data['chuc_vu'] ?? null,
            $data['chuyen_mon'] ?? null,
            $data['ngay_vao_lam'] ?? null,
            $data['trang_thai'] ?? 'Đang làm việc',
            $data['anh_dai_dien'] ?? null,
            $data['ghi_chu'] ?? null
        ]);
    }

    // Lấy danh sách tất cả nhân viên
    // SỬA TÊN HÀM: Đổi thành `getAll()` để file API `nhanvien_api.php` có thể gọi.
    // SỬA KẾT QUẢ TRẢ VỀ: Trả về $stmt để nhất quán với các model khác.
    public function getAll() {
        $query = "SELECT * FROM $this->table ORDER BY id DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt; // Trả về đối tượng PDOStatement
    }

    // Lấy thông tin một nhân viên theo ID
    public function getNhanVienById($id) {
        $query = "SELECT * FROM $this->table WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Cập nhật thông tin nhân viên
    public function updateNhanVien($id, $data) {
        $query = "UPDATE $this->table SET
                    ma_nv = ?, ten_nv = ?, sdt_nv = ?, email_nv = ?, chuc_vu = ?,
                    chuyen_mon = ?, ngay_vao_lam = ?, trang_thai = ?, anh_dai_dien = ?,
                    ghi_chu = ?, ngay_cap_nhat = NOW()
                  WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([
            $data['ma_nv'] ?? null,
            $data['ten_nv'] ?? null,
            $data['sdt_nv'] ?? null,
            $data['email_nv'] ?? null,
            $data['chuc_vu'] ?? null,
            $data['chuyen_mon'] ?? null,
            $data['ngay_vao_lam'] ?? null,
            $data['trang_thai'] ?? 'Đang làm việc',
            $data['anh_dai_dien'] ?? null,
            $data['ghi_chu'] ?? null,
            $id
        ]);
    }

    // Xóa nhân viên
    public function deleteNhanVien($id) {
        $query = "DELETE FROM $this->table WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([$id]);
    }
}