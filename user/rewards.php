<?php
// user/rewards.php
$page_title = 'Novaa Rewards';
$active_tab = 'rewards';
require_once __DIR__ . '/../includes/header.php';
require_user_login();

$user_id = $_SESSION['user_id'];

// Define Points calculator inline
function calculate_loyalty_points($userId, $pdo) {
    // 1. Get count of paid bookings
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = ? AND payment_status = 'paid'");
    $stmt->execute([$userId]);
    $paid_bookings = intval($stmt->fetchColumn() ?? 0);
    
    // Each paid booking grants 50 loyalty points
    $points_earned = $paid_bookings * 50;
    
    // 2. Count points redeemed
    $stmt2 = $pdo->prepare("SELECT SUM(r.points_required) FROM user_rewards ur JOIN rewards r ON ur.reward_id = r.id WHERE ur.user_id = ?");
    $stmt2->execute([$userId]);
    $points_redeemed = intval($stmt2->fetchColumn() ?? 0);
    
    return max(0, $points_earned - $points_redeemed);
}

$user_points = calculate_loyalty_points($user_id, $pdo);

// Handle rewards redemption
$action = sanitize_input($_GET['action'] ?? '');
$reward_id = intval($_GET['reward_id'] ?? 0);

if ($action === 'redeem' && $reward_id > 0) {
    try {
        // Fetch reward price
        $stmt = $pdo->prepare("SELECT points_required, title FROM rewards WHERE id = ?");
        $stmt->execute([$reward_id]);
        $reward = $stmt->fetch();
        
        if ($reward) {
            $required = intval($reward['points_required']);
            if ($user_points >= $required) {
                // Deduct points by recording redemption
                $ins = $pdo->prepare("INSERT INTO user_rewards (user_id, reward_id) VALUES (?, ?)");
                $ins->execute([$user_id, $reward_id]);
                
                $_SESSION['success'] = "Successfully redeemed: " . $reward['title'] . "! Voucher code shown in profile.";
            } else {
                $_SESSION['error'] = "Insufficient points! Complete more bookings to earn points.";
            }
        } else {
            $_SESSION['error'] = "Reward not found.";
        }
    } catch (Exception $e) {
        $_SESSION['error'] = "Database error: " . $e->getMessage();
    }
    redirect('rewards.php');
}

// Fetch all available rewards
try {
    $stmt = $pdo->query("SELECT * FROM rewards ORDER BY points_required ASC");
    $rewards = $stmt->fetchAll();
    
    // Fetch redeemed rewards
    $redStmt = $pdo->prepare("SELECT ur.*, r.title, r.icon FROM user_rewards ur JOIN rewards r ON ur.reward_id = r.id WHERE ur.user_id = ? ORDER BY ur.redeemed_at DESC");
    $redStmt->execute([$user_id]);
    $redeemed_history = $redStmt->fetchAll();
} catch (Exception $e) {
    $_SESSION['error'] = "Error fetching rewards: " . $e->getMessage();
    $rewards = [];
    $redeemed_history = [];
}
?>

<div style="padding: 15px;">
    <!-- Points Status Header -->
    <div class="glass-card" style="margin: 10px 0 20px 0; text-align: center; padding: 25px 20px; background: linear-gradient(135deg, rgba(22, 19, 44, 0.9), rgba(0, 242, 254, 0.15)); border-color: #00f2fe;">
        <i class="ri-gift-fill" style="font-size:36px; color:#00f2fe; display:block; margin-bottom:10px;"></i>
        <p style="font-size: 13px; color: var(--text-secondary);">Your Loyalty Balance</p>
        <h1 style="font-size: 40px; font-weight: 800; color: #fff; margin-top: 5px;"><?php echo $user_points; ?> <span style="font-size:16px; font-weight:500; color:var(--text-secondary);">Points</span></h1>
        <p style="font-size: 11px; color: var(--text-muted); margin-top: 5px;">Earn 50 points on every paid ride, hotel, or ticket booking!</p>
    </div>

    <!-- Available Rewards -->
    <h3 style="font-size:16px; margin-bottom: 15px; font-weight: 600; padding-left: 5px;">Available Vouchers</h3>
    
    <div style="display:flex; flex-direction:column; gap:12px; margin-bottom:30px;">
        <?php if (count($rewards) > 0): ?>
            <?php foreach ($rewards as $r): 
                $canRedeem = ($user_points >= $r['points_required']);
            ?>
                <div class="glass-card" style="margin:0; padding:15px; display:flex; justify-content:space-between; align-items:center;">
                    <div style="display:flex; align-items:center; gap:15px; flex:1; margin-right:10px;">
                        <div class="card-icon" style="background:rgba(0, 242, 254, 0.1); color:#00f2fe; font-size:24px; width:48px; height:48px; border-radius:12px;">
                            <i class="<?php echo $r['icon']; ?>"></i>
                        </div>
                        <div>
                            <h4 style="font-size:14px; font-weight:600; color:#fff;"><?php echo $r['title']; ?></h4>
                            <p style="font-size:11px; color:var(--text-secondary); margin-top:3px;"><?php echo $r['description']; ?></p>
                            <span style="font-size:11px; color:#fbbf24; font-weight:500; display:block; margin-top:5px;"><i class="ri-copper-coin-line"></i> <?php echo $r['points_required']; ?> pts required</span>
                        </div>
                    </div>
                    <div>
                        <?php if ($canRedeem): ?>
                            <a href="rewards.php?action=redeem&reward_id=<?php echo $r['id']; ?>" class="btn btn-primary btn-sm" style="margin:0; padding:6px 12px;" onclick="return confirm('Redeem this voucher for <?php echo $r['points_required']; ?> points?');">Redeem</a>
                        <?php else: ?>
                            <button class="btn btn-secondary btn-sm" style="margin:0; padding:6px 12px; opacity:0.5; cursor:not-allowed;" disabled>Locked</button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Redeemed Voucher codes -->
    <h3 style="font-size:16px; margin-bottom: 15px; font-weight: 600; padding-left: 5px;">My Redeemed Vouchers</h3>
    
    <div class="card-list" style="padding:0;">
        <?php if (count($redeemed_history) > 0): ?>
            <?php foreach ($redeemed_history as $history): 
                // Generate a fake voucher code based on redemption ID
                $fake_code = "NOVA-" . strtoupper(substr(md5($history['id']), 0, 8));
            ?>
                <div class="card-list-item">
                    <div class="card-list-left">
                        <div class="card-icon" style="background:rgba(16, 185, 129, 0.15); color:var(--success);">
                            <i class="<?php echo $history['icon']; ?>"></i>
                        </div>
                        <div>
                            <h4 style="font-size: 14px; font-weight: 600;"><?php echo $history['title']; ?></h4>
                            <p style="font-size: 11px; color: var(--text-muted); margin-top: 3px;">Redeemed: <?php echo date('d M Y', strtotime($history['redeemed_at'])); ?></p>
                        </div>
                    </div>
                    <div class="card-list-right">
                        <span style="font-family:monospace; background:rgba(255,255,255,0.08); padding:3px 8px; border-radius:4px; font-size:12px; font-weight:bold; color:#00f2fe;"><?php echo $fake_code; ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="glass-card" style="margin:0; text-align:center; padding:25px;">
                <p>You haven't redeemed any vouchers yet.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
