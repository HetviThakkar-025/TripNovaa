<?php
// user/book-ride.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_user_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pickup_address = sanitize_input($_POST['pickup_address'] ?? '');
    $pickup_lat = floatval($_POST['pickup_lat'] ?? 0);
    $pickup_lng = floatval($_POST['pickup_lng'] ?? 0);
    $drop_address = sanitize_input($_POST['drop_address'] ?? '');
    $drop_lat = floatval($_POST['drop_lat'] ?? 0);
    $drop_lng = floatval($_POST['drop_lng'] ?? 0);
    $vehicle_type = sanitize_input($_POST['vehicle_type'] ?? 'cab');
    $distance_km = floatval($_POST['distance_km'] ?? 0);
    $fare = floatval($_POST['fare'] ?? 0);
    
    if (empty($pickup_address) || empty($drop_address) || $distance_km <= 0 || $fare <= 0) {
        $_SESSION['error'] = "Invalid ride routing details. Please try again.";
        redirect('home.php');
    }

    // Generate random 4-digit ride OTP
    $ride_otp = sprintf("%04d", mt_rand(1000, 9999));
    $user_id = $_SESSION['user_id'];

    try {
        $stmt = $pdo->prepare("INSERT INTO rides (user_id, pickup_address, pickup_lat, pickup_lng, drop_address, drop_lat, drop_lng, vehicle_type, distance_km, fare, status, ride_otp) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'requested', ?)");
        
        if ($stmt->execute([$user_id, $pickup_address, $pickup_lat, $pickup_lng, $drop_address, $drop_lat, $drop_lng, $vehicle_type, $distance_km, $fare, $ride_otp])) {
            $ride_id = $pdo->lastInsertId();
            
            // Create a pending booking reference
            $bookingStmt = $pdo->prepare("INSERT INTO bookings (user_id, type, reference_id, amount, payment_status, details) VALUES (?, 'ride', ?, ?, 'pending', ?)");
            $details = json_encode([
                'pickup' => $pickup_address,
                'drop' => $drop_address,
                'vehicle' => $vehicle_type,
                'distance' => $distance_km
            ]);
            $bookingStmt->execute([$user_id, $ride_id, $fare, $details]);

            $_SESSION['success'] = "Ride requested! Waiting for Captain acceptance.";
            redirect("ride-tracking.php?ride_id=" . $ride_id);
        } else {
            $_SESSION['error'] = "Unable to create ride request. Please try again.";
            redirect('home.php');
        }
    } catch (Exception $e) {
        $_SESSION['error'] = "Database error: " . $e->getMessage();
        redirect('home.php');
    }
} else {
    redirect('home.php');
}
?>
