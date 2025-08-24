<?php
// File: backend/api/service_category_api.php
mb_internal_encoding('UTF-8');
ini_set('display_errors', 1); // Bật để debug, tắt (0) trên production
ini_set('log_errors', 1);
error_reporting(E_ALL);

// Xóa bộ đệm đầu ra nếu có để tránh lỗi header
while (ob_get_level() > 0) {
    ob_end_clean();
}
ob_start(); // Bắt đầu bộ đệm mới

// Headers CORS
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// Xử lý preflight request (OPTIONS)
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    ob_end_flush();
    exit();
}

// Include các file cần thiết
$baseDir = __DIR__ . '/../';
$controllerPath = $baseDir . 'controllers/ServiceCategoryController.php';
$dbConfigPath = $baseDir . 'config/db.php'; // Đảm bảo đây là file config CSDL của bạn

if (!file_exists($controllerPath)) {
    http_response_code(500);
    echo json_encode(['status' => false, 'message' => 'Lỗi hệ thống: Tệp ServiceCategoryController không tồn tại.'], JSON_UNESCAPED_UNICODE);
    exit();
}
if (!file_exists($dbConfigPath)) {
    http_response_code(500);
    echo json_encode(['status' => false, 'message' => 'Lỗi hệ thống: Tệp cấu hình CSDL (db.php) không tồn tại.'], JSON_UNESCAPED_UNICODE);
    exit();
}

require_once $controllerPath;
require_once $dbConfigPath;

// Khởi tạo biến
$database_obj = null;
$db_connection = null;
$controller = null;
$response_data = ['status' => false, 'message' => 'API_CATEGORY_INIT_ERROR: Lỗi khởi tạo API nhóm dịch vụ.'];
$http_status_code = 500;

