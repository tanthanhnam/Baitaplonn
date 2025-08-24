<?php
// File: backend/controllers/ComboPackageController.php

require_once __DIR__ . '/../models/ComboPackageModel.php';
require_once __DIR__ . '/../models/ServiceModel.php'; // Để lấy danh sách services cho form khi get_combo

class ComboPackageController {
    private $comboPackageModel;
    private $serviceModel; // Thêm ServiceModel

    public function __construct($db_connection) {
        if (!$db_connection) {
            error_log("ComboPackageController Error: Database connection is null.");
            throw new InvalidArgumentException("Database connection is required for ComboPackageController.");
        }
        $this->comboPackageModel = new ComboPackageModel($db_connection);
        $this->serviceModel = new ServiceModel($db_connection); // Khởi tạo ServiceModel
    }

    // Lấy danh sách tất cả các combo (cho admin)
    public function listAllCombos() {
        $combos = $this->comboPackageModel->getAllCombosWithServiceNames();
        if ($combos !== false) { // Model trả về mảng (có thể rỗng) hoặc false nếu lỗi SQL
            return ['status' => true, 'data' => $combos, 'message' => 'Lấy danh sách combo thành công.', 'http_code' => 200];
        }
        return ['status' => false, 'data' => [], 'message' => 'Lỗi Model: Không thể lấy danh sách combo.', 'http_code' => 500];
    }

    // Lấy danh sách combo đang hoạt động và còn hạn cho trang khách hàng
    public function listActiveCombosForCustomer() {
        // Bạn cần tạo hàm này trong ComboPackageModel
        // Ví dụ: $combos = $this->comboPackageModel->getActiveCustomerCombos();
        // Tạm thời, chúng ta sẽ dùng lại listAllCombos và có thể filter sau nếu cần
        // HOẶC, bạn có thể gọi hàm Model chuyên dụng đã tạo (nếu có)
        $combos = $this->comboPackageModel->getActiveCustomerCombos(); // Giả sử bạn đã tạo hàm này
        if ($combos !== false) {
             if (!empty($combos)) {
                return ['status' => true, 'data' => $combos, 'message' => 'Lấy danh sách combo/ưu đãi thành công.', 'http_code' => 200];
            } else {
                return ['status' => true, 'data' => [], 'message' => 'Hiện không có gói combo/ưu đãi nào.', 'http_code' => 200];
            }
        }
        return ['status' => false, 'data' => [], 'message' => 'Lỗi Model: Không thể lấy danh sách combo/ưu đãi.', 'http_code' => 500];
    }


    // Lấy chi tiết một combo theo ID (kèm danh sách services đã chọn và tất cả services để sửa)
    public function getComboById($id_combo_param) {
        $id_combo = filter_var($id_combo_param, FILTER_VALIDATE_INT);
        if ($id_combo === false || $id_combo <= 0) {
            return ['status' => false, 'message' => 'ID combo không hợp lệ.', 'http_code' => 400];
        }

        $combo = $this->comboPackageModel->getComboByIdWithServices($id_combo);

        if ($combo === false) { // Lỗi model
            return ['status' => false, 'message' => 'Lỗi khi truy vấn thông tin combo.', 'http_code' => 500];
        }
        if ($combo) { // Tìm thấy combo
            // Lấy danh sách tất cả services chi tiết đang hoạt động để admin chọn khi sửa combo
            $allActiveServices = $this->serviceModel->getAllActiveDetailedServices(); // Cần tạo hàm này trong ServiceModel
            $combo['all_available_services'] = ($allActiveServices !== false) ? $allActiveServices : [];
            return ['status' => true, 'data' => $combo, 'message' => 'Lấy thông tin combo thành công.', 'http_code' => 200];
        }
        // Không tìm thấy combo với ID đó
        return ['status' => false, 'message' => 'Không tìm thấy combo với ID: ' . htmlspecialchars($id_combo_param), 'http_code' => 404];
    }


