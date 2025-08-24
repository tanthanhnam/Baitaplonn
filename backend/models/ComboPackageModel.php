<?php
// File: backend/models/ComboPackageModel.php

class ComboPackageModel {
    private $conn;
    private $table_combo_packages = "combo_packages";
    private $table_combo_services = "combo_services"; // Bảng liên kết combo với dịch vụ
    private $table_services = "services"; // Bảng dịch vụ chi tiết

    public function __construct($db) {
        if (!$db) {
            error_log("ComboPackageModel Error: Database connection is null.");
            throw new InvalidArgumentException("Database connection is required for ComboPackageModel.");
        }
        $this->conn = $db;
    }

    // Sanitize input (đặt ở đây nếu bạn muốn, hoặc chuyển sang Controller)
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

    // Hàm upload ảnh riêng cho Combo
    public function uploadImageCombo($fileData) { // Đổi sang public để Controller có thể gọi
        if (!is_array($fileData) || !isset($fileData['name']) || !isset($fileData['tmp_name']) || !isset($fileData['error']) || !isset($fileData['size'])) {
            return null; // Không có file hoặc lỗi định dạng dữ liệu file
        }
        if ($fileData['error'] == UPLOAD_ERR_NO_FILE) {
            return null; // Không có file được upload, không phải lỗi
        }
        if ($fileData['error'] != UPLOAD_ERR_OK) {
            error_log("Upload Error Combo: PHP Upload Error Code: " . $fileData['error']);
            return "ERROR_PHP_UPLOAD"; // Lỗi từ phía PHP upload
        }

        $target_dir_relative = "uploads/combo_packages/";
        // Sử dụng dirname(__DIR__, 2) để đi từ backend/models lên thư mục gốc của dự án
        $target_dir_absolute = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . $target_dir_relative;

        if (!is_dir($target_dir_absolute)) {
            if (!mkdir($target_dir_absolute, 0775, true)) {
                error_log("Upload Error Combo: Cannot create directory " . $target_dir_absolute);
                return "ERROR_CREATE_DIR";
            }
        }

        $imageFileType = strtolower(pathinfo($fileData["name"], PATHINFO_EXTENSION));
        $new_file_name = "combo_" . uniqid() . "_" . time() . "." . $imageFileType;
        $target_file_absolute = $target_dir_absolute . $new_file_name;
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

        if (!in_array($imageFileType, $allowed_types)) {
            return "ERROR_INVALID_FILE_TYPE";
        }
        if ($fileData["size"] > 2097152) { // 2MB
            return "ERROR_FILE_TOO_LARGE";
        }

        if (move_uploaded_file($fileData["tmp_name"], $target_file_absolute)) {
            return $target_dir_relative . $new_file_name; // Trả về đường dẫn tương đối từ gốc web
        } else {
            error_log("Upload Error Combo: Could not move file from " . $fileData["tmp_name"] . " to " . $target_file_absolute);
            return "ERROR_MOVE_FILE";
        }
    }

    // Lấy tất cả các gói combo, kèm theo danh sách tên các dịch vụ con
    public function getAllCombosWithServiceNames() {
        $query = "SELECT
                    cp.id_combo,
                    cp.ten_combo,
                    cp.mo_ta_combo,
                    cp.phan_tram_giam_gia,
                    cp.gia_combo_co_dinh,
                    cp.hinh_anh_combo_url,
                    cp.trang_thai,
                    cp.ngay_bat_dau,
                    cp.ngay_ket_thuc,
                    GROUP_CONCAT(s.ten_service SEPARATOR ', ') as ten_cac_dich_vu_con
                  FROM " . $this->table_combo_packages . " cp
                  LEFT JOIN " . $this->table_combo_services . " cs ON cp.id_combo = cs.id_combo
                  LEFT JOIN " . $this->table_services . " s ON cs.id_service = s.id_service
                  GROUP BY cp.id_combo
                  ORDER BY cp.id_combo DESC"; // Sắp xếp giảm dần theo ID để combo mới nhất lên đầu
        try {
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("ComboPackageModel::getAllCombosWithServiceNames() PDOException: " . $e->getMessage());
            return false;
        }
    }

