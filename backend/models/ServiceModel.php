<?php
// File: backend/models/ServiceModel.php
// Đảm bảo không có ký tự nào trước thẻ <?php

class ServiceModel {
    private $conn;
    private $table_name = "services";
    private $table_categories = "service_categories"; // Để JOIN lấy tên category
    // private $table_combo_services = "combo_services"; // Nếu cần kiểm tra khi xóa
    // private $table_datlich = "datlich"; // Nếu cần kiểm tra khi xóa

    public function __construct($db) {
        if (!$db) {
            error_log("ServiceModel Error: Database connection is null.");
            throw new InvalidArgumentException("Database connection is required for ServiceModel.");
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

    // Lấy tất cả dịch vụ chi tiết, kèm tên nhóm cha (cho admin)
    public function getAllWithCategoryName($filters = []) {
        $query = "SELECT s.id_service, s.id_category, s.ten_service, s.mo_ta_service, s.gia_tien,
                         s.thoi_gian_uoc_tinh, s.trang_thai,
                         sc.ten_category AS ten_category -- Lấy tên category từ bảng service_categories
                  FROM " . $this->table_name . " s
                  LEFT JOIN " . $this->table_categories . " sc ON s.id_category = sc.id_category";

        $where_clauses = [];
        $params = [];

        if (!empty($filters['category_id']) && is_numeric($filters['category_id'])) {
            $where_clauses[] = "s.id_category = :category_id";
            $params[':category_id'] = (int)$filters['category_id'];
        }
        if (!empty($filters['status'])) {
            $where_clauses[] = "s.trang_thai = :status";
            $params[':status'] = $this->sanitizeInput($filters['status']);
        }
        if (!empty($filters['search'])) {
            $where_clauses[] = "(s.ten_service LIKE :search OR sc.ten_category LIKE :search_cat)";
            $params[':search'] = "%" . $this->sanitizeInput($filters['search']) . "%";
            $params[':search_cat'] = "%" . $this->sanitizeInput($filters['search']) . "%";
        }

        if (count($where_clauses) > 0) {
            $query .= " WHERE " . implode(" AND ", $where_clauses);
        }
        // Sắp xếp theo tên nhóm trước, rồi đến tên dịch vụ chi tiết
        $query .= " ORDER BY sc.ten_category ASC, s.ten_service ASC";

        try {
            $stmt = $this->conn->prepare($query);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("ServiceModel::getAllWithCategoryName() - PDOException: " . $e->getMessage() . " - Query: " . $query . " - Params: " . print_r($params, true));
            return false;
        }
    }
     public function getAllActiveServicesForBooking() { // Tên hàm có thể giữ nguyên nếu logic giống nhau
        $query = "SELECT id_service, ten_service, gia_tien, thoi_gian_uoc_tinh
                  FROM " . $this->table_name . "
                  WHERE trang_thai = :trang_thai
                  ORDER BY ten_service ASC";
        try {
            $stmt = $this->conn->prepare($query);
            $activeStatus = 'Hoạt động';
            $stmt->bindParam(':trang_thai', $activeStatus, PDO::PARAM_STR);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("ServiceModel::getAllActiveServicesForBooking() PDOException: " . $e->getMessage());
            throw new Exception("Lỗi Model: Không thể truy vấn tất cả dịch vụ hoạt động.", 500, $e);
            // return false; // Hoặc trả về false để controller xử lý
        }
    }

    // Lấy các dịch vụ con đang hoạt động thuộc một category (cho trang chi tiết nhóm của khách)
    public function getActiveServicesByCategoryId($id_category) {
        $query = "SELECT id_service, ten_service, mo_ta_service, gia_tien, thoi_gian_uoc_tinh
                  FROM " . $this->table_name . "
                  WHERE id_category = :id_category AND trang_thai = 'Hoạt động'
                  ORDER BY ten_service ASC";
        try {
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id_category', $id_category, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("ServiceModel::getActiveServicesByCategoryId($id_category): " . $e->getMessage());
            return false;
        }
    }

    public function getById($id_service) {
        $query = "SELECT s.*, sc.ten_category
                  FROM " . $this->table_name . " s
                  LEFT JOIN " . $this->table_categories . " sc ON s.id_category = sc.id_category
                  WHERE s.id_service = :id_service LIMIT 1";
        try {
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id_service", $id_service, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("ServiceModel::getById($id_service): " . $e->getMessage());
            return false;
        }
    }

    // Dịch vụ chi tiết hiện tại không có upload ảnh riêng. Nếu có, bạn cần thêm tham số $fileInfo
    // và gọi một hàm tương tự uploadImageCategory nhưng cho services.
    public function create($data) {
        error_log("ServiceModel::create Service - Data: " . print_r($data, true));
        $query = "INSERT INTO " . $this->table_name . "
                  (id_category, ten_service, mo_ta_service, gia_tien, thoi_gian_uoc_tinh, trang_thai, ngay_tao, ngay_cap_nhat)
                  VALUES (:id_category, :ten_service, :mo_ta_service, :gia_tien, :thoi_gian_uoc_tinh, :trang_thai, NOW(), NOW())";
        try {
            $stmt = $this->conn->prepare($query);

            $id_cat = (int)$data['id_category'];
            $ten_srv = $this->sanitizeInput($data['ten_service']);
            $mo_ta_srv = isset($data['mo_ta_service']) ? $this->sanitizeInput($data['mo_ta_service']) : null;
            $gia_srv = floatval($data['gia_tien']);
            $thoi_gian_srv = (isset($data['thoi_gian_uoc_tinh']) && $data['thoi_gian_uoc_tinh'] !== '') ? (int)$data['thoi_gian_uoc_tinh'] : null;
            $trang_thai_srv = $this->sanitizeInput($data['trang_thai']);

            if (empty($ten_srv) || empty($id_cat) || !isset($data['gia_tien']) || $data['gia_tien'] === '' || empty($trang_thai_srv)) {
                 return ['status' => false, 'message' => "ERROR_MISSING_REQUIRED_FIELDS_SERVICE"];
            }

            $stmt->bindParam(":id_category", $id_cat, PDO::PARAM_INT);
            $stmt->bindParam(":ten_service", $ten_srv);
            $stmt->bindParam(":mo_ta_service", $mo_ta_srv, $mo_ta_srv ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $stmt->bindParam(":gia_tien", $gia_srv); // PDO sẽ xử lý float/decimal
            $stmt->bindParam(":thoi_gian_uoc_tinh", $thoi_gian_srv, $thoi_gian_srv ? PDO::PARAM_INT : PDO::PARAM_NULL);
            $stmt->bindParam(":trang_thai", $trang_thai_srv);

            if ($stmt->execute()) {
                return ['status' => true, 'id' => $this->conn->lastInsertId()];
            }
            $errorInfo = $stmt->errorInfo();
            error_log("ServiceModel::create() Service - Execute failed: " . $errorInfo[2] . " - Data: " . print_r($data,true));
            return ['status' => false, 'message' => "SQL_EXECUTE_ERROR: " . $errorInfo[2]];
        } catch (PDOException $e) {
            error_log("SQL Error in ServiceModel::create(): " . $e->getMessage());
            // Bạn có thể thêm kiểm tra UNIQUE constraint (ví dụ: tên dịch vụ phải unique trong cùng một category)
            // if (isset($e->errorInfo[1]) && $e->errorInfo[1] == 1062) {
            //    return ['status' => false, 'message' => "ERROR_SERVICE_NAME_EXISTS_IN_CATEGORY"];
            // }
            return ['status' => false, 'message' => "PDO_EXCEPTION: " . $e->getMessage()];
        }
    }

    public function update($id_service, $data) {
        $currentService = $this->getById($id_service);
        if (!$currentService) {
            return ['status' => false, 'message' => "NOT_FOUND"];
        }

        $query = "UPDATE " . $this->table_name . "
                  SET id_category=:id_category, ten_service=:ten_service, mo_ta_service=:mo_ta_service,
                      gia_tien=:gia_tien, thoi_gian_uoc_tinh=:thoi_gian_uoc_tinh, trang_thai=:trang_thai
                  WHERE id_service = :id_service_param";
        try {
            $stmt = $this->conn->prepare($query);

            $id_cat = (int)$data['id_category'];
            $ten_srv = $this->sanitizeInput($data['ten_service']);
            $mo_ta_srv = array_key_exists('mo_ta_service', $data) ? $this->sanitizeInput($data['mo_ta_service']) : $currentService['mo_ta_service'];
            $gia_srv = floatval($data['gia_tien']);
            $thoi_gian_srv = (array_key_exists('thoi_gian_uoc_tinh', $data) && $data['thoi_gian_uoc_tinh'] !== '') ? (int)$data['thoi_gian_uoc_tinh'] : $currentService['thoi_gian_uoc_tinh'];
            $trang_thai_srv = $this->sanitizeInput($data['trang_thai']);

             if (empty($ten_srv) || empty($id_cat) || !isset($data['gia_tien']) || $data['gia_tien'] === '' || empty($trang_thai_srv)) {
                 return ['status' => false, 'message' => "ERROR_MISSING_REQUIRED_FIELDS_SERVICE_UPDATE"];
            }


            $stmt->bindParam(":id_service_param", $id_service, PDO::PARAM_INT);
            $stmt->bindParam(":id_category", $id_cat, PDO::PARAM_INT);
            $stmt->bindParam(":ten_service", $ten_srv);
            $stmt->bindParam(":mo_ta_service", $mo_ta_srv, $mo_ta_srv ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $stmt->bindParam(":gia_tien", $gia_srv);
            $stmt->bindParam(":thoi_gian_uoc_tinh", $thoi_gian_srv, $thoi_gian_srv ? PDO::PARAM_INT : PDO::PARAM_NULL);
            $stmt->bindParam(":trang_thai", $trang_thai_srv);

            if ($stmt->execute()) {
                return ['status' => true];
            }
            $errorInfo = $stmt->errorInfo();
            error_log("ServiceModel::update($id_service) - Execute failed: " . $errorInfo[2] . " - Data: " . print_r($data,true));
            return ['status' => false, 'message' => "SQL_EXECUTE_ERROR: " . $errorInfo[2]];
        } catch (PDOException $e) {
            error_log("SQL Error in ServiceModel::update($id_service): " . $e->getMessage());
            return ['status' => false, 'message' => "PDO_EXCEPTION: " . $e->getMessage()];
        }
    }

    public function delete($id_service) {
        // Kiểm tra xem dịch vụ này có đang được dùng trong combo hoặc lịch đặt không
        // FK trong bảng `datlich` (cột `id_service_dat`) và `combo_services` (cột `id_service`)
        // nên được thiết lập là ON DELETE RESTRICT hoặc ON DELETE SET NULL.
        // Nếu là RESTRICT, lệnh DELETE này sẽ thất bại nếu có tham chiếu.

        $query = "DELETE FROM " . $this->table_name . " WHERE id_service = :id_service";
        try {
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id_service", $id_service, PDO::PARAM_INT);
            if ($stmt->execute()) {
                return $stmt->rowCount() > 0 ? ['status' => true] : ['status' => false, 'message' => "NOT_FOUND"];
            }
            $errorInfo = $stmt->errorInfo();
            error_log("ServiceModel::delete($id_service) - Execute failed: " . $errorInfo[2]);
            return ['status' => false, 'message' => "SQL_EXECUTE_ERROR: " . $errorInfo[2]];
        } catch (PDOException $e) {
            error_log("SQL Error in ServiceModel::delete($id_service): " . $e->getMessage());
            if (isset($e->errorInfo[1]) && $e->errorInfo[1] == 1451) { // Lỗi Foreign Key
                return ['status' => false, 'message' => "ERROR_FOREIGN_KEY: Không thể xóa dịch vụ này vì đang được sử dụng (trong combo hoặc lịch hẹn)."];
            }
            return ['status' => false, 'message' => "PDO_EXCEPTION: " . $e->getMessage()];
        }
    }
}
