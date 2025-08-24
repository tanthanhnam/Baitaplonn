-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Máy chủ: 127.0.0.1
-- Thời gian đã tạo: Th8 24, 2025 lúc 03:30 PM
-- Phiên bản máy phục vụ: 10.4.32-MariaDB
-- Phiên bản PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Cơ sở dữ liệu: `booking3`
--

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `ca_lam_viec`
--

CREATE TABLE `ca_lam_viec` (
  `id_ca_lam_viec` int(11) NOT NULL,
  `id_nhanvien` int(11) NOT NULL,
  `ngay_lam` date NOT NULL,
  `gio_bat_dau` time NOT NULL,
  `gio_ket_thuc` time NOT NULL,
  `ghi_chu` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Lưu thông tin ca làm việc của nhân viên';

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `chat_conversations`
--

CREATE TABLE `chat_conversations` (
  `id_conversation` int(10) UNSIGNED NOT NULL,
  `customer_user_id` int(11) NOT NULL,
  `admin_user_id` int(11) NOT NULL,
  `last_message_id` int(10) UNSIGNED DEFAULT NULL,
  `last_message_text` text DEFAULT NULL,
  `last_message_sender_id` int(11) DEFAULT NULL,
  `last_message_time` timestamp NULL DEFAULT NULL,
  `customer_unread_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `admin_unread_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `status` enum('open','closed','pending_admin_reply','pending_user_reply','archived') NOT NULL DEFAULT 'open',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `chat_conversations`
--

INSERT INTO `chat_conversations` (`id_conversation`, `customer_user_id`, `admin_user_id`, `last_message_id`, `last_message_text`, `last_message_sender_id`, `last_message_time`, `customer_unread_count`, `admin_unread_count`, `status`, `created_at`, `updated_at`) VALUES
(1, 17, 4, 43, 'chào bạn', 4, '2025-06-09 23:36:51', 4, 7, 'open', '2025-06-09 13:49:58', '2025-06-09 23:36:51'),
(2, 16, 4, 15, 'mình muốn dùng gói 1000', 16, '2025-06-09 17:00:21', 3, 3, 'open', '2025-06-09 16:56:52', '2025-06-09 17:00:21'),
(3, 2, 4, 27, 'ok bạn ơi', 4, '2025-06-09 17:19:36', 7, 5, 'open', '2025-06-09 17:05:12', '2025-06-09 17:19:36'),
(4, 3, 4, 33, 'thi đỗ đại học nha em', 4, '2025-06-09 17:23:48', 3, 3, 'open', '2025-06-09 17:22:58', '2025-06-09 17:23:48'),
(5, 18, 4, 37, 'chào bạn , bạn có tiện trao đổi k a', 4, '2025-06-09 18:14:03', 2, 2, 'open', '2025-06-09 17:49:56', '2025-06-09 18:14:03'),
(6, 19, 4, 41, 'mình muốn đặt lịch', 19, '2025-06-09 18:51:58', 1, 3, 'open', '2025-06-09 18:50:36', '2025-06-09 18:51:58'),
(7, 20, 4, 52, '.', 20, '2025-06-10 06:23:46', 0, 4, 'open', '2025-06-10 00:40:58', '2025-06-10 06:23:46'),
(8, 21, 4, 50, 'heleo', 21, '2025-06-10 01:46:43', 1, 4, 'open', '2025-06-10 00:43:06', '2025-06-10 01:46:43'),
(9, 22, 4, 53, 'Tôi vừa đặt lịch cho dịch vụ \'Massage Đá Nóng (60 phút)\' vào lúc 00:00 ngày 12/06/2025. Vui lòng xác nhận giúp tôi.', 22, '2025-06-10 06:36:11', 0, 1, 'open', '2025-06-10 06:36:11', '2025-06-10 06:36:11'),
(10, 24, 4, 55, 'Tôi vừa đặt lịch cho dịch vụ \'Gội Đầu Dưỡng Sinh Cơ Bản (30 phút)\' vào lúc 23:00 ngày 05/08/2025. Vui lòng xác nhận giúp tôi.', 24, '2025-08-05 15:00:38', 0, 2, 'open', '2025-08-05 14:45:01', '2025-08-05 15:00:38'),
(11, 28, 4, 60, 'Tôi vừa đặt lịch cho dịch vụ \'Massage Đá Nóng (60 phút)\' vào lúc 17:40 ngày 10/08/2025. Vui lòng xác nhận giúp tôi.', 28, '2025-08-06 18:46:48', 2, 3, 'open', '2025-08-06 14:27:43', '2025-08-06 18:46:48');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `chat_messages`
--

CREATE TABLE `chat_messages` (
  `id_message` int(10) UNSIGNED NOT NULL,
  `conversation_id` int(10) UNSIGNED NOT NULL,
  `sender_id` int(11) NOT NULL,
  `message_text` text NOT NULL,
  `message_type` varchar(20) NOT NULL DEFAULT 'text',
  `timestamp` timestamp NOT NULL DEFAULT current_timestamp(),
  `file_url` varchar(255) DEFAULT NULL,
  `file_metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`file_metadata`)),
  `is_read_by_receiver` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `chat_messages`
--

INSERT INTO `chat_messages` (`id_message`, `conversation_id`, `sender_id`, `message_text`, `message_type`, `timestamp`, `file_url`, `file_metadata`, `is_read_by_receiver`) VALUES
(1, 1, 17, 'chào', 'text', '2025-06-09 13:49:58', NULL, NULL, 0),
(2, 1, 17, 'alo', 'text', '2025-06-09 13:50:03', NULL, NULL, 0),
(3, 1, 4, 'chào bạn, tôi có thể giúp gì được cho bạn', 'text', '2025-06-09 14:21:11', NULL, NULL, 0),
(4, 1, 17, 'chào admin', 'text', '2025-06-09 14:21:42', NULL, NULL, 0),
(5, 1, 17, 'chào', 'text', '2025-06-09 14:23:22', NULL, NULL, 0),
(6, 1, 4, 'chào bạn', 'text', '2025-06-09 14:29:43', NULL, NULL, 0),
(7, 1, 17, 'mình có thể hỏi giá sản phẩm không', 'text', '2025-06-09 14:33:05', NULL, NULL, 0),
(8, 1, 4, 'bạn muốn hỏi về giá sản phẩm nào ạ', 'text', '2025-06-09 16:52:42', NULL, NULL, 0),
(9, 1, 17, 'mình muốn hỏi về trị liệu triệt lông', 'text', '2025-06-09 16:53:05', NULL, NULL, 0),
(10, 2, 16, 'mình muốn hỏi về giá sản phẩm', 'text', '2025-06-09 16:56:52', NULL, NULL, 0),
(11, 2, 4, 'chào bạn , bạn muốn hour về sản phẩm nào ạ', 'text', '2025-06-09 16:57:07', NULL, NULL, 0),
(12, 2, 16, 'về sản phẩm trị liệu triệt lông', 'text', '2025-06-09 16:59:26', NULL, NULL, 0),
(13, 2, 4, 'về sản phẩm này nó sẽ từ 500-1000 ạ', 'text', '2025-06-09 16:59:51', NULL, NULL, 0),
(14, 2, 4, 'bạn muốn dùng gói nào ạ', 'text', '2025-06-09 17:00:05', NULL, NULL, 0),
(15, 2, 16, 'mình muốn dùng gói 1000', 'text', '2025-06-09 17:00:21', NULL, NULL, 0),
(16, 3, 2, 'mình muốn đặt lịch', 'text', '2025-06-09 17:05:12', NULL, NULL, 0),
(17, 3, 4, 'bạn muốn đặt vào ngày mấy ạ', 'text', '2025-06-09 17:05:23', NULL, NULL, 0),
(18, 3, 2, 'mình muốn đặt vào ngày kia', 'text', '2025-06-09 17:05:42', NULL, NULL, 0),
(19, 3, 4, 'bạn muốn đặt về sản phẩm nào ạ', 'text', '2025-06-09 17:05:52', NULL, NULL, 0),
(20, 3, 4, 'bạn đã tìm được sản phẩm ưng ý chưa ạ', 'text', '2025-06-09 17:11:09', NULL, NULL, 0),
(21, 3, 4, 'bạn có đó k', 'text', '2025-06-09 17:12:26', NULL, NULL, 0),
(22, 3, 2, 'chào bạn', 'text', '2025-06-09 17:12:35', NULL, NULL, 0),
(23, 3, 4, 'bạn muốn hỏi gì ạ', 'text', '2025-06-09 17:12:44', NULL, NULL, 0),
(24, 3, 2, 'alo', 'text', '2025-06-09 17:14:07', NULL, NULL, 0),
(25, 3, 4, 'bạn hỏi gì', 'text', '2025-06-09 17:14:12', NULL, NULL, 0),
(26, 3, 2, 'mình muốn tư vấn sản phẩm', 'text', '2025-06-09 17:19:26', NULL, NULL, 0),
(27, 3, 4, 'ok bạn ơi', 'text', '2025-06-09 17:19:36', NULL, NULL, 0),
(28, 4, 3, 'hello chị', 'text', '2025-06-09 17:22:58', NULL, NULL, 0),
(29, 4, 4, 'chào em', 'text', '2025-06-09 17:23:06', NULL, NULL, 0),
(30, 4, 3, 'em yêu chị lắm', 'text', '2025-06-09 17:23:15', NULL, NULL, 0),
(31, 4, 4, 'chị cũng yêu em', 'text', '2025-06-09 17:23:21', NULL, NULL, 0),
(32, 4, 3, 'chị cho em theo với', 'text', '2025-06-09 17:23:36', NULL, NULL, 0),
(33, 4, 4, 'thi đỗ đại học nha em', 'text', '2025-06-09 17:23:48', NULL, NULL, 0),
(34, 5, 18, 'chào bạn', 'text', '2025-06-09 17:49:56', NULL, NULL, 0),
(35, 5, 4, 'hello bạn', 'text', '2025-06-09 17:50:09', NULL, NULL, 0),
(36, 5, 18, 'Tôi vừa đặt lịch cho dịch vụ \'Massage Chân (30 phút)\' vào lúc 11:00 ngày 11/06/2025. Vui lòng xác nhận giúp tôi.', 'text', '2025-06-09 18:11:48', NULL, NULL, 0),
(37, 5, 4, 'chào bạn , bạn có tiện trao đổi k a', 'text', '2025-06-09 18:14:03', NULL, NULL, 0),
(38, 6, 19, 'Tôi vừa đặt lịch cho dịch vụ \'bcas\' vào lúc 10:00 ngày 12/06/2025. Vui lòng xác nhận giúp tôi.', 'text', '2025-06-09 18:50:36', NULL, NULL, 0),
(39, 6, 4, 'xin chào bạn', 'text', '2025-06-09 18:51:33', NULL, NULL, 0),
(40, 6, 19, 'chào bạn]', 'text', '2025-06-09 18:51:44', NULL, NULL, 0),
(41, 6, 19, 'mình muốn đặt lịch', 'text', '2025-06-09 18:51:58', NULL, NULL, 0),
(42, 1, 17, 'chào admin', 'text', '2025-06-09 23:36:19', NULL, NULL, 0),
(43, 1, 4, 'chào bạn', 'text', '2025-06-09 23:36:51', NULL, NULL, 0),
(44, 7, 20, 'chào bạn', 'text', '2025-06-10 00:40:58', NULL, NULL, 0),
(45, 7, 20, 'Tôi vừa đặt lịch cho dịch vụ \'Tắm Trắng Phi Thuyền (60 phút)\' vào lúc 10:41 ngày 12/06/2025. Vui lòng xác nhận giúp tôi.', 'text', '2025-06-10 00:41:15', NULL, NULL, 0),
(46, 8, 21, 'chào', 'text', '2025-06-10 00:43:06', NULL, NULL, 0),
(47, 8, 21, 'Tôi vừa đặt lịch cho dịch vụ \'Massage Chân (30 phút)\' vào lúc 12:00 ngày 12/06/2025. Vui lòng xác nhận giúp tôi.', 'text', '2025-06-10 00:43:22', NULL, NULL, 0),
(48, 8, 4, 'tôi rất hân hạnh phục vụ bạn', 'text', '2025-06-10 00:43:39', NULL, NULL, 0),
(49, 8, 21, 'chào', 'text', '2025-06-10 00:43:46', NULL, NULL, 0),
(50, 8, 21, 'heleo', 'text', '2025-06-10 01:46:43', NULL, NULL, 0),
(51, 7, 20, 'Tôi vừa đặt lịch cho dịch vụ \'Tẩy Tế Bào Chết Body (30 phút)\' vào lúc 00:00 ngày 12/06/2025. Vui lòng xác nhận giúp tôi.', 'text', '2025-06-10 06:23:39', NULL, NULL, 0),
(52, 7, 20, '.', 'text', '2025-06-10 06:23:46', NULL, NULL, 0),
(53, 9, 22, 'Tôi vừa đặt lịch cho dịch vụ \'Massage Đá Nóng (60 phút)\' vào lúc 00:00 ngày 12/06/2025. Vui lòng xác nhận giúp tôi.', 'text', '2025-06-10 06:36:11', NULL, NULL, 0),
(54, 10, 24, 'Tôi vừa đặt lịch cho dịch vụ \'Gội Đầu Dưỡng Sinh Cơ Bản (30 phút)\' vào lúc 23:20 ngày 05/08/2025. Vui lòng xác nhận giúp tôi.', 'text', '2025-08-05 14:45:01', NULL, NULL, 0),
(55, 10, 24, 'Tôi vừa đặt lịch cho dịch vụ \'Gội Đầu Dưỡng Sinh Cơ Bản (30 phút)\' vào lúc 23:00 ngày 05/08/2025. Vui lòng xác nhận giúp tôi.', 'text', '2025-08-05 15:00:38', NULL, NULL, 0),
(56, 11, 28, 'chào bạn', 'text', '2025-08-06 14:27:43', NULL, NULL, 0),
(57, 11, 4, 'helo bạn', 'text', '2025-08-06 14:28:28', NULL, NULL, 0),
(58, 11, 28, 'tôi cần tư vấn', 'text', '2025-08-06 18:42:12', NULL, NULL, 0),
(59, 11, 4, 'bạn muốn tư vấn về dịch vụ nào ạ', 'text', '2025-08-06 18:43:45', NULL, NULL, 0),
(60, 11, 28, 'Tôi vừa đặt lịch cho dịch vụ \'Massage Đá Nóng (60 phút)\' vào lúc 17:40 ngày 10/08/2025. Vui lòng xác nhận giúp tôi.', 'text', '2025-08-06 18:46:48', NULL, NULL, 0);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `combo_packages`
--

CREATE TABLE `combo_packages` (
  `id_combo` int(11) NOT NULL,
  `ten_combo` varchar(255) NOT NULL,
  `mo_ta_combo` text DEFAULT NULL,
  `gia_combo` decimal(12,0) NOT NULL COMMENT 'Giá của toàn bộ gói combo này (do admin tự nhập)',
  `tong_thoi_gian_uoc_tinh` int(11) DEFAULT NULL COMMENT 'Tổng thời gian của combo (admin có thể tự nhập hoặc JS/PHP tính toán và admin xác nhận)',
  `hinh_anh_combo_url` varchar(500) DEFAULT NULL,
  `trang_thai` enum('Hoạt động','Tạm dừng','Ngừng cung cấp') NOT NULL DEFAULT 'Hoạt động',
  `ngay_bat_dau_ap_dung` date DEFAULT NULL COMMENT 'Ngày combo bắt đầu có hiệu lực (tùy chọn)',
  `ngay_ket_thuc_ap_dung` date DEFAULT NULL COMMENT 'Ngày combo hết hiệu lực (tùy chọn)',
  `ngay_tao` timestamp NOT NULL DEFAULT current_timestamp(),
  `ngay_cap_nhat` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Lưu các gói combo dịch vụ';

--
-- Đang đổ dữ liệu cho bảng `combo_packages`
--

INSERT INTO `combo_packages` (`id_combo`, `ten_combo`, `mo_ta_combo`, `gia_combo`, `tong_thoi_gian_uoc_tinh`, `hinh_anh_combo_url`, `trang_thai`, `ngay_bat_dau_ap_dung`, `ngay_ket_thuc_ap_dung`, `ngay_tao`, `ngay_cap_nhat`) VALUES
(1, 'Combo Thư Giãn Toàn Diện', 'Trải nghiệm thư giãn từ đầu đến chân với gội đầu dưỡng sinh và massage body tinh dầu.', 600000, 105, 'uploads/combo_packages/combo1.jpg', 'Hoạt động', '2025-06-01', '2025-08-31', '2025-06-02 05:16:39', '2025-06-02 05:29:21'),
(2, 'Combo Tái Tạo Da & Mi Xinh', 'Chăm sóc da mặt chuyên sâu kết hợp với nối mi volume quyến rũ.', 950000, 165, 'uploads/combo_packages/combo2.jpg', 'Hoạt động', NULL, NULL, '2025-06-02 05:16:39', '2025-06-02 05:29:38'),
(3, 'Combo Hè Rạng Rỡ (Triệt Lông)', 'Gói triệt lông nách và bikini với công nghệ cao, giá ưu đãi đặc biệt cho mùa hè.', 750000, 60, 'uploads/combo_packages/combo3.jpg', 'Hoạt động', '2025-05-15', '2025-07-31', '2025-06-02 05:16:39', '2025-06-02 05:29:48');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `combo_services`
--

CREATE TABLE `combo_services` (
  `id_combo_service` int(11) NOT NULL,
  `id_combo` int(11) NOT NULL,
  `id_service` int(11) NOT NULL COMMENT 'ID của dịch vụ chi tiết có trong combo này (từ bảng services)'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Các dịch vụ chi tiết thuộc một gói combo';

--
-- Đang đổ dữ liệu cho bảng `combo_services`
--

INSERT INTO `combo_services` (`id_combo_service`, `id_combo`, `id_service`) VALUES
(2, 1, 1),
(1, 1, 7);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `datlich`
--

CREATE TABLE `datlich` (
  `id_datlich` int(11) NOT NULL,
  `id_user_dat_lich` int(11) DEFAULT NULL COMMENT 'FK đến users.id_user nếu KH đã login',
  `id_khachhang_vang_lai` int(11) DEFAULT NULL COMMENT 'FK đến khachhang.id_khachhang nếu KH vãng lai',
  `ten_khach_hang` varchar(255) NOT NULL,
  `so_dien_thoai` varchar(15) NOT NULL,
  `email_khach_hang` varchar(255) DEFAULT NULL,
  `ngay_sinh_kh_dat_lich` date DEFAULT NULL,
  `id_service_dat` int(11) NOT NULL COMMENT 'FK đến services.id_service - KHÁCH HÀNG SẼ ĐẶT DỊCH VỤ CHI TIẾT',
  `ten_dich_vu_dat` varchar(255) NOT NULL COMMENT 'Tên của dịch vụ chi tiết được đặt (lưu lại tại thời điểm đặt)',
  `gia_tien_dat` decimal(12,0) NOT NULL COMMENT 'Giá của dịch vụ chi tiết tại thời điểm đặt',
  `thoi_gian_dat_uoc_tinh` int(11) DEFAULT NULL COMMENT 'Thời gian của dịch vụ chi tiết tại thời điểm đặt',
  `ngay_hen` date NOT NULL,
  `gio_hen` time NOT NULL,
  `gio_ket_thuc_uoc_tinh` time DEFAULT NULL COMMENT 'Thời gian kết thúc dự kiến của lịch hẹn, được tính khi phân công',
  `ghi_chu` text DEFAULT NULL,
  `trang_thai_dat_lich` varchar(50) DEFAULT 'Chờ xác nhận',
  `id_nhanvien_phutrach` int(11) DEFAULT NULL,
  `ngay_tao_dat_lich` timestamp NOT NULL DEFAULT current_timestamp(),
  `ngay_cap_nhat_dat_lich` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `datlich`
--

INSERT INTO `datlich` (`id_datlich`, `id_user_dat_lich`, `id_khachhang_vang_lai`, `ten_khach_hang`, `so_dien_thoai`, `email_khach_hang`, `ngay_sinh_kh_dat_lich`, `id_service_dat`, `ten_dich_vu_dat`, `gia_tien_dat`, `thoi_gian_dat_uoc_tinh`, `ngay_hen`, `gio_hen`, `gio_ket_thuc_uoc_tinh`, `ghi_chu`, `trang_thai_dat_lich`, `id_nhanvien_phutrach`, `ngay_tao_dat_lich`, `ngay_cap_nhat_dat_lich`) VALUES
(3, NULL, 3, 'Tạ Thị Thủy', '98123455', 'thuy@gmail.com', NULL, 25, 'Combo Tắm Trắng + Ủ Dưỡng (90 phút)', 1100000, 90, '2025-07-11', '11:00:00', NULL, '', 'Đã hoàn thành', 14, '2025-06-03 04:33:55', '2025-06-08 06:45:46'),
(5, NULL, NULL, 'Trần Tuấn Kiệt', '0814868859', 'tuankiet@gmail.com', NULL, 7, 'Gội Đầu Dưỡng Sinh Cơ Bản (30 phút)', 150000, NULL, '2025-06-13', '15:45:00', NULL, '', 'Đã hoàn thành', 9, '2025-06-03 04:46:04', '2025-06-10 06:18:05'),
(6, NULL, NULL, 'Thảo', '0384344832', 'thao2@gmailcom', '2000-06-15', 10, 'Làm Sạch Da Cơ Bản (60 phút)', 350000, NULL, '2025-06-05', '17:17:00', NULL, 'không', 'Đã hoàn thành', 7, '2025-06-03 06:18:01', '2025-06-10 06:31:37'),
(9, NULL, NULL, 'Trần Văn B', '0987654321', NULL, NULL, 15, 'Triệt Chân (toàn bộ)', 700000, NULL, '2025-06-18', '15:00:00', NULL, '', 'Đã hoàn thành', 9, '2025-06-09 08:23:30', '2025-06-10 06:21:32'),
(11, 17, NULL, 'Nguyễn Văn Huy', '0913592622', 'huy@gmail.com', '2025-06-03', 9, 'Gội Đầu Kèm Hấp Dưỡng (60 phút)', 250000, NULL, '2025-06-19', '13:00:00', NULL, '', 'Đã hoàn thành', NULL, '2025-06-09 13:06:30', '2025-06-10 06:10:58'),
(12, NULL, NULL, 'trần văn long', '09893942732', NULL, NULL, 2, 'Massage Đá Nóng (60 phút)', 500000, NULL, '2025-06-11', '22:05:00', NULL, '', 'Đã hoàn thành', NULL, '2025-06-09 14:05:11', '2025-06-10 06:26:31'),
(14, NULL, 10, 'Nguyễn Thành Trung', '047219357', NULL, NULL, 36, 'bcas', 300000, NULL, '2025-06-12', '10:00:00', NULL, '', 'Đã hoàn thành', NULL, '2025-06-09 18:50:36', '2025-06-09 20:33:44'),
(15, NULL, NULL, 'Nguyễn Quốc Cường', '0193792342', NULL, NULL, 35, 'Nối Mi Anime / Manga', 400000, NULL, '2025-06-12', '15:00:00', NULL, '', 'Đã hoàn thành', 9, '2025-06-10 00:39:44', '2025-06-10 06:24:10'),
(17, 21, NULL, 'Nguyễn Thu Hà', '025679541', 'ha@gmail.com', NULL, 3, 'Massage Chân (30 phút)', 200000, NULL, '2025-06-12', '12:00:00', NULL, '', 'Đã hoàn thành', NULL, '2025-06-10 00:43:22', '2025-06-10 06:15:32'),
(18, 20, NULL, 'Nguyễn Quốc Cường', '0193792342', 'cuong@gmail.com', NULL, 24, 'Tẩy Tế Bào Chết Body (30 phút)', 300000, NULL, '2025-06-12', '00:00:00', NULL, '', 'Đã hoàn thành', NULL, '2025-06-10 06:23:39', '2025-06-10 06:27:09'),
(19, NULL, 23, 'Đỗ Thị Vi', '0983253241', NULL, NULL, 1, 'Massage Tinh Dầu Toàn Thân (60 phút)', 450000, NULL, '2025-06-12', '14:30:00', NULL, '', 'Đã hoàn thành', NULL, '2025-06-10 06:31:00', '2025-06-10 06:31:14'),
(20, 22, 25, 'Nguyễn Việt Hà', '012463452', 'vha@gmail.com', NULL, 2, 'Massage Đá Nóng (60 phút)', 500000, NULL, '2025-06-12', '00:00:00', NULL, '', 'Đã hoàn thành', NULL, '2025-06-10 06:36:11', '2025-06-10 06:37:17'),
(22, 24, 26, 'nguyen van a', '0265874561', 'bao@gmail.com', NULL, 7, 'Gội Đầu Dưỡng Sinh Cơ Bản (30 phút)', 150000, NULL, '2025-08-05', '23:00:00', NULL, '', 'Đã hoàn thành', 14, '2025-08-05 15:00:38', '2025-08-05 15:06:20'),
(23, 28, 27, 'nguyen van c', '0235447895', 'c@gmail.com', NULL, 2, 'Massage Đá Nóng (60 phút)', 500000, NULL, '2025-08-10', '17:40:00', NULL, '', 'Đã hoàn thành', 16, '2025-08-06 18:46:48', '2025-08-06 18:49:19');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `khachhang`
--

CREATE TABLE `khachhang` (
  `id_khachhang` int(11) NOT NULL,
  `ten_khach_hang` varchar(255) NOT NULL,
  `so_dien_thoai` varchar(15) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `dia_chi` text DEFAULT NULL,
  `ngay_sinh` date DEFAULT NULL,
  `phan_loai_kh` varchar(100) DEFAULT 'Thường',
  `ghi_chu_khach_hang` text DEFAULT NULL,
  `tong_chi_tieu` decimal(15,2) NOT NULL DEFAULT 0.00 COMMENT 'Tổng số tiền khách hàng đã chi tiêu',
  `lan_den_cuoi` date DEFAULT NULL COMMENT 'Ngày cuối cùng khách hàng đến spa',
  `id_user_lien_ket` int(11) DEFAULT NULL,
  `ngay_tao` timestamp NOT NULL DEFAULT current_timestamp(),
  `ngay_cap_nhat` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `khachhang`
--

INSERT INTO `khachhang` (`id_khachhang`, `ten_khach_hang`, `so_dien_thoai`, `email`, `dia_chi`, `ngay_sinh`, `phan_loai_kh`, `ghi_chu_khach_hang`, `tong_chi_tieu`, `lan_den_cuoi`, `id_user_lien_ket`, `ngay_tao`, `ngay_cap_nhat`) VALUES
(3, 'Tạ Thị Thủy', '98123455', 'thuy@gmail.com', NULL, NULL, 'Mới', NULL, 0.00, NULL, NULL, '2025-06-03 04:33:55', '2025-06-03 04:33:55'),
(10, 'Nguyễn Thành Trung', '047219357', 'trung@gmail.com', NULL, '2020-10-22', 'Tiềm năng', '', 0.00, NULL, 19, '2025-06-09 18:50:36', '2025-06-09 19:36:15'),
(23, 'Đỗ Thị Vi', '0983253241', NULL, NULL, NULL, 'Thường', NULL, 0.00, NULL, NULL, '2025-06-10 06:31:00', '2025-06-10 06:31:00'),
(25, 'Nguyễn Việt Hà', '012463452', 'vha@gmail.com', NULL, NULL, 'Thường', NULL, 0.00, NULL, 22, '2025-06-10 06:36:11', '2025-06-10 06:36:11'),
(26, 'nguyen van a', '0265874561', 'bao@gmail.com', NULL, NULL, 'Thường', NULL, 0.00, NULL, 24, '2025-08-05 14:45:01', '2025-08-05 14:45:01'),
(27, 'nguyen van c', '0235447895', 'c@gmail.com', NULL, NULL, 'Thường', NULL, 0.00, NULL, 28, '2025-08-06 18:46:48', '2025-08-06 18:46:48');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `nhanvien`
--

CREATE TABLE `nhanvien` (
  `id` int(11) NOT NULL,
  `ma_nv` varchar(10) NOT NULL,
  `ten_nv` varchar(100) NOT NULL,
  `sdt_nv` varchar(15) NOT NULL,
  `email_nv` varchar(100) DEFAULT NULL,
  `chuc_vu` varchar(50) NOT NULL,
  `chuyen_mon` varchar(255) DEFAULT NULL,
  `id_service_categories` varchar(255) DEFAULT NULL COMMENT 'Lưu ID các nhóm dịch vụ chuyên môn, vd: 1,2,5',
  `ngay_vao_lam` date DEFAULT NULL,
  `trang_thai` enum('Đang làm việc','Tạm nghỉ','Đã nghỉ việc') NOT NULL DEFAULT 'Đang làm việc',
  `anh_dai_dien` varchar(255) DEFAULT NULL,
  `ghi_chu` text DEFAULT NULL,
  `ngay_tao` timestamp NOT NULL DEFAULT current_timestamp(),
  `ngay_cap_nhat` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `nhanvien`
--

INSERT INTO `nhanvien` (`id`, `ma_nv`, `ten_nv`, `sdt_nv`, `email_nv`, `chuc_vu`, `chuyen_mon`, `id_service_categories`, `ngay_vao_lam`, `trang_thai`, `anh_dai_dien`, `ghi_chu`, `ngay_tao`, `ngay_cap_nhat`) VALUES
(6, 'NV001', 'Nguyễn Thu An', '0901112221', 'an.nguyen@beautyspa.com', 'Kỹ thuật viên cao cấp', 'Chăm sóc da, Điều trị mụn chuyên sâu', NULL, '2022-05-10', 'Đang làm việc', 'avatars/nv001.jpg', 'Chuyên gia về da mụn và da nhạy cảm.', '2025-06-08 02:46:20', '2025-06-08 02:46:20'),
(7, 'NV002', 'Võ Thanh Trúc', '0901112225', 'truc.vo@beautyspa.com', 'Kỹ thuật viên', 'Triệt lông công nghệ cao, Chăm sóc da cơ bản', NULL, '2022-08-01', 'Đang làm việc', 'avatars/nv002.jpg', 'Sử dụng thành thạo các máy móc công nghệ cao.', '2025-06-08 02:46:20', '2025-06-08 02:46:20'),
(8, 'NV003', 'Đặng Mai Anh', '0901112226', 'anh.dang@beautyspa.com', 'Kỹ thuật viên', 'Chăm sóc da, Gội đầu thư giãn, Tẩy tế bào chết body', NULL, '2023-04-12', 'Đang làm việc', 'avatars/nv003.jpg', 'Kỹ năng giao tiếp tốt, được khách hàng yêu quý.', '2025-06-08 02:46:20', '2025-06-08 02:46:20'),
(9, 'NV004', 'Dương Thị Hà', '0901112230', 'ha.duong@beautyspa.com', 'Kỹ thuật viên', 'Làm sạch da cơ bản, Triệt lông', NULL, '2023-08-20', 'Đang làm việc', 'avatars/nv004.jpg', 'Nhân viên mới, tay nghề tốt.', '2025-06-08 02:46:20', '2025-06-08 02:46:20'),
(10, 'NV005', 'Trần Bảo Ngọc', '0901112222', 'ngoc.tran@beautyspa.com', 'Kỹ thuật viên cao cấp', 'Nail nghệ thuật, Nối mi', NULL, '2021-11-20', 'Đang làm việc', 'avatars/nv005.jpg', 'Tay nghề nail và mi nghệ thuật cao, rất khéo léo.', '2025-06-08 02:46:20', '2025-06-08 02:46:20'),
(11, 'NV006', 'Hoàng Bảo Vy', '0901112227', 'vy.hoang@beautyspa.com', 'Kỹ thuật viên', 'Nối mi Volume, Mi Katun, Sơn gel', NULL, '2022-02-25', 'Đang làm việc', 'avatars/nv006.jpg', 'Chuyên về các kiểu mi Volume và mi Katun.', '2025-06-08 02:46:20', '2025-06-08 02:46:20'),
(12, 'NV007', 'Lý Kiều Trang', '0901112231', 'trang.ly@beautyspa.com', 'Kỹ thuật viên', 'Đắp bột, Nail design, Phá gel', NULL, '2023-03-18', 'Đang làm việc', 'avatars/nv007.jpg', NULL, '2025-06-08 02:46:20', '2025-06-08 02:46:20'),
(13, 'NV008', 'Mai Thảo My', '0901112232', 'my.mai@beautyspa.com', 'Kỹ thuật viên', 'Nối mi Classic, Nối mi Baby Doll', NULL, '2023-09-05', 'Đang làm việc', 'avatars/nv008.jpg', 'Cẩn thận, tỉ mỉ, phù hợp với các kiểu mi tự nhiên.', '2025-06-08 02:46:20', '2025-06-08 02:46:20'),
(14, 'NV009', 'Lê Minh Châu', '0901112223', 'chau.le@beautyspa.com', 'Chuyên gia phun xăm', 'Phun xăm thẩm mỹ, Điêu khắc chân mày', NULL, '2020-03-15', 'Đang làm việc', 'avatars/nv009.jpg', 'Kinh nghiệm 5 năm trong ngành phun xăm.', '2025-06-08 02:46:20', '2025-06-08 02:46:20'),
(15, 'NV010', 'Bùi Lan Phương', '0901112229', 'phuong.bui@beautyspa.com', 'Kỹ thuật viên', 'Phun môi Collagen, Phun mí mắt', NULL, '2021-09-01', 'Tạm nghỉ', 'avatars/nv010.jpg', 'Đang nghỉ phép dài hạn đến cuối năm.', '2025-06-08 02:46:20', '2025-06-08 02:46:20'),
(16, 'NV011', 'Trịnh Ngọc Diệp', '0901112233', 'diep.trinh@beautyspa.com', 'Kỹ thuật viên', 'Dặm lại màu, Phun mày Ombre', NULL, '2022-10-10', 'Đang làm việc', 'avatars/nv011.jpg', NULL, '2025-06-08 02:46:20', '2025-06-08 02:46:20'),
(17, 'NV012', 'Phạm Quỳnh Hương', '0901112224', 'huong.pham@beautyspa.com', 'Kỹ thuật viên trị liệu', 'Massage trị liệu, Gội đầu dưỡng sinh', NULL, '2023-01-08', 'Đang làm việc', 'avatars/nv012.jpg', 'Am hiểu về các kỹ thuật massage thư giãn và bấm huyệt.', '2025-06-08 02:46:20', '2025-06-08 02:46:20'),
(18, 'NV013', 'Ngô Khánh Linh', '0901112228', 'linh.ngo@beautyspa.com', 'Kỹ thuật viên', 'Massage body, Massage chân, Massage đá nóng', NULL, '2023-06-30', 'Đang làm việc', 'avatars/nv013.jpg', NULL, '2025-06-08 02:46:20', '2025-06-08 02:46:20'),
(19, 'NV014', 'Vũ Thu Thủy', '0901112234', 'thuy.vu@beautyspa.com', 'Kỹ thuật viên', 'Massage bà bầu, Gội đầu dưỡng sinh', NULL, '2022-07-20', 'Đang làm việc', 'avatars/nv014.jpg', 'Rất nhẹ nhàng, được các mẹ bầu yêu thích.', '2025-06-08 02:46:20', '2025-06-08 02:46:20'),
(20, 'NV015', 'Đỗ Huyền Trang', '0901112235', 'trang.do@beautyspa.com', 'Kỹ thuật viên', 'Tắm trắng phi thuyền, Ủ dưỡng body', NULL, '2023-02-14', 'Đang làm việc', 'avatars/nv015.jpg', 'Chuyên sâu về các liệu trình chăm sóc body.', '2025-06-08 02:46:20', '2025-06-08 02:46:20'),
(21, 'NV016', 'Phan Yến Nhi', '0901112236', 'nhi.phan@beautyspa.com', 'Kỹ thuật viên', 'Massage Thái, Massage Tinh dầu', NULL, '2021-06-01', 'Đang làm việc', 'avatars/nv016.jpg', 'Có chứng chỉ Massage Thái truyền thống.', '2025-06-08 02:46:20', '2025-06-08 02:46:20'),
(22, 'NV017', 'Trần Thị Kim Anh', '0901112237', 'kimanh.tran@beautyspa.com', 'Kỹ thuật viên đa năng', 'Chăm sóc da cơ bản, Nail, Triệt lông', NULL, '2022-01-15', 'Đang làm việc', 'avatars/nv017.jpg', 'Có thể hỗ trợ nhiều dịch vụ khác nhau.', '2025-06-08 02:46:20', '2025-06-08 02:46:20'),
(23, 'NV018', 'Nguyễn Phương Thảo', '0901112238', 'thao.nguyen@beautyspa.com', 'Kỹ thuật viên', 'Gội đầu dưỡng sinh, Nối mi Classic', NULL, '2023-05-22', 'Đang làm việc', 'avatars/nv018.jpg', NULL, '2025-06-08 02:46:20', '2025-06-08 02:46:20'),
(24, 'NV019', 'Lê Hà My', '0901112239', 'my.le@beautyspa.com', 'Kỹ thuật viên', 'Sơn gel, Chăm sóc da', NULL, '2022-12-01', 'Đã nghỉ việc', 'avatars/nv019.jpg', 'Đã nghỉ việc từ tháng 10/2023.', '2025-06-08 02:46:20', '2025-06-08 02:46:20'),
(25, 'NV020', 'Phạm Minh Tuyết', '0901112240', 'tuyet.pham@beautyspa.com', 'Kỹ thuật viên tập sự', 'Hỗ trợ các dịch vụ', NULL, '2023-10-01', 'Đang làm việc', 'avatars/nv020.jpg', 'Đang trong quá trình đào tạo.', '2025-06-08 02:46:20', '2025-06-08 02:46:20');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `payments`
--

CREATE TABLE `payments` (
  `id_payment` int(11) NOT NULL,
  `id_datlich` int(11) NOT NULL COMMENT 'Lịch hẹn được thanh toán',
  `so_tien` decimal(12,0) NOT NULL COMMENT 'Số tiền thực tế thanh toán',
  `phuong_thuc` enum('Tiền mặt','Chuyển khoản','Thẻ','Khác') NOT NULL,
  `ghi_chu` text DEFAULT NULL COMMENT 'Ghi chú cho thanh toán, vd: mã giao dịch',
  `ngay_thanh_toan` timestamp NOT NULL DEFAULT current_timestamp(),
  `id_user_tao` int(11) DEFAULT NULL COMMENT 'ID của admin/nhân viên tạo thanh toán'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `services`
--

CREATE TABLE `services` (
  `id_service` int(11) NOT NULL,
  `id_category` int(11) DEFAULT NULL COMMENT 'Khóa ngoại đến service_categories, cho biết dịch vụ này thuộc nhóm nào',
  `ten_service` varchar(255) NOT NULL COMMENT 'Tên dịch vụ chi tiết, VD: Massage Tinh Dầu Toàn Thân (60 phút)',
  `mo_ta_service` text DEFAULT NULL COMMENT 'Mô tả riêng cho dịch vụ chi tiết này (nếu cần)',
  `gia_tien` decimal(12,0) NOT NULL,
  `thoi_gian_uoc_tinh` int(11) DEFAULT NULL COMMENT 'Thời gian thực hiện bằng phút',
  `trang_thai` enum('Hoạt động','Tạm dừng','Ngừng cung cấp') NOT NULL DEFAULT 'Hoạt động',
  `ngay_tao` timestamp NOT NULL DEFAULT current_timestamp(),
  `ngay_cap_nhat` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Lưu các dịch vụ chi tiết có thể đặt lịch';

--
-- Đang đổ dữ liệu cho bảng `services`
--

INSERT INTO `services` (`id_service`, `id_category`, `ten_service`, `mo_ta_service`, `gia_tien`, `thoi_gian_uoc_tinh`, `trang_thai`, `ngay_tao`, `ngay_cap_nhat`) VALUES
(1, 2, 'Massage Tinh Dầu Toàn Thân (60 phút)', 'Thư giãn sâu với các loại tinh dầu thiên nhiên, giảm stress hiệu quả.', 450000, 60, 'Hoạt động', '2025-06-01 21:36:47', '2025-06-01 21:36:47'),
(2, 2, 'Massage Đá Nóng (60 phút)', 'Sử dụng đá nóng bazan giúp giải tỏa căng cơ, tăng cường lưu thông khí huyết.', 500000, 60, 'Hoạt động', '2025-06-01 21:36:47', '2025-06-01 21:36:47'),
(3, 2, 'Massage Chân (30 phút)', 'Tập trung vào các huyệt đạo ở lòng bàn chân, giúp giảm mệt mỏi, cải thiện giấc ngủ.', 200000, 30, 'Hoạt động', '2025-06-01 21:36:47', '2025-06-01 21:36:47'),
(4, 2, 'Massage Cổ – Vai – Gáy (30 phút)', 'Giảm đau nhức, giải tỏa căng thẳng cho vùng cổ, vai, gáy.', 250000, 30, 'Tạm dừng', '2025-06-01 21:36:47', '2025-06-02 18:32:22'),
(5, 2, 'Massage Thái Truyền Thống (90 phút)', 'Kỹ thuật massage cổ truyền của Thái Lan, kết hợp ấn huyệt và kéo giãn cơ thể.', 650000, 90, 'Hoạt động', '2025-06-01 21:36:47', '2025-06-01 21:36:47'),
(6, 2, 'Massage Bà Bầu (60 phút)', 'Liệu pháp massage nhẹ nhàng, an toàn, giúp mẹ bầu thư giãn, giảm phù nề.', 480000, 60, 'Hoạt động', '2025-06-01 21:36:47', '2025-06-01 21:36:47'),
(7, 3, 'Gội Đầu Dưỡng Sinh Cơ Bản (30 phút)', 'Làm sạch da đầu, kết hợp massage nhẹ nhàng giúp thư giãn tinh thần.', 150000, 30, 'Hoạt động', '2025-06-01 21:36:47', '2025-06-01 21:36:47'),
(8, 3, 'Gội Đầu Kèm Massage Vai Gáy (45 phút)', 'Thư giãn toàn diện từ da đầu đến vùng vai gáy, giảm mệt mỏi.', 250000, 45, 'Hoạt động', '2025-06-01 21:36:47', '2025-06-02 07:11:17'),
(9, 3, 'Gội Đầu Kèm Hấp Dưỡng (60 phút)', 'Phục hồi tóc hư tổn, cung cấp dưỡng chất cho mái tóc bóng khỏe và mềm mượt.', 250000, 60, 'Hoạt động', '2025-06-01 21:36:47', '2025-06-01 21:36:47'),
(10, 1, 'Làm Sạch Da Cơ Bản (60 phút)', 'Các bước làm sạch sâu, tẩy tế bào chết, hút dầu thừa và bã nhờn.', 350000, 60, 'Hoạt động', '2025-06-01 21:36:47', '2025-06-01 21:36:47'),
(11, 1, 'Điều Trị Mụn Chuyên Sâu (90 phút)', 'Liệu trình chuyên biệt cho da mụn, giúp làm dịu, kháng viêm và ngăn ngừa mụn tái phát.', 600000, 90, 'Hoạt động', '2025-06-01 21:36:47', '2025-06-01 21:36:47'),
(12, 6, 'Triệt Mép (Gói lẻ)', 'Gói 5 buổi: 600.000 VNĐ', 150000, 15, 'Hoạt động', '2025-06-01 21:36:47', '2025-06-01 21:36:47'),
(13, 6, 'Triệt Nách (Gói lẻ)', 'Gói 5 buổi: 800.000 VNĐ', 200000, 20, 'Hoạt động', '2025-06-01 21:36:47', '2025-06-01 21:36:47'),
(14, 6, 'Triệt Bikini (Gói lẻ)', 'Gói 5 buổi: 1.600.000 VNĐ', 400000, 30, 'Hoạt động', '2025-06-01 21:36:47', '2025-06-01 21:36:47'),
(15, 6, 'Triệt Chân (toàn bộ)', 'Gói 5 buổi: 2.800.000 VNĐ', 700000, 60, 'Hoạt động', '2025-06-01 21:36:47', '2025-06-01 21:36:47'),
(16, 6, 'Triệt Tay (toàn bộ)', 'Gói 5 buổi: 2.000.000 VNĐ', 500000, 45, 'Hoạt động', '2025-06-01 21:36:47', '2025-06-01 21:36:47'),
(17, 4, 'Phun Mày Ombre', NULL, 1800000, 90, 'Hoạt động', '2025-06-01 21:36:47', '2025-06-01 21:36:47'),
(18, 4, 'Điêu Khắc Chân Mày', NULL, 2500000, 120, 'Hoạt động', '2025-06-01 21:36:47', '2025-06-01 21:36:47'),
(19, 4, 'Phun Môi Collagen', NULL, 2000000, 120, 'Hoạt động', '2025-06-01 21:36:47', '2025-06-01 21:36:47'),
(20, 4, 'Phun Mí Mắt Tự Nhiên', NULL, 1200000, 60, 'Hoạt động', '2025-06-01 21:36:47', '2025-06-01 21:36:47'),
(21, 4, 'Dặm Lại Màu (sau 6 tháng)', NULL, 700000, 60, 'Hoạt động', '2025-06-01 21:36:47', '2025-06-01 21:36:47'),
(22, 7, 'Tắm Trắng Phi Thuyền (60 phút)', NULL, 800000, 60, 'Hoạt động', '2025-06-01 21:36:47', '2025-06-01 21:36:47'),
(23, 7, 'Ủ Dưỡng Trắng Da Body (45 phút)', NULL, 500000, 45, 'Hoạt động', '2025-06-01 21:36:47', '2025-06-01 21:36:47'),
(24, 7, 'Tẩy Tế Bào Chết Body (30 phút)', NULL, 300000, 30, 'Hoạt động', '2025-06-01 21:36:47', '2025-06-01 21:36:47'),
(25, 7, 'Combo Tắm Trắng + Ủ Dưỡng (90 phút)', NULL, 1100000, 90, 'Hoạt động', '2025-06-01 21:36:47', '2025-06-01 21:36:47'),
(26, 5, 'Sơn Gel Tay / Chân', 'Khoảng giá tùy theo độ phức tạp', 150000, 45, 'Hoạt động', '2025-06-01 21:36:47', '2025-06-01 21:36:47'),
(27, 5, 'Phá Gel', NULL, 50000, 20, 'Hoạt động', '2025-06-01 21:36:47', '2025-06-01 21:36:47'),
(28, 5, 'Sửa Móng Gãy / Sứt (1 móng)', NULL, 20000, 15, 'Hoạt động', '2025-06-01 21:36:47', '2025-06-01 21:36:47'),
(29, 5, 'Nối Móng (Tip / Form)', NULL, 300000, 90, 'Hoạt động', '2025-06-01 21:36:47', '2025-06-01 21:36:47'),
(30, 5, 'Đắp Gel / Đắp Bột', NULL, 300000, 90, 'Hoạt động', '2025-06-01 21:36:47', '2025-06-01 21:36:47'),
(31, 5, 'Nối Mi Classic', 'Tạo vẻ đẹp tự nhiên, từng sợi mi được nối tỉ mỉ.', 250000, 60, 'Hoạt động', '2025-06-01 21:36:47', '2025-06-01 21:36:47'),
(32, 5, 'Nối Mi Volume (2D – 6D)', 'Tạo hàng mi dày, cong vút và ấn tượng.', 300000, 90, 'Hoạt động', '2025-06-01 21:36:47', '2025-06-01 21:36:47'),
(33, 5, 'Nối Mi Katun', NULL, 350000, 90, 'Hoạt động', '2025-06-01 21:36:47', '2025-06-01 21:36:47'),
(34, 5, 'Nối Mi Baby Doll', NULL, 350000, 90, 'Hoạt động', '2025-06-01 21:36:47', '2025-06-01 21:36:47'),
(35, 5, 'Nối Mi Anime / Manga', NULL, 400000, 120, 'Hoạt động', '2025-06-01 21:36:47', '2025-06-01 21:36:47'),
(36, NULL, 'bcas', NULL, 300000, 30, 'Hoạt động', '2025-06-09 18:48:45', '2025-06-09 22:24:12');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `service_categories`
--

CREATE TABLE `service_categories` (
  `id_category` int(11) NOT NULL,
  `ten_category` varchar(255) NOT NULL COMMENT 'Tên nhóm dịch vụ chung, VD: Massage Thư Giãn',
  `mo_ta_ngan` text DEFAULT NULL COMMENT 'Mô tả ngắn hiển thị trên card dịch vụ',
  `mo_ta_chi_tiet` text DEFAULT NULL COMMENT 'Mô tả dài, có thể bao gồm giới thiệu về các dịch vụ con',
  `hinh_anh_url` varchar(500) DEFAULT NULL COMMENT 'Ảnh đại diện cho nhóm dịch vụ',
  `trang_thai` enum('Hoạt động','Tạm dừng','Ngừng cung cấp') NOT NULL DEFAULT 'Hoạt động',
  `ngay_tao` timestamp NOT NULL DEFAULT current_timestamp(),
  `ngay_cap_nhat` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Lưu các nhóm dịch vụ chính/dịch vụ chung';

--
-- Đang đổ dữ liệu cho bảng `service_categories`
--

INSERT INTO `service_categories` (`id_category`, `ten_category`, `mo_ta_ngan`, `mo_ta_chi_tiet`, `hinh_anh_url`, `trang_thai`, `ngay_tao`, `ngay_cap_nhat`) VALUES
(1, 'Chăm Sóc Da Chuyên Sâu', 'Làn da là tài sản quý giá, phản ánh sức khỏe và vẻ đẹp tổng thể. Tại LUXME-Spa, chúng tôi cung cấp các liệu trình chăm sóc da mặt chuyên sâu, được cá nhân hóa để phù hợp với từng loại da và nhu cầu riêng biệt. Từ việc làm sạch sâu, cấp ẩm, đến điều trị các vấn đề như mụn, nám, lão hóa, mỗi bước đều được thực hiện tỉ mỉ bởi đội ngũ chuyên viên giàu kinh nghiệm.', 'Làn da là tài sản quý giá, phản ánh sức khỏe và vẻ đẹp tổng thể. Tại Thu Thuy Beauty-Spa, chúng tôi cung cấp các liệu trình chăm sóc da mặt chuyên sâu, được cá nhân hóa để phù hợp với từng loại da và nhu cầu riêng biệt. Từ việc làm sạch sâu, cấp ẩm, đến điều trị các vấn đề như mụn, nám, lão hóa, mỗi bước đều được thực hiện tỉ mỉ bởi đội ngũ chuyên viên giàu kinh nghiệm.\r\n\r\nChúng tôi cam kết sử dụng mỹ phẩm cao cấp, chiết xuất từ thiên nhiên, an toàn và dịu nhẹ, kết hợp với công nghệ hiện đại để mang lại hiệu quả tối ưu, giúp bạn sở hữu làn da khỏe mạnh, tươi sáng và tràn đầy sức sống.\r\n\r\nQuy Trình Chăm Sóc Da Tiêu Chuẩn:\r\n   - Thăm khám và soi da để xác định chính xác tình trạng da.\r\n   - Làm sạch kép: Tẩy trang kỹ lưỡng và rửa mặt với sản phẩm phù hợp.\r\n   - Tẩy tế bào chết: Loại bỏ lớp da chết sần sùi, giúp da thông thoáng.\r\n   - Xông hơi thảo dược: Mở lỗ chân lông, thải độc tố và làm mềm da.\r\n   - Hút mụn cám và bã nhờn: Làm sạch sâu lỗ chân lông (nếu cần).\r\n   - Massage mặt chuyên nghiệp: Kích thích tuần hoàn máu, thư giãn cơ mặt, tăng độ đàn hồi.\r\n   - Đắp mặt nạ dưỡng chất: Cung cấp vitamin, khoáng chất, collagen tùy theo nhu cầu da.\r\n   - Sử dụng công nghệ hỗ trợ (ánh sáng sinh học, điện di tinh chất - tùy gói).\r\n   - Thoa toner, serum đặc trị, kem dưỡng và kem chống nắng.\r\n\r\nLợi ích: Làn da sạch sâu, mịn màng, giảm mụn, mờ thâm, đều màu, tăng độ ẩm và đàn hồi, ngăn ngừa lão hóa.', 'uploads/service_categories/anh19.jpg', 'Hoạt động', '2025-06-01 21:36:29', '2025-08-07 09:24:53'),
(2, 'Massage Thư Giãn', 'Giải tỏa mọi căng thẳng, phục hồi năng lượng và sự thư thái cho cơ thể và tâm hồn.', 'Cuộc sống hiện đại với nhiều áp lực dễ khiến cơ thể mệt mỏi và tinh thần căng thẳng. Dịch vụ massage &amp; thư giãn tại Thu Thuy Beauty-Spa được thiết kế để giúp bạn giải tỏa mọi ưu phiền, phục hồi năng lượng và tìm lại sự cân bằng. Với không gian yên tĩnh, hương thơm tinh dầu dịu nhẹ và kỹ thuật massage điêu luyện từ các chuyên viên, bạn sẽ được đắm mình trong những phút giây thư thái tuyệt đối.\r\n\r\nMỗi liệu pháp massage đều nhằm mục đích khai thông huyệt đạo, làm mềm cơ bắp, cải thiện tuần hoàn máu và mang lại cảm giác sảng khoái, nhẹ nhõm.\r\nCác Loại Hình Massage Nổi Bật:\r\n- Massage Thụy Điển: Kỹ thuật xoa bóp nhẹ nhàng, uyển chuyển giúp thư giãn toàn thân, giảm căng thẳng.\r\n- Massage Đá Nóng: Sử dụng đá núi lửa ấm nóng đặt lên các huyệt đạo, giúp giải tỏa tắc nghẽn, làm ấm cơ thể và thư giãn sâu.\r\n- Massage Tinh Dầu (Aroma): Kết hợp động tác massage với hương thơm tinh dầu thiên nhiên giúp cân bằng cảm xúc, giảm stress.\r\n- Massage Thái Cổ Truyền: Các động tác kéo giãn, ấn huyệt mạnh mẽ giúp tăng cường sự dẻo dai, linh hoạt cho cơ thể.\r\n- Massage Cổ Vai Gáy Chuyên Sâu: Tập trung vào vùng cổ, vai, gáy giúp giảm đau mỏi do làm việc văn phòng hoặc căng thẳng.\r\n- Massage Chân (Foot Massage): Kích thích các huyệt đạo ở lòng bàn chân, giúp thư giãn và cải thiện sức khỏe tổng thể. \r\n\r\nLợi ích: Giảm căng thẳng, mệt mỏi, cải thiện giấc ngủ, giảm đau nhức cơ bắp, tăng cường tuần hoàn máu, phục hồi năng lượng.', 'uploads/service_categories/anh23.jpg', 'Hoạt động', '2025-06-01 21:36:29', '2025-06-09 22:34:52'),
(3, 'Gội Đầu Thư Giãn', 'Kết hợp gội sạch, massage đầu cổ vai gáy, mang lại cảm giác sảng khoái và mái tóc bồng bềnh.', 'Gội đầu dưỡng sinh không chỉ đơn thuần là làm sạch tóc mà còn là một liệu pháp trị liệu toàn diện cho vùng đầu, cổ, vai, gáy. Tại Thu Thuy Beauty-Spa, chúng tôi sử dụng các loại dầu gội, dầu xả chiết xuất từ thảo dược thiên nhiên quý hiếm, kết hợp với kỹ thuật massage, bấm huyệt chuyên nghiệp được kế thừa từ y học cổ truyền.\r\n\r\nLiệu trình giúp làm sạch sâu da đầu, loại bỏ gàu và bã nhờn, đồng thời kích thích tuần hoàn máu, giảm căng thẳng, đau đầu, cải thiện chất lượng giấc ngủ và nuôi dưỡng mái tóc chắc khỏe, mềm mượt từ gốc đến ngọn.\r\n\r\nTrải Nghiệm Gội Đầu Dưỡng Sinh Bao Gồm:\r\n- Massage khô vùng đầu, cổ, vai, gáy để khai thông huyệt đạo.\r\n- Gội sạch với nước thảo dược nấu theo công thức độc quyền.\r\n- Ủ tóc với mặt nạ dưỡng chất từ thiên nhiên.\r\n- Massage chuyên sâu vùng đầu trong quá trình gội và xả.\r\n- Massage thư giãn vùng cổ, vai, gáy, tay.\r\n- Xả sạch và sấy khô tóc.\r\n\r\nLợi ích: Da đầu sạch khỏe, giảm gàu, ngứa, tóc chắc khỏe, bóng mượt, giảm rụng tóc, thư giãn tinh thần, giảm stress, cải thiện giấc ngủ.', 'uploads/service_categories/anh25.jpg', 'Hoạt động', '2025-06-01 21:36:29', '2025-06-09 22:37:30'),
(4, 'Phun Xăm Thẩm Mỹ', 'Kiến tạo đường nét mày, môi, mí sắc sảo, tự nhiên và bền đẹp theo thời gian.', '- Điêu Khắc/Phun Mày Ombre/Shading: Tạo dáng chân mày hoàn hảo, sợi mày tự nhiên như thật hoặc hiệu ứng chuyển màu mềm mại, phù hợp với xu hướng hiện đại. Khắc phục tình trạng mày thưa, nhạt màu, thiếu đuôi.\r\n- Phun Môi Collagen/Môi Pha Lê/Môi Candy Lips: Khử thâm môi, tái tạo sắc tố môi hồng hào, tươi tắn tự nhiên. Công nghệ phun môi hiện đại giúp môi căng mọng, quyến rũ mà không gây đau, không sưng.\r\n- Phun Mí Mở Tròng/Mí Eyeliner: Tạo đường viền mí mắt sắc nét, giúp đôi mắt to tròn, long lanh và có chiều sâu hơn mà không cần kẻ mắt mỗi ngày\r\n\r\nƯu điểm vượt trội: An toàn tuyệt đối, không đau, không sưng (hoặc sưng rất nhẹ), màu sắc tự nhiên, bền màu theo thời gian, dụng cụ vô trùng riêng biệt cho mỗi khách hàng.', 'uploads/service_categories/anh26.jpg', 'Hoạt động', '2025-06-01 21:36:29', '2025-06-09 22:42:22'),
(5, 'Nail &amp; Mi Nghệ Thuật', 'Sáng tạo bộ móng tay/chân ấn tượng và hàng mi cong vút, quyến rũ thu hút mọi ánh nhìn.', 'Đôi bàn tay, bàn chân được chăm sóc kỹ lưỡng và hàng mi cong vút là điểm nhấn không thể thiếu cho vẻ ngoài cuốn hút. Tại Thu Thuy Beauty-Spa, chúng tôi mang đến các dịch vụ nail và mi chuyên nghiệp, sử dụng sản phẩm chất lượng cao và luôn cập nhật những xu hướng mới nhất.\r\n\r\nHãy để các chuyên viên tài năng của chúng tôi biến hóa, giúp bạn tự tin tỏa sáng trong mọi khoảnh khắc.\r\n\r\nDịch Vụ Nail:\r\n- Chăm sóc móng cơ bản: Cắt da, dũa móng, tạo form, dưỡng móng.\r\n- Sơn thường, sơn gel cao cấp: Đa dạng màu sắc, bền đẹp, bóng mượt.\r\n- Đắp bột, đắp gel, úp móng: Tạo độ dài và form móng theo ý muốn.\r\n- Vẽ móng nghệ thuật, đính đá, charm: Sáng tạo không giới hạn với những mẫu nail độc đáo, ấn tượng.\r\n- Chăm sóc da tay, chân: Tẩy tế bào chết, massage, paraffin giúp da mềm mại, mịn màng.\r\nDịch Vụ Nối Mi:\r\n- Nối mi Classic (One by One): Tạo hàng mi tự nhiên, nhẹ nhàng, từng sợi mi giả được gắn tỉ mỉ vào từng sợi mi thật.\r\n- Nối mi Volume (2D, 3D, 4D, 5D,...): Tạo độ dày và cong ấn tượng cho hàng mi, phù hợp với những ai yêu thích vẻ đẹp quyến rũ, sắc sảo.\r\n- Nối mi Katun, mi Thiết Kế: Sáng tạo kiểu mi độc đáo theo phong cách riêng của bạn.\r\n- Uốn mi Collagen/Keratin: Giúp hàng mi cong vút tự nhiên mà không cần nối, đồng thời dưỡng mi chắc khỏe.\r\n- Dặm mi, tháo mi an toàn.', 'uploads/service_categories/anh27.jpg', 'Hoạt động', '2025-06-01 21:36:29', '2025-06-09 22:40:20'),
(6, 'Triệt Lông Công Nghệ Cao', 'Loại bỏ vi-ô-lông hiệu quả, an toàn, mang lại làn da mịn màng, tự tin.', 'Nói lời tạm biệt với những sợi lông không mong muốn và trải nghiệm sự tự tin với làn da mịn màng không tì vết. Thu Thuy Beauty-Spa ứng dụng các công nghệ triệt lông tiên tiến nhất hiện nay như Diode Laser, OPT SHR, đảm bảo mang lại hiệu quả vượt trội, an toàn và thoải mái tối đa cho khách hàng.\r\n\r\nCông nghệ của chúng tôi tác động trực tiếp vào nang lông, ngăn chặn nguồn dinh dưỡng nuôi lông, khiến lông yếu dần và rụng tự nhiên, đồng thời ngăn lông mọc trở lại.\r\n\r\nƯu Điểm Của Triệt Lông Công Nghệ Cao tại Thu Thuy Spa:\r\n- Hiệu quả cao: Loại bỏ đến 90-98% lông sau liệu trình.\r\n- An toàn tuyệt đối: Không gây đau rát, bỏng rộp hay tổn thương da. Phù hợp với mọi loại da, kể cả da nhạy cảm.\r\n- Nhanh chóng: Thời gian thực hiện mỗi buổi ngắn, tiết kiệm thời gian.\r\n- Không chỉ triệt lông: Công nghệ còn giúp se khít lỗ chân lông, làm sáng vùng da điều trị, giảm tình trạng viêm nang lông.\r\n- Liệu trình cá nhân hóa: Tư vấn và xây dựng liệu trình phù hợp với tình trạng lông và cơ địa của từng khách hàng.\r\n- Không cần nghỉ dưỡng: Khách hàng có thể sinh hoạt bình thường ngay sau khi triệt lông.\r\nCác vùng triệt lông phổ biến: Nách, tay, chân, bikini, mép, mặt, lưng, bụng...', 'uploads/service_categories/anh35.jpg', 'Hoạt động', '2025-06-01 21:36:29', '2025-06-09 22:40:48'),
(7, 'Tắm Trắng / Ủ Dưỡng Body', 'Liệu trình giúp loại bỏ tế bào chết, nuôi dưỡng làn da toàn thân trắng sáng, mịn màng và đều màu.', 'Bạn đang lo lắng vì làn da sạm màu, thiếu sức sống? Hãy để dịch vụ tắm trắng toàn thân tại Thu Thủy Spa giúp bạn tái sinh làn da mịn màng, tươi sáng một cách an toàn và hiệu quả.\r\n\r\n Với liệu trình tắm trắng độc quyền kết hợp từ thiên nhiên và công nghệ hiện đại, chúng tôi cam kết:\r\n- Làm sáng da đều màu từ sâu bên trong\r\n- Loại bỏ tế bào chết, tái tạo làn da mới\r\n- Cung cấp dưỡng chất giúp da khỏe và chống lão hóa\r\n\r\nQuy trình bao gồm:\r\n- Tẩy tế bào chết toàn thân giúp da sạch sâu và mềm mại\r\n- Xông hơi thải độc hỗ trợ giãn nở lỗ chân lông\r\n- Ủ trắng với hỗn hợp sữa non, collagen, ngọc trai...\r\n- Dưỡng da bằng kem đặc trị giúp duy trì độ trắng hồng tự nhiên\r\n- Khóa ẩm và bảo vệ da với kem dưỡng phù hợp từng loại da', 'uploads/service_categories/anh17.jpg', 'Hoạt động', '2025-06-01 21:36:29', '2025-06-09 22:52:30');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `settings`
--

CREATE TABLE `settings` (
  `setting_key` varchar(255) NOT NULL,
  `setting_value` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `settings`
--

INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('address', '123 Đường ABC, Phường XYZ, Quận 1, TP.HCM'),
('email', 'thaibao501@gmail.com'),
('facebook_link', 'https://www.facebook.com/tthuy501?mibextid=wwXIfr&amp;amp;rdid=9wZouH6otOIWB3aw&amp;amp;share_url=https%3A%2F%2Fwww.facebook.com%2Fshare%2F16RRW7eWQr%2F%3Fmibextid%3DwwXIfr'),
('hotline', '0779519179'),
('instagram_link', 'https://instagram.com'),
('logo_url', 'uploads/settings/logospa.jpg'),
('spa_name', 'LUXMEN SPA'),
('tiktok_link', 'https://tiktok.com'),
('zalo_link', 'https://zalo.com');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `users`
--

CREATE TABLE `users` (
  `id_user` int(11) NOT NULL,
  `ho_ten` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `so_dien_thoai` varchar(20) DEFAULT NULL,
  `mat_khau` varchar(255) NOT NULL,
  `role` enum('customer','admin','staff') NOT NULL DEFAULT 'customer',
  `anh_dai_dien` varchar(255) DEFAULT 'default_avatar.png',
  `trang_thai_online` tinyint(1) DEFAULT 0,
  `lan_cuoi_online` timestamp NULL DEFAULT NULL,
  `ngay_tao` timestamp NOT NULL DEFAULT current_timestamp(),
  `ngay_cap_nhat` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `users`
--

INSERT INTO `users` (`id_user`, `ho_ten`, `email`, `so_dien_thoai`, `mat_khau`, `role`, `anh_dai_dien`, `trang_thai_online`, `lan_cuoi_online`, `ngay_tao`, `ngay_cap_nhat`, `is_active`) VALUES
(1, 'Nguyễn Thu Trang', 'trangthunguyen23122004@gmail.com', '0814868859', '$2y$10$TwlIddBWBr0.aAvSuJBpkOiXoGMpDdJN.4kdylZ3ahs/bOGAB9EJe', 'customer', 'default_avatar.png', 0, NULL, '2025-05-30 06:45:06', '2025-05-30 06:45:06', 1),
(2, 'Trần Tuấn Văn', 'tuanvan@gmail.com', '0913592304', '$2y$10$6sYh7T7i7FZY19lWwa7pQOhgNtZ9YAZlzhdu4leC7joUdyy1sNTxO', 'customer', 'default_avatar.png', 0, NULL, '2025-05-30 20:11:32', '2025-05-30 20:11:32', 1),
(3, 'Nguyễn Thị Quỳnh Anh', 'quynhanh@gmail.com', '0384123456', '$2y$10$.xaYMxCnuwAifDv/j2ABKe2ZgTLLRQBHLJxnT7M6OMVjf60cE9ETC', 'customer', 'default_avatar.png', 0, NULL, '2025-06-02 18:50:29', '2025-06-02 18:50:29', 1),
(4, 'admin4', 'admin4@gmail.com', NULL, '$2y$10$xGqu92QYNG4Hm5.VJEgc8e4/b68KdacJ71NqSnT2CnMycL1MSEXDa', 'admin', 'default_avatar.png', 0, NULL, '2025-06-08 03:21:46', '2025-08-06 13:47:17', 1),
(5, 'admin1', 'admin1@gmail.con', NULL, '$2y$10$xGqu92QYNG4Hm5.VJEgc8e4/b68KdacJ71NqSnT2CnMycL1MSEXDa\r\n', 'admin', 'default_avatar.png', 0, NULL, '2025-06-08 03:21:46', '2025-08-06 13:45:45', 1),
(6, 'admin2', 'admin2@gmail.con', NULL, '$2y$10$qtJvpZW1o4AO0XtEXN3cz.OWANaMqraSNalvMWc5BJmw68M2IdmX.', 'admin', 'default_avatar.png', 0, NULL, '2025-06-08 03:21:46', '2025-06-08 03:21:46', 1),
(7, 'admin3', 'admin3@gmail.com', NULL, '$2y$10$SVBqHK4XQ2Ax/x/.aPvM1ul4/bVSUNXu1S.Row4qU1R39Tp/Z1mn', 'admin', 'default_avatar.png', 0, NULL, '2025-06-08 03:21:46', '2025-06-09 12:21:25', 1),
(11, 'Nguyễn Hữu Quân', 'quan@gmail.com', '0123456789', '$2y$10$5qqSPRTnMq/BsXmMFOSA7.tL5zcIZBf9FwBtgiwItHsRUWk8SKsLa', 'customer', 'default_avatar.png', 0, NULL, '2025-06-08 04:31:39', '2025-06-08 04:31:39', 1),
(12, 'Nguyễn Đỗ Ngọc Hân', 'han@gmail.com', '0111111111', '$2y$10$vvLeVmL05yjo3JzKdD/EA.RKz1Zof/q4elNGmc/K9T.QksdYKYI9G', 'customer', 'default_avatar.png', 0, NULL, '2025-06-08 04:33:43', '2025-06-08 04:33:43', 1),
(13, 'thao12', 'thao12@gmail.com', '0384639102', '$2y$10$2EzW1e5.kdXZYslKC91f4OXgjd37Q0qHPo3ozdd0GS3QDIv4BngvW', 'customer', 'default_avatar.png', 0, NULL, '2025-06-08 10:50:23', '2025-06-08 10:50:23', 1),
(14, 'Super Admin', 'superadmin@gmail.com', NULL, '$2y$10$w.VbE2/R/.5w8j1Yt6gK9.uD9y3oA0Jz5v.I3vIq6lXy2o8g5G3C.', 'admin', 'default_avatar.png', 0, NULL, '2025-06-08 17:03:11', '2025-06-08 17:03:11', 1),
(15, 'Trần Văn B', 'b@gmail.com', '09865435334', '$2y$10$vPr3/8uX5tmm032vcLmwgurR9.H5LE1seQD.kK8z88XC10S1VRWpO', 'customer', 'default_avatar.png', 0, NULL, '2025-06-09 11:02:14', '2025-06-09 11:02:14', 1),
(16, 'Đỗ Thị Thoa', 'thoa@gmail.com', '0814567348', '$2y$10$56SpoxVzVoGqteEmT8b0l.HZdCQBY56volYTzDJvNJwSb8R.IVuG2', 'customer', 'default_avatar.png', 0, NULL, '2025-06-09 12:29:28', '2025-06-09 12:29:28', 1),
(17, 'Nguyễn Văn Huy', 'huy@gmail.com', '0913592622', '$2y$10$Db9H7J.6B4m8P.ff4nB/3uP1M9p3rfIEnFlVaXMDQ8PJBmYWWUjjO', 'customer', 'default_avatar.png', 0, NULL, '2025-06-09 13:01:41', '2025-06-09 13:01:41', 1),
(18, 'Nguyễn Thanh Vinh', 'vinh@gmail.com', '0932452341', '$2y$10$Rl.QBmtBMWDtJoW91tk/De/clw8ZXmkFVgtoj57smGGUr9kUIi0Ta', 'customer', 'default_avatar.png', 0, NULL, '2025-06-09 17:49:00', '2025-06-09 17:49:00', 1),
(19, 'Nguyễn Thành Trung', 'trung@gmail.com', '047219357', '$2y$10$Hi8x2ghm5D1pKfvwup6TvOinIYNgLzWs2Fww6yPncHfieteg/DAVO', 'customer', 'default_avatar.png', 0, NULL, '2025-06-09 18:41:24', '2025-06-09 18:41:24', 1),
(20, 'Nguyễn Quốc Cường', 'cuong@gmail.com', '0193792342', '$2y$10$377.EbNA/WlbF4RTiUH.A.mzqkv3zCLaDBimLfrep61HqRg6R.Sc2', 'customer', 'default_avatar.png', 0, NULL, '2025-06-10 00:40:47', '2025-06-10 00:40:47', 1),
(21, 'Nguyễn Thu Hà', 'ha@gmail.com', '025679541', '$2y$10$Nh486nnKVgGtv/G.fZNRi.Ic/w9kPR6bhfHIRLbOIRM3rBqBGTZ9G', 'customer', 'default_avatar.png', 0, NULL, '2025-06-10 00:42:42', '2025-06-10 00:42:42', 1),
(22, 'Nguyễn Việt Hà', 'vha@gmail.com', '012463452', '$2y$10$mic1dQ1bAwCBKniZ3cinLe0vkY7Hu5J5eOPciTzb1J6PTU2z4qo3S', 'customer', 'default_avatar.png', 0, NULL, '2025-06-10 06:35:32', '2025-06-10 06:35:32', 1),
(23, 'ADMIN111', 'ADMIN111@gmail.com', '0357884512', 'admin111', 'customer', 'default_avatar.png', 0, NULL, '2025-08-05 14:23:56', '2025-08-05 14:23:56', 1),
(24, 'nguyen van a', 'bao@gmail.com', '0265874561', '$2y$10$nUTtcpoezQic8d6zSxnXXO0f8QQhnWiXt1pl1KwYQoX1U5qS67zpS', 'customer', 'default_avatar.png', 0, NULL, '2025-08-05 14:40:22', '2025-08-05 14:40:22', 1),
(25, 'Admin mới', 'admin999@gmail.com', NULL, '$2y$10$RmpCFfNOMtWzJcVg3GpGleqCzFdkQv2tBDF9YvWv3OZoZp49MytNi', 'admin', 'default_avatar.png', 0, NULL, '2025-08-06 07:41:25', '2025-08-06 07:41:25', 1),
(27, 'lo thai bao', 'baojk@gmail.com', '0569874452', '$2y$10$RmpCFfNOMtWzJcVg3GpGleqCzFdkQv2tBDF9YvWv3OZoZp49MytNi\r\n', 'admin', 'default_avatar.png', 0, NULL, '2025-08-06 07:48:57', '2025-08-06 07:48:57', 1),
(28, 'nguyen van c', 'c@gmail.com', '0235447895', '$2y$10$gfucJj0fMXExhb3Ic8zKZu18qgL4B.q03v8YWKm7XvtQdpOsCL4YC', 'customer', 'default_avatar.png', 0, NULL, '2025-08-06 14:26:39', '2025-08-06 14:26:39', 1);

--
-- Chỉ mục cho các bảng đã đổ
--

--
-- Chỉ mục cho bảng `ca_lam_viec`
--
ALTER TABLE `ca_lam_viec`
  ADD PRIMARY KEY (`id_ca_lam_viec`),
  ADD KEY `idx_calamviec_nhanvien_ngay` (`id_nhanvien`,`ngay_lam`);

--
-- Chỉ mục cho bảng `chat_conversations`
--
ALTER TABLE `chat_conversations`
  ADD PRIMARY KEY (`id_conversation`),
  ADD KEY `last_message_sender_id` (`last_message_sender_id`),
  ADD KEY `idx_conv_customer_id` (`customer_user_id`),
  ADD KEY `idx_conv_admin_id` (`admin_user_id`),
  ADD KEY `idx_conv_status` (`status`),
  ADD KEY `idx_conv_last_message_time` (`last_message_time`),
  ADD KEY `fk_conv_last_message` (`last_message_id`);

--
-- Chỉ mục cho bảng `chat_messages`
--
ALTER TABLE `chat_messages`
  ADD PRIMARY KEY (`id_message`),
  ADD KEY `idx_msg_conversation_id` (`conversation_id`),
  ADD KEY `idx_msg_sender_id` (`sender_id`),
  ADD KEY `idx_msg_timestamp` (`timestamp`);

--
-- Chỉ mục cho bảng `combo_packages`
--
ALTER TABLE `combo_packages`
  ADD PRIMARY KEY (`id_combo`),
  ADD UNIQUE KEY `uk_ten_combo_package` (`ten_combo`);

--
-- Chỉ mục cho bảng `combo_services`
--
ALTER TABLE `combo_services`
  ADD PRIMARY KEY (`id_combo_service`),
  ADD UNIQUE KEY `uk_combo_service_item_link` (`id_combo`,`id_service`),
  ADD KEY `id_service` (`id_service`);

--
-- Chỉ mục cho bảng `datlich`
--
ALTER TABLE `datlich`
  ADD PRIMARY KEY (`id_datlich`),
  ADD KEY `id_user_dat_lich` (`id_user_dat_lich`),
  ADD KEY `id_khachhang_vang_lai` (`id_khachhang_vang_lai`),
  ADD KEY `id_service_dat` (`id_service_dat`),
  ADD KEY `idx_datlich_ngayhen` (`ngay_hen`),
  ADD KEY `idx_nhanvien_ngayhen` (`id_nhanvien_phutrach`,`ngay_hen`);

--
-- Chỉ mục cho bảng `khachhang`
--
ALTER TABLE `khachhang`
  ADD PRIMARY KEY (`id_khachhang`),
  ADD UNIQUE KEY `uk_kh_so_dien_thoai` (`so_dien_thoai`),
  ADD UNIQUE KEY `uk_kh_email` (`email`),
  ADD KEY `id_user_lien_ket` (`id_user_lien_ket`);

--
-- Chỉ mục cho bảng `nhanvien`
--
ALTER TABLE `nhanvien`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ma_nv` (`ma_nv`);

--
-- Chỉ mục cho bảng `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id_payment`),
  ADD UNIQUE KEY `uk_id_datlich` (`id_datlich`),
  ADD KEY `fk_payment_user` (`id_user_tao`);

--
-- Chỉ mục cho bảng `services`
--
ALTER TABLE `services`
  ADD PRIMARY KEY (`id_service`),
  ADD KEY `id_category` (`id_category`);

--
-- Chỉ mục cho bảng `service_categories`
--
ALTER TABLE `service_categories`
  ADD PRIMARY KEY (`id_category`),
  ADD UNIQUE KEY `uk_ten_category` (`ten_category`);

--
-- Chỉ mục cho bảng `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- Chỉ mục cho bảng `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `uk_email` (`email`),
  ADD UNIQUE KEY `uk_so_dien_thoai` (`so_dien_thoai`),
  ADD KEY `idx_role` (`role`),
  ADD KEY `idx_trang_thai_online` (`trang_thai_online`);

--
-- AUTO_INCREMENT cho các bảng đã đổ
--

--
-- AUTO_INCREMENT cho bảng `ca_lam_viec`
--
ALTER TABLE `ca_lam_viec`
  MODIFY `id_ca_lam_viec` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `chat_conversations`
--
ALTER TABLE `chat_conversations`
  MODIFY `id_conversation` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT cho bảng `chat_messages`
--
ALTER TABLE `chat_messages`
  MODIFY `id_message` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=61;

--
-- AUTO_INCREMENT cho bảng `combo_packages`
--
ALTER TABLE `combo_packages`
  MODIFY `id_combo` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT cho bảng `combo_services`
--
ALTER TABLE `combo_services`
  MODIFY `id_combo_service` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT cho bảng `datlich`
--
ALTER TABLE `datlich`
  MODIFY `id_datlich` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT cho bảng `khachhang`
--
ALTER TABLE `khachhang`
  MODIFY `id_khachhang` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT cho bảng `nhanvien`
--
ALTER TABLE `nhanvien`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT cho bảng `payments`
--
ALTER TABLE `payments`
  MODIFY `id_payment` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `services`
--
ALTER TABLE `services`
  MODIFY `id_service` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT cho bảng `service_categories`
--
ALTER TABLE `service_categories`
  MODIFY `id_category` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT cho bảng `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- Các ràng buộc cho các bảng đã đổ
--

--
-- Các ràng buộc cho bảng `ca_lam_viec`
--
ALTER TABLE `ca_lam_viec`
  ADD CONSTRAINT `fk_calamviec_nhanvien` FOREIGN KEY (`id_nhanvien`) REFERENCES `nhanvien` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `chat_conversations`
--
ALTER TABLE `chat_conversations`
  ADD CONSTRAINT `chat_conversations_ibfk_1` FOREIGN KEY (`customer_user_id`) REFERENCES `users` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `chat_conversations_ibfk_2` FOREIGN KEY (`admin_user_id`) REFERENCES `users` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `chat_conversations_ibfk_3` FOREIGN KEY (`last_message_sender_id`) REFERENCES `users` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_conv_last_message` FOREIGN KEY (`last_message_id`) REFERENCES `chat_messages` (`id_message`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `chat_messages`
--
ALTER TABLE `chat_messages`
  ADD CONSTRAINT `chat_messages_ibfk_1` FOREIGN KEY (`conversation_id`) REFERENCES `chat_conversations` (`id_conversation`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `chat_messages_ibfk_2` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `combo_services`
--
ALTER TABLE `combo_services`
  ADD CONSTRAINT `combo_services_ibfk_1` FOREIGN KEY (`id_combo`) REFERENCES `combo_packages` (`id_combo`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `combo_services_ibfk_2` FOREIGN KEY (`id_service`) REFERENCES `services` (`id_service`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `datlich`
--
ALTER TABLE `datlich`
  ADD CONSTRAINT `datlich_ibfk_1` FOREIGN KEY (`id_user_dat_lich`) REFERENCES `users` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `datlich_ibfk_2` FOREIGN KEY (`id_khachhang_vang_lai`) REFERENCES `khachhang` (`id_khachhang`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `datlich_ibfk_3` FOREIGN KEY (`id_service_dat`) REFERENCES `services` (`id_service`) ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `khachhang`
--
ALTER TABLE `khachhang`
  ADD CONSTRAINT `khachhang_ibfk_1` FOREIGN KEY (`id_user_lien_ket`) REFERENCES `users` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_payment_datlich` FOREIGN KEY (`id_datlich`) REFERENCES `datlich` (`id_datlich`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_payment_user` FOREIGN KEY (`id_user_tao`) REFERENCES `users` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `services`
--
ALTER TABLE `services`
  ADD CONSTRAINT `services_ibfk_1` FOREIGN KEY (`id_category`) REFERENCES `service_categories` (`id_category`) ON DELETE SET NULL ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
