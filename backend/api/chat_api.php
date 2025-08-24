<?php
// File: backend/api/chat_api.php

// Tạm thời bật lỗi để debug, sau khi sửa xong có thể tắt đi
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Thiết lập các header cho CORS và session
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Credentials: true");

// Xử lý preflight request của CORS
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Bắt đầu session để có thể đọc được `$_SESSION`
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// === NẠP CÁC FILE CẦN THIẾT ===
// Sử dụng __DIR__ để đảm bảo đường dẫn luôn đúng
try {
    require_once __DIR__ . '/../config/db.php';
    require_once __DIR__ . '/../models/ChatModel.php';
    require_once __DIR__ . '/../models/UserModel.php'; // Rất quan trọng
    require_once __DIR__ . '/../controllers/ChatController.php';

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => false, 'message' => 'Lỗi hệ thống: Không thể nạp các file cần thiết.']);
    error_log("FATAL in chat_api.php: Could not require files. " . $e->getMessage());
    exit();
}


// === XỬ LÝ REQUEST ===
try {
    $database = new Database();
    $db = $database->getConnection();

    // Khởi tạo và gọi controller
    $controller = new ChatController($db);
    $controller->handleRequest();

} catch (Throwable $e) {
    // Ghi lỗi và trả về lỗi 500 nếu có bất kỳ vấn đề nào trong quá trình xử lý
    error_log("API Error in chat_api.php: " . $e->getMessage() . " on line " . $e->getLine());
    http_response_code(500);
    echo json_encode(['status' => false, 'message' => 'Lỗi hệ thống máy chủ, vui lòng thử lại sau.']);
}
?>