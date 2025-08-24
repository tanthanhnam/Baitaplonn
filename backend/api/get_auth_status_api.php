<?php
// File: backend/api/auth_status_api.php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Credentials: true");

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$response = [
    'loggedIn' => false,
    'user' => null
];

if (isset($_SESSION['user_id'])) {
    // Để đơn giản, chúng ta sẽ tin tưởng session.
    // Trong ứng dụng thật, nên truy vấn DB để lấy thông tin mới nhất.
    $response['loggedIn'] = true;
    $response['user'] = [
        'id_user' => $_SESSION['user_id'],
        'ho_ten' => $_SESSION['ho_ten'] ?? 'Admin',
        'role' => $_SESSION['user_role']
    ];
}

echo json_encode($response);
?>