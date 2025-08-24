<?php
// File: backend/controllers/ServiceController.php
// Đảm bảo không có ký tự nào trước thẻ <?php

require_once __DIR__ . '/../models/ServiceModel.php';
require_once __DIR__ . '/../models/ServiceCategoryModel.php'; // Cần để kiểm tra sự tồn tại của category

class ServiceController {
    private $serviceModel;
    private $serviceCategoryModel; // Để validate id_category

    public function __construct($db_connection) {
        if (!$db_connection) {
            error_log("ServiceController Error: Database connection is null.");
            throw new InvalidArgumentException("Database connection is required for ServiceController.");
        }
        $this->serviceModel = new ServiceModel($db_connection);
        $this->serviceCategoryModel = new ServiceCategoryModel($db_connection);
    }

    // Cho trang quản lý admin: lấy tất cả dịch vụ chi tiết, kèm tên nhóm cha
    public function adminListAllServicesWithCategoryName($filters = []) {
        $services = $this->serviceModel->getAllWithCategoryName($filters);

        if ($services !== false) {
            return ['status' => true, 'data' => $services, 'message' => 'Lấy danh sách dịch vụ chi tiết thành công.', 'http_code' => 200];
        } else {
            // Model trả về false, tức là có lỗi khi truy vấn DB
            return ['status' => false, 'data' => [], 'message' => 'Lỗi Model: Không thể truy vấn danh sách dịch vụ chi tiết.', 'http_code' => 500];
        }
    }
     public function getAllActiveServices() {
        try {
            // Hàm này trong ServiceModel sẽ lấy tất cả service có trang_thai = 'Hoạt động'
            $services = $this->serviceModel->getAllActiveServicesForBooking(); 
            if ($services !== false) {
                return ['status' => true, 'data' => $services, 'message' => 'Tải tất cả dịch vụ hoạt động thành công.', 'http_code' => 200];
            }
            return ['status' => false, 'data' => [], 'message' => 'Lỗi Model: Không thể lấy danh sách tất cả dịch vụ đang hoạt động.', 'http_code' => 500];
        } catch (Exception $e) {
            error_log("ServiceController Error in getAllActiveServices: " . $e->getMessage());
            return ['status' => false, 'data' => [], 'message' => 'Lỗi server: ' . $e->getMessage(), 'http_code' => 500];
        }
    }

    // Lấy các dịch vụ con đang hoạt động thuộc một category (cho trang chi tiết nhóm của khách)
    public function listActiveServicesByCategoryId($categoryId_param) {
        $categoryId = filter_var($categoryId_param, FILTER_VALIDATE_INT);
        if ($categoryId === false || $categoryId <= 0) {
            return ['status' => false, 'message' => 'ID nhóm không hợp lệ.', 'http_code' => 400];
        }
        $services = $this->serviceModel->getActiveServicesByCategoryId($categoryId);
        if ($services !== false) {
            if(!empty($services)){
                return ['status' => true, 'data' => $services, 'message' => 'Lấy dịch vụ con thành công.', 'http_code' => 200];
            } else {
                return ['status' => true, 'data' => [], 'message' => 'Nhóm này hiện chưa có dịch vụ chi tiết nào.', 'http_code' => 200];
            }
        }
        return ['status' => false, 'data' => [], 'message' => 'Lỗi Model: Không thể lấy dịch vụ con.', 'http_code' => 500];
    }

    public function getServiceById($id_service_param) {
        $id_service = filter_var($id_service_param, FILTER_VALIDATE_INT);
        if ($id_service === false || $id_service <= 0) {
            return ['status' => false, 'message' => 'ID dịch vụ không hợp lệ.', 'http_code' => 400];
        }
        $service = $this->serviceModel->getById($id_service);
        if ($service) {
            return ['status' => true, 'data' => $service, 'http_code' => 200];
        } elseif ($service === false && $this->serviceModel->getById($id_service) === false) {
            // Kiểm tra lại để chắc chắn là lỗi model chứ không phải không tìm thấy
             error_log("ServiceController::getServiceById - Model returned false for ID: $id_service");
            return ['status' => false, 'message' => 'Lỗi Model khi lấy chi tiết dịch vụ.', 'http_code' => 500];
        }
        return ['status' => false, 'message' => 'Không tìm thấy dịch vụ chi tiết.', 'http_code' => 404];
    }

