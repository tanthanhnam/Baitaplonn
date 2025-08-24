<?php
// File: backend/models/ChatModel.php

class ChatModel {
    private $conn;
    private $table_conversations = "chat_conversations";
    private $table_messages = "chat_messages";
    private $table_users = "users";

    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Lấy tất cả các cuộc trò chuyện để hiển thị cho Admin.
     * @return PDOStatement - Đối tượng statement để fetch dữ liệu.
     */
    public function getAdminConversations() {
        // Truy vấn này JOIN với bảng users để lấy tên và avatar của khách hàng
        $query = "SELECT c.*, u.ho_ten as customer_name, u.anh_dai_dien as customer_avatar
                  FROM " . $this->table_conversations . " c
                  JOIN " . $this->table_users . " u ON c.customer_user_id = u.id_user
                  ORDER BY c.updated_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    /**
     * Lấy toàn bộ tin nhắn của một cuộc trò chuyện cụ thể.
     * @param int $conversation_id
     * @return PDOStatement - Đối tượng statement để fetch dữ liệu.
     */
    public function getMessagesByConversationId($conversation_id) {
        $query = "SELECT * FROM " . $this->table_messages . " 
                  WHERE conversation_id = :conversation_id ORDER BY timestamp ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':conversation_id', $conversation_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt;
    }
    
    /**
     * Lấy các tin nhắn mới cho Admin trong một cuộc trò chuyện (dùng cho polling).
     * @param int $conversation_id
     * @param int $last_message_id - ID của tin nhắn cuối cùng mà client đã có.
     * @return PDOStatement - Đối tượng statement để fetch dữ liệu.
     */
    public function getNewMessagesForAdmin($conversation_id, $last_message_id) {
        $query = "SELECT * FROM " . $this->table_messages . " 
                  WHERE conversation_id = :conversation_id AND id_message > :last_message_id
                  ORDER BY timestamp ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':conversation_id', $conversation_id, PDO::PARAM_INT);
        $stmt->bindParam(':last_message_id', $last_message_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt;
    }

    /**
     * Tìm ID cuộc trò chuyện dựa trên ID của khách hàng.
     * Hàm này chỉ tìm, không tạo mới.
     * @param int $customer_id
     * @return int|null - Trả về ID cuộc trò chuyện hoặc null.
     */
    public function findConversationByCustomerId($customer_id) {
        $query = "SELECT id_conversation FROM " . $this->table_conversations . " WHERE customer_user_id = :customer_id LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":customer_id", $customer_id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? (int)$row['id_conversation'] : null;
    }

    /**
     * Tìm một cuộc trò chuyện hiện có, nếu không thấy thì tạo một cuộc mới.
     * @param int $customer_id
     * @param int $admin_id
     * @return int|false - Trả về ID cuộc trò chuyện hoặc false nếu có lỗi.
     */
    public function findOrCreateConversation($customer_id, $admin_id) {
        // Thử tìm cuộc trò chuyện hiện có trước
        $conversation_id = $this->findConversationByCustomerId($customer_id);
        if ($conversation_id) {
            return $conversation_id;
        }

        // Nếu không có, tạo một cuộc trò chuyện mới
        try {
            $query_insert = "INSERT INTO " . $this->table_conversations . " (customer_user_id, admin_user_id, status) VALUES (:customer_id, :admin_id, 'open')";
            $stmt_insert = $this->conn->prepare($query_insert);
            $stmt_insert->bindParam(":customer_id", $customer_id, PDO::PARAM_INT);
            $stmt_insert->bindParam(":admin_id", $admin_id, PDO::PARAM_INT);
            
            if ($stmt_insert->execute()) {
                return (int)$this->conn->lastInsertId();
            }
            return false;
        } catch (PDOException $e) {
            // Ghi lỗi ra log của server để debug
            error_log("findOrCreateConversation PDOException: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Lưu một tin nhắn mới vào CSDL và cập nhật trạng thái cuộc trò chuyện.
     * @param int $conversation_id
     * @param int $sender_id
     * @param string $message_text
     * @return int|false - Trả về ID của tin nhắn mới được tạo hoặc false nếu lỗi.
     */
    public function sendMessage($conversation_id, $sender_id, $message_text) {
        try {
            // Sử dụng transaction để đảm bảo cả hai thao tác (thêm tin nhắn và cập nhật) cùng thành công hoặc thất bại
            $this->conn->beginTransaction();

            // 1. Thêm tin nhắn mới vào bảng `chat_messages`
            $query_msg = "INSERT INTO " . $this->table_messages . " (conversation_id, sender_id, message_text) 
                          VALUES (:conv_id, :sender_id, :msg_text)";
            $stmt_msg = $this->conn->prepare($query_msg);
            $stmt_msg->bindParam(":conv_id", $conversation_id, PDO::PARAM_INT);
            $stmt_msg->bindParam(":sender_id", $sender_id, PDO::PARAM_INT);
            $stmt_msg->bindParam(":msg_text", $message_text, PDO::PARAM_STR);
            $stmt_msg->execute();
            $last_message_id = $this->conn->lastInsertId();

            // 2. Cập nhật thông tin mới nhất cho cuộc trò chuyện trong bảng `chat_conversations`
            // Xác định ai là người gửi để tăng `unread_count` cho người nhận tương ứng
            $sender_role_query = "SELECT role FROM " . $this->table_users . " WHERE id_user = :sender_id";
            $stmt_role = $this->conn->prepare($sender_role_query);
            $stmt_role->bindParam(":sender_id", $sender_id, PDO::PARAM_INT);
            $stmt_role->execute();
            $sender_role = $stmt_role->fetchColumn();

            // Nếu người gửi là customer, thì tăng số tin chưa đọc của admin, và ngược lại
            $unread_column_to_increment = ($sender_role === 'customer') ? 'admin_unread_count' : 'customer_unread_count';

            $query_conv = "UPDATE " . $this->table_conversations . " SET
                           last_message_id = :last_msg_id,
                           last_message_text = :last_msg_text,
                           last_message_sender_id = :sender_id,
                           last_message_time = CURRENT_TIMESTAMP,
                           {$unread_column_to_increment} = {$unread_column_to_increment} + 1,
                           updated_at = CURRENT_TIMESTAMP
                           WHERE id_conversation = :conv_id";
            $stmt_conv = $this->conn->prepare($query_conv);
            $stmt_conv->bindParam(":last_msg_id", $last_message_id, PDO::PARAM_INT);
            $stmt_conv->bindParam(":last_msg_text", $message_text, PDO::PARAM_STR);
            $stmt_conv->bindParam(":sender_id", $sender_id, PDO::PARAM_INT);
            $stmt_conv->bindParam(":conv_id", $conversation_id, PDO::PARAM_INT);
            $stmt_conv->execute();
            
            // Nếu tất cả các bước trên thành công, xác nhận transaction
            $this->conn->commit();
            return (int)$last_message_id;

        } catch (Exception $e) {
            // Nếu có bất kỳ lỗi nào, hủy bỏ tất cả các thay đổi
            $this->conn->rollBack();
            error_log("sendMessage Exception: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Đánh dấu tất cả tin nhắn trong một cuộc trò chuyện là đã được admin đọc.
     * @param int $conversation_id
     * @return bool - true nếu thành công, false nếu thất bại.
     */
    public function markAsReadByAdmin($conversation_id) {
        $query = "UPDATE " . $this->table_conversations . " SET admin_unread_count = 0 WHERE id_conversation = :conversation_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":conversation_id", $conversation_id, PDO::PARAM_INT);
        return $stmt->execute();
    }
}
?>