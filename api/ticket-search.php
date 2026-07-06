<?php
// api/ticket-search.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

// Self-contained Mock API endpoint simulating third-party integration
$type = sanitize_input($_GET['type'] ?? '');
$source = sanitize_input($_GET['source'] ?? '');
$destination = sanitize_input($_GET['destination'] ?? '');

if (empty($type) || !in_array($type, ['train', 'bus'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid ticket type. Specify train or bus.']);
    exit;
}

try {
    $query = "SELECT * FROM mock_tickets WHERE type = ?";
    $params = [$type];

    if (!empty($source)) {
        $query .= " AND source LIKE ?";
        $params[] = "%$source%";
    }
    if (!empty($destination)) {
        $query .= " AND destination LIKE ?";
        $params[] = "%$destination%";
    }

    $query .= " ORDER BY price ASC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $tickets = $stmt->fetchAll();

    echo json_encode([
        'success' => true,
        'simulated_provider' => 'TripNovaa Mock GDS Provider v1.0',
        'timestamp' => date('c'),
        'count' => count($tickets),
        'tickets' => $tickets
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
