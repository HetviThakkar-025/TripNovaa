<?php
// captain/profile.php
$page_title = 'My Profile';
$active_tab = 'profile';
require_once __DIR__ . '/../includes/header.php';
require_captain_login();

$captain_id = $_SESSION['captain_id'];

// Handle logout action
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    logout();
    $_SESSION['success'] = "Logged out successfully.";
    redirect('../auth/login.php');
}

// Fetch captain details
$stmt = $pdo->prepare("SELECT * FROM captains WHERE id = ?");
$stmt->execute([$captain_id]);
$captain = $stmt->fetch();
?>

<div style="padding: 15px;">
    <!-- Profile Card Header -->
    <div class="glass-card" style="margin: 10px 0 20px 0; text-align: center; padding: 25px 20px;">
        <div style="width: 80px; height: 80px; border-radius: 50%; background: var(--primary-grad); margin: 0 auto 15px auto; display: flex; align-items: center; justify-content: center; font-size: 32px; font-weight: 700; color: white; border: 3px solid #fff; box-shadow: 0 0 20px var(--glow-color);">
            <?php echo strtoupper(substr($captain['name'], 0, 1)); ?>
        </div>
        <h2 style="font-weight: 700; font-size: 20px;"><?php echo $captain['name']; ?></h2>
        <p style="font-size: 13px; color: var(--text-secondary); margin-top: 3px;"><?php echo $captain['phone']; ?></p>
        
        <div style="display: inline-flex; align-items: center; gap: 4px; font-size: 14px; margin-top: 10px; color: #fbbf24; background: rgba(251,191,36,0.1); padding: 4px 12px; border-radius: 15px;">
            <i class="ri-star-fill"></i> <span>Rating: <?php echo number_format($captain['rating'], 1); ?> / 5.0</span>
        </div>
    </div>

    <!-- Vehicle & Personal Information -->
    <h3 style="font-size:15px; margin-bottom: 12px; font-weight: 600; padding-left: 5px;">Vehicle & License Details</h3>
    <div class="glass-card" style="margin: 0 0 20px 0; padding: 15px;">
        <div style="display:flex; justify-content:space-between; margin-bottom: 12px; font-size:14px;">
            <span style="color: var(--text-secondary);">Vehicle Category</span>
            <strong style="color: #fff; text-transform: uppercase;"><?php echo $captain['vehicle_type']; ?></strong>
        </div>
        <div style="display:flex; justify-content:space-between; margin-bottom: 12px; font-size:14px;">
            <span style="color: var(--text-secondary);">Vehicle Number</span>
            <strong style="color: #fff; text-transform: uppercase;"><?php echo $captain['vehicle_number']; ?></strong>
        </div>
        <div style="display:flex; justify-content:space-between; font-size:14px;">
            <span style="color: var(--text-secondary);">Driver License</span>
            <strong style="color: #fff; text-transform: uppercase;"><?php echo $captain['license_number']; ?></strong>
        </div>
    </div>

    <!-- Account Actions -->
    <div style="display: flex; flex-direction: column; gap: 10px;">
        <a href="/captain/create-tour.php" class="btn btn-secondary">
            <i class="ri-add-circle-line" style="color: #00f2fe;"></i> Create Group Tour Package
        </a>
        <a href="profile.php?action=logout" class="btn btn-danger" onclick="return confirm('Are you sure you want to logout?');">
            Logout Account <i class="ri-logout-box-r-line"></i>
        </a>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
