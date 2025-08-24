<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

echo "<h1>Kiểm tra nạp file</h1>";

define('BACKEND_ROOT', dirname(__DIR__));

echo "<p>Đường dẫn gốc của backend: " . BACKEND_ROOT . "</p>";

try {
    echo "<p>Đang thử nạp config/db.php... ";
    require_once BACKEND_ROOT . '/config/db.php';
    echo "<b>Thành công!</b></p>";

    echo "<p>Đang thử nạp models/UserModel.php... ";
    require_once BACKEND_ROOT . '/models/UserModel.php';
    echo "<b>Thành công!</b></p>";
    
    echo "<p>Đang thử nạp models/ChatModel.php... ";
    require_once BACKEND_ROOT . '/models/ChatModel.php';
    echo "<b>Thành công!</b></p>";

    echo "<p>Đang thử nạp controllers/AuthController.php... ";
    require_once BACKEND_ROOT . '/controllers/AuthController.php';
    echo "<b>Thành công!</b></p>";

    echo "<h2>Tất cả các file đã được nạp thành công!</h2>";

} catch (Throwable $e) {
    echo "<h2 style='color:red;'>GẶP LỖI NGHIÊM TRỌNG!</h2>";
    echo "<p><b>Thông báo:</b> " . $e->getMessage() . "</p>";
    echo "<p><b>File:</b> " . $e->getFile() . "</p>";
    echo "<p><b>Dòng:</b> " . $e->getLine() . "</p>";
}
?>