    public function addService($postData) {
        // Validate dữ liệu đầu vào
        if (empty($postData['ten_service']) || empty($postData['id_category']) ||
            !isset($postData['gia_tien']) || $postData['gia_tien'] === '' ||
            // thoi_gian_uoc_tinh có thể null nếu logic cho phép, nhưng form admin đang required
            !isset($postData['thoi_gian_uoc_tinh']) || $postData['thoi_gian_uoc_tinh'] === '' ||
            empty($postData['trang_thai'])) {
            return ['status' => false, 'message' => 'Tên dịch vụ, nhóm, giá, thời gian và trạng thái là bắt buộc.', 'http_code' => 400];
        }

        $id_category_val = filter_var($postData['id_category'], FILTER_VALIDATE_INT);
        if ($id_category_val === false || $id_category_val <= 0 || !$this->serviceCategoryModel->getById($id_category_val)) {
             return ['status' => false, 'message' => 'Nhóm dịch vụ (ID Category) được chọn không hợp lệ hoặc không tồn tại.', 'http_code' => 400];
        }

        $dataToModel = [
            'id_category'           => $id_category_val,
            'ten_service'           => $postData['ten_service'],
            'mo_ta_service'         => $postData['mo_ta_service'] ?? null,
            'gia_tien'              => $postData['gia_tien'],
            'thoi_gian_uoc_tinh'    => $postData['thoi_gian_uoc_tinh'],
            'trang_thai'            => $postData['trang_thai']
        ];
        // Giả sử ServiceModel::create không xử lý file ảnh cho service chi tiết
        $result = $this->serviceModel->create($dataToModel);

        if (isset($result['status']) && $result['status'] && isset($result['id'])) {
            $newService = $this->serviceModel->getById($result['id']);
            return ['status' => true, 'message' => 'Thêm dịch vụ chi tiết thành công.', 'data' => $newService, 'http_code' => 201];
        }
        $errorMessage = $result['message'] ?? 'Không thể thêm dịch vụ chi tiết. Lỗi không xác định từ Model.';
        error_log("ServiceController::addService - Error from model: " . print_r($result, true) . " Input: " . print_r($postData, true));
        return ['status' => false, 'message' => $errorMessage, 'http_code' => (isset($result['message']) && strpos($result['message'], 'EXISTS') !== false ? 409 : 500)];
    }

    public function updateService($id_service_param, $postData) {
        $id_service = filter_var($id_service_param, FILTER_VALIDATE_INT);
        if ($id_service === false || $id_service <= 0) {
             return ['status' => false, 'message' => 'ID dịch vụ không hợp lệ.', 'http_code' => 400];
        }
        if (empty($postData['ten_service']) || empty($postData['id_category']) ||
            !isset($postData['gia_tien']) || $postData['gia_tien'] === '' ||
            !isset($postData['thoi_gian_uoc_tinh']) || $postData['thoi_gian_uoc_tinh'] === '' ||
            empty($postData['trang_thai'])) {
            return ['status' => false, 'message' => 'Tên dịch vụ, nhóm, giá, thời gian và trạng thái là bắt buộc khi cập nhật.', 'http_code' => 400];
        }
        $id_category_val = filter_var($postData['id_category'], FILTER_VALIDATE_INT);
        if ($id_category_val === false || $id_category_val <= 0 || !$this->serviceCategoryModel->getById($id_category_val)) {
             return ['status' => false, 'message' => 'Nhóm dịch vụ (ID Category) được chọn không hợp lệ hoặc không tồn tại.', 'http_code' => 400];
        }

        $dataToModel = [
            'id_category'           => $id_category_val,
            'ten_service'           => $postData['ten_service'],
            'mo_ta_service'         => $postData['mo_ta_service'] ?? null,
            'gia_tien'              => $postData['gia_tien'],
            'thoi_gian_uoc_tinh'    => $postData['thoi_gian_uoc_tinh'],
            'trang_thai'            => $postData['trang_thai']
        ];
        $result = $this->serviceModel->update($id_service, $dataToModel);

        if (isset($result['status']) && $result['status']) {
            $updatedService = $this->serviceModel->getById($id_service);
            return ['status' => true, 'message' => 'Cập nhật dịch vụ chi tiết thành công.', 'data' => $updatedService, 'http_code' => 200];
        }
        $errorMessage = $result['message'] ?? 'Không thể cập nhật dịch vụ chi tiết.';
        if ($errorMessage === "NOT_FOUND") return ['status' => false, 'message' => 'Không tìm thấy dịch vụ để cập nhật.', 'http_code' => 404];
        error_log("ServiceController::updateService - Error from model: " . print_r($result, true) . " Input: " . print_r($postData, true));
        return ['status' => false, 'message' => $errorMessage, 'http_code' => 500];
    }

    public function deleteService($id_service_param) {
        $id_service = filter_var($id_service_param, FILTER_VALIDATE_INT);
        if ($id_service === false || $id_service <= 0) {
            return ['status' => false, 'message' => 'ID dịch vụ không hợp lệ.', 'http_code' => 400];
        }
        $result = $this->serviceModel->delete($id_service);
        if (isset($result['status']) && $result['status']) {
            return ['status' => true, 'message' => 'Xóa dịch vụ chi tiết thành công.', 'http_code' => 200];
        }
        $errorMessage = $result['message'] ?? 'Không thể xóa dịch vụ chi tiết.';
        if ($errorMessage === "NOT_FOUND") return ['status' => false, 'message' => 'Không tìm thấy dịch vụ để xóa.', 'http_code' => 404];
        if ($errorMessage === "ERROR_FOREIGN_KEY") return ['status' => false, 'message' => 'Không thể xóa dịch vụ này vì đang được tham chiếu bởi các bản ghi khác (ví dụ: lịch hẹn, combo).', 'http_code' => 409]; // 409 Conflict
        error_log("ServiceController::deleteService - Error from model: " . print_r($result, true));
        return ['status' => false, 'message' => $errorMessage, 'http_code' => 500];
    }
}
