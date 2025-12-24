<?php
require_once '../config/db.php';

header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'send':
        sendMessage();
        break;
    case 'get_conversations':
        getConversations();
        break;
    case 'get_messages':
        getMessages();
        break;
    case 'mark_read':
        markAsRead();
        break;
    default:
        sendJSON(['success' => false, 'message' => 'Invalid action'], 400);
}

function sendMessage() {
    requireLogin();
    $conn = getDBConnection();
    
    $receiver_id = intval($_POST['receiver_id'] ?? 0);
    $message = sanitize($_POST['message'] ?? '');
    $flight_id = intval($_POST['flight_id'] ?? 0);
    
    if ($receiver_id <= 0 || empty($message)) {
        sendJSON(['success' => false, 'message' => 'Invalid input']);
    }
    
    $sender_id = $_SESSION['user_id'];
    
    $flight_id_param = $flight_id > 0 ? $flight_id : null;
    
    $stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, flight_id, message) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iiis", $sender_id, $receiver_id, $flight_id_param, $message);
    
    if ($stmt->execute()) {
        sendJSON(['success' => true, 'message' => 'Message sent']);
    } else {
        sendJSON(['success' => false, 'message' => 'Failed to send message']);
    }
}

function getConversations() {
    requireLogin();
    $conn = getDBConnection();
    
    $user_id = $_SESSION['user_id'];
    
    $stmt = $conn->prepare("
        SELECT DISTINCT 
            CASE 
                WHEN m.sender_id = ? THEN m.receiver_id 
                ELSE m.sender_id 
            END as other_user_id,
            u.name as other_user_name,
            u.user_type,
            MAX(m.sent_at) as last_message_time,
            SUM(CASE WHEN m.receiver_id = ? AND m.is_read = FALSE THEN 1 ELSE 0 END) as unread_count
        FROM messages m
        JOIN users u ON u.id = CASE 
            WHEN m.sender_id = ? THEN m.receiver_id 
            ELSE m.sender_id 
        END
        WHERE m.sender_id = ? OR m.receiver_id = ?
        GROUP BY other_user_id
        ORDER BY last_message_time DESC
    ");
    $stmt->bind_param("iiiii", $user_id, $user_id, $user_id, $user_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $conversations = $result->fetch_all(MYSQLI_ASSOC);
    
    sendJSON(['success' => true, 'conversations' => $conversations]);
}

function getMessages() {
    requireLogin();
    $conn = getDBConnection();
    
    $user_id = $_SESSION['user_id'];
    $other_user_id = intval($_GET['other_user_id'] ?? 0);
    
    if ($other_user_id <= 0) {
        sendJSON(['success' => false, 'message' => 'Invalid user ID']);
    }
    
    $stmt = $conn->prepare("
        SELECT m.*, 
               s.name as sender_name,
               r.name as receiver_name,
               f.flight_id as flight_code
        FROM messages m
        JOIN users s ON m.sender_id = s.id
        JOIN users r ON m.receiver_id = r.id
        LEFT JOIN flights f ON m.flight_id = f.id
        WHERE (m.sender_id = ? AND m.receiver_id = ?) 
           OR (m.sender_id = ? AND m.receiver_id = ?)
        ORDER BY m.sent_at ASC
    ");
    $stmt->bind_param("iiii", $user_id, $other_user_id, $other_user_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $messages = $result->fetch_all(MYSQLI_ASSOC);
    
    // Mark messages as read
    $stmt = $conn->prepare("UPDATE messages SET is_read = TRUE WHERE receiver_id = ? AND sender_id = ?");
    $stmt->bind_param("ii", $user_id, $other_user_id);
    $stmt->execute();
    
    sendJSON(['success' => true, 'messages' => $messages]);
}

function markAsRead() {
    requireLogin();
    $conn = getDBConnection();
    
    $user_id = $_SESSION['user_id'];
    $sender_id = intval($_POST['sender_id'] ?? 0);
    
    $stmt = $conn->prepare("UPDATE messages SET is_read = TRUE WHERE receiver_id = ? AND sender_id = ?");
    $stmt->bind_param("ii", $user_id, $sender_id);
    
    if ($stmt->execute()) {
        sendJSON(['success' => true]);
    } else {
        sendJSON(['success' => false, 'message' => 'Failed to mark as read']);
    }
}
?>