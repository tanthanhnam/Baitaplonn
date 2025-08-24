<?php
// File: backend/controllers/SettingController.php
require_once __DIR__ . '/../models/SettingModel.php';

class SettingController {
    private $model;
    const UPLOAD_PATH = __DIR__ . '/../../uploads/settings/'; // Đường dẫn vật lý

    public function __construct($db) {
        $this->model = new SettingModel($db);
        if (!is_dir(self::UPLOAD_PATH)) { mkdir(self::UPLOAD_PATH, 0775, true); }
    }

    public function getAllSettings() {
        $settings = $this->model->getAllSettingsAsArray();
        return ['status' => true, 'data' => $settings];
    }

    public function updateAllSettings($postData, $files) {
        try {
            // Xử lý upload logo
            if (isset($files['logo_file']) && $files['logo_file']['error'] === UPLOAD_ERR_OK) {
                $fileName = 'logo_' . time() . '_' . basename($files['logo_file']['name']);
                if (move_uploaded_file($files['logo_file']['tmp_name'], self::UPLOAD_PATH . $fileName)) {
                    // Thêm đường dẫn tương đối vào mảng dữ liệu để cập nhật
                    $postData['logo_url'] = 'uploads/settings/' . $fileName;
                }
            }
            // Lặp và cập nhật từng setting
            foreach ($postData as $key => $value) {
                $this->model->updateSetting($key, $value);
            }
            return ['status' => true, 'message' => 'Cài đặt đã được cập nhật thành công.'];
        } catch (Exception $e) {
            return ['status' => false, 'message' => 'Lỗi khi cập nhật: ' . $e->getMessage()];
        }
    }
}
?>