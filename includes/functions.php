<?php
// includes/functions.php
require_once __DIR__ . '/../config/db.php';

// Sanitize user inputs
function sanitize_input($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

// Redirect helper
function redirect($url) {
    header("Location: " . $url);
    exit;
}

// Format currency
function format_price($amount) {
    return '₹' . number_format($amount, 2);
}

// Display alert messages
function show_alert() {
    if (isset($_SESSION['success'])) {
        echo '<div class="alert alert-success">' . $_SESSION['success'] . '</div>';
        unset($_SESSION['success']);
    }
    if (isset($_SESSION['error'])) {
        echo '<div class="alert alert-danger">' . $_SESSION['error'] . '</div>';
        unset($_SESSION['error']);
    }
}

// Display OTP Banner if any user or captain has a pending OTP
function get_dev_otp_banner() {
    global $pdo;
    $banner = '';
    
    // Check if there is an unverified user/captain with OTP
    if (isset($_SESSION['pending_user_id'])) {
        $stmt = $pdo->prepare("SELECT otp FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['pending_user_id']]);
        $res = $stmt->fetch();
        if ($res && $res['otp']) {
            $banner = '<div class="dev-otp-banner"><strong>[DEV ONLY]</strong> Pending User OTP: <span>' . $res['otp'] . '</span></div>';
        }
    } elseif (isset($_SESSION['pending_captain_id'])) {
        $stmt = $pdo->prepare("SELECT otp FROM captains WHERE id = ?");
        $stmt->execute([$_SESSION['pending_captain_id']]);
        $res = $stmt->fetch();
        if ($res && $res['otp']) {
            $banner = '<div class="dev-otp-banner"><strong>[DEV ONLY]</strong> Pending Captain OTP: <span>' . $res['otp'] . '</span></div>';
        }
    }
    return $banner;
}

// Helper to log wallet transaction and update wallet balance
function update_user_wallet($userId, $amount, $type, $reason) {
    global $pdo;
    try {
        $pdo->beginTransaction();
        
        // Update user balance
        if ($type === 'credit') {
            $stmt = $pdo->prepare("UPDATE users SET wallet_balance = wallet_balance + ? WHERE id = ?");
        } else {
            $stmt = $pdo->prepare("UPDATE users SET wallet_balance = wallet_balance - ? WHERE id = ?");
        }
        $stmt->execute([$amount, $userId]);
        
        // Log transaction
        $stmt2 = $pdo->prepare("INSERT INTO wallet_transactions (user_id, type, amount, reason) VALUES (?, ?, ?, ?)");
        $stmt2->execute([$userId, $type, $amount, $reason]);
        
        $pdo->commit();
        return true;
    } catch (Exception $e) {
        $pdo->rollBack();
        return false;
    }
}
?>
