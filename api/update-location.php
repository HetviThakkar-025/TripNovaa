<?php
// api/update-location.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if (!is_captain_logged_in()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$captain_id = $_SESSION['captain_id'];

// Get JSON POST data
$data = json_decode(file_get_contents('php://input'), true);

$lat = isset($data['lat']) ? floatval($data['lat']) : null;
$lng = isset($data['lng']) ? floatval($data['lng']) : null;
$status = isset($data['status']) ? sanitize_input($data['status']) : null;

try {
    if ($status !== null && in_array($status, ['online', 'offline'])) {
        $stmt = $pdo->prepare("UPDATE captains SET status = ? WHERE id = ?");
        $stmt->execute([$status, $captain_id]);
        $_SESSION['captain_status'] = $status;
    }

    if ($lat !== null && $lng !== null && $lat != 0 && $lng != 0) {
        $stmt = $pdo->prepare("UPDATE captains SET current_lat = ?, current_lng = ? WHERE id = ?");
        $stmt->execute([$lat, $lng, $captain_id]);
    }

    echo json_encode(['success' => true, 'message' => 'Location and status updated successfully']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