    // Lấy một combo theo ID, kèm theo danh sách ID và tên các dịch vụ con
    public function getComboByIdWithServices($id_combo) {
        $combo = null;
        $query_combo = "SELECT
                            cp.id_combo,
                            cp.ten_combo,
                            cp.mo_ta_combo,
                            cp.phan_tram_giam_gia,
                            cp.gia_combo_co_dinh,
                            cp.hinh_anh_combo_url,
                            cp.trang_thai,
                            cp.ngay_bat_dau,
                            cp.ngay_ket_thuc
                        FROM " . $this->table_combo_packages . " cp
                        WHERE id_combo = :id_combo LIMIT 1";
        try {
            $stmt_combo = $this->conn->prepare($query_combo);
            $stmt_combo->bindParam(':id_combo', $id_combo, PDO::PARAM_INT);
            $stmt_combo->execute();
            $combo = $stmt_combo->fetch(PDO::FETCH_ASSOC);

            if ($combo) {
                $query_services = "SELECT s.id_service, s.ten_service
                                   FROM " . $this->table_combo_services . " cs
                                   JOIN " . $this->table_services . " s ON cs.id_service = s.id_service
                                   WHERE cs.id_combo = :id_combo";
                $stmt_services = $this->conn->prepare($query_services);
                $stmt_services->bindParam(':id_combo', $id_combo, PDO::PARAM_INT);
                $stmt_services->execute();
                // Frontend mong đợi một mảng các đối tượng {id_service: X} để chọn trong dropdown
                // Chuyển đổi định dạng cho phù hợp:
                $selected_services_raw = $stmt_services->fetchAll(PDO::FETCH_ASSOC);
                $selected_service_ids_for_frontend = [];
                foreach ($selected_services_raw as $svc) {
                    $selected_service_ids_for_frontend[] = ['id_service' => (int)$svc['id_service']];
                }
                $combo['selected_services'] = $selected_service_ids_for_frontend;
            }
            return $combo;
        } catch (PDOException $e) {
            error_log("ComboPackageModel::getComboByIdWithServices($id_combo) PDOException: " . $e->getMessage());
            return false;
        }
    }