try {
    $database_obj = new Database();
    $db_connection = $database_obj->getConnection(); // getConnection() nên throw Exception nếu lỗi

    if (!$db_connection || !($db_connection instanceof PDO)) { // Kiểm tra kỹ hơn
        error_log("API ServiceCategory: getConnection() did not return a valid PDO object.");
        throw new Exception("Không thể kết nối đến cơ sở dữ liệu.", 503);
    }

    $controller = new ServiceCategoryController($db_connection);

    $request_method = $_SERVER['REQUEST_METHOD'];
    $action = $_GET['action'] ?? null;
    // ID cho GET (get_one) và DELETE, có thể là 'id' hoặc 'categoryId' từ URL
    $id_param = isset($_GET['id']) ? $_GET['id'] : (isset($_GET['categoryId']) ? $_GET['categoryId'] : null);


    $response_data = ['status' => false, 'message' => "Hành động '{$action}' không hợp lệ hoặc thiếu tham số cho nhóm dịch vụ."];
    $http_status_code = 400; // Mặc định Bad Request

    error_log("CategoryAPI - Method: $request_method, Action: " .($action ?? 'NULL').", ID: ".($id_param ?? 'NULL'));


    switch ($request_method) {
        case 'GET':
            if ($action == 'list_active_for_booking') { // Dùng cho form đặt lịch (datlich.html)
                $result = $controller->getActiveCategoriesForBooking();
            }
            elseif ($action == 'list_active_for_customer') { // DÙNG CHO TRANG dichvu.html CỦA KHÁCH
                $result = $controller->listActiveCategoriesForCustomer();
            }
            // <<< THÊM MỚI: Action để lấy danh sách nhóm cho form admin >>>
            elseif ($action == 'list_for_admin_form') { // Dùng cho dropdown trong form admin (quanli_dichvu.html)
                $result = $controller->listActiveOrPausedCategoriesForAdminDropdown();
            }
            // <<< KẾT THÚC THÊM MỚI >>>
            elseif ($action == 'list') { // Cho trang quản lý admin
                $filters = $_GET;
                unset($filters['action']);
                $result = $controller->adminListAllCategories($filters);
            }
            elseif ($action == 'get_one' && $id_param !== null) { // Cho admin lấy chi tiết
                $result = $controller->getCategoryByIdForAdmin($id_param);
            }
            elseif ($action == 'list_grouped_for_price') {
                $result = $controller->listCategoriesWithServicesForPricePage(); // Gọi hàm này trong controller
            }
            else {
                $result = ['status' => false, 'message' => "Action GET '{$action}' không được hỗ trợ hoặc thiếu tham số cho nhóm dịch vụ.", 'http_code' => 400];
            }


            if (isset($result)) {
                $response_data = $result;
                if (isset($result['http_code'])) {
                    $http_status_code = $result['http_code'];
                } elseif (isset($result['status']) && $result['status']) {
                    $http_status_code = 200; // OK
                }
                // Giữ 400 nếu status false và không có http_code cụ thể
            }
            break;

        case 'POST':
            $post_action = $_GET['action'] ?? ($_POST['action'] ?? null);

            if ($post_action == 'add_category') {
                $result = $controller->addCategory($_POST, $_FILES['hinh_anh_category'] ?? null);
            } elseif ($post_action == 'update_category') {
                $categoryIdToUpdate = isset($_POST['categoryId']) ? $_POST['categoryId'] : null;
                if ($categoryIdToUpdate !== null) {
                    $result = $controller->updateCategory($categoryIdToUpdate, $_POST, $_FILES['hinh_anh_category'] ?? null);
                } else {
                    $result = ['status' => false, 'message' => 'Thiếu ID Nhóm Dịch Vụ (categoryId) trong POST để cập nhật.', 'http_code' => 400];
                }
            } else {
                $result = ['status' => false, 'message' => "Action POST '{$post_action}' không hợp lệ cho nhóm dịch vụ.", 'http_code' => 400];
            }

            if (isset($result)) {
                $response_data = $result;
                if (isset($result['http_code'])) {
                    $http_status_code = $result['http_code'];
                } elseif (isset($result['status']) && $result['status']) {
                    $http_status_code = ($post_action == 'add_category') ? 201 : 200; // 201 Created
                }
            }
            break;

        case 'DELETE':
             if ($action == 'delete_category' && $id_param !== null) {
                $result = $controller->deleteCategory($id_param);
             } else {
                $result = ['status' => false, 'message' => "Action DELETE '{$action}' không hợp lệ hoặc thiếu ID.", 'http_code' => 400];
             }
            if (isset($result)) {
                $response_data = $result;
                if (isset($result['http_code'])) {
                    $http_status_code = $result['http_code'];
                } elseif (isset($result['status']) && $result['status']) {
                    $http_status_code = 200; // Hoặc 204 No Content nếu không trả về body
                }
            }
            break;

        default:
            $response_data['message'] = "Phương thức HTTP '{$request_method}' không được hỗ trợ.";
            $http_status_code = 405; // Method Not Allowed
            break;
    }

} catch (InvalidArgumentException $e) {
    error_log("API ServiceCategory InvalidArgumentException: " . $e->getMessage());
    $response_data = ['status' => false, 'message' => 'Lỗi cấu hình API Nhóm Dịch Vụ: ' . $e->getMessage()];
    $http_status_code = 500;
} catch (PDOException $e) {
    error_log("API ServiceCategory Critical PDOException: " . $e->getMessage() . " in " . $e->getFile() . " on line " . $e->getLine());
    $response_data = ['status' => false, 'message' => 'Lỗi nghiêm trọng CSDL (Nhóm Dịch Vụ).'];
    $http_status_code = 503; // Service Unavailable
} catch (Exception $e) {
    error_log("API ServiceCategory Critical General Exception: " . $e->getMessage() . " in " . $e->getFile() . " on line " . $e->getLine() . " Code: " . $e->getCode());
    $response_data = ['status' => false, 'message' => 'Lỗi hệ thống không mong muốn (Nhóm Dịch Vụ).'];
    $errCode = $e->getCode();
    $http_status_code = is_int($errCode) && $errCode >= 400 && $errCode < 600 ? $errCode : 500;
}

// Dọn dẹp bộ đệm và gửi phản hồi JSON
$output_buffer_content = ob_get_clean();
if (!empty($output_buffer_content)) {
    error_log("service_category_api.php - !!! UNEXPECTED OUTPUT DETECTED !!! : '" . trim($output_buffer_content) . "'");
    if ($http_status_code >= 200 && $http_status_code < 300 || ($response_data['message'] ?? '') === 'API_CATEGORY_INIT_ERROR: Lỗi khởi tạo API nhóm dịch vụ.') {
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