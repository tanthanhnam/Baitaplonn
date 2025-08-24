<?php
// File: backend/models/ServiceCategoryModel.php
class ServiceCategoryModel {
    private $conn;
    private $table_name = "service_categories";
    private $table_services = "services"; // Để xử lý khi xóa category

    public function __construct($db) {
        if (!$db) {
            error_log("ServiceCategoryModel Error: Database connection is null.");
            throw new InvalidArgumentException("Database connection is required for ServiceCategoryModel.");
        }
        $this->conn = $db;
    }

    private function sanitizeInput($data) {
        if (is_string($data)) {
            return htmlspecialchars(strip_tags(trim($data)));
        }
        if (is_array($data)) {
            foreach ($data as $key => $value) {
                $data[$key] = $this->sanitizeInput($value);
            }
        }
        return $data;
    }

    private function handleFileUpload($fileInput, $existingImagePath = null) {
        if (isset($fileInput['name']) && $fileInput['error'] === UPLOAD_ERR_OK) {
            $target_dir_relative = "uploads/service_categories/";
            $target_dir_absolute = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . $target_dir_relative;

            if (!is_dir($target_dir_absolute)) {
                if (!mkdir($target_dir_absolute, 0775, true)) {
                    error_log("Upload Error: Cannot create directory " . $target_dir_absolute);
                    return ['error' => "Không thể tạo thư mục upload."];
                }
            }

            $imageFileType = strtolower(pathinfo($fileInput["name"], PATHINFO_EXTENSION));
            $new_file_name = "category_" . uniqid() . "_" . time() . "." . $imageFileType;
            $target_file_absolute = $target_dir_absolute . $new_file_name;

            $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            if (!in_array($imageFileType, $allowed_types)) {
                return ['error' => "Chỉ cho phép định dạng ảnh: JPG, JPEG, PNG, GIF, WEBP."];
            }
            if ($fileInput["size"] > 2097152) { // 2MB
                return ['error' => "Kích thước file ảnh không được vượt quá 2MB."];
            }

            if (move_uploaded_file($fileInput["tmp_name"], $target_file_absolute)) {
                // Xóa ảnh cũ nếu có và upload ảnh mới thành công
                if ($existingImagePath && $existingImagePath !== ($target_dir_relative . $new_file_name)) {
                    $old_image_absolute_path = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . $existingImagePath;
                    if (file_exists($old_image_absolute_path)) {
                        unlink($old_image_absolute_path);
                    }
                }
                return ['path' => $target_dir_relative . $new_file_name]; // Trả về đường dẫn tương đối
            } else {
                return ['error' => "Lỗi khi di chuyển file ảnh đã upload."];
            }
        } elseif (isset($fileInput['error']) && $fileInfo['error'] !== UPLOAD_ERR_NO_FILE) {
            return ['error' => "Lỗi upload file: Mã lỗi " . $fileInfo['error']];
        }
        return ['path' => $existingImagePath]; // Không có file mới, giữ lại đường dẫn cũ (hoặc null nếu tạo mới)
    }


     public function getAll($filters = []) { // Thêm tham số $filters
        $query = "SELECT id_category, ten_category, mo_ta_ngan, hinh_anh_url, trang_thai 
                  FROM " . $this->table_name;
        
        $where_clauses = [];
        $params = [];

        // Ví dụ về filter (bạn có thể thêm các filter khác nếu cần)
        if (!empty($filters['search_term'])) {
            $where_clauses[] = "(ten_category LIKE :search_term OR mo_ta_ngan LIKE :search_term)";
            $params[':search_term'] = "%" . $this->sanitizeInput($filters['search_term']) . "%";
        }
        if (!empty($filters['trang_thai_filter'])) {
            $where_clauses[] = "trang_thai = :trang_thai_filter";
            $params[':trang_thai_filter'] = $this->sanitizeInput($filters['trang_thai_filter']);
        }

        if (count($where_clauses) > 0) {
            $query .= " WHERE " . implode(" AND ", $where_clauses);
        }
        
        $query .= " ORDER BY ten_category ASC"; // Hoặc id_category DESC, tùy bạn muốn

        try {
            $stmt = $this->conn->prepare($query);
            $stmt->execute($params); // Truyền params vào execute
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("ServiceCategoryModel::getAll() PDOException: " . $e->getMessage() . " Query: " . $query . " Params: " . print_r($params, true));
            // Ném exception hoặc trả về false để controller xử lý
            throw new Exception("Lỗi Model: Không thể truy vấn danh sách tất cả nhóm dịch vụ.", 500, $e);
            // return false; 
        }
    }

