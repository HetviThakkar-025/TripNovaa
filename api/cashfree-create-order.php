<?php
// api/cashfree-create-order.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_user_login();

$user_id = $_SESSION['user_id'];
$type = sanitize_input($_GET['type'] ?? '');
$id = intval($_GET['id'] ?? 0); // reference_id

if (empty($type) || $id <= 0) {
    $_SESSION['error'] = "Invalid booking details for payment request.";
    redirect('../user/home.php');
}

try {
    // 1. Fetch booking details or create one if it doesn't exist
    $stmt = $pdo->prepare("SELECT * FROM bookings WHERE type = ? AND reference_id = ? AND user_id = ? LIMIT 1");
    $stmt->execute([$type, $id, $user_id]);
    $booking = $stmt->fetch();

    if (!$booking) {
        // If booking record does not exist, we must create one.
        // Let's check where the amount comes from based on type:
        $amount = 0;
        $details = "";

        if ($type === 'ride') {
            $rStmt = $pdo->prepare("SELECT fare, pickup_address, drop_address FROM rides WHERE id = ?");
            $rStmt->execute([$id]);
            $ride = $rStmt->fetch();
            if ($ride) {
                $amount = $ride['fare'];
                $details = json_encode(['pickup' => $ride['pickup_address'], 'drop' => $ride['drop_address']]);
            }
        } elseif ($type === 'tour') {
            $tStmt = $pdo->prepare("SELECT price_per_seat FROM group_tours WHERE id = ?");
            $tStmt->execute([$id]);
            $price = $tStmt->fetchColumn();
            $seats = isset($_GET['seats']) ? intval($_GET['seats']) : 1;
            $amount = $price * $seats;
            $details = json_encode(['seats' => $seats]);
        } elseif ($type === 'hotel') {
            $hStmt = $pdo->prepare("SELECT price_per_night FROM hotels WHERE id = ?");
            $hStmt->execute([$id]);
            $price = $hStmt->fetchColumn();
            $nights = isset($_GET['nights']) ? intval($_GET['nights']) : 1;
            $amount = $price * $nights;
            $details = json_encode(['nights' => $nights]);
        } elseif ($type === 'train' || $type === 'bus') {
            $tkStmt = $pdo->prepare("SELECT price FROM mock_tickets WHERE id = ?");
            $tkStmt->execute([$id]);
            $price = $tkStmt->fetchColumn();
            $qty = isset($_GET['qty']) ? intval($_GET['qty']) : 1;
            $amount = $price * $qty;
            $details = json_encode(['qty' => $qty]);
        }

        if ($amount <= 0) {
            $_SESSION['error'] = "Invalid booking amount calculated.";
            redirect('../user/home.php');
        }

        $ins = $pdo->prepare("INSERT INTO bookings (user_id, type, reference_id, amount, payment_status, details) VALUES (?, ?, ?, ?, 'pending', ?)");
        $ins->execute([$user_id, $type, $id, $amount, $details]);
        $booking_id = $pdo->lastInsertId();
        
        // Refetch booking
        $stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ?");
        $stmt->execute([$booking_id]);
        $booking = $stmt->fetch();
    }

    $booking_id = $booking['id'];
    $amount = $booking['amount'];

    // 2. Fetch User Info
    $userStmt = $pdo->prepare("SELECT name, phone, email FROM users WHERE id = ?");
    $userStmt->execute([$user_id]);
    $user = $userStmt->fetch();

    $name = $user['name'] ?: 'TripNovaa Customer';
    $phone = $user['phone'];
    $email = $user['email'] ?: 'customer@tripnovaa.com';

    // 3. Create Cashfree Order ID
    $cf_order_id = "ORDER_" . time() . "_" . mt_rand(1000, 9999);

    // 4. Request Cashfree Sandbox Endpoint
    $postFields = json_encode([
        "order_id" => $cf_order_id,
        "order_amount" => floatval($amount),
        "order_currency" => "INR",
        "customer_details" => [
            "customer_id" => "CUST_" . $user_id,
            "customer_name" => $name,
            "customer_email" => $email,
            "customer_phone" => $phone
        ],
        "order_meta" => [
            "return_url" => "http://localhost:8000/api/cashfree-webhook.php?order_id={order_id}"
        ]
    ]);

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, CASHFREE_API_URL . "/orders");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);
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
        throw new Exception("Cashfree API returned HTTP $httpCode: $response");
    }

    $resData = json_decode($response, true);
    
    if (isset($resData['payment_session_id'])) {
        $payment_session_id = $resData['payment_session_id'];

        // Update booking with Order ID
        $up = $pdo->prepare("UPDATE bookings SET cashfree_order_id = ? WHERE id = ?");
        $up->execute([$cf_order_id, $booking_id]);

    } else {
        throw new Exception("Payment session ID not found in Cashfree response: " . $response);
    }

} catch (Exception $e) {
    $_SESSION['error'] = "Payment Error: " . $e->getMessage();
    redirect('../user/home.php');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Redirecting to Payment Gateway</title>
    <!-- Remix Icon -->
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/style.css">
    <!-- Cashfree SDK -->
    <script src="https://sdk.cashfree.com/js/v3/cashfree.js"></script>
</head>
<body style="background:#080612; color:white; display:flex; justify-content:center; align-items:center; min-height:100vh;">
    <div class="app-container no-nav" style="box-shadow:none; border:none; text-align:center; padding:40px 20px; display:flex; flex-direction:column; justify-content:center; align-items:center;">
        <div class="glass-card" style="padding:40px 20px; width:100%;">
            <i class="ri-secure-payment-line" style="font-size: 56px; color:#00f2fe; display:block; margin-bottom:20px;"></i>
            <h2 style="font-weight:700;">Securing Payment...</h2>
            <p style="margin-top:10px; font-size:14px; color:var(--text-secondary);">Redirecting to Cashfree Checkout Sandbox.</p>
            <div style="margin-top:30px;">
                <i class="ri-loader-4-line ri-spin" style="font-size: 28px; color:#8a2be2;"></i>
            </div>
        </div>
    </div>

    <script>
        const cashfree = Cashfree({ mode: "sandbox" });
        cashfree.checkout({
            paymentSessionId: "<?php echo $payment_session_id; ?>"
        });
    </script>
</body>
</html>
