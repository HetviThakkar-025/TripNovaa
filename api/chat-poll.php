<?php
// api/chat-poll.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if (!is_user_logged_in() && !is_captain_logged_in()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$role = $_SESSION['role'];
$ride_id = isset($_GET['ride_id']) ? intval($_GET['ride_id']) : 0;
$last_chat_id = isset($_GET['last_chat_id']) ? intval($_GET['last_chat_id']) : 0;

if ($ride_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit;
}

try {
    // Verify ride ownership/assignment
    $stmt = $pdo->prepare("SELECT user_id, captain_id FROM rides WHERE id = ?");
    $stmt->execute([$ride_id]);
    $ride = $stmt->fetch();
    
    if (!$ride) {
        echo json_encode(['success' => false, 'message' => 'Ride not found']);
        exit;
    }
    
    if ($role === 'user' && $ride['user_id'] != $_SESSION['user_id']) {
        echo json_encode(['success' => false, 'message' => 'Access Denied']);
        exit;
    }
    if ($role === 'captain' && $ride['captain_id'] != $_SESSION['captain_id']) {
        echo json_encode(['success' => false, 'message' => 'Access Denied']);
        exit;
    }

    $chatStmt = $pdo->prepare("SELECT * FROM chats WHERE ride_id = ? AND id > ? ORDER BY sent_at ASC");
    $chatStmt->execute([$ride_id, $last_chat_id]);
    $messages = $chatStmt->fetchAll();

    echo json_encode([
        'success' => true,
        'messages' => $messages
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
