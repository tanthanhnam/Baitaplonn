<?php
require_once(__DIR__ . '/../models/Payment.php');

class PaymentController {
    private $paymentModel;

    public function __construct($db) {
        $this->paymentModel = new Payment($db);
    }

    public function getAllPayments() {
        return $this->paymentModel->getAllPayments()->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPaymentById($id) {
        return $this->paymentModel->getPaymentById($id);
    }

    public function createPayment($data) {
        return $this->paymentModel->createPayment($data['booking_id'], $data['amount'], $data['payment_date']);
    }

    public function deletePayment($id) {
        return $this->paymentModel->deletePayment($id);
    }
}
?>