    // Thêm gói combo mới
    public function addCombo($postData, $fileInfo) { // $fileInfo là $_FILES['hinh_anh_combo']
        // Validation cơ bản
        if (empty($postData['ten_combo']) || empty($postData['trang_thai']) ||
            (!isset($postData['phan_tram_giam_gia']) && !isset($postData['gia_combo_co_dinh'])) ||
            empty($postData['ngay_bat_dau_ap_dung']) || empty($postData['ngay_ket_thuc_ap_dung']) ||
            empty($postData['selected_services']) || !is_array($postData['selected_services'])) {
            return ['status' => false, 'message' => 'Vui lòng điền đầy đủ các trường bắt buộc cho combo và chọn ít nhất một dịch vụ.', 'http_code' => 400];
        }

        $phan_tram_giam_gia = (isset($postData['phan_tram_giam_gia']) && $postData['phan_tram_giam_gia'] !== '') ? filter_var($postData['phan_tram_giam_gia'], FILTER_VALIDATE_FLOAT) : null;
        $gia_combo_co_dinh = (isset($postData['gia_combo_co_dinh']) && $postData['gia_combo_co_dinh'] !== '') ? filter_var($postData['gia_combo_co_dinh'], FILTER_VALIDATE_FLOAT) : null;

        if ($phan_tram_giam_gia === null && $gia_combo_co_dinh === null) {
            return ['status' => false, 'message' => 'Cần cung cấp Phần trăm giảm giá hoặc Giá combo cố định.', 'http_code' => 400];
        }
        if ($phan_tram_giam_gia !== null && $gia_combo_co_dinh !== null) {
            return ['status' => false, 'message' => 'Không thể áp dụng đồng thời Phần trăm giảm giá và Giá combo cố định.', 'http_code' => 400];
        }
        if ($phan_tram_giam_gia !== null && ($phan_tram_giam_gia < 0 || $phan_tram_giam_gia > 100)) {
             return ['status' => false, 'message' => 'Phần trăm giảm giá không hợp lệ.', 'http_code' => 400];
        }


        $dataToModel = [
            'ten_combo'                 => $postData['ten_combo'],
            'mo_ta_combo'               => $postData['mo_ta_combo'] ?? null,
            'phan_tram_giam_gia'        => $phan_tram_giam_gia,
            'gia_combo_co_dinh'         => $gia_combo_co_dinh,
            'tong_thoi_gian_uoc_tinh'   => isset($postData['tong_thoi_gian_uoc_tinh']) && $postData['tong_thoi_gian_uoc_tinh'] !== '' ? (int)$postData['tong_thoi_gian_uoc_tinh'] : null,
            'trang_thai'                => $postData['trang_thai'],
            'ngay_bat_dau_ap_dung'      => $postData['ngay_bat_dau_ap_dung'],
            'ngay_ket_thuc_ap_dung'     => $postData['ngay_ket_thuc_ap_dung'],
            'dieu_kien_ap_dung'         => $postData['dieu_kien_ap_dung'] ?? null
        ];
        $serviceIds = array_map('intval', $postData['selected_services']);

        $result = $this->comboPackageModel->create($dataToModel, $fileInfo, $serviceIds);

        if (isset($result['status']) && $result['status'] && isset($result['id'])) {
            $newCombo = $this->comboPackageModel->getComboByIdWithServices($result['id']);
            return ['status' => true, 'message' => 'Thêm gói combo/khuyến mãi thành công!', 'data' => $newCombo, 'http_code' => 201];
        }
        // Xử lý các mã lỗi cụ thể từ Model
        $errorMessage = $result['message'] ?? 'Không thể thêm gói combo/khuyến mãi.';
        $errorCode = 500;
        if (is_string($result['message'] ?? null)) {
            if (strpos($result['message'], 'ERROR_') === 0) $errorCode = 400; // Lỗi input/upload
            elseif (strpos($result['message'], 'EXISTS') !== false) $errorCode = 409; // Lỗi trùng lặp
        }
        return ['status' => false, 'message' => $errorMessage, 'http_code' => $errorCode];
    }

