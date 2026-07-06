<?php
// admin/rides.php
$page_title = 'Manage Rides';
$no_nav = true;
$back_url = 'dashboard.php';
require_once __DIR__ . '/../includes/header.php';
require_admin_login();

try {
    $stmt = $pdo->query("
        SELECT r.*, u.name AS user_name, c.name AS captain_name 
        FROM rides r 
        LEFT JOIN users u ON r.user_id = u.id 
        LEFT JOIN captains c ON r.captain_id = c.id 
        ORDER BY r.requested_at DESC
    ");
    $rides = $stmt->fetchAll();
} catch (Exception $e) {
    $_SESSION['error'] = "Error loading rides: " . $e->getMessage();
    $rides = [];
}
?>

<div style="padding: 15px;">
    <h2 style="font-size: 18px; margin-bottom: 15px; font-weight:700;">Novaa Rides Logs</h2>

    <div class="glass-card" style="margin:0; padding:15px; overflow-x:auto;">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Customer</th>
                    <th>Captain</th>
                    <th>Route Detail</th>
                    <th>Fare</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($rides) > 0): ?>
                    <?php foreach ($rides as $r): 
                        $statusBadge = 'badge-pending';
                        if ($r['status'] === 'completed') $statusBadge = 'badge-success';
                        if ($r['status'] === 'ongoing') $statusBadge = 'badge-info';
                        if ($r['status'] === 'cancelled') $statusBadge = 'badge-danger';
                    ?>
                        <tr>
                            <td><?php echo $r['id']; ?></td>
                            <td><strong><?php echo $r['user_name']; ?></strong></td>
                            <td><?php echo $r['captain_name'] ?: '<span style="color:var(--text-muted);">None</span>'; ?></td>
                            <td style="font-size:11px; max-width:180px; word-break:break-all;">
                                <strong>From:</strong> <?php echo $r['pickup_address']; ?><br>
                                <strong>To:</strong> <?php echo $r['drop_address']; ?><br>
                                <span style="color:var(--text-muted);"><?php echo $r['distance_km']; ?> km | <?php echo strtoupper($r['vehicle_type']); ?></span>
                            </td>
                            <td style="color:#00f2fe; font-weight:bold;"><?php echo format_price($r['fare']); ?></td>
                            <td>
                                <span class="badge <?php echo $statusBadge; ?>">
                                    <?php echo ucfirst($r['status']); ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align:center;">No rides requested yet.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
