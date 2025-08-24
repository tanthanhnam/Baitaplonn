<?php
// File: backend/controllers/ServiceCategoryController.php
require_once __DIR__ . '/../models/ServiceCategoryModel.php';
require_once __DIR__ . '/../models/ServiceModel.php'; // Cần thiết cho hàm listCategoriesWithServicesForPricePage

class ServiceCategoryController {
    private $db;
    private $serviceCategoryModel;
    private $serviceModel;

    public function __construct($db_connection) {
        if (!$db_connection) {
            error_log("ServiceCategoryController Error: Database connection is null.");
            throw new InvalidArgumentException("Database connection is required for ServiceCategoryController.");
        }
        $this->db = $db_connection;
        $this->serviceCategoryModel = new ServiceCategoryModel($this->db);
        $this->serviceModel = new ServiceModel($this->db);
    }

    public function adminListAllCategories($filters = []) {
        try {
            $categories = $this->serviceCategoryModel->getAll($filters);
            if ($categories !== false) {
                return ['status' => true, 'data' => $categories, 'message' => 'Lấy danh sách nhóm dịch vụ thành công.', 'http_code' => 200];
            }
            return ['status' => false, 'data' => [], 'message' => 'Lỗi Model: Không thể truy vấn danh sách nhóm dịch vụ.', 'http_code' => 500];
        } catch (Exception $e) {
            error_log("ServiceCategoryController Error in adminListAllCategories: " . $e->getMessage());
            return ['status' => false, 'data' => [], 'message' => 'Lỗi server: ' . $e->getMessage(), 'http_code' => 500];
        }
    }

    public function listActiveCategoriesForCustomer() {
        try {
            $categories = $this->serviceCategoryModel->getActiveCategoriesForCustomer();
            if ($categories !== false) {
                return ['status' => true, 'data' => $categories, 'message' => 'Lấy danh sách nhóm dịch vụ cho khách thành công.', 'http_code' => 200];
            }
            return ['status' => false, 'data' => [], 'message' => 'Lỗi Model: Không thể lấy danh sách nhóm dịch vụ.', 'http_code' => 500];
        } catch (Exception $e) {
            error_log("ServiceCategoryController Error in listActiveCategoriesForCustomer: " . $e->getMessage());
            return ['status' => false, 'data' => [], 'message' => 'Lỗi server: ' . $e->getMessage(), 'http_code' => 500];
        }
    }

    // <<< SỬA ĐỔI TOÀN BỘ HÀM NÀY >>>
    // Cho dropdown trong form admin (khi tạo/sửa Dịch Vụ Chi Tiết)
    public function listActiveOrPausedCategoriesForAdminDropdown() {
        try {
             // Lấy TẤT CẢ các nhóm (cả active và paused) để admin có thể chọn
             $categories = $this->serviceCategoryModel->getAll();

            if ($categories !== false) {
                if (!empty($categories)) {
                     // Thay đổi message cho đúng ngữ cảnh
                     return ['status' => true, 'data' => $categories, 'message' => 'Lấy danh sách nhóm dịch vụ cho form admin thành công.', 'http_code' => 200];
                } else {
                     // Thay đổi message cho đúng ngữ cảnh
                     return ['status' => true, 'data' => [], 'message' => 'Hiện không có nhóm dịch vụ nào trong hệ thống.', 'http_code' => 200];
                }
            }
            // Lỗi từ Model
            return ['status' => false, 'data' => [], 'message' => 'Lỗi Model: Không thể lấy danh sách nhóm dịch vụ cho form admin.', 'http_code' => 500];
        } catch (Exception $e) {
            error_log("ServiceCategoryController Error in listActiveOrPausedCategoriesForAdminDropdown: " . $e->getMessage());
            return ['status' => false, 'data' => [], 'message' => 'Lỗi server: ' . $e->getMessage(), 'http_code' => 500];
        }
    }
    // <<< KẾT THÚC SỬA ĐỔI >>>


