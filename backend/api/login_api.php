<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

header("Content-Type: application/json; charset=UTF-8");
// ... các header khác ...

define('BACKEND_ROOT', dirname(__DIR__));

try {
    require_once BACKEND_ROOT . '/config/db.php';
    require_once BACKEND_ROOT . '/models/UserModel.php';
    // Tạm thời comment dòng này để test
    // require_once BACKEND_ROOT . '/models/ChatModel.php'; 
    require_once BACKEND_ROOT . '/controllers/AuthController.php';
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([ 'status' => false, 'message' => 'Lỗi nạp file: ' . $e->getMessage() ]);
    exit();
}

try {
    $database = new Database();
    $db = $database->getConnection();

    if (!$db) {
        throw new Exception("Lỗi kết nối CSDL.");
    }
    
    $authController = new AuthController($db);
    $data = json_decode(file_get_contents("php://input"), true);
    
    if (!is_array($data)) {
        throw new Exception("Dữ liệu không hợp lệ.");
    }

    $result = $authController->loginUser($data);
    echo json_encode($result, JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([ 'status' => false, 'message' => 'Lỗi thực thi: ' . $e->getMessage() ]);
}
?>