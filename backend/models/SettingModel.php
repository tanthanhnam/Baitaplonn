<?php
// File: backend/models/SettingModel.php

class SettingModel {
    private $conn;
    private $table_name = "settings"; // Tên bảng cài đặt trong DB

    public function __construct($db) {
        if ($db instanceof PDO) {
            $this->conn = $db;
        } else {
            throw new Exception("Invalid database connection provided to SettingModel.");
        }
    }

    /**
     * Lấy tất cả cài đặt từ database và trả về dưới dạng một mảng kết hợp.
     * Ví dụ: ['spa_name' => 'Tên Spa', 'hotline' => '0123...']
     * @return array Mảng chứa các cài đặt.
     */
    public function getAllSettingsAsArray() {
        $query = "SELECT setting_key, setting_value FROM " . $this->table_name;
        
        try {
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            $settings = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                // Gán mỗi cặp key-value vào mảng settings
                $settings[$row['setting_key']] = $row['setting_value'];
            }
            return $settings;
        } catch (PDOException $e) {
            // Ghi lại lỗi để debug mà không làm dừng chương trình
            error_log("SettingModel Error in getAllSettingsAsArray: " . $e->getMessage());
            return []; // Trả về mảng rỗng nếu có lỗi
        }
    }

    /**
     * Cập nhật một cài đặt. Nếu key chưa tồn tại, nó sẽ tạo mới (INSERT).
     * Hàm này được gọi là "Upsert" (Update or Insert).
     * @param string $key Tên của cài đặt (ví dụ: 'spa_name')
     * @param string $value Giá trị mới của cài đặt
     * @return bool Trả về true nếu thành công, false nếu thất bại.
     */
    public function updateSetting($key, $value) {
        // Sử dụng câu lệnh INSERT ... ON DUPLICATE KEY UPDATE của MySQL
        // Đây là cách hiệu quả nhất để thực hiện "upsert"
        // Nó yêu cầu `setting_key` phải là PRIMARY KEY hoặc UNIQUE KEY.
        $query = "INSERT INTO " . $this->table_name . " (setting_key, setting_value) 
                  VALUES (:key, :value)
                  ON DUPLICATE KEY UPDATE setting_value = :value_update";
        
        try {
            $stmt = $this->conn->prepare($query);

            // Làm sạch dữ liệu đầu vào để chống XSS
            $key_clean = htmlspecialchars(strip_tags($key));
            $value_clean = htmlspecialchars(strip_tags($value));

            // Bind các tham số vào câu lệnh
            $stmt->bindParam(':key', $key_clean);
            $stmt->bindParam(':value', $value_clean);
            $stmt->bindParam(':value_update', $value_clean);

            // Thực thi câu lệnh
            if ($stmt->execute()) {
                return true;
            }
        } catch (PDOException $e) {
            error_log("SettingModel Error in updateSetting for key '{$key}': " . $e->getMessage());
        }
        
        return false;
    }
}
?>