    public function getActiveCategoriesForCustomer() {
        $query = "SELECT id_category, ten_category, mo_ta_ngan, hinh_anh_url, mo_ta_chi_tiet
                  FROM " . $this->table_name . "
                  WHERE trang_thai = :trang_thai
                  ORDER BY ten_category ASC"; // Hoặc sắp xếp theo thứ tự bạn muốn
        try {
            $stmt = $this->conn->prepare($query);
            $activeStatus = 'Hoạt động';
            $stmt->bindParam(':trang_thai', $activeStatus, PDO::PARAM_STR);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("ServiceCategoryModel::getActiveCategoriesForCustomer() PDOException: " . $e->getMessage());
            return false; // Trả về false nếu lỗi DB
        }
    }
    public function fetchActiveCategoriesHavingActiveServices() {
        // Lấy các nhóm (categories) đang 'Hoạt động' VÀ có ít nhất một dịch vụ con (services) cũng đang 'Hoạt động'
        // Đảm bảo tên bảng 'services' là chính xác
        $query = "SELECT DISTINCT sc.id_category, sc.ten_category
                  FROM " . $this->table_name . " sc 
                  INNER JOIN services s ON sc.id_category = s.id_category 
                  WHERE sc.trang_thai = :category_status AND s.trang_thai = :service_status
                  ORDER BY sc.ten_category ASC";
        try {
            $stmt = $this->conn->prepare($query);
            $activeStatus = 'Hoạt động'; // Đảm bảo giá trị này khớp với Enum/giá trị trong DB
            $stmt->bindParam(':category_status', $activeStatus, PDO::PARAM_STR);
            $stmt->bindParam(':service_status', $activeStatus, PDO::PARAM_STR);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("ServiceCategoryModel::fetchActiveCategoriesHavingActiveServices() PDOException: " . $e->getMessage());
            // Ném Exception để Controller có thể bắt và xử lý, hoặc trả về false để controller xử lý
            // throw new Exception("Lỗi truy vấn cơ sở dữ liệu khi lấy nhóm dịch vụ cho đặt lịch.", 500, $e);
            return false; // Trả về false nếu Controller đã có logic kiểm tra giá trị trả về là false
        }
    }

    public function getActiveOrPausedCategoriesForAdminDropdown() {
        $query = "SELECT id_category, ten_category FROM " . $this->table_name . "
                  WHERE trang_thai = 'Hoạt động' OR trang_thai = 'Tạm dừng'
                  ORDER BY ten_category ASC";
        try {
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("ServiceCategoryModel::getActiveOrPausedCategoriesForAdminDropdown(): " . $e->getMessage());
            return false;
        }
    }


