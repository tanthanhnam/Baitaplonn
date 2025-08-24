<?php
// File: backend/api/index.php (PHIÊN BẢN HOÀN CHỈNH CHO DASHBOARD)

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

// Bật ghi log lỗi thay vì hiển thị trực tiếp
ini_set('display_errors', 0);
error_reporting(E_ALL);
ini_set('log_errors', 1);
// Bạn cần kiểm tra file error log của server Apache/PHP để xem lỗi chi tiết

// --- Cấu hình kết nối Database ---
define('DB_SERVER', '127.0.0.1');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'booking3');

// --- Các hàm tiện ích ---
function getDbConnection() {
    $conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
    if ($conn->connect_error) return null;
    $conn->set_charset("utf8mb4");
    return $conn;
}

function send_json_response($status, $dataOrMessage) {
    if ($status) {
        echo json_encode(['status' => true, 'data' => $dataOrMessage]);
    } else {
        echo json_encode(['status' => false, 'message' => $dataOrMessage]);
    }
    exit;
}
// --- Kết thúc phần hàm tiện ích ---

$conn = getDbConnection();
if (!$conn) {
    http_response_code(503); // Service Unavailable
    send_json_response(false, "Không thể kết nối đến cơ sở dữ liệu. Vui lòng kiểm tra lại cấu hình.");
}

