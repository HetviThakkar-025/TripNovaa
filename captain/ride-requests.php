<?php
// captain/ride-requests.php
$page_title = 'Ride Requests';
$active_tab = 'requests';
require_once __DIR__ . '/../includes/header.php';
require_captain_login();

// Fetch captain vehicle type
$captain_id = $_SESSION['captain_id'];
$vStmt = $pdo->prepare("SELECT vehicle_type FROM captains WHERE id = ?");
$vStmt->execute([$captain_id]);
$vType = $vStmt->fetchColumn();

// Fetch all requested rides matching vehicle type
$stmt = $pdo->prepare("SELECT r.*, u.name AS user_name FROM rides r JOIN users u ON r.user_id = u.id WHERE r.status = 'requested' AND r.vehicle_type = ? ORDER BY r.requested_at DESC");
$stmt->execute([$vType]);
$pending_rides = $stmt->fetchAll();
?>

<div style="padding: 15px;">
    <h2 style="font-size: 18px; margin-bottom: 15px; font-weight: 700;">Nearby Ride Requests</h2>
    
    <div class="card-list" style="padding: 0;">
        <?php if (count($pending_rides) > 0): ?>
            <?php foreach ($pending_rides as $ride): ?>
                <div class="glass-card" style="margin: 0 0 15px 0; padding: 15px;">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 10px;">
                        <span class="badge badge-info" style="font-size:10px;"><?php echo ucfirst($ride['vehicle_type']); ?></span>
                        <strong style="color: #00f2fe; font-size:16px;"><?php echo format_price($ride['fare']); ?></strong>
                    </div>
                    <div style="font-size: 13px; line-height: 1.5; margin-bottom: 15px;">
                        <div><strong style="color: var(--text-muted);">Pickup:</strong> <?php echo $ride['pickup_address']; ?></div>
                        <div style="margin-top: 4px;"><strong style="color: var(--text-muted);">Drop:</strong> <?php echo $ride['drop_address']; ?></div>
                        <div style="margin-top: 4px;"><strong style="color: var(--text-muted);">Distance:</strong> <?php echo $ride['distance_km']; ?> km</div>
                    </div>
                    <a href="home.php?action=accept&ride_id=<?php echo $ride['id']; ?>" class="btn btn-primary btn-sm" style="width: 100%;">
                        Accept Ride
                    </a>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="glass-card" style="margin: 0; text-align: center; padding: 30px;">
                <i class="ri-radar-line" style="font-size: 40px; color: var(--text-muted); display:block; margin-bottom: 10px; animation: pulse 1s infinite alternate;"></i>
                <p>No ride requests currently available. Go Online on the Home dashboard to receive requests.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
