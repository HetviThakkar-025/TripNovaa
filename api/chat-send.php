<?php
// api/chat-send.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

// Check authorization
if (!is_user_logged_in() && !is_captain_logged_in()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$role = $_SESSION['role']; // 'user' or 'captain'

// Parse JSON POST inputs
$data = json_decode(file_get_contents('php://input'), true);
$ride_id = isset($data['ride_id']) ? intval($data['ride_id']) : 0;
$message = isset($data['message']) ? sanitize_input($data['message']) : '';

if ($ride_id <= 0 || empty($message)) {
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

    $insert = $pdo->prepare("INSERT INTO chats (ride_id, sender_role, message) VALUES (?, ?, ?)");
    if ($insert->execute([$ride_id, $role, $message])) {
        echo json_encode(['success' => true, 'message' => 'Message sent']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to send message']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