    public function getCategoryByIdForAdmin($id_category_param) {
        $id_category = filter_var($id_category_param, FILTER_VALIDATE_INT);
        if ($id_category === false || $id_category <= 0) {
            return ['status' => false, 'message' => 'ID nhóm dịch vụ không hợp lệ.', 'http_code' => 400];
        }
        try {
            $category = $this->serviceCategoryModel->getById($id_category);
            if ($category) {
                return ['status' => true, 'data' => $category, 'message'=> 'Lấy thông tin nhóm dịch vụ thành công.', 'http_code' => 200];
            }
            return ['status' => false, 'message' => 'Không tìm thấy nhóm dịch vụ.', 'http_code' => 404];
        } catch (Exception $e) {
            error_log("ServiceCategoryController Error in getCategoryByIdForAdmin: " . $e->getMessage());
            return ['status' => false, 'message' => 'Lỗi server: ' . $e->getMessage(), 'http_code' => 500];
        }
    }

    public function getActiveCategoriesForBooking() {
        try {
            $categories = $this->serviceCategoryModel->fetchActiveCategoriesHavingActiveServices();
            if ($categories !== false) {
                return ['status' => true, 'data' => $categories, 'message' => 'Tải danh sách nhóm dịch vụ cho đặt lịch thành công.', 'http_code' => 200];
            } else {
                return ['status' => false, 'data' => [], 'message' => 'Lỗi Model: Không thể truy vấn danh sách nhóm dịch vụ cho đặt lịch.', 'http_code' => 500];
            }
        } catch (Exception $e) {
            error_log("ServiceCategoryController Error in getActiveCategoriesForBooking: " . $e->getMessage());
            $http_code = ($e->getCode() >= 400 && $e->getCode() < 600) ? $e->getCode() : 500;
            return ['status' => false, 'data' => [], 'message' => 'Lỗi server khi xử lý yêu cầu nhóm dịch vụ: ' . $e->getMessage(), 'http_code' => $http_code];
        }
    }

    public function listCategoriesWithServicesForPricePage() {
        try {
            $parentCategories = $this->serviceCategoryModel->getActiveCategoriesForCustomer();
            if ($parentCategories === false) {
                return ['status' => false, 'data' => [], 'message' => 'Lỗi Model: Không thể lấy danh sách nhóm dịch vụ chính.', 'http_code' => 500];
            }
            if (empty($parentCategories)) {
                return ['status' => true, 'data' => [], 'message' => 'Không có nhóm dịch vụ nào đang hoạt động để hiển thị bảng giá.', 'http_code' => 200];
            }
            $resultGrouped = [];
            foreach ($parentCategories as $category) {
                $childServices = $this->serviceModel->getActiveServicesByCategoryId($category['id_category']);
                $categoryData = [
                    'id_category' => $category['id_category'],
                    'ten_category' => $category['ten_category'],
                    'mo_ta_ngan_category' => $category['mo_ta_ngan'] ?? null,
                    'hinh_anh_url_category' => $category['hinh_anh_url'] ?? null,
                    'children' => ($childServices !== false) ? $childServices : []
                ];
                $resultGrouped[] = $categoryData;
            }
            return ['status' => true, 'data' => $resultGrouped, 'message' => 'Lấy dữ liệu bảng giá thành công.', 'http_code' => 200];
        } catch (Exception $e) {
            error_log("ServiceCategoryController Error in listCategoriesWithServicesForPricePage: " . $e->getMessage());
            return ['status' => false, 'data' => [], 'message' => 'Lỗi server: ' . $e->getMessage(), 'http_code' => 500];
        }
    }

    public function addCategory($postData, $fileData) {
        if (empty($postData['ten_category']) || empty($postData['trang_thai'])) {
            return ['status' => false, 'message' => 'Tên nhóm và trạng thái là bắt buộc.', 'http_code' => 400];
        }
        $dataToModel = [
            'ten_category'      => $postData['ten_category'],
            'mo_ta_ngan'        => $postData['mo_ta_ngan'] ?? null,
            'mo_ta_chi_tiet'    => $postData['mo_ta_chi_tiet'] ?? null,
            'trang_thai'        => $postData['trang_thai']
        ];
        $imageFile = $fileData ?? null;
        try {
            $result = $this->serviceCategoryModel->create($dataToModel, $imageFile);
            if (isset($result['status']) && $result['status'] && isset($result['id'])) {
                $newCategory = $this->serviceCategoryModel->getById($result['id']);
                return ['status' => true, 'message' => 'Thêm nhóm dịch vụ thành công.', 'data' => $newCategory, 'http_code' => 201];
            }
            $errorMessage = $result['message'] ?? 'Không thể thêm nhóm dịch vụ. Lỗi không xác định từ Model.';
            $httpErrorCode = 500;
            if (isset($result['message'])) {
                if (strpos($result['message'], 'EXISTS') !== false || strpos($result['message'], 'đã tồn tại') !== false) $httpErrorCode = 409;
                elseif (strpos($result['message'], 'UPLOAD') !== false || strpos($result['message'], 'DIR') !== false || strpos($result['message'], 'định dạng') !== false) $httpErrorCode = 400;
            }
            return ['status' => false, 'message' => $errorMessage, 'http_code' => $httpErrorCode];

        } catch (Exception $e) {
            error_log("ServiceCategoryController Error in addCategory: " . $e->getMessage());
            return ['status' => false, 'message' => 'Lỗi server khi thêm nhóm: ' . $e->getMessage(), 'http_code' => 500];
        }
    }

