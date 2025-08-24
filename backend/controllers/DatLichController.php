<?php
// File: backend/controllers/DatLichController.php (PHIÊN BẢN ĐÃ SỬA LỖI)

// Nạp các file Model và Controller cần thiết
require_once __DIR__ . '/../models/DatLichModel.php';
require_once __DIR__ . '/../models/ServiceModel.php';
require_once __DIR__ . '/../models/KhachHangModel.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../models/PaymentModel.php';
require_once __DIR__ . '/ChatController.php';

class DatLichController {
    private $db;
    private $datLichModel;
    private $serviceModel;
    private $khachHangModel;
    private $userModel;
    private $chatController;
    private $paymentModel;

    public function __construct($db) {
        if (!$db) {
            throw new Exception("Lỗi Controller: Kết nối CSDL không hợp lệ.");
        }
        $this->db = $db;
        $this->datLichModel = new DatLichModel($db);
        $this->serviceModel = new ServiceModel($db);
        $this->khachHangModel = new KhachHangModel($db);
        $this->userModel = new UserModel($db);
        $this->chatController = new ChatController($db);
        $this->paymentModel = new PaymentModel($db);
    }

    /**
     * [ADMIN] Lấy danh sách tất cả lịch hẹn, có hỗ trợ lọc.
     */
    public function getAllBookings($params) {
        try {
            $bookings = $this->datLichModel->getAllBookingsForAdmin($params);
            if ($bookings !== false) {
                return ['status' => true, 'data' => $bookings];
            }
            return ['status' => false, 'message' => 'Lỗi Model khi lấy danh sách lịch hẹn.'];
        } catch (Exception $e) {
            return ['status' => false, 'message' => 'Lỗi hệ thống: ' . $e->getMessage()];
        }
    }

    /**
     * [ADMIN] Lấy thông tin chi tiết của một lịch hẹn
     */
    public function getBookingById($id) {
        try {
            $booking = $this->datLichModel->getBookingByIdForAdmin($id);
            if ($booking === false) {
                return ['status' => false, 'message' => 'Lỗi truy vấn chi tiết lịch hẹn từ Model.'];
            }
            if (empty($booking)) {
                return ['status' => false, 'message' => 'Không tìm thấy lịch hẹn.', 'http_code' => 404];
            }
            return ['status' => true, 'data' => $booking];
        } catch (Exception $e) {
            return ['status' => false, 'message' => 'Lỗi hệ thống: ' . $e->getMessage()];
        }
    }

    /**
     * [ADMIN] Admin tạo một lịch hẹn mới
     */
    public function addBooking($data) {
        if (empty($data['ten_khach_hang']) || empty($data['so_dien_thoai']) || empty($data['id_service_dat']) || empty($data['ngay_hen']) || empty($data['gio_hen'])) {
            return ['status' => false, 'message' => 'Vui lòng điền đủ các trường bắt buộc.'];
        }
        try {
            $khachHangInfo = ['ten_khach_hang' => $data['ten_khach_hang'], 'so_dien_thoai' => $data['so_dien_thoai'], 'email' => $data['email_khach_hang'] ?? null];
            $khachHangResult = $this->khachHangModel->findOrCreate($khachHangInfo);
            if (!$khachHangResult['status']) return $khachHangResult;

            // Lấy thông tin dịch vụ để đảm bảo giá và tên chính xác
            $service = $this->serviceModel->getById((int)$data['id_service_dat']);
            if (!$service) return ['status' => false, 'message' => 'Dịch vụ được chọn không hợp lệ.'];

            $data['id_khachhang_vang_lai'] = $khachHangResult['id'];
            // Ghi đè lại tên và giá dịch vụ để đảm bảo đúng
            $data['ten_dich_vu_dat'] = $service['ten_service'];
            $data['gia_tien_dat'] = $service['gia_tien'];
            $data['thoi_gian_uoc_tinh'] = $service['thoi_gian_uoc_tinh'];

            $result = $this->datLichModel->createBooking($data);
            if ($result['status']) {
                 $result['message'] = 'Tạo lịch hẹn thành công!';
            }
            return $result;
        } catch (Exception $e) {
            return ['status' => false, 'message' => 'Lỗi hệ thống khi thêm: ' . $e->getMessage()];
        }
    }

