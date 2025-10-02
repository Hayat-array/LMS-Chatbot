// chat-history.php
<?php
require_once 'config.php';

header('Content-Type: application/json');

try {
    $stmt = $pdo->prepare("SELECT user_message, bot_response, timestamp FROM chats WHERE user_id = ? ORDER BY timestamp DESC LIMIT 50");
    $stmt->execute([$_SESSION['user_id']]);
    $chats = $stmt->fetchAll();
    
    echo json_encode(['chats' => $chats]);
    
} catch (Exception $e) {
    error_log("Chat history error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Failed to fetch chat history']);
}
?>