    public function updateCategory($id_category_param, $postData, $fileData) {
        $id_category = filter_var($id_category_param, FILTER_VALIDATE_INT);
        if ($id_category === false || $id_category <= 0) {
             return ['status' => false, 'message' => 'ID nhóm dịch vụ không hợp lệ.', 'http_code' => 400];
        }
        if (empty($postData['ten_category']) || empty($postData['trang_thai'])) {
            return ['status' => false, 'message' => 'Tên nhóm và trạng thái là bắt buộc khi cập nhật.', 'http_code' => 400];
        }
        $dataToModel = [
            'ten_category'      => $postData['ten_category'],
            'mo_ta_ngan'        => $postData['mo_ta_ngan'] ?? null,
            'mo_ta_chi_tiet'    => $postData['mo_ta_chi_tiet'] ?? null,
            'trang_thai'        => $postData['trang_thai']
        ];
        $imageFile = $fileData ?? null;
        try {
            $result = $this->serviceCategoryModel->update($id_category, $dataToModel, $imageFile);
            if (isset($result['status']) && $result['status']) {
                $updatedCategory = $this->serviceCategoryModel->getById($id_category);
                return ['status' => true, 'message' => 'Cập nhật nhóm dịch vụ thành công.', 'data' => $updatedCategory, 'http_code' => 200];
            }
            $errorMessage = "Không thể cập nhật nhóm dịch vụ.";
            $httpErrorCode = 500;
            if (isset($result['message'])) {
                $errorMessage = $result['message'];
                if ($errorMessage === "NOT_FOUND") $httpErrorCode = 404;
                elseif (strpos($errorMessage, 'EXISTS') !== false) $httpErrorCode = 409;
                elseif (strpos($errorMessage, 'UPLOAD') !== false || strpos($errorMessage, 'DIR') !== false) $httpErrorCode = 400;
            }
            return ['status' => false, 'message' => $errorMessage, 'http_code' => $httpErrorCode];
        } catch (Exception $e) {
            error_log("ServiceCategoryController Error in updateCategory: " . $e->getMessage());
            return ['status' => false, 'message' => 'Lỗi server khi cập nhật nhóm: ' . $e->getMessage(), 'http_code' => 500];
        }
    }

    public function deleteCategory($id_category_param) {
        $id_category = filter_var($id_category_param, FILTER_VALIDATE_INT);
        if ($id_category === false || $id_category <= 0) {
            return ['status' => false, 'message' => 'ID nhóm dịch vụ không hợp lệ.', 'http_code' => 400];
        }
        try {
            $result = $this->serviceCategoryModel->delete($id_category);
            if (isset($result['status']) && $result['status']) {
                return ['status' => true, 'message' => 'Xóa nhóm dịch vụ thành công.', 'http_code' => 200];
            }
            $errorMessage = "Không thể xóa nhóm dịch vụ.";
            $httpErrorCode = 500;
            if (isset($result['message'])) {
                $errorMessage = $result['message'];
                if ($errorMessage === "NOT_FOUND" || $errorMessage === "NOT_FOUND_ON_DELETE") $httpErrorCode = 404;
                elseif ($errorMessage === "ERROR_FOREIGN_KEY") $httpErrorCode = 409;
            }
            return ['status' => false, 'message' => $errorMessage, 'http_code' => $httpErrorCode];
        } catch (Exception $e) {
            error_log("ServiceCategoryController Error in deleteCategory: " . $e->getMessage());
            return ['status' => false, 'message' => 'Lỗi server khi xóa nhóm: ' . $e->getMessage(), 'http_code' => 500];
        }
    }
}
?>