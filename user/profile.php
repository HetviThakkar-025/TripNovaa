<?php
// user/profile.php
$page_title = 'My Profile';
$active_tab = 'profile';
require_once __DIR__ . '/../includes/header.php';
require_user_login();

$user_id = $_SESSION['user_id'];

// Handle logout
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    logout();
    $_SESSION['success'] = "Logged out successfully.";
    redirect('../auth/login.php');
}

// Fetch user info
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    // Count user bookings
    $bookStmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = ? AND payment_status = 'paid'");
    $bookStmt->execute([$user_id]);
    $booking_count = intval($bookStmt->fetchColumn() ?? 0);
    
    // Calculate loyalty points
    $redStmt = $pdo->prepare("SELECT SUM(r.points_required) FROM user_rewards ur JOIN rewards r ON ur.reward_id = r.id WHERE ur.user_id = ?");
    $redStmt->execute([$user_id]);
    $points_redeemed = intval($redStmt->fetchColumn() ?? 0);
    $user_points = max(0, ($booking_count * 50) - $points_redeemed);
} catch (Exception $e) {
    $_SESSION['error'] = "Error loading profile details.";
}
?>

<div style="padding: 15px;">
    <!-- Profile Card Header -->
    <div class="glass-card" style="margin: 10px 0 20px 0; text-align: center; padding: 25px 20px;">
        <div style="width: 80px; height: 80px; border-radius: 50%; background: var(--primary-grad); margin: 0 auto 15px auto; display: flex; align-items: center; justify-content: center; font-size: 32px; font-weight: 700; color: white; border: 3px solid #fff; box-shadow: 0 0 20px var(--glow-color);">
            <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
        </div>
        <h2 style="font-weight: 700; font-size: 20px;"><?php echo $user['name']; ?></h2>
        <p style="font-size: 13px; color: var(--text-secondary); margin-top: 3px;"><?php echo $user['phone']; ?></p>
        
        <div style="display: flex; justify-content: center; gap: 10px; margin-top: 15px;">
            <span style="font-size: 12px; color: #00f2fe; background: rgba(0, 242, 254, 0.1); padding: 4px 12px; border-radius: 15px; font-weight:600;">
                <i class="ri-copper-coin-line"></i> <?php echo $user_points; ?> Points
            </span>
            <span style="font-size: 12px; color: #a855f7; background: rgba(168, 85, 247, 0.1); padding: 4px 12px; border-radius: 15px; font-weight:600;">
                <i class="ri-book-read-line"></i> <?php echo $booking_count; ?> Bookings
            </span>
        </div>
    </div>

    <!-- Contact details -->
    <h3 style="font-size:15px; margin-bottom: 12px; font-weight: 600; padding-left: 5px;">Personal Details</h3>
    <div class="glass-card" style="margin: 0 0 20px 0; padding: 15px;">
        <div style="display:flex; justify-content:space-between; margin-bottom: 12px; font-size:14px;">
            <span style="color: var(--text-secondary);">Email Address</span>
            <strong style="color: #fff;"><?php echo $user['email']; ?></strong>
        </div>
        <div style="display:flex; justify-content:space-between; margin-bottom: 12px; font-size:14px;">
            <span style="color: var(--text-secondary);">Member Since</span>
            <strong style="color: #fff;"><?php echo date('d M Y', strtotime($user['created_at'])); ?></strong>
        </div>
        <div style="display:flex; justify-content:space-between; font-size:14px;">
            <span style="color: var(--text-secondary);">Wallet Balance</span>
            <strong style="color: #00f2fe;"><?php echo format_price($user['wallet_balance']); ?></strong>
        </div>
    </div>

    <!-- Account Actions -->
    <div style="display: flex; flex-direction: column; gap: 10px;">
        <a href="/user/wallet.php" class="btn btn-secondary">
            <i class="ri-wallet-3-line" style="color: #00f2fe;"></i> Top-Up Wallet Balance
        </a>
        <a href="/user/rewards.php" class="btn btn-secondary">
            <i class="ri-gift-line" style="color: #a855f7;"></i> View Redeemed Vouchers
        </a>
        <a href="profile.php?action=logout" class="btn btn-danger" onclick="return confirm('Are you sure you want to logout?');">
            Logout Account <i class="ri-logout-box-r-line"></i>
        </a>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