    public function getById($id_category) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id_category = :id_category LIMIT 1";
        try {
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id_category", $id_category, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("ServiceCategoryModel::getById($id_category): " . $e->getMessage());
            return false;
        }
    }

    public function create($data, $fileInfo) {
        $uploadResult = $this->handleFileUpload($fileInfo);
        if (isset($uploadResult['error'])) {
            return ['status' => false, 'message' => $uploadResult['error']];
        }
        $hinh_anh_url_db = $uploadResult['path'];

        $query = "INSERT INTO " . $this->table_name . "
                  (ten_category, mo_ta_ngan, mo_ta_chi_tiet, hinh_anh_url, trang_thai, ngay_tao, ngay_cap_nhat)
                  VALUES (:ten_category, :mo_ta_ngan, :mo_ta_chi_tiet, :hinh_anh_url, :trang_thai, NOW(), NOW())";
        try {
            $stmt = $this->conn->prepare($query);

            $ten_cat = $this->sanitizeInput($data['ten_category']);
            $mo_ta_n = isset($data['mo_ta_ngan']) ? $this->sanitizeInput($data['mo_ta_ngan']) : null;
            $mo_ta_ct = isset($data['mo_ta_chi_tiet']) ? $this->sanitizeInput($data['mo_ta_chi_tiet']) : null;
            $trang_thai_cat = $this->sanitizeInput($data['trang_thai']);

            $stmt->bindParam(":ten_category", $ten_cat);
            $stmt->bindParam(":mo_ta_ngan", $mo_ta_n, $mo_ta_n ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $stmt->bindParam(":mo_ta_chi_tiet", $mo_ta_ct, $mo_ta_ct ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $stmt->bindParam(":hinh_anh_url", $hinh_anh_url_db, $hinh_anh_url_db ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $stmt->bindParam(":trang_thai", $trang_thai_cat);

            if ($stmt->execute()) {
                return ['status' => true, 'id' => $this->conn->lastInsertId()];
            }
            $errorInfo = $stmt->errorInfo();
            error_log("ServiceCategoryModel::create() - Execute failed: " . $errorInfo[2]);
            return ['status' => false, 'message' => "Lỗi SQL khi tạo: " . $errorInfo[2]];
        } catch (PDOException $e) {
            error_log("ServiceCategoryModel::create() - PDOException: " . $e->getMessage());
            if (isset($e->errorInfo[1]) && $e->errorInfo[1] == 1062) { // Lỗi UNIQUE constraint
                return ['status' => false, 'message' => "Tên nhóm dịch vụ đã tồn tại."];
            }
            return ['status' => false, 'message' => "Lỗi PDO: " . $e->getMessage()];
        }
    }

    public function update($id, $data, $fileInfo) {
        $currentCategory = $this->getById($id);
        if (!$currentCategory) {
            return ['status' => false, 'message' => "NOT_FOUND"];
        }

        $hinh_anh_url_db = $currentCategory['hinh_anh_url']; // Giữ ảnh cũ
        if ($fileInfo && isset($fileInfo['error']) && $fileInfo['error'] === UPLOAD_ERR_OK) {
            $uploadResult = $this->handleFileUpload($fileInfo, $currentCategory['hinh_anh_url']);
            if (isset($uploadResult['error'])) {
                return ['status' => false, 'message' => $uploadResult['error']];
            }
            $hinh_anh_url_db = $uploadResult['path']; // Cập nhật nếu upload thành công
        }

        $query = "UPDATE " . $this->table_name . "
                  SET ten_category=:ten_category, mo_ta_ngan=:mo_ta_ngan, mo_ta_chi_tiet=:mo_ta_chi_tiet,
                      hinh_anh_url=:hinh_anh_url, trang_thai=:trang_thai
                  WHERE id_category = :id_category";
        try {
            $stmt = $this->conn->prepare($query);
            $ten_cat = $this->sanitizeInput($data['ten_category']);
            $mo_ta_n = isset($data['mo_ta_ngan']) ? $this->sanitizeInput($data['mo_ta_ngan']) : null;
            $mo_ta_ct = isset($data['mo_ta_chi_tiet']) ? $this->sanitizeInput($data['mo_ta_chi_tiet']) : null;
            $trang_thai_cat = $this->sanitizeInput($data['trang_thai']);

            $stmt->bindParam(":id_category", $id, PDO::PARAM_INT);
            $stmt->bindParam(":ten_category", $ten_cat);
            $stmt->bindParam(":mo_ta_ngan", $mo_ta_n, $mo_ta_n ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $stmt->bindParam(":mo_ta_chi_tiet", $mo_ta_ct, $mo_ta_ct ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $stmt->bindParam(":hinh_anh_url", $hinh_anh_url_db, $hinh_anh_url_db ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $stmt->bindParam(":trang_thai", $trang_thai_cat);

            if ($stmt->execute()) {
                return ['status' => true];
            }
            $errorInfo = $stmt->errorInfo();
            error_log("ServiceCategoryModel::update($id) - Execute failed: " . $errorInfo[2]);
            return ['status' => false, 'message' => "Lỗi SQL khi cập nhật: " . $errorInfo[2]];
        } catch (PDOException $e) {
            error_log("ServiceCategoryModel::update($id) - PDOException: " . $e->getMessage());
            if (isset($e->errorInfo[1]) && $e->errorInfo[1] == 1062) {
                return ['status' => false, 'message' => "Tên nhóm dịch vụ đã tồn tại cho nhóm khác."];
            }
            return ['status' => false, 'message' => "Lỗi PDO: " . $e->getMessage()];
        }
    }

    public function delete($id) {
        $currentCategory = $this->getById($id);
        if (!$currentCategory) {
            return ['status' => false, 'message' => "NOT_FOUND"];
        }

        $this->conn->beginTransaction();
        try {
            // Cập nhật id_category của các services con thành NULL
            // Điều này cần thiết nếu FK trong bảng 'services' được thiết lập là ON DELETE RESTRICT
            // hoặc nếu bạn muốn xử lý tường minh thay vì dựa vào ON DELETE SET NULL của DB.
            // Nếu FK đã là ON DELETE SET NULL, bước này có thể không bắt buộc nhưng không gây hại.
            $query_update_children = "UPDATE `" . $this->table_services . "` SET id_category = NULL WHERE id_category = :id_category_to_null";
            $stmt_children = $this->conn->prepare($query_update_children);
            $stmt_children->bindParam(':id_category_to_null', $id, PDO::PARAM_INT);
            $stmt_children->execute();

            // Xóa category cha
            $query_delete = "DELETE FROM " . $this->table_name . " WHERE id_category = :id_category";
            $stmt_delete = $this->conn->prepare($query_delete);
            $stmt_delete->bindParam(':id_category', $id, PDO::PARAM_INT);

            if ($stmt_delete->execute()) {
                if ($stmt_delete->rowCount() > 0) {
                    // Xóa file ảnh nếu có
                    if ($currentCategory['hinh_anh_url'] && file_exists(dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . $currentCategory['hinh_anh_url'])) {
                        unlink(dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . $currentCategory['hinh_anh_url']);
                    }
                    $this->conn->commit();
                    return ['status' => true];
                }
                $this->conn->rollBack(); // Không có dòng nào bị xóa
                return ['status' => false, 'message' => "NOT_FOUND_ON_DELETE"];
            }
            $this->conn->rollBack();
            $errorInfo = $stmt_delete->errorInfo();
            error_log("ServiceCategoryModel::delete($id) - Delete Execute failed: " . $errorInfo[2]);
            return ['status' => false, 'message' => "Lỗi SQL khi xóa: " . $errorInfo[2]];
        } catch (PDOException $e) {
            $this->conn->rollBack();
            error_log("ServiceCategoryModel::delete($id) - PDOException: " . $e->getMessage());
            if (isset($e->errorInfo[1]) && $e->errorInfo[1] == 1451) {
                return ['status' => false, 'message' => "ERROR_FOREIGN_KEY: Không thể xóa nhóm vì còn dịch vụ con hoặc ràng buộc khác."];
            }
            return ['status' => false, 'message' => "Lỗi PDO khi xóa: " . $e->getMessage()];
        }
    }
}
