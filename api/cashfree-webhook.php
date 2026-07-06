<?php
// api/cashfree-webhook.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$order_id = sanitize_input($_GET['order_id'] ?? '');

if (empty($order_id)) {
    $_SESSION['error'] = "Missing Payment Order Reference ID.";
    redirect('../user/home.php');
}

$payment_success = false;
$error_message = "Payment validation pending.";
$booking = null;

try {
    // 1. Fetch Order Status from Cashfree Sandbox
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, CASHFREE_API_URL . "/orders/" . $order_id);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Content-Type: application/json",
        "x-api-version: 2023-08-01",
        "x-client-id: " . CASHFREE_APP_ID,
        "x-client-secret: " . CASHFREE_SECRET_KEY
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200) {
        throw new Exception("Cashfree verification failed with HTTP status $httpCode");
    }

    $resData = json_decode($response, true);
    $order_status = $resData['order_status'] ?? '';

    // 2. Fetch booking using Cashfree Order ID
    $stmt = $pdo->prepare("SELECT * FROM bookings WHERE cashfree_order_id = ? LIMIT 1");
    $stmt->execute([$order_id]);
    $booking = $stmt->fetch();

    if (!$booking) {
        throw new Exception("Local booking not found for Order ID: " . $order_id);
    }

    if ($order_status === 'PAID') {
        $payment_success = true;
        
        // Update booking status if currently pending
        if ($booking['payment_status'] !== 'paid') {
            $up = $pdo->prepare("UPDATE bookings SET payment_status = 'paid' WHERE id = ?");
            $up->execute([$booking['id']]);

            // Perform post-payment actions based on type
            $type = $booking['type'];
            $ref_id = $booking['reference_id'];
            $details = json_decode($booking['details'] ?? '{}', true);

            if ($type === 'ride') {
                // Update ride status to completed
                $rideUp = $pdo->prepare("UPDATE rides SET status = 'completed', completed_at = NOW() WHERE id = ?");
                $rideUp->execute([$ref_id]);
            } elseif ($type === 'tour') {
                // Increment seats booked in group_tours
                $seats = intval($details['seats'] ?? 1);
                $tourUp = $pdo->prepare("UPDATE group_tours SET seats_booked = seats_booked + ? WHERE id = ?");
                $tourUp->execute([$seats, $ref_id]);
            }
        }
    } else {
        $error_message = "Payment status: " . $order_status;
        $up = $pdo->prepare("UPDATE bookings SET payment_status = 'failed' WHERE id = ?");
        $up->execute([$booking['id']]);
    }

} catch (Exception $e) {
    $error_message = $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Status - <?php echo SITE_NAME; ?></title>
    <!-- Remix Icon -->
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body style="background:#080612; color:white; display:flex; justify-content:center; align-items:center; min-height:100vh;">
    <div class="app-container no-nav" style="box-shadow:none; border:none; text-align:center; padding:40px 20px; display:flex; flex-direction:column; justify-content:center; align-items:center;">
        
        <?php if ($payment_success): ?>
            <!-- Success Screen -->
            <div class="glass-card" style="padding:40px 20px; width:100%;">
                <i class="ri-checkbox-circle-fill" style="font-size: 64px; color:var(--success); display:block; margin-bottom:20px; text-shadow:0 0 20px rgba(16, 185, 129, 0.4);"></i>
                <h2 style="font-weight:700;">Payment Successful!</h2>
                <p style="margin-top:10px; font-size:14px; color:var(--text-secondary);">Your transaction has been verified. Booking confirmed.</p>
                
                <div style="background:rgba(255,255,255,0.03); border:1px solid rgba(255,255,255,0.05); padding:15px; border-radius:12px; margin:25px 0; text-align:left; font-size:13px;">
                    <div style="display:flex; justify-content:space-between; margin-bottom:8px;">
                        <span style="color:var(--text-muted);">Order Reference</span>
                        <span><?php echo $order_id; ?></span>
                    </div>
                    <div style="display:flex; justify-content:space-between; margin-bottom:8px;">
                        <span style="color:var(--text-muted);">Booking Type</span>
                        <span style="text-transform:uppercase; font-weight:600; color:#00f2fe;"><?php echo $booking['type']; ?></span>
                    </div>
                    <div style="display:flex; justify-content:space-between;">
                        <span style="color:var(--text-muted);">Amount Paid</span>
                        <strong style="color:white;"><?php echo format_price($booking['amount']); ?></strong>
                    </div>
                </div>

                <a href="../user/my-bookings.php" class="btn btn-primary">
                    View My Bookings <i class="ri-arrow-right-line"></i>
                </a>
            </div>
        <?php else: ?>
            <!-- Failure Screen -->
            <div class="glass-card" style="padding:40px 20px; width:100%;">
                <i class="ri-close-circle-fill" style="font-size: 64px; color:var(--danger); display:block; margin-bottom:20px; text-shadow:0 0 20px rgba(239, 68, 68, 0.4);"></i>
                <h2 style="font-weight:700;">Payment Failed</h2>
                <p style="margin-top:10px; font-size:14px; color:var(--text-secondary);"><?php echo htmlspecialchars($error_message); ?></p>

                <div style="margin-top:30px; display:flex; flex-direction:column; gap:10px;">
                    <a href="../user/home.php" class="btn btn-secondary">Go to Home</a>
                    <a href="../user/my-bookings.php" class="btn btn-primary">My Bookings</a>
                </div>
            </div>
        <?php endif; ?>
        
    </div>
</body>
</html>