    // Cập nhật gói combo
    public function updateCombo($id_combo_param, $postData, $fileInfo) {
        $id_combo = filter_var($id_combo_param, FILTER_VALIDATE_INT);
        if ($id_combo === false || $id_combo <= 0) {
            return ['status' => false, 'message' => 'ID combo không hợp lệ.', 'http_code' => 400];
        }
        // Validation tương tự addCombo
        if (empty($postData['ten_combo']) || empty($postData['trang_thai']) ||
            (!isset($postData['phan_tram_giam_gia']) && !isset($postData['gia_combo_co_dinh'])) ||
            empty($postData['ngay_bat_dau_ap_dung']) || empty($postData['ngay_ket_thuc_ap_dung']) ||
            empty($postData['selected_services']) || !is_array($postData['selected_services'])) {
            return ['status' => false, 'message' => 'Vui lòng điền đầy đủ các trường bắt buộc cho combo.', 'http_code' => 400];
        }
        // ... (Thêm validation cho phan_tram_giam_gia và gia_combo_co_dinh như ở addCombo) ...

        $dataToModel = [ /* ... (Tương tự như addCombo, lấy các giá trị từ $postData) ... */ ];
        $dataToModel['ten_combo'] = $postData['ten_combo'];
        $dataToModel['mo_ta_combo'] = $postData['mo_ta_combo'] ?? null;
        $dataToModel['phan_tram_giam_gia'] = (isset($postData['phan_tram_giam_gia']) && $postData['phan_tram_giam_gia'] !== '') ? filter_var($postData['phan_tram_giam_gia'], FILTER_VALIDATE_FLOAT) : null;
        $dataToModel['gia_combo_co_dinh'] = (isset($postData['gia_combo_co_dinh']) && $postData['gia_combo_co_dinh'] !== '') ? filter_var($postData['gia_combo_co_dinh'], FILTER_VALIDATE_FLOAT) : null;
        $dataToModel['tong_thoi_gian_uoc_tinh'] = isset($postData['tong_thoi_gian_uoc_tinh']) && $postData['tong_thoi_gian_uoc_tinh'] !== '' ? (int)$postData['tong_thoi_gian_uoc_tinh'] : null;
        $dataToModel['trang_thai'] = $postData['trang_thai'];
        $dataToModel['ngay_bat_dau_ap_dung'] = $postData['ngay_bat_dau_ap_dung'];
        $dataToModel['ngay_ket_thuc_ap_dung'] = $postData['ngay_ket_thuc_ap_dung'];
        $dataToModel['dieu_kien_ap_dung'] = $postData['dieu_kien_ap_dung'] ?? null;

        $serviceIds = array_map('intval', $postData['selected_services']);

        $result = $this->comboPackageModel->update($id_combo, $dataToModel, $fileInfo, $serviceIds);

        if (isset($result['status']) && $result['status']) {
            $updatedCombo = $this->comboPackageModel->getComboByIdWithServices($id_combo);
            return ['status' => true, 'message' => 'Cập nhật gói combo/khuyến mãi thành công!', 'data' => $updatedCombo, 'http_code' => 200];
        }
        $errorMessage = $result['message'] ?? 'Không thể cập nhật gói combo/khuyến mãi.';
        $errorCode = 500;
        if (is_string($result['message'] ?? null)) {
            if ($result['message'] === "NOT_FOUND") $errorCode = 404;
            else if (strpos($result['message'], 'EXISTS') !== false) $errorCode = 409;
            else if (strpos($result['message'], 'ERROR_') === 0) $errorCode = 400;
        }
        return ['status' => false, 'message' => $errorMessage, 'http_code' => $errorCode];
    }

    // Xóa gói combo
    public function deleteCombo($id_combo_param) {
        $id_combo = filter_var($id_combo_param, FILTER_VALIDATE_INT);
        if ($id_combo === false || $id_combo <= 0) {
            return ['status' => false, 'message' => 'ID combo không hợp lệ.', 'http_code' => 400];
        }
        $result = $this->comboPackageModel->delete($id_combo);
        if (isset($result['status']) && $result['status']) {
            return ['status' => true, 'message' => 'Xóa gói combo/khuyến mãi thành công!', 'http_code' => 200];
        }
        $errorMessage = $result['message'] ?? 'Không thể xóa gói combo/khuyến mãi.';
        $errorCode = 500;
        if (is_string($result['message'] ?? null)) {
            if ($result['message'] === "NOT_FOUND" || $result['message'] === "NOT_FOUND_ON_DELETE") $errorCode = 404;
            else if ($result['message'] === "ERROR_FOREIGN_KEY") $errorCode = 409; // Conflict
        }
        return ['status' => false, 'message' => $errorMessage, 'http_code' => $errorCode];
    }
}