    /**
     * [ADMIN] Cập nhật một lịch hẹn đã có
     */
    public function updateBooking($id, $data) {
        if (empty($data['ten_khach_hang']) || empty($data['so_dien_thoai']) || empty($data['id_service_dat'])) {
            return ['status' => false, 'message' => 'Vui lòng điền đủ các trường bắt buộc.'];
        }
        try {
            // === BƯỚC 1: LẤY LẠI THÔNG TIN DỊCH VỤ ĐỂ ĐẢM BẢO DỮ LIỆU CHÍNH XÁC ===
            $service = $this->serviceModel->getById((int)$data['id_service_dat']);
            if (!$service) {
                return ['status' => false, 'message' => 'Dịch vụ được chọn không hợp lệ.'];
            }

            // === BƯỚC 2: GHI ĐÈ LẠI TÊN, GIÁ, VÀ THỜI GIAN VÀO MẢNG $data ===
            // Thao tác này sẽ đảm bảo giá tiền không bao giờ bị set về 0
            $data['ten_dich_vu_dat'] = $service['ten_service'];
            $data['gia_tien_dat'] = $service['gia_tien'];
            $data['thoi_gian_uoc_tinh'] = $service['thoi_gian_uoc_tinh'];
            
            // Xử lý khách hàng (tùy chọn nhưng nên có để đồng bộ)
            $khachHangInfo = ['ten_khach_hang' => $data['ten_khach_hang'], 'so_dien_thoai' => $data['so_dien_thoai']];
            $khachHangResult = $this->khachHangModel->findOrCreate($khachHangInfo);
            if ($khachHangResult['status']) {
                $data['id_khachhang_vang_lai'] = $khachHangResult['id'];
            }

            // === BƯỚC 3: GỌI MODEL ĐỂ CẬP NHẬT VỚI DỮ LIỆU ĐÃ ĐƯỢC LÀM GIÀU ===
            $result = $this->datLichModel->updateBookingByAdmin($id, $data);
            if ($result['status']) {
                 $result['message'] = 'Cập nhật lịch hẹn thành công!';
            }
            return $result;

        } catch (Exception $e) {
            error_log("Lỗi khi cập nhật lịch hẹn #" . $id . ": " . $e->getMessage());
            return ['status' => false, 'message' => 'Lỗi hệ thống khi cập nhật: ' . $e->getMessage()];
        }
    }

    /**
     * [ADMIN] Xóa một lịch hẹn
     */
    public function deleteBooking($id) {
        if (empty($id) || !is_numeric($id)) {
            return ['status' => false, 'message' => 'ID không hợp lệ.'];
        }
        if ($this->datLichModel->deleteBookingById((int)$id)) {
            return ['status' => true, 'message' => 'Xóa lịch hẹn thành công.'];
        }
        return ['status' => false, 'message' => 'Xóa thất bại.'];
    }

