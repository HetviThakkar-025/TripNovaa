<?php
// admin/captains.php
$page_title = 'Manage Captains';
$no_nav = true;
$back_url = 'dashboard.php';
require_once __DIR__ . '/../includes/header.php';
require_admin_login();

$action = sanitize_input($_GET['action'] ?? '');
$cid = intval($_GET['id'] ?? 0);

if ($action === 'verify' && $cid > 0) {
    try {
        $stmt = $pdo->prepare("UPDATE captains SET is_verified = 1 WHERE id = ?");
        if ($stmt->execute([$cid])) {
            $_SESSION['success'] = "Captain registration approved!";
        }
    } catch (Exception $e) {
        $_SESSION['error'] = "Approval error: " . $e->getMessage();
    }
    redirect('captains.php');
}

if ($action === 'delete' && $cid > 0) {
    try {
        $stmt = $pdo->prepare("DELETE FROM captains WHERE id = ?");
        if ($stmt->execute([$cid])) {
            $_SESSION['success'] = "Captain record deleted.";
        }
    } catch (Exception $e) {
        $_SESSION['error'] = "Cannot delete captain: they have active rides or group tours.";
    }
    redirect('captains.php');
}

try {
    $stmt = $pdo->query("SELECT * FROM captains ORDER BY id DESC");
    $captains = $stmt->fetchAll();
} catch (Exception $e) {
    $_SESSION['error'] = "Error: " . $e->getMessage();
    $captains = [];
}
?>

<div style="padding: 15px;">
    <h2 style="font-size: 18px; margin-bottom: 15px; font-weight:700;">Novaa Captain Database</h2>

    <div class="glass-card" style="margin:0; padding:15px; overflow-x:auto;">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name / Details</th>
                    <th>Vehicle</th>
                    <th>License</th>
                    <th>Approved</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($captains) > 0): ?>
                    <?php foreach ($captains as $c): ?>
                        <tr>
                            <td><?php echo $c['id']; ?></td>
                            <td>
                                <strong><?php echo $c['name']; ?></strong><br>
                                <span style="font-size:10px; color:var(--text-muted);"><?php echo $c['phone']; ?></span><br>
                                <span style="font-size:10px; color:#fbbf24;"><i class="ri-star-fill"></i> <?php echo number_format($c['rating'], 1); ?></span>
                            </td>
                            <td>
                                <span style="text-transform:uppercase; font-size:11px; font-weight:bold; color:#00f2fe;"><?php echo $c['vehicle_type']; ?></span><br>
                                <span style="font-size:10px; color:var(--text-muted);"><?php echo $c['vehicle_number']; ?></span>
                            </td>
                            <td style="font-size:11px; font-family:monospace;"><?php echo $c['license_number']; ?></td>
                            <td>
                                <span class="badge <?php echo $c['is_verified'] ? 'badge-success' : 'badge-danger'; ?>">
                                    <?php echo $c['is_verified'] ? 'Yes' : 'No'; ?>
                                </span>
                            </td>
                            <td>
                                <div style="display:flex; gap:10px; align-items:center;">
                                    <?php if (!$c['is_verified']): ?>
                                        <a href="captains.php?action=verify&id=<?php echo $c['id']; ?>" style="color:var(--success); text-decoration:none;" title="Verify Captain"><i class="ri-checkbox-circle-line" style="font-size:18px;"></i></a>
                                    <?php endif; ?>
                                    <a href="captains.php?action=delete&id=<?php echo $c['id']; ?>" style="color:var(--danger); text-decoration:none;" onclick="return confirm('Permanently delete captain profile?');"><i class="ri-delete-bin-line" style="font-size:18px;"></i></a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align:center;">No captains registered in database yet.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
