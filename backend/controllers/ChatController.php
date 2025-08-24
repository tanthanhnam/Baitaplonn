<?php
// File: backend/controllers/ChatController.php

class ChatController {
    private $chatModel;
    private $userModel; // Controller cần cả UserModel để tìm admin

    /**
     * Khởi tạo controller với các model cần thiết.
     * @param PDO $db - Đối tượng kết nối CSDL.
     */
    public function __construct($db) {
        $this->chatModel = new ChatModel($db);
        $this->userModel = new UserModel($db); // Khởi tạo UserModel
    }

    /**
     * Điểm bắt đầu, điều hướng request đến đúng phương thức xử lý.
     */
    public function handleRequest() {
        $action = $_GET['action'] ?? null;
        
        // Luôn đảm bảo session được bắt đầu
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }

        switch ($action) {
            case 'get_admin_conversations':
                $this->getAdminConversations();
                break;
            case 'get_messages':
                $this->getMessages();
                break;
            case 'get_new_messages_for_admin':
                 $this->getNewMessages();
                 break;
            case 'send_message': // From Admin
                $this->sendMessageFromAdmin();
                break;
            case 'customer_send_message': // From Customer
                $this->sendMessageFromCustomer();
                break;
            case 'mark_as_read': // By Admin
                $this->markAsReadByAdmin();
                break;
            default:
                http_response_code(400);
                echo json_encode(['status' => false, 'message' => 'Hành động không hợp lệ.']);
        }
    }

    // --- CÁC HÀM XỬ LÝ (GIỮ NGUYÊN TỪ PHIÊN BẢN TRƯỚC) ---

    private function getAdminConversations() {
        if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
            http_response_code(403);
            echo json_encode(['status' => false, 'message' => 'Truy cập bị từ chối.']);
            return;
        }
        $stmt = $this->chatModel->getAdminConversations();
        $conversations = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['status' => true, 'conversations' => $conversations]);
    }

    private function getMessages() {
        if (!isset($_SESSION['user_id'])) {
            http_response_code(403);
            echo json_encode(['status' => false, 'message' => 'Vui lòng đăng nhập.']);
            return;
        }
        $conversation_id = filter_input(INPUT_GET, 'conversation_id', FILTER_VALIDATE_INT);
        if (!$conversation_id) {
            http_response_code(400);
            echo json_encode(['status' => false, 'message' => 'ID cuộc trò chuyện không hợp lệ.']);
            return;
        }
        $stmt = $this->chatModel->getMessagesByConversationId($conversation_id);
        $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['status' => true, 'messages' => $messages]);
    }
    
    private function getNewMessages() {
        $conversation_id = filter_input(INPUT_GET, 'conversation_id', FILTER_VALIDATE_INT);
        $last_message_id = filter_input(INPUT_GET, 'last_message_id', FILTER_VALIDATE_INT);

        if (!$conversation_id) {
             echo json_encode(['status' => true, 'new_messages' => []]); 
             return;
        }
        $stmt = $this->chatModel->getNewMessagesForAdmin($conversation_id, $last_message_id ?: 0);
        $new_messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['status' => true, 'new_messages' => $new_messages]);
    }
    
    // Hàm này gọi sendMessage với 4 tham số, cần đảm bảo ChatModel của bạn tương thích
    private function sendMessageFromAdmin() {
        if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
             http_response_code(403); echo json_encode(['status' => false, 'message' => 'Chỉ Admin mới có quyền gửi.']); return;
        }
        $data = json_decode(file_get_contents('php://input'), true);
        $sender_id = $_SESSION['user_id'];
        $conversation_id = $data['conversation_id'] ?? null;
        $message_text = trim($data['message_text'] ?? '');

        // Lấy receiver_id từ CSDL dựa vào conversation_id để bảo mật hơn
        // (Logic này có thể thêm vào sau, hiện tại tạm bỏ qua)
        // $receiver_id = $data['receiver_id'] ?? null;

        if (!$conversation_id || empty($message_text)) {
            http_response_code(400); echo json_encode(['status' => false, 'message' => 'Thiếu thông tin cần thiết.']); return;
        }

        // Hiện tại ChatModel->sendMessage có 4 tham số, chúng ta cần cung cấp đủ
        // Tuy nhiên, logic đúng không cần receiver_id
        // Hãy đảm bảo bạn đã cập nhật ChatModel->sendMessage chỉ còn 3 tham số
        $message_id = $this->chatModel->sendMessage($conversation_id, $sender_id, $message_text);
        if ($message_id) {
            echo json_encode(['status' => true, 'message_id' => $message_id, 'message' => 'Tin nhắn đã được gửi.']);
        } else {
            http_response_code(500); echo json_encode(['status' => false, 'message' => 'Không thể gửi tin nhắn.']);
        }
    }

    private function sendMessageFromCustomer() {
        if (!isset($_SESSION['user_id'])) {
             http_response_code(403); echo json_encode(['status' => false, 'message' => 'Vui lòng đăng nhập để chat.']); return;
        }
        $data = json_decode(file_get_contents('php://input'), true);
        $customer_id = $_SESSION['user_id'];
        $message_text = trim($data['message_text'] ?? '');

        if (empty($message_text)) {
            http_response_code(400); echo json_encode(['status' => false, 'message' => 'Nội dung tin nhắn không được để trống.']); return;
        }
        
        $admin = $this->userModel->findAdmin();
        if (!$admin) {
            http_response_code(503); 
            echo json_encode(['status' => false, 'message' => 'Hiện không có nhân viên hỗ trợ, vui lòng thử lại sau.']); 
            return;
        }
        $admin_id = $admin['id_user'];

        $conversation_id = $this->chatModel->findOrCreateConversation($customer_id, $admin_id);
        if (!$conversation_id) {
            http_response_code(500); echo json_encode(['status' => false, 'message' => 'Không thể tạo cuộc trò chuyện.']); return;
        }

        // Gửi tin nhắn
        // Tương tự hàm trên, đảm bảo ChatModel->sendMessage chỉ cần 3 tham số
        $message_id = $this->chatModel->sendMessage($conversation_id, $customer_id, $message_text);
        if ($message_id) {
            echo json_encode([
                'status' => true, 
                'message_id' => $message_id,
                'conversation_id' => $conversation_id,
                'message' => 'Tin nhắn đã được gửi.'
            ]);
        } else {
            http_response_code(500); echo json_encode(['status' => false, 'message' => 'Không thể gửi tin nhắn của bạn.']);
        }
    }

    private function markAsReadByAdmin() {
         if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
             http_response_code(403); echo json_encode(['status' => false, 'message' => 'Chỉ Admin mới có quyền này.']); return;
        }
        $data = json_decode(file_get_contents('php://input'), true);
        $conversation_id = $data['conversation_id'] ?? null;

        if (!$conversation_id) {
            http_response_code(400); echo json_encode(['status' => false, 'message' => 'ID cuộc trò chuyện là bắt buộc.']); return;
        }

        if ($this->chatModel->markAsReadByAdmin($conversation_id)) {
            echo json_encode(['status' => true, 'message' => 'Đã đánh dấu là đã đọc.']);
        } else {
            http_response_code(500); echo json_encode(['status' => false, 'message' => 'Thao tác thất bại.']);
        }
    }
     public function sendSystemMessage($senderId, $messageText) {
        if (empty($senderId) || empty($messageText)) {
            error_log("sendSystemMessage: senderId hoặc messageText rỗng.");
            return false;
        }

        // Tìm một admin để gán
        $admin = $this->userModel->findAdmin();
        if (!$admin) {
            error_log("sendSystemMessage: Không tìm thấy tài khoản admin.");
            return false;
        }
        $admin_id = $admin['id_user'];

        // Tìm hoặc tạo cuộc trò chuyện
        $conversation_id = $this->chatModel->findOrCreateConversation($senderId, $admin_id);
        if (!$conversation_id) {
            error_log("sendSystemMessage: Không thể tạo cuộc trò chuyện.");
            return false;
        }

        // Gửi tin nhắn
        $message_id = $this->chatModel->sendMessage($conversation_id, $senderId, $messageText);
        
        return $message_id ? true : false;
    }

}
?>