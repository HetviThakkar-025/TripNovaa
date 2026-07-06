<?php
// user/chat.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_user_login();

// Auto-route to the active ride's chat if one exists
try {
    $stmt = $pdo->prepare("SELECT id FROM rides WHERE user_id = ? AND status IN ('accepted', 'ongoing') ORDER BY id DESC LIMIT 1");
    $stmt->execute([$_SESSION['user_id']]);
    $ride_id = $stmt->fetchColumn();

    if ($ride_id) {
        redirect("ride-tracking.php?ride_id=" . $ride_id);
    } else {
        $_SESSION['error'] = "No active trip found to initiate chat.";
        redirect("home.php");
    }
} catch (Exception $e) {
    redirect("home.php");
}
?>
