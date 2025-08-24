<?php
// File: backend/api/service_api.php
mb_internal_encoding('UTF-8');
ini_set('display_errors', 1); // Bật để debug, tắt (0) trên production
ini_set('log_errors', 1);
error_reporting(E_ALL);

while (ob_get_level() > 0) { ob_end_clean(); }
ob_start();

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    ob_end_flush();
    exit();
}

$baseDir = __DIR__ . '/../';
$controllerPath = $baseDir . 'controllers/ServiceController.php';
$dbConfigPath = $baseDir . 'config/db.php';

if (!file_exists($controllerPath)) { /* ... xử lý lỗi file controller ... */ http_response_code(500); echo json_encode(['status'=>false, 'message'=>'Lỗi hệ thống: ServiceController không tìm thấy.']); exit; }
if (!file_exists($dbConfigPath)) { /* ... xử lý lỗi file db config ... */ http_response_code(500); echo json_encode(['status'=>false, 'message'=>'Lỗi hệ thống: db.php không tìm thấy.']); exit; }

require_once $controllerPath;
require_once $dbConfigPath;

$database_obj = null;
$db_connection = null;
$controller = null;
$response_data = ['status' => false, 'message' => 'API_SERVICE_INIT_ERROR: Lỗi khởi tạo API dịch vụ.'];
$http_status_code = 500;

try {
    $database_obj = new Database();
    $db_connection = $database_obj->getConnection();
    if (!$db_connection) throw new Exception("Không thể kết nối CSDL.", 503);
    $controller = new ServiceController($db_connection);

    $request_method = $_SERVER['REQUEST_METHOD'];
    $action = null;
    if ($request_method == 'GET') $action = $_GET['action'] ?? null;
    elseif ($request_method == 'POST') $action = $_GET['action'] ?? $_POST['action'] ?? null;
    elseif ($request_method == 'DELETE') $action = $_GET['action'] ?? null;

    $id = isset($_GET['id']) ? (int)$_GET['id'] : null;
    $category_id = isset($_GET['category_id']) ? (int)$_GET['category_id'] : null;

    $response_data = ['status' => false, 'message' => "Hành động '{$action}' không được hỗ trợ hoặc thiếu tham số."];
    $http_status_code = 400;

    error_log("ServiceAPI - Method: $request_method, Action: ".($action ?? 'NULL').", ID: ".($id ?? 'NULL').", CatID: ".($category_id ?? 'NULL'));

    switch ($request_method) {
        case 'GET':
            if ($action == 'list_all_with_category_name') { // Cho admin
                $result = $controller->adminListAllServicesWithCategoryName($_GET);
            } elseif ($action == 'list_active_by_category' && $category_id !== null) { // CHO FORM ĐẶT LỊCH
                $result = $controller->listActiveServicesByCategoryId($category_id);
            } elseif ($action == 'get_one' && $id !== null) { // Cho admin
                $result = $controller->getServiceById($id);
            }
             elseif ($action == 'list_active') { 
                $result = $controller->getAllActiveServices(); // Hàm này trong ServiceController sẽ lấy tất cả dịch vụ active
            }
            // Bỏ action 'list_active' không có category_id cho form đặt lịch nếu dùng Hướng 2
            // Nếu bạn vẫn muốn giữ nó cho một mục đích khác, thì thêm lại
            // elseif ($action == 'list_active_all') {
            //    $result = $controller->getAllActiveServices(); // Hàm này lấy tất cả active services
            // }
            else {
                // $response_data và $http_status_code đã được đặt
            }
            if (isset($result)) {
                $response_data = $result;
                if (isset($result['http_code'])) $http_status_code = $result['http_code'];
                elseif (isset($result['status']) && $result['status']) $http_status_code = 200;
            }
            break;

        case 'POST':
            if ($action == 'add_service') {
                $result = $controller->addService($_POST);
            } elseif ($action == 'update_service') {
                $serviceIdToUpdate = isset($_POST['serviceId']) ? (int)$_POST['serviceId'] : ($id ?? null);
                if ($serviceIdToUpdate) {
                    $result = $controller->updateService($serviceIdToUpdate, $_POST);
                } else {
                    $result = ['status' => false, 'message' => 'Thiếu ID Dịch vụ (serviceId) để cập nhật.', 'http_code' => 400];
                }
            } else {
                $result = ['status' => false, 'message' => "Action POST '{$action}' không hợp lệ.", 'http_code' => 400];
            }
            if (isset($result)) {
                $response_data = $result;
                if (isset($result['http_code'])) $http_status_code = $result['http_code'];
                elseif (isset($result['status']) && $result['status']) $http_status_code = ($action == 'add_service') ? 201 : 200;
            }
            break;

        case 'DELETE':
            if ($action == 'delete_service' && $id !== null) {
                $result = $controller->deleteService($id);
            } else {
                $result = ['status' => false, 'message' => "Action DELETE '{$action}' không hợp lệ hoặc thiếu ID.", 'http_code' => 400];
            }
            if (isset($result)) {
                $response_data = $result;
                if (isset($result['http_code'])) $http_status_code = $result['http_code'];
                elseif (isset($result['status']) && $result['status']) $http_status_code = 200;
            }
            break;

        default:
            $response_data['message'] = "Phương thức HTTP '{$request_method}' không được hỗ trợ.";
            $http_status_code = 405;
            break;
    }

} catch (Exception $e) { // Bắt tất cả các Exception, bao gồm cả PDOException và InvalidArgumentException từ controller/model
    error_log("API Service Exception: " . $e->getMessage() . " in " . $e->getFile() . " on line " . $e->getLine() . " Code: " . $e->getCode());
    $response_data = ['status' => false, 'message' => 'Lỗi server: ' . $e->getMessage()];
    $errCode = $e->getCode();
    $http_status_code = (is_int($errCode) && $errCode >= 400 && $errCode < 600) ? $errCode : 500;
    if ($e instanceof PDOException) $http_status_code = 503; // Cụ thể hơn cho lỗi DB
}


$output_buffer_content = ob_get_clean();
if (!empty($output_buffer_content)) {
    error_log("service_api.php - !!! UNEXPECTED OUTPUT DETECTED !!! : '" . trim($output_buffer_content) . "'");
     if ($http_status_code >= 200 && $http_status_code < 300 || ($response_data['message'] ?? '') === 'API_SERVICE_INIT_ERROR: Lỗi khởi tạo API dịch vụ.') {
        $response_data = ['status' => false, 'message' => 'Lỗi máy chủ: Phản hồi không hợp lệ. Vui lòng kiểm tra log server.'];
        $http_status_code = 500;
    }
}

if (isset($response_data['http_code'])) {
    unset($response_data['http_code']);
}

if (!headers_sent()) {
    http_response_code($http_status_code);
}
echo json_encode($response_data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
exit();
?>