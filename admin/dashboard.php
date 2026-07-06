<?php
// admin/dashboard.php
$page_title = 'Admin Console';
$no_nav = true; // Admins don't get the mobile bottom bar
require_once __DIR__ . '/../includes/header.php';
require_admin_login();

// Handle Logout
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    logout();
    $_SESSION['success'] = "Logged out successfully from Admin Console.";
    redirect('login.php');
}

// Fetch aggregate statistics
try {
    $userCount = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $captainCount = $pdo->query("SELECT COUNT(*) FROM captains")->fetchColumn();
    $rideCount = $pdo->query("SELECT COUNT(*) FROM rides WHERE status = 'completed'")->fetchColumn();
    $tourRevenue = $pdo->query("SELECT SUM(amount) FROM bookings WHERE type = 'tour' AND payment_status = 'paid'")->fetchColumn() ?? 0;
    $hotelRevenue = $pdo->query("SELECT SUM(amount) FROM bookings WHERE type = 'hotel' AND payment_status = 'paid'")->fetchColumn() ?? 0;
    $totalFares = $pdo->query("SELECT SUM(fare) FROM rides WHERE status = 'completed'")->fetchColumn() ?? 0;
} catch (Exception $e) {
    $userCount = $captainCount = $rideCount = $tourRevenue = $hotelRevenue = $totalFares = 0;
}
?>

<div style="padding: 15px;">
    <!-- Welcome Banner -->
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 25px; margin-top: 10px;">
        <div>
            <h2 style="font-weight: 800; font-size:22px;">Console Dashboard</h2>
            <p style="font-size:13px; color: var(--text-secondary);">Logged in as: <?php echo $_SESSION['admin_name']; ?></p>
        </div>
        <a href="dashboard.php?action=logout" class="btn btn-danger btn-sm" style="width:auto; padding: 6px 12px; font-size: 11px;">
            Logout <i class="ri-logout-box-r-line"></i>
        </a>
    </div>

    <!-- Quick Stats Cards -->
    <h3 style="font-size: 15px; margin-bottom: 12px; font-weight:600; padding-left:5px;">System Overview</h3>
    <div class="stats-grid" style="padding:0; margin-bottom: 25px; grid-template-columns: repeat(2, 1fr);">
        <div class="stat-card">
            <span class="stat-label">Total Customers</span>
            <div class="stat-value"><?php echo $userCount; ?></div>
        </div>
        <div class="stat-card">
            <span class="stat-label">Active Captains</span>
            <div class="stat-value"><?php echo $captainCount; ?></div>
        </div>
        <div class="stat-card" style="margin-top: 10px;">
            <span class="stat-label">Completed Rides</span>
            <div class="stat-value"><?php echo $rideCount; ?></div>
        </div>
        <div class="stat-card" style="margin-top: 10px;">
            <span class="stat-label">Gross Rides Fare</span>
            <div class="stat-value" style="font-size:18px; line-height:36px;"><?php echo format_price($totalFares); ?></div>
        </div>
    </div>

    <div class="stats-grid" style="padding:0; margin-bottom: 25px;">
        <div class="stat-card">
            <span class="stat-label">Tour Revenue (Paid)</span>
            <div class="stat-value" style="color:var(--success);"><?php echo format_price($tourRevenue); ?></div>
        </div>
        <div class="stat-card">
            <span class="stat-label">Hotel Revenue (Paid)</span>
            <div class="stat-value" style="color:var(--success);"><?php echo format_price($hotelRevenue); ?></div>
        </div>
    </div>

    <!-- Administration Navigation Menu -->
    <h3 style="font-size: 15px; margin-bottom: 12px; font-weight:600; padding-left:5px;">Administrative Sub-consoles</h3>
    <div style="display:flex; flex-direction:column; gap:10px;">
        <a href="users.php" class="btn btn-secondary" style="text-align:left; justify-content:space-between;">
            <span><i class="ri-user-line" style="margin-right:8px; color:#00f2fe;"></i> Manage Customers</span>
            <i class="ri-arrow-right-s-line"></i>
        </a>
        <a href="captains.php" class="btn btn-secondary" style="text-align:left; justify-content:space-between;">
            <span><i class="ri-steering-line" style="margin-right:8px; color:#00f2fe;"></i> Manage Captains</span>
            <i class="ri-arrow-right-s-line"></i>
        </a>
        <a href="rides.php" class="btn btn-secondary" style="text-align:left; justify-content:space-between;">
            <span><i class="ri-car-line" style="margin-right:8px; color:#a855f7;"></i> Manage Rides</span>
            <i class="ri-arrow-right-s-line"></i>
        </a>
        <a href="tours.php" class="btn btn-secondary" style="text-align:left; justify-content:space-between;">
            <span><i class="ri-compass-3-line" style="margin-right:8px; color:#10b981;"></i> Manage Group Tours</span>
            <i class="ri-arrow-right-s-line"></i>
        </a>
        <a href="hotels.php" class="btn btn-secondary" style="text-align:left; justify-content:space-between;">
            <span><i class="ri-hotel-line" style="margin-right:8px; color:#fbbf24;"></i> Manage Hotels</span>
            <i class="ri-arrow-right-s-line"></i>
        </a>
        <a href="restaurants.php" class="btn btn-secondary" style="text-align:left; justify-content:space-between;">
            <span><i class="ri-restaurant-line" style="margin-right:8px; color:#e11d48;"></i> Manage Restaurants</span>
            <i class="ri-arrow-right-s-line"></i>
        </a>
        <a href="rewards.php" class="btn btn-secondary" style="text-align:left; justify-content:space-between;">
            <span><i class="ri-gift-line" style="margin-right:8px; color:#60a5fa;"></i> Manage Loyalty Rewards</span>
            <i class="ri-arrow-right-s-line"></i>
        </a>
        <a href="payments.php" class="btn btn-secondary" style="text-align:left; justify-content:space-between;">
            <span><i class="ri-bank-card-line" style="margin-right:8px; color:#14b8a6;"></i> View Bookings & Payments</span>
            <i class="ri-arrow-right-s-line"></i>
        </a>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
