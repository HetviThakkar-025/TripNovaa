<?php
// captain/earnings.php
$page_title = 'My Earnings';
$active_tab = 'earnings';
require_once __DIR__ . '/../includes/header.php';
require_captain_login();

$captain_id = $_SESSION['captain_id'];

// Get sum of completed rides
$sumStmt = $pdo->prepare("SELECT SUM(fare) AS total, COUNT(id) AS trip_count FROM rides WHERE captain_id = ? AND status = 'completed'");
$sumStmt->execute([$captain_id]);
$stats = $sumStmt->fetch();
$total_earnings = floatval($stats['total'] ?? 0);
$trip_count = intval($stats['trip_count'] ?? 0);

// Get list of completed rides
$ridesStmt = $pdo->prepare("SELECT * FROM rides WHERE captain_id = ? AND status = 'completed' ORDER BY completed_at DESC");
$ridesStmt->execute([$captain_id]);
$completed_rides = $ridesStmt->fetchAll();
?>

<div style="padding: 15px;">
    <div style="text-align: center; margin-bottom: 25px; margin-top: 10px;">
        <p style="font-size: 14px; color: var(--text-secondary);">Total Earnings</p>
        <h1 style="font-size: 36px; font-weight: 800; color: #00f2fe; margin-top: 5px;"><?php echo format_price($total_earnings); ?></h1>
        <p style="font-size: 13px; color: var(--text-muted); margin-top: 5px;">from <?php echo $trip_count; ?> completed trips</p>
    </div>

    <div class="stats-grid" style="padding: 0; margin-bottom: 25px;">
        <div class="stat-card">
            <span class="stat-label">Total Rides</span>
            <div class="stat-value"><?php echo $trip_count; ?></div>
        </div>
        <div class="stat-card">
            <span class="stat-label">Avg. / Trip</span>
            <div class="stat-value"><?php echo $trip_count > 0 ? format_price($total_earnings / $trip_count) : '₹0'; ?></div>
        </div>
    </div>

    <h3 style="font-size:16px; margin-bottom: 15px; font-weight: 600;">Trip History</h3>

    <div class="card-list" style="padding: 0;">
        <?php if (count($completed_rides) > 0): ?>
            <?php foreach ($completed_rides as $ride): ?>
                <div class="card-list-item">
                    <div class="card-list-left">
                        <div class="card-icon" style="background: rgba(138, 43, 226, 0.15); color: #8a2be2;">
                            <i class="ri-car-fill"></i>
                        </div>
                        <div>
                            <h4 style="font-size: 14px; font-weight: 600;"><?php echo $ride['drop_address']; ?></h4>
                            <p style="font-size: 11px; color: var(--text-muted); margin-top: 3px;"><?php echo date('d M Y, h:i A', strtotime($ride['completed_at'])); ?></p>
                        </div>
                    </div>
                    <div class="card-list-right">
                        <strong style="color: #00f2fe;"><?php echo format_price($ride['fare']); ?></strong>
                        <p style="font-size: 11px; color: var(--text-secondary); margin-top: 3px;"><?php echo $ride['distance_km']; ?> km</p>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="glass-card" style="margin: 0; text-align: center; padding: 25px;">
                <p>No completed rides yet. Go online to accept rides!</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
