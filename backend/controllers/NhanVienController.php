<?php
// File: backend/controllers/NhanVienController.php

require_once __DIR__ . '/../models/NhanVienModel.php';

class NhanVienController {
    private $model;
    // Đường dẫn tương đối từ gốc project để lưu vào DB
    const RELATIVE_UPLOAD_PATH = 'uploads/avatars/'; 
    // Đường dẫn vật lý trên server để lưu file
    const ABSOLUTE_UPLOAD_PATH = __DIR__ . '/../../uploads/avatars/'; // Đi lùi 2 cấp từ /backend/controllers/

    public function __construct($conn) {
        $this->model = new NhanVienModel($conn);
        // Đảm bảo thư mục upload tồn tại
        if (!is_dir(self::ABSOLUTE_UPLOAD_PATH)) {
            // tham số thứ 3 `true` cho phép tạo thư mục lồng nhau
            mkdir(self::ABSOLUTE_UPLOAD_PATH, 0775, true);
        }
    }

    /**
     * Xử lý upload file ảnh.
     * @return string|false|null Tên file mới | false nếu lỗi upload | null nếu không có file
     */
    private function handleFileUpload($fileInput) {
        // Kiểm tra xem có file được gửi lên và không có lỗi
        if (isset($fileInput) && $fileInput['error'] === UPLOAD_ERR_OK) {
            $fileNameCmps = explode(".", $fileInput['name']);
            $fileExtension = strtolower(end($fileNameCmps));
            // Tạo tên file duy nhất để tránh trùng lặp
            $newFileName = md5(time() . $fileInput['name']) . '.' . $fileExtension;
            $dest_path = self::ABSOLUTE_UPLOAD_PATH . $newFileName;

            if (move_uploaded_file($fileInput['tmp_name'], $dest_path)) {
                // Trả về đường dẫn tương đối để lưu vào DB
                return self::RELATIVE_UPLOAD_PATH . $newFileName;
            }
            // Lỗi khi di chuyển file
            return false;
        }
        // Không có file nào được upload
        return null;
    }

    /**
     * === TÊN HÀM ĐÃ ĐƯỢC SỬA LẠI ===
     * Lấy tất cả nhân viên.
     */
    public function getAllStaff() {
        try {
            $stmt = $this->model->getAll();
            $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);
            return ['status' => true, 'data' => $employees, 'message' => 'Lấy danh sách nhân viên thành công.'];
        } catch (Exception $e) {
            error_log("getAllStaff Error: " . $e->getMessage());
            return ['status' => false, 'message' => 'Lỗi khi truy vấn danh sách nhân viên.'];
        }
    }

    /**
     * === TÊN HÀM ĐÃ ĐƯỢC SỬA LẠI ===
     * Lấy nhân viên theo ID.
     */
    public function getStaffById($id) {
        if (empty($id) || !is_numeric($id)) {
            return ['status' => false, 'message' => 'ID nhân viên không hợp lệ.', 'http_code' => 400];
        }
        $employee = $this->model->getNhanVienById((int)$id);
        if ($employee) {
            return ['status' => true, 'data' => $employee];
        }
        return ['status' => false, 'message' => 'Không tìm thấy nhân viên.', 'http_code' => 404];
    }

    /**
     * === TÊN HÀM ĐÃ ĐƯỢC SỬA LẠI ===
     * Thêm mới nhân viên.
     */
    public function addStaff($postData, $files) {
        // Validation cơ bản
        if (empty($postData['ten_nv']) || empty($postData['sdt_nv'])) {
            return ['status' => false, 'message' => 'Tên và SĐT nhân viên là bắt buộc.', 'http_code' => 400];
        }

        $avatarPath = $this->handleFileUpload($files['anh_dai_dien_file'] ?? null);
        if ($avatarPath === false) {
            return ['status' => false, 'message' => 'Lỗi khi upload ảnh đại diện.', 'http_code' => 500];
        }
        // Chỉ thêm vào data nếu có ảnh mới
        if ($avatarPath !== null) {
            $postData['anh_dai_dien'] = $avatarPath;
        }

        // Gọi model để tạo
        $result = $this->model->createNhanVien($postData);
        return $result; // Model đã trả về mảng ['status' => bool, 'message' => string]
    }

    /**
     * === TÊN HÀM ĐÃ ĐƯỢC SỬA LẠI ===
     * Cập nhật nhân viên.
     */
    public function updateStaff($id, $postData, $files) {
        $existingEmployee = $this->model->getNhanVienById($id);
        if (!$existingEmployee) {
            return ['status' => false, 'message' => 'Không tìm thấy nhân viên để cập nhật.', 'http_code' => 404];
        }
        
        $avatarPath = $this->handleFileUpload($files['anh_dai_dien_file'] ?? null);
        if ($avatarPath === false) {
            return ['status' => false, 'message' => 'Lỗi khi upload ảnh đại diện mới.', 'http_code' => 500];
        }
        
        // Nếu có ảnh mới được upload, cập nhật đường dẫn và xóa ảnh cũ
        if ($avatarPath !== null) {
            $postData['anh_dai_dien'] = $avatarPath;
            // Xóa ảnh cũ nếu nó tồn tại
            if (!empty($existingEmployee['anh_dai_dien']) && file_exists(__DIR__ . '/../../' . $existingEmployee['anh_dai_dien'])) {
                 unlink(__DIR__ . '/../../' . $existingEmployee['anh_dai_dien']);
            }
        }

        // Gọi model để cập nhật
        $result = $this->model->updateNhanVien($id, $postData);
        return $result;
    }

    /**
     * === TÊN HÀM ĐÃ ĐƯỢC SỬA LẠI ===
     * Xóa nhân viên.
     */
    public function deleteStaff($id) {
        $employee = $this->model->getNhanVienById($id);
        if (!$employee) {
            return ['status' => false, 'message' => 'Không tìm thấy nhân viên để xóa.', 'http_code' => 404];
        }

        $result = $this->model->deleteNhanVien($id);
        
        // Nếu xóa trong DB thành công, thì tiến hành xóa file ảnh
        if ($result['status'] && !empty($employee['anh_dai_dien'])) {
            $filePath = __DIR__ . '/../../' . $employee['anh_dai_dien']; // Đường dẫn vật lý tuyệt đối
            if (file_exists($filePath)) {
                unlink($filePath);
            }
        }
        
        return $result;
    }
}
?>