    /**
     * [ADMIN] Gán nhân viên cho một lịch hẹn
     */
    public function assignStaffToBooking($data) {
        $bookingId = filter_var($data['bookingId'] ?? null, FILTER_VALIDATE_INT);
        $staffId = filter_var($data['staffId'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        if (!$bookingId || $staffId === null) {
            return ['status' => false, 'message' => 'Dữ liệu không hợp lệ.'];
        }
        return $this->datLichModel->assignEmployeeToBooking($bookingId, $staffId);
    }

    /**
     * [ADMIN] Hoàn thành lịch hẹn và tạo thanh toán
     */
      public function completeAndPayBooking($data) {
    $bookingId = $data['bookingId'] ?? null;
    if (!$bookingId) {
        return ['status' => false, 'message' => 'Thiếu ID lịch hẹn.'];
    }

    $this->conn->begin_transaction();

    try {
        // Bước 1: Lấy thông tin lịch hẹn, LẤY CẢ 2 CỘT ID KHÁCH HÀNG
        $stmt_get = $this->conn->prepare(
            "SELECT id_user_dat_lich, id_khachhang_vang_lai, gia_tien_dat, ngay_hen FROM datlich WHERE id_datlich = ?"
        );
        $stmt_get->bind_param("i", $bookingId);
        $stmt_get->execute();
        $result = $stmt_get->get_result();
        
        if ($result->num_rows === 0) {
            throw new Exception("Không tìm thấy lịch hẹn với ID: $bookingId");
        }
        
        $booking = $result->fetch_assoc();
        $amount = $booking['gia_tien_dat'];
        $appointmentDate = $booking['ngay_hen'];
        
        // Bước 2: Xác định ID khách hàng cuối cùng cần cập nhật
        $finalCustomerId = null;
        if (!empty($booking['id_khachhang_vang_lai'])) {
            $finalCustomerId = $booking['id_khachhang_vang_lai'];
        } elseif (!empty($booking['id_user_dat_lich'])) {
            // Nếu là user đã đăng ký, cần tìm id_khachhang tương ứng
            $stmt_find_kh = $this->conn->prepare("SELECT id_khachhang FROM khachhang WHERE id_user_lien_ket = ?");
            $stmt_find_kh->bind_param("i", $booking['id_user_dat_lich']);
            $stmt_find_kh->execute();
            $kh_result = $stmt_find_kh->get_result();
            if ($kh_row = $kh_result->fetch_assoc()) {
                $finalCustomerId = $kh_row['id_khachhang'];
            }
        }

        if (is_null($finalCustomerId)) {
             throw new Exception("Không thể xác định được khách hàng để cập nhật chi tiêu cho lịch hẹn ID: $bookingId");
        }

        // Bước 3: Cập nhật trạng thái của lịch hẹn
        $stmt_update_booking = $this->conn->prepare(
            "UPDATE datlich SET trang_thai_dat_lich = 'Đã hoàn thành' WHERE id_datlich = ?"
        );
        $stmt_update_booking->bind_param("i", $bookingId);
        if (!$stmt_update_booking->execute()) {
             throw new Exception("Lỗi khi cập nhật trạng thái lịch hẹn: " . $stmt_update_booking->error);
        }

        // Bước 4: Cập nhật TỔNG CHI TIÊU và LẦN ĐẾN CUỐI cho khách hàng
        // Tên cột giờ đã đúng với database sau khi bạn chạy lệnh ALTER TABLE
        $stmt_update_customer = $this->conn->prepare(
            "UPDATE khachhang SET tong_chi_tieu = tong_chi_tieu + ?, lan_den_cuoi = ? WHERE id_khachhang = ?"
        );
        $stmt_update_customer->bind_param("dsi", $amount, $appointmentDate, $finalCustomerId);
        if (!$stmt_update_customer->execute()) {
             throw new Exception("Lỗi khi cập nhật thông tin khách hàng: " . $stmt_update_customer->error);
        }
        
        // Nếu tất cả các bước thành công, commit transaction
        $this->conn->commit();
        return ['status' => true, 'message' => 'Hoàn thành lịch hẹn và cập nhật chi tiêu thành công!'];

    } catch (Exception $e) {
        // Nếu có bất kỳ lỗi nào, rollback tất cả các thay đổi
        $this->conn->rollback();
        // Ghi log lỗi để debug
        error_log("Lỗi trong completeAndPayBooking: " . $e->getMessage());
        return ['status' => false, 'message' => 'Lỗi hệ thống: ' . $e->getMessage()];
    }
}

    /**
     * [CUSTOMER & ADMIN] Lấy lịch sử đặt lịch của một khách hàng cụ thể.
     */
    public function getBookingHistoryByCustomer($customerId) {
        $id = filter_var($customerId, FILTER_VALIDATE_INT);
        if (!$id) {
            return ['status' => false, 'message' => 'ID khách hàng không hợp lệ.'];
        }
        try {
            $history = $this->datLichModel->getAllBookingsForAdmin(['khachhang_id' => $id]);
            if ($history !== false) {
                 return ['status' => true, 'data' => $history];
            }
            return ['status' => false, 'message' => 'Không thể lấy lịch sử đặt lịch.'];
        } catch (Exception $e) {
            return ['status' => false, 'message' => 'Lỗi hệ thống khi lấy lịch sử.'];
        }
    }

    /**
     * [CUSTOMER] Xử lý yêu cầu đặt lịch từ khách hàng đã đăng nhập.
     */
    public function createBookingFromCustomer($data) {
        if (session_status() == PHP_SESSION_NONE) session_start();
        if (!isset($_SESSION['user_id'])) {
            return ['status' => false, 'message' => 'Lỗi xác thực: Vui lòng đăng nhập.', 'http_code' => 403];
        }
        $userId = $_SESSION['user_id'];

        if (empty($data['service']) || empty($data['bookingDate']) || empty($data['bookingTime'])) {
            return ['status' => false, 'message' => 'Vui lòng điền đủ các trường bắt buộc.', 'http_code' => 400];
        }

        try {
            $customer = $this->userModel->findById($userId);
            if (!$customer) return ['status' => false, 'message' => 'Lỗi: Không tìm thấy tài khoản người dùng.'];

            $service = $this->serviceModel->getById((int)$data['service']);
            if (!$service) return ['status' => false, 'message' => 'Lỗi: Dịch vụ được chọn không tồn tại.'];

            $khachHangData = [
                'ten_khach_hang' => $customer['ho_ten'], 'so_dien_thoai' => $customer['so_dien_thoai'],
                'email' => $customer['email'], 'id_user_lien_ket' => $customer['id_user']
            ];
            $khachHangResult = $this->khachHangModel->findOrCreate($khachHangData);
            if (!$khachHangResult['status']) return $khachHangResult;

            $bookingData = [
                'id_user_dat_lich' => $customer['id_user'], 'id_khachhang_vang_lai' => $khachHangResult['id'],
                'ten_khach_hang' => $customer['ho_ten'], 'so_dien_thoai' => $customer['so_dien_thoai'],
                'email_khach_hang' => $customer['email'], 'id_service_dat' => $service['id_service'],
                'ten_dich_vu_dat' => $service['ten_service'], 'gia_tien_dat' => $service['gia_tien'],
                'thoi_gian_dat_uoc_tinh' => $service['thoi_gian_uoc_tinh'] ?? null,
                'ngay_hen' => $data['bookingDate'], 'gio_hen' => $data['bookingTime'],
                'ghi_chu' => !empty($data['notes']) ? $data['notes'] : null, 'trang_thai_dat_lich' => 'Chờ xác nhận'
            ];

            $result = $this->datLichModel->createBooking($bookingData);

            if ($result['status']) {
                $tenDichVu = $bookingData['ten_dich_vu_dat'];
                $ngayHen = date("d/m/Y", strtotime($bookingData['ngay_hen']));
                $gioHen = date("H:i", strtotime($bookingData['gio_hen']));
                $message = "Tôi vừa đặt lịch cho dịch vụ '{$tenDichVu}' vào lúc {$gioHen} ngày {$ngayHen}. Vui lòng xác nhận giúp tôi.";
                $this->chatController->sendSystemMessage($customer['id_user'], $message);
            }

            return $result;
        } catch (Exception $e) {
            error_log("Lỗi trong createBookingFromCustomer: " . $e->getMessage());
            return ['status' => false, 'message' => 'Có lỗi hệ thống xảy ra.'];
        }
    }
}
?>