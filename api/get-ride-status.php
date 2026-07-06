<?php
// api/get-ride-status.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

$ride_id = isset($_GET['ride_id']) ? intval($_GET['ride_id']) : 0;

// Captain scanning check for pending rides
if (isset($_GET['pending_vehicle_type'])) {
    $vehicle = sanitize_input($_GET['pending_vehicle_type']);
    $stmt = $pdo->prepare("SELECT * FROM rides WHERE status = 'requested' AND vehicle_type = ? ORDER BY requested_at ASC LIMIT 1");
    $stmt->execute([$vehicle]);
    $ride = $stmt->fetch();
    
    if ($ride) {
        echo json_encode([
            'success' => true,
            'ride' => [
                'id' => $ride['id'],
                'pickup_address' => $ride['pickup_address'],
                'drop_address' => $ride['drop_address'],
                'fare' => floatval($ride['fare']),
                'distance_km' => floatval($ride['distance_km'])
            ]
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'No pending rides']);
    }
    exit;
}

if ($ride_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid Ride ID']);
    exit;
}

try {
    // Fetch ride
    $stmt = $pdo->prepare("SELECT r.*, u.name AS user_name, u.phone AS user_phone FROM rides r JOIN users u ON r.user_id = u.id WHERE r.id = ?");
    $stmt->execute([$ride_id]);
    $ride = $stmt->fetch();

    if (!$ride) {
        echo json_encode(['success' => false, 'message' => 'Ride not found']);
        exit;
    }

    $response = [
        'success' => true,
        'ride_id' => $ride['id'],
        'status' => $ride['status'],
        'pickup_address' => $ride['pickup_address'],
        'pickup_lat' => floatval($ride['pickup_lat']),
        'pickup_lng' => floatval($ride['pickup_lng']),
        'drop_address' => $ride['drop_address'],
        'drop_lat' => floatval($ride['drop_lat']),
        'drop_lng' => floatval($ride['drop_lng']),
        'vehicle_type' => $ride['vehicle_type'],
        'distance_km' => floatval($ride['distance_km']),
        'fare' => floatval($ride['fare']),
        'ride_otp' => $ride['ride_otp'],
        'user_name' => $ride['user_name'],
        'user_phone' => $ride['user_phone'],
        'captain' => null,
        'payment_status' => 'pending'
    ];

    // Check payment status from bookings
    $payStmt = $pdo->prepare("SELECT payment_status, id AS booking_id FROM bookings WHERE type = 'ride' AND reference_id = ? LIMIT 1");
    $payStmt->execute([$ride_id]);
    $booking = $payStmt->fetch();
    if ($booking) {
        $response['payment_status'] = $booking['payment_status'];
        $response['booking_id'] = $booking['booking_id'];
    }

    // Fetch Captain details if assigned
    if ($ride['captain_id']) {
        $capStmt = $pdo->prepare("SELECT id, name, phone, vehicle_type, vehicle_number, license_number, current_lat, current_lng, rating FROM captains WHERE id = ?");
        $capStmt->execute([$ride['captain_id']]);
        $captain = $capStmt->fetch();
        if ($captain) {
            $response['captain'] = [
                'id' => $captain['id'],
                'name' => $captain['name'],
                'phone' => $captain['phone'],
                'vehicle_type' => $captain['vehicle_type'],
                'vehicle_number' => $captain['vehicle_number'],
                'rating' => floatval($captain['rating']),
                'current_lat' => floatval($captain['current_lat']),
                'current_lng' => floatval($captain['current_lng'])
            ];
        }
    }

    echo json_encode($response);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