    public function create($data, $fileInfo, $serviceIds) {
        $hinh_anh_url_db = null;
        if ($fileInfo && isset($fileInfo['error'])) {
            $uploadResult = $this->uploadImageCombo($fileInfo);
            if (is_string($uploadResult) && strpos($uploadResult, "ERROR_") === 0) {
                return ['status' => false, 'message' => "Lỗi upload ảnh: " . $uploadResult];
            }
            $hinh_anh_url_db = $uploadResult;
        }

        if (empty($serviceIds) || !is_array($serviceIds)) {
            return ['status' => false, 'message' => "Một combo phải có ít nhất một dịch vụ chi tiết."];
        }

        $this->conn->beginTransaction();
        try {
            $query_combo = "INSERT INTO " . $this->table_combo_packages . "
                            (ten_combo, mo_ta_combo, phan_tram_giam_gia, gia_combo_co_dinh, hinh_anh_combo_url, trang_thai, ngay_bat_dau, ngay_ket_thuc)
                            VALUES (:ten_combo, :mo_ta_combo, :phan_tram_giam_gia, :gia_combo_co_dinh, :hinh_anh_combo_url, :trang_thai, :ngay_bat_dau, :ngay_ket_thuc)";
            $stmt_combo = $this->conn->prepare($query_combo);

            $ten_c = $this->sanitizeInput($data['ten_combo']);
            $mo_ta_c = isset($data['mo_ta_combo']) ? $this->sanitizeInput($data['mo_ta_combo']) : null;
            $phan_tram_giam_gia_c = isset($data['phan_tram_giam_gia']) && $data['phan_tram_giam_gia'] !== '' ? (int)$data['phan_tram_giam_gia'] : null;
            $gia_combo_co_dinh_c = isset($data['gia_combo_co_dinh']) && $data['gia_combo_co_dinh'] !== '' ? (float)$data['gia_combo_co_dinh'] : null;
            $trang_thai_c = $this->sanitizeInput($data['trang_thai']);
            $ngay_bat_dau_c = $this->sanitizeInput($data['ngay_bat_dau']);
            $ngay_ket_thuc_c = isset($data['ngay_ket_thuc']) && $data['ngay_ket_thuc'] !== '' ? $this->sanitizeInput($data['ngay_ket_thuc']) : null;


            $stmt_combo->bindParam(":ten_combo", $ten_c);
            $stmt_combo->bindParam(":mo_ta_combo", $mo_ta_c, $mo_ta_c ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $stmt_combo->bindParam(":phan_tram_giam_gia", $phan_tram_giam_gia_c, $phan_tram_giam_gia_c !== null ? PDO::PARAM_INT : PDO::PARAM_NULL);
            $stmt_combo->bindParam(":gia_combo_co_dinh", $gia_combo_co_dinh_c, $gia_combo_co_dinh_c !== null ? PDO::PARAM_STR : PDO::PARAM_NULL); // PDO::PARAM_STR cho DECIMAL
            $stmt_combo->bindParam(":hinh_anh_combo_url", $hinh_anh_url_db, $hinh_anh_url_db ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $stmt_combo->bindParam(":trang_thai", $trang_thai_c);
            $stmt_combo->bindParam(":ngay_bat_dau", $ngay_bat_dau_c);
            $stmt_combo->bindParam(":ngay_ket_thuc", $ngay_ket_thuc_c, $ngay_ket_thuc_c ? PDO::PARAM_STR : PDO::PARAM_NULL);


            if (!$stmt_combo->execute()) {
                $this->conn->rollBack();
                $errorInfo = $stmt_combo->errorInfo();
                error_log("SQL Error (create combo): " . $errorInfo[2]);
                return ['status' => false, 'message' => "Lỗi SQL khi tạo combo: " . $errorInfo[2]];
            }
            $id_combo_new = $this->conn->lastInsertId();

            // Thêm các dịch vụ vào bảng combo_services
            $query_combo_service = "INSERT INTO " . $this->table_combo_services . " (id_combo, id_service) VALUES (:id_combo, :id_service)";
            $stmt_combo_service = $this->conn->prepare($query_combo_service);
            foreach ($serviceIds as $id_service) {
                // Đảm bảo $id_service là int
                $id_service_int = (int)$id_service;
                $stmt_combo_service->bindParam(":id_combo", $id_combo_new, PDO::PARAM_INT);
                $stmt_combo_service->bindParam(":id_service", $id_service_int, PDO::PARAM_INT);
                if (!$stmt_combo_service->execute()) {
                    $this->conn->rollBack();
                    $errorInfo = $stmt_combo_service->errorInfo();
                    error_log("SQL Error (add service to combo): " . $errorInfo[2]);
                    return ['status' => false, 'message' => "Lỗi SQL khi thêm dịch vụ vào combo: " . $errorInfo[2]];
                }
            }

            $this->conn->commit();
            return ['status' => true, 'id' => $id_combo_new];

        } catch (PDOException $e) {
            $this->conn->rollBack();
            error_log("ComboPackageModel::create() - PDOException: " . $e->getMessage());
            if (isset($e->errorInfo[1]) && $e->errorInfo[1] == 1062) {
                return ['status' => false, 'message' => "Tên combo đã tồn tại."];
            }
            return ['status' => false, 'message' => "Lỗi PDO khi tạo combo: " . $e->getMessage()];
        }
    }

    public function update($id_combo, $data, $fileInfo, $serviceIds) {
        $currentCombo = $this->getComboByIdWithServices($id_combo);
        if (!$currentCombo) {
            return ['status' => false, 'message' => "NOT_FOUND"];
        }

        $hinh_anh_url_db = $currentCombo['hinh_anh_combo_url'];
        if ($fileInfo && isset($fileInfo['error'])) {
            $uploadResult = $this->uploadImageCombo($fileInfo);
            if (is_string($uploadResult) && strpos($uploadResult, "ERROR_") === 0) {
                return ['status' => false, 'message' => "Lỗi upload ảnh: " . $uploadResult];
            }
            if ($uploadResult !== null) { // Nếu có ảnh mới được upload thành công
                if ($currentCombo['hinh_anh_combo_url'] && file_exists(dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . $currentCombo['hinh_anh_combo_url'])) {
                    // Chỉ xóa ảnh cũ nếu nó khác ảnh mới (tránh xóa ảnh vừa upload)
                    if ($currentCombo['hinh_anh_combo_url'] !== $uploadResult) {
                         unlink(dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . $currentCombo['hinh_anh_combo_url']);
                    }
                }
                $hinh_anh_url_db = $uploadResult;
            }
            // else: Nếu uploadResult là null (không có file mới hoặc UPLOAD_ERR_NO_FILE), giữ ảnh cũ
        }


        if (empty($serviceIds) || !is_array($serviceIds)) {
            return ['status' => false, 'message' => "Một combo phải có ít nhất một dịch vụ chi tiết khi cập nhật."];
        }

        $this->conn->beginTransaction();
        try {
            $query_combo = "UPDATE " . $this->table_combo_packages . "
                            SET ten_combo=:ten_combo, mo_ta_combo=:mo_ta_combo,
                                phan_tram_giam_gia=:phan_tram_giam_gia, gia_combo_co_dinh=:gia_combo_co_dinh,
                                hinh_anh_combo_url=:hinh_anh_combo_url, trang_thai=:trang_thai,
                                ngay_bat_dau=:ngay_bat_dau, ngay_ket_thuc=:ngay_ket_thuc
                            WHERE id_combo = :id_combo";
            $stmt_combo = $this->conn->prepare($query_combo);

            $ten_c = $this->sanitizeInput($data['ten_combo']);
            $mo_ta_c = isset($data['mo_ta_combo']) ? $this->sanitizeInput($data['mo_ta_combo']) : null;
            $phan_tram_giam_gia_c = isset($data['phan_tram_giam_gia']) && $data['phan_tram_giam_gia'] !== '' ? (int)$data['phan_tram_giam_gia'] : null;
            $gia_combo_co_dinh_c = isset($data['gia_combo_co_dinh']) && $data['gia_combo_co_dinh'] !== '' ? (float)$data['gia_combo_co_dinh'] : null;
            $trang_thai_c = $this->sanitizeInput($data['trang_thai']);
            $ngay_bat_dau_c = $this->sanitizeInput($data['ngay_bat_dau']);
            $ngay_ket_thuc_c = isset($data['ngay_ket_thuc']) && $data['ngay_ket_thuc'] !== '' ? $this->sanitizeInput($data['ngay_ket_thuc']) : null;


            $stmt_combo->bindParam(":id_combo", $id_combo, PDO::PARAM_INT);
            $stmt_combo->bindParam(":ten_combo", $ten_c);
            $stmt_combo->bindParam(":mo_ta_combo", $mo_ta_c, $mo_ta_c ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $stmt_combo->bindParam(":phan_tram_giam_gia", $phan_tram_giam_gia_c, $phan_tram_giam_gia_c !== null ? PDO::PARAM_INT : PDO::PARAM_NULL);
            $stmt_combo->bindParam(":gia_combo_co_dinh", $gia_combo_co_dinh_c, $gia_combo_co_dinh_c !== null ? PDO::PARAM_STR : PDO::PARAM_NULL); // PDO::PARAM_STR cho DECIMAL
            $stmt_combo->bindParam(":hinh_anh_combo_url", $hinh_anh_url_db, $hinh_anh_url_db ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $stmt_combo->bindParam(":trang_thai", $trang_thai_c);
            $stmt_combo->bindParam(":ngay_bat_dau", $ngay_bat_dau_c);
            $stmt_combo->bindParam(":ngay_ket_thuc", $ngay_ket_thuc_c, $ngay_ket_thuc_c ? PDO::PARAM_STR : PDO::PARAM_NULL);


            if (!$stmt_combo->execute()) {
                $this->conn->rollBack();
                $errorInfo = $stmt_combo->errorInfo();
                error_log("SQL Error (update combo): " . $errorInfo[2]);
                return ['status' => false, 'message' => "Lỗi SQL khi cập nhật thông tin combo: " . $errorInfo[2]];
            }

            // Xóa các dịch vụ cũ trong combo_services
            $query_delete_old_services = "DELETE FROM " . $this->table_combo_services . " WHERE id_combo = :id_combo";
            $stmt_delete_old = $this->conn->prepare($query_delete_old_services);
            $stmt_delete_old->bindParam(':id_combo', $id_combo, PDO::PARAM_INT);
            $stmt_delete_old->execute(); // Không cần kiểm tra lỗi ở đây nếu bước sau sẽ thêm lại

            // Thêm lại các dịch vụ mới (hoặc đã cập nhật) vào combo_services
            $query_add_new_services = "INSERT INTO " . $this->table_combo_services . " (id_combo, id_service) VALUES (:id_combo, :id_service)";
            $stmt_add_new = $this->conn->prepare($query_add_new_services);
            foreach ($serviceIds as $id_service) {
                $id_service_int = (int)$id_service;
                $stmt_add_new->bindParam(":id_combo", $id_combo, PDO::PARAM_INT);
                $stmt_add_new->bindParam(":id_service", $id_service_int, PDO::PARAM_INT);
                if (!$stmt_add_new->execute()) {
                    $this->conn->rollBack();
                    $errorInfo = $stmt_add_new->errorInfo();
                    error_log("SQL Error (update service in combo): " . $errorInfo[2]);
                    return ['status' => false, 'message' => "Lỗi SQL khi cập nhật dịch vụ trong combo: " . $errorInfo[2]];
                }
            }

            $this->conn->commit();
            return ['status' => true];

        } catch (PDOException $e) {
            $this->conn->rollBack();
            error_log("ComboPackageModel::update($id_combo) - PDOException: " . $e->getMessage());
            if (isset($e->errorInfo[1]) && $e->errorInfo[1] == 1062) {
                return ['status' => false, 'message' => "Tên combo đã tồn tại."];
            }
            return ['status' => false, 'message' => "Lỗi PDO khi cập nhật combo: " . $e->getMessage()];
        }
    }

    public function delete($id_combo) {
        $currentCombo = $this->getComboByIdWithServices($id_combo);
        if (!$currentCombo) {
            return ['status' => false, 'message' => "NOT_FOUND"];
        }

        $this->conn->beginTransaction();
        try {
            // Xóa các liên kết dịch vụ con trước (nếu không có ON DELETE CASCADE)
            // Nếu bảng combo_services có FK với ON DELETE CASCADE, dòng này không cần thiết.
            // Dòng này an toàn nếu bạn không chắc chắn về FK.
            $query_delete_services = "DELETE FROM " . $this->table_combo_services . " WHERE id_combo = :id_combo";
            $stmt_delete_services = $this->conn->prepare($query_delete_services);
            $stmt_delete_services->bindParam(':id_combo', $id_combo, PDO::PARAM_INT);
            $stmt_delete_services->execute();


            $query_delete = "DELETE FROM " . $this->table_combo_packages . " WHERE id_combo = :id_combo";
            $stmt_delete = $this->conn->prepare($query_delete);
            $stmt_delete->bindParam(':id_combo', $id_combo, PDO::PARAM_INT);

            if ($stmt_delete->execute()) {
                if ($stmt_delete->rowCount() > 0) {
                    if ($currentCombo['hinh_anh_combo_url'] && file_exists(dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . $currentCombo['hinh_anh_combo_url'])) {
                        unlink(dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . $currentCombo['hinh_anh_combo_url']);
                    }
                    $this->conn->commit();
                    return ['status' => true];
                }
                $this->conn->rollBack();
                return ['status' => false, 'message' => "NOT_FOUND_ON_DELETE"];
            }
            $this->conn->rollBack();
            $errorInfo = $stmt_delete->errorInfo();
            error_log("SQL Error (delete combo): " . $errorInfo[2]);
            return ['status' => false, 'message' => "Lỗi SQL khi xóa combo: " . $errorInfo[2]];
        } catch (PDOException $e) {
            $this->conn->rollBack();
            error_log("ComboPackageModel::delete($id_combo) - PDOException: " . $e->getMessage());
            if (isset($e->errorInfo[1]) && $e->errorInfo[1] == 1451) {
                return ['status' => false, 'message' => "ERROR_FOREIGN_KEY: Không thể xóa combo này vì đang được tham chiếu (ví dụ: trong lịch hẹn)."];
            }
            return ['status' => false, 'message' => "Lỗi PDO khi xóa combo: " . $e->getMessage()];
        }
    }
}