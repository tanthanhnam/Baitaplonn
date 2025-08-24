<?php
// Nhập mật khẩu bạn muốn sử dụng ở đây
$plainPassword = '123456'; // Hoặc bất kỳ mật khẩu nào bạn muốn đặt

// Mã hóa mật khẩu
$hashedPassword = password_hash($plainPassword, PASSWORD_DEFAULT);

// In ra chuỗi đã mã hóa để bạn sao chép
echo "Mật khẩu gốc: " . $plainPassword . "<br>";
echo "Mật khẩu đã mã hóa (sao chép chuỗi này):<br>";
echo $hashedPassword;
?>