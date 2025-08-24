<?php
// File: backend/controllers/KhachHangController.php (PHIÊN BẢN HOÀN CHỈNH)

// Controller này chỉ cần model của chính nó
require_once __DIR__ . '/../models/KhachHangModel.php';

class KhachHangController {
    private $model;

    public function __construct($db) {
        if (!$db) {
            throw new Exception("Lỗi KhachHangController: Kết nối CSDL không hợp lệ.");
        }
        $this->model = new KhachHangModel($db);
    }
    
    /**
     * Lấy danh sách tất cả khách hàng, có tính toán thống kê.
     * @param array $params - Chứa các bộ lọc như 'search'.
     * @return array
     */
    public function listAll($params = []) {
        try {
            $searchTerm = $params['search'] ?? '';
            // Gọi hàm getAllWithStats để có đầy đủ thông tin 'Tổng chi tiêu' và 'Lần đến cuối'
            $data = $this->model->getAllWithStats($searchTerm);
            
            if ($data !== false) {
                return ['status' => true, 'data' => $data];
            }
            return ['status' => false, 'message' => 'Lỗi Model khi lấy danh sách khách hàng.'];
        } catch (Exception $e) {
            error_log("KhachHangController::listAll Exception: " . $e->getMessage());
            return ['status' => false, 'message' => 'Lỗi hệ thống khi lấy danh sách.'];
        }
    }

    /**
     * Lấy thông tin chi tiết của một khách hàng.
     * @param int $id
     * @return array
     */
    public function getOne($id) {
        $customerId = filter_var($id, FILTER_VALIDATE_INT);
        if (!$customerId) {
            return ['status' => false, 'message' => 'ID khách hàng không hợp lệ.'];
        }
        try {
            $customer = $this->model->getById($customerId);
            if ($customer) {
                return ['status' => true, 'data' => $customer];
            }
            return ['status' => false, 'message' => 'Không tìm thấy khách hàng.', 'http_code' => 404];
        } catch (Exception $e) {
            return ['status' => false, 'message' => 'Lỗi hệ thống khi lấy chi tiết khách hàng.'];
        }
    }
    
    /**
     * Thêm một khách hàng mới.
     * @param array $data - Dữ liệu từ form.
     * @return array
     */
    public function create($data) {
        if(empty($data['ten_khach_hang']) || empty($data['so_dien_thoai'])) {
            return ['status' => false, 'message' => 'Tên và số điện thoại là bắt buộc.'];
        }
        try {
            // Chuẩn bị dữ liệu sạch để đưa vào model
            $cleanData = [
                'ten_khach_hang' => trim($data['ten_khach_hang']),
                'so_dien_thoai' => trim($data['so_dien_thoai']),
                'email' => !empty($data['email']) ? trim($data['email']) : null,
                'ngay_sinh' => !empty($data['ngay_sinh']) ? $data['ngay_sinh'] : null,
                'phan_loai_kh' => $data['phan_loai_kh'] ?? 'Mới',
                'ghi_chu_khach_hang' => $data['ghi_chu_khach_hang'] ?? null
            ];
            return $this->model->create($cleanData);
        } catch (Exception $e) {
            return ['status' => false, 'message' => 'Lỗi hệ thống khi tạo khách hàng.'];
        }
    }

    /**
     * Cập nhật thông tin khách hàng.
     * @param int $id
     * @param array $data
     * @return array
     */
    public function update($id, $data) {
        $customerId = filter_var($id, FILTER_VALIDATE_INT);
        if (!$customerId) {
            return ['status' => false, 'message' => 'ID khách hàng không hợp lệ.'];
        }
        if(empty($data['ten_khach_hang']) || empty($data['so_dien_thoai'])) {
            return ['status' => false, 'message' => 'Tên và số điện thoại là bắt buộc.'];
        }
        try {
            $cleanData = [
                'ten_khach_hang' => trim($data['ten_khach_hang']),
                'so_dien_thoai' => trim($data['so_dien_thoai']),
                'email' => !empty($data['email']) ? trim($data['email']) : null,
                'ngay_sinh' => !empty($data['ngay_sinh']) ? $data['ngay_sinh'] : null,
                'phan_loai_kh' => $data['phan_loai_kh'] ?? 'Thường',
                'ghi_chu_khach_hang' => $data['ghi_chu_khach_hang'] ?? null
            ];
            return $this->model->update($customerId, $cleanData);
        } catch (Exception $e) {
             return ['status' => false, 'message' => 'Lỗi hệ thống khi cập nhật khách hàng.'];
        }
    }
    
    /**
     * Xóa một khách hàng.
     * @param int $id
     * @return array
     */
    public function delete($id) {
        $customerId = filter_var($id, FILTER_VALIDATE_INT);
        if (!$customerId) {
            return ['status' => false, 'message' => 'ID khách hàng không hợp lệ.'];
        }
        try {
            if ($this->model->delete($customerId)) {
                return ['status' => true, 'message' => 'Xóa khách hàng thành công.'];
            }
            return ['status' => false, 'message' => 'Xóa thất bại, có thể khách hàng không tồn tại.'];
        } catch (Exception $e) {
            // Bắt lỗi ràng buộc khóa ngoại (nếu khách hàng đã có lịch hẹn)
            if (strpos($e->getMessage(), 'foreign key constraint') !== false) {
                return ['status' => false, 'message' => 'Không thể xóa khách hàng đã có lịch hẹn.'];
            }
            return ['status' => false, 'message' => 'Lỗi hệ thống khi xóa khách hàng.'];
        }
    }
}
?>