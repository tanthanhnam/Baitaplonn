<?php
//quản lý người dùng, thông tin cá nhân
require_once __DIR__ . '/../controllers/UserController.php';
header('Content-Type: application/json');

switch ($_SERVER['REQUEST_METHOD']) {
    case 'GET':
        echo json_encode(['success' => true, 'data' => UserController::getAll()]);
        break;

    case 'POST':
        $input = json_decode(file_get_contents("php://input"), true);
        if (isset($input['username'], $input['password'], $input['role'])) {
            $email = $input['email'] ?? null;
            $phone = $input['phone'] ?? null;

            $success = UserController::create($input['username'], $input['password'], $input['role'], $email, $phone);
            echo json_encode(["success" => $success]);
        } else {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Thiếu dữ liệu bắt buộc (username, password, role)"]);
        }
        break;

    case 'DELETE':
        if (isset($_GET['id'])) {
            $id = (int)$_GET['id'];
            if ($id > 0) {
                $success = UserController::delete($id);
                echo json_encode(["success" => $success]);
            } else {
                http_response_code(400);
                echo json_encode(["success" => false, "message" => "ID không hợp lệ"]);
            }
        } else {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Thiếu ID người dùng để xóa"]);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(["success" => false, "message" => "Phương thức không được hỗ trợ"]);
        break;
}
?>