// Chạy thẳng vào logic tính toán, không cần kiểm tra action/resource
try {
    $today = date('Y-m-d');
    $current_month_start = date('Y-m-01');
    $current_month_end = date('Y-m-t') . ' 23:59:59';
    $seven_days_ago = date('Y-m-d', strtotime('-6 days'));
    
    $stats = [];
    
    // ==========================================================
    // WIDGETS (4 ô trên cùng)
    // ==========================================================
    
    // 1. Lịch hẹn hôm nay
    $stmt = $conn->prepare("SELECT COUNT(*) as total, SUM(CASE WHEN trang_thai_dat_lich = 'Chờ xác nhận' THEN 1 ELSE 0 END) as pending FROM datlich WHERE DATE(ngay_hen) = ?");
    $stmt->bind_param("s", $today);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stats['today_appointments'] = $result['total'] ?? 0;
    $stats['pending_today'] = $result['pending'] ?? 0;

    // 2. Doanh thu hôm nay
    $stmt = $conn->prepare("SELECT SUM(so_tien) as total_revenue, COUNT(id_payment) as total_transactions FROM payments WHERE DATE(ngay_thanh_toan) = ?");
    $stmt->bind_param("s", $today);
    $stmt->execute();
    $today_revenue_data = $stmt->get_result()->fetch_assoc();
    $stats['today_revenue'] = $today_revenue_data['total_revenue'] ?? 0;
    $stats['avg_revenue_per_app'] = ($today_revenue_data['total_transactions'] > 0) ? ($stats['today_revenue'] / $today_revenue_data['total_transactions']) : 0;
    
    // 3. Khách hàng mới (Tháng)
    $stmt = $conn->prepare("SELECT COUNT(*) as new_customers FROM khachhang WHERE ngay_tao >= ?");
    $stmt->bind_param("s", $current_month_start);
    $stmt->execute();
    $stats['new_customers_month'] = $stmt->get_result()->fetch_assoc()['new_customers'] ?? 0;
    $stats['total_customers'] = $conn->query("SELECT COUNT(*) as total FROM khachhang")->fetch_assoc()['total'] ?? 0;

    // 4. Tỷ lệ lấp đầy (Hôm nay) - Giả định có 8 giờ làm việc và 5 nhân viên
    // (Đây là công thức ví dụ, bạn cần điều chỉnh cho phù hợp)
    $total_working_minutes = 8 * 60 * 5; // 8 giờ * 60 phút * 5 nhân viên
    $stmt = $conn->prepare("SELECT SUM(thoi_gian_dat_uoc_tinh) as busy_minutes FROM datlich WHERE DATE(ngay_hen) = ? AND trang_thai_dat_lich != 'Đã hủy'");
    $stmt->bind_param("s", $today);
    $stmt->execute();
    $busy_minutes = $stmt->get_result()->fetch_assoc()['busy_minutes'] ?? 0;
    $stats['occupancy_rate'] = ($total_working_minutes > 0) ? round(($busy_minutes / $total_working_minutes) * 100) : 0;

    // ==========================================================
    // BIỂU ĐỒ VÀ DANH SÁCH
    // ==========================================================

    // 5. Doanh thu tháng này
    $stmt = $conn->prepare("SELECT SUM(so_tien) as total FROM payments WHERE ngay_thanh_toan BETWEEN ? AND ?");
    $stmt->bind_param("ss", $current_month_start, $current_month_end);
    $stmt->execute();
    $stats['month_revenue'] = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
    
    // 6. Biểu đồ Doanh thu 7 ngày gần nhất
    $weekly_revenue = [];
    $labels = [];
    $stmt_weekly = $conn->prepare("SELECT SUM(so_tien) as daily_revenue FROM payments WHERE DATE(ngay_thanh_toan) = ?");
    for ($i = 6; $i >= 0; $i--) {
        $day = date('Y-m-d', strtotime("-$i days"));
        $labels[] = date('d/m', strtotime($day));
        $stmt_weekly->bind_param("s", $day);
        $stmt_weekly->execute();
        $rev = $stmt_weekly->get_result()->fetch_assoc()['daily_revenue'];
        $weekly_revenue[] = floatval($rev ?? 0);
    }
    $stats['weekly_revenue_chart'] = ['labels' => $labels, 'data' => $weekly_revenue];
    
    // 7. Top Dịch vụ được đặt nhiều nhất (Tháng)
    $stmt = $conn->prepare("SELECT ten_dich_vu_dat, COUNT(id_datlich) as count FROM datlich WHERE ngay_tao_dat_lich BETWEEN ? AND ? GROUP BY ten_dich_vu_dat ORDER BY count DESC LIMIT 5");
    $stmt->bind_param("ss", $current_month_start, $current_month_end);
    $stmt->execute();
    $stats['top_services'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    // 8. Hoạt động nhân viên (Tuần) - Đếm số lịch hẹn hoàn thành
    $query = "SELECT nv.ten_nv, COUNT(dl.id_datlich) as completed_count
              FROM datlich dl
              JOIN nhanvien nv ON dl.id_nhanvien_phutrach = nv.id
              WHERE dl.trang_thai_dat_lich = 'Đã hoàn thành' AND dl.ngay_hen >= ?
              GROUP BY nv.ten_nv
              ORDER BY completed_count DESC LIMIT 5";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $seven_days_ago);
    $stmt->execute();
    $stats['staff_activity'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // 9. Top Khách hàng thân thiết (tính theo tổng chi tiêu)
    $query_top_customers = "SELECT ten_khach_hang, tong_chi_tieu FROM khachhang ORDER BY tong_chi_tieu DESC LIMIT 5";
    $stats['top_customers'] = $conn->query($query_top_customers)->fetch_all(MYSQLI_ASSOC);

    // 10. Thời gian hoàn thành trung bình
    // Cần có cột gio_ket_thuc trong bảng datlich để tính chính xác
    // Đây là truy vấn ví dụ nếu bạn có cột đó
    // SELECT s.ten_service, AVG(TIME_TO_SEC(TIMEDIFF(dl.gio_ket_thuc, dl.gio_hen))) / 60 as avg_minutes 
    // FROM datlich dl JOIN services s ON dl.id_service_dat = s.id_service 
    // WHERE dl.trang_thai_dat_lich = 'Đã hoàn thành' GROUP BY s.ten_service LIMIT 5
    $stats['avg_service_time'] = []; // Tạm thời để trống

    // 11. Biểu đồ tròn Doanh thu theo NHÓM Dịch vụ (Tháng)
    $query_pie = "SELECT sc.ten_category, SUM(p.so_tien) as total_revenue 
                  FROM payments p
                  JOIN datlich dl ON p.id_datlich = dl.id_datlich
                  JOIN services s ON dl.id_service_dat = s.id_service
                  JOIN service_categories sc ON s.id_category = sc.id_category
                  WHERE p.ngay_thanh_toan BETWEEN ? AND ?
                  GROUP BY sc.ten_category ORDER BY total_revenue DESC LIMIT 7";
    $stmt = $conn->prepare($query_pie);
    $stmt->bind_param("ss", $current_month_start, $current_month_end);
    $stmt->execute();
    $pie_data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stats['service_pie_chart'] = [
        'labels' => array_column($pie_data, 'ten_category'), 
        'data' => array_column($pie_data, 'total_revenue')
    ];

    // Gửi tất cả dữ liệu thống kê về client
    send_json_response(true, $stats);

} catch (Exception $e) {
    http_response_code(500);
    send_json_response(false, "Lỗi xử lý dữ liệu: " . $e->getMessage());
} finally {
    // Đảm bảo đóng kết nối và statement
    if (isset($stmt) && $stmt instanceof mysqli_stmt) $stmt->close();
    if (isset($stmt_weekly) && $stmt_weekly instanceof mysqli_stmt) $stmt_weekly->close();
    $conn->close();
}
?>