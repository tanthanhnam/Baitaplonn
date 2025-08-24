<?php
// File: backend/controllers/DashboardController.php

require_once __DIR__ . '/../models/DatLichModel.php';
require_once __DIR__ . '/../models/KhachHangModel.php';

class DashboardController {
    private $datLichModel;
    private $khachHangModel;

    public function __construct($db) {
        $this->datLichModel = new DatLichModel($db);
        $this->khachHangModel = new KhachHangModel($db);
    }

    public function getOverallStats() {
        $bookingStats = $this->datLichModel->getDashboardStats();
        $customerStats = $this->khachHangModel->getCustomerStats();

        if (!$bookingStats || !$customerStats) {
            return ['status' => false, 'message' => 'Không thể lấy dữ liệu thống kê từ Model.'];
        }

        $finalStats = array_merge($bookingStats, $customerStats);
        
        // --- XỬ LÝ DỮ LIỆU CHO BIỂU ĐỒ ---
        
        // 1. Biểu đồ doanh thu 7 ngày
        $weekly_revenue_labels = [];
        $weekly_revenue_data = [];
        // Tạo một mảng 7 ngày gần nhất để đảm bảo ngày nào không có doanh thu cũng hiển thị là 0
        $date_range = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-$i days"));
            $date_range[$date] = 0; // Giá trị mặc định là 0
        }
        foreach ($finalStats['revenue_last_7_days'] as $row) {
            $date_range[$row['date']] = (float)$row['daily_revenue'];
        }
        foreach ($date_range as $date => $revenue) {
            $weekly_revenue_labels[] = date('d/m', strtotime($date));
            $weekly_revenue_data[] = $revenue;
        }
        $finalStats['weekly_revenue_chart'] = [
            'labels' => $weekly_revenue_labels,
            'data' => $weekly_revenue_data
        ];
        
        // 2. Biểu đồ tròn dịch vụ
        $service_pie_labels = [];
        $service_pie_data = [];
        foreach($finalStats['service_revenue_month'] as $row) {
            $service_pie_labels[] = $row['ten_dich_vu_dat'];
            $service_pie_data[] = (float)$row['total_revenue'];
        }
        $finalStats['service_pie_chart'] = [
            'labels' => $service_pie_labels,
            'data' => $service_pie_data
        ];

        // Xóa các mảng dữ liệu thô không cần thiết
        unset($finalStats['revenue_last_7_days']);
        unset($finalStats['service_revenue_month']);
        
        return ['status' => true, 'data' => $finalStats];
    }
}