<?php
// Đảm bảo đường dẫn này đúng từ vị trí file test_db_connection.php
require_once 'db.php';

echo "<h1>Kiểm tra kết nối Database</h1>";

$database = new Database();
$db = $database->getConnection();

if ($db) {
    echo "<p style='color: green;'>Kết nối đến database THÀNH CÔNG!</p>";
    // Bạn có thể thử một truy vấn đơn giản nếu muốn
    try {
        $stmt = $db->query("SELECT @@version"); // Lấy phiên bản MySQL
        $version = $stmt->fetchColumn();
        echo "<p>Phiên bản MySQL Server: " . $version . "</p>";

        // Kiểm tra xem bảng DichVu có tồn tại không
        $stmt_table_check = $db->query("SHOW TABLES LIKE 'services'");
        if ($stmt_table_check->rowCount() > 0) {
            echo "<p style='color: green;'>Bảng 'DichVu' tồn tại trong database.</p>";
        } else {
            echo "<p style='color: red;'>LỖI: Bảng 'DichVu' KHÔNG tồn tại trong database.</p>";
        }

    } catch (PDOException $e) {
        echo "<p style='color: red;'>Lỗi khi truy vấn: " . $e->getMessage() . "</p>";
    }
} else {
    echo "<p style='color: red;'>Kết nối đến database THẤT BẠI!</p>";
    echo "<p>Vui lòng kiểm tra lại thông tin cấu hình trong <strong>backend/config/database.php</strong>:</p>";
    echo "<ul>";
    // Giả sử các thuộc tính là public để test, hoặc bạn cần getter
    // echo "<li>Host: " . $database->host . "</li>"; // Cần getter nếu private
    // echo "<li>DB Name: " . $database->db_name . "</li>";
    // echo "<li>Username: " . $database->username . "</li>";
    echo "<li>Hãy chắc chắn rằng tên database, username, password là chính xác.</li>";
    echo "<li>MySQL server (trong XAMPP) đã được khởi động chưa?</li>";
    echo "</ul>";
}
?>