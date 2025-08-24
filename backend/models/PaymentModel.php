<?php
// File: backend/models/PaymentModel.php

class PaymentModel {
    private $conn;
    private $table_name = "payments";

    public function __construct($db) {
        if (!$db || !($db instanceof PDO)) {
            throw new Exception("Lỗi PaymentModel: Kết nối CSDL không hợp lệ.", 503);
        }
        $this->conn = $db;
    }

    public function createPayment($data) {
        $sql = "INSERT INTO " . $this->table_name . " 
                    (id_datlich, so_tien, phuong_thuc, ghi_chu, id_user_tao, ngay_thanh_toan)
                VALUES 
                    (:id_datlich, :so_tien, :phuong_thuc, :ghi_chu, :id_user_tao, NOW())";

        try {
            $stmt = $this->conn->prepare($sql);

            $id_user_tao = isset($data['id_user_tao']) ? (int)$data['id_user_tao'] : null;

            $stmt->bindParam(":id_datlich", $data['id_datlich'], PDO::PARAM_INT);
            $stmt->bindParam(":so_tien", $data['so_tien']);
            $stmt->bindParam(":phuong_thuc", $data['phuong_thuc']);
            $stmt->bindParam(":ghi_chu", $data['ghi_chu']);
            $stmt->bindParam(":id_user_tao", $id_user_tao, $id_user_tao === null ? PDO::PARAM_NULL : PDO::PARAM_INT);

            if ($stmt->execute()) {
                return ['status' => true, 'id' => $this->conn->lastInsertId()];
            }
            
            error_log("PaymentModel::createPayment FAILED: " . print_r($stmt->errorInfo(), true));
            return ['status' => false, 'message' => "Lỗi SQL: Không thể tạo bản ghi thanh toán."];

        } catch (PDOException $e) {
            // Kiểm tra lỗi duplicate
            if ($e->getCode() == 23000) {
                 return ['status' => false, 'message' => "Lịch hẹn này đã được thanh toán trước đó."];
            }
            error_log("PaymentModel::createPayment PDOException: " . $e->getMessage());
            return ['status' => false, 'message' => "Lỗi PDO Exception: " . $e->getMessage()];
        }
    }
}
?>