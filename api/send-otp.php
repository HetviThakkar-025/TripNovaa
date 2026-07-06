<?php
// api/send-otp.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Only POST method is allowed.']);
    exit;
}

$phone = sanitize_input($_POST['phone'] ?? '');
$role = sanitize_input($_POST['role'] ?? 'user');

if (empty($phone)) {
    echo json_encode(['success' => false, 'message' => 'Phone number is required.']);
    exit;
}

try {
    $otp = sprintf("%06d", mt_rand(100000, 999999));
    $expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));

    if ($role === 'user') {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE phone = ?");
        $stmt->execute([$phone]);
        $uid = $stmt->fetchColumn();

        if ($uid) {
            $up = $pdo->prepare("UPDATE users SET otp = ?, otp_expiry = ? WHERE id = ?");
            $up->execute([$otp, $expiry, $uid]);
            $_SESSION['pending_user_id'] = $uid;
            $_SESSION['role'] = 'user';
            echo json_encode(['success' => true, 'message' => 'User OTP sent successfully.', 'otp' => $otp]);
        } else {
            echo json_encode(['success' => false, 'message' => 'User phone number not registered.']);
        }
    } else {
        $stmt = $pdo->prepare("SELECT id FROM captains WHERE phone = ?");
        $stmt->execute([$phone]);
        $cid = $stmt->fetchColumn();

        if ($cid) {
            $up = $pdo->prepare("UPDATE captains SET otp = ?, otp_expiry = ? WHERE id = ?");
            $up->execute([$otp, $expiry, $cid]);
            $_SESSION['pending_captain_id'] = $cid;
            $_SESSION['role'] = 'captain';
            echo json_encode(['success' => true, 'message' => 'Captain OTP sent successfully.', 'otp' => $otp]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Captain phone number not registered.']);
        }
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
