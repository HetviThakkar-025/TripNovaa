<?php
// admin/rewards.php
$page_title = 'Manage Rewards';
$no_nav = true;
$back_url = 'dashboard.php';
require_once __DIR__ . '/../includes/header.php';
require_admin_login();

$action = sanitize_input($_GET['action'] ?? '');

// Handle Add Reward
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'add') {
    $title = sanitize_input($_POST['title'] ?? '');
    $description = sanitize_input($_POST['description'] ?? '');
    $points = intval($_POST['points_required'] ?? 0);
    $icon = sanitize_input($_POST['icon'] ?? 'ri-gift-line');

    if (empty($title) || empty($description) || $points <= 0) {
        $_SESSION['error'] = "All fields are required.";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO rewards (title, description, points_required, icon) VALUES (?, ?, ?, ?)");
            if ($stmt->execute([$title, $description, $points, $icon])) {
                $_SESSION['success'] = "New loyalty reward added!";
            } else {
                $_SESSION['error'] = "Failed to add reward.";
            }
        } catch (Exception $e) {
            $_SESSION['error'] = "Database error: " . $e->getMessage();
        }
    }
    redirect('rewards.php');
}

// Handle Delete Reward
if ($action === 'delete') {
    $rid = intval($_GET['id'] ?? 0);
    if ($rid > 0) {
        try {
            $stmt = $pdo->prepare("DELETE FROM rewards WHERE id = ?");
            if ($stmt->execute([$rid])) {
                $_SESSION['success'] = "Loyalty reward deleted.";
            }
        } catch (Exception $e) {
            $_SESSION['error'] = "Cannot delete reward: customer redemption logs exist.";
        }
    }
    redirect('rewards.php');
}

// Fetch rewards
try {
    $stmt = $pdo->query("SELECT * FROM rewards ORDER BY points_required ASC");
    $rewards = $stmt->fetchAll();
} catch (Exception $e) {
    $_SESSION['error'] = "Error: " . $e->getMessage();
    $rewards = [];
}
?>

<div style="padding: 15px;">
    <h2 style="font-size: 18px; margin-bottom: 15px; font-weight:700;">Novaa Rewards Management</h2>

    <!-- Add Reward Form -->
    <div class="glass-card" style="margin:0 0 20px 0; padding:15px;">
        <h3 style="font-size: 14px; margin-bottom: 12px; font-weight:600;"><i class="ri-add-circle-fill" style="color:#00f2fe;"></i> Add New Reward Option</h3>
        <form method="POST" action="rewards.php?action=add">
            <div class="form-group">
                <label class="form-label">Reward Title</label>
                <input type="text" name="title" class="form-control" placeholder="Free Bus Ride Coupon" required>
            </div>
            
            <div class="form-group">
                <label class="form-label">Description</label>
                <input type="text" name="description" class="form-control" placeholder="Redeem to get a free bus ride voucher." required>
            </div>

            <div style="display:flex; gap:10px;">
                <div class="form-group" style="flex:1;">
                    <label class="form-label">Points Required</label>
                    <input type="number" name="points_required" class="form-control" placeholder="120" required>
                </div>
                <div class="form-group" style="flex:1;">
                    <label class="form-label">Icon Class (RemixIcon)</label>
                    <input type="text" name="icon" class="form-control" value="ri-gift-line" required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-sm" style="width:100%;">
                Publish Reward <i class="ri-checkbox-circle-line"></i>
            </button>
        </form>
    </div>

    <!-- Reward List -->
    <h3 style="font-size:15px; margin-bottom:12px; font-weight:600; padding-left:5px;">Existing Vouchers</h3>
    
    <div class="glass-card" style="margin:0; padding:15px; overflow-x:auto;">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Icon</th>
                    <th>Reward Title</th>
                    <th>Points</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($rewards) > 0): ?>
                    <?php foreach ($rewards as $r): ?>
                        <tr>
                            <td><?php echo $r['id']; ?></td>
                            <td><i class="<?php echo $r['icon']; ?>" style="font-size:18px; color:#00f2fe;"></i></td>
                            <td><strong><?php echo $r['title']; ?></strong><br><span style="font-size:10px; color:var(--text-muted);"><?php echo $r['description']; ?></span></td>
                            <td style="color:#fbbf24; font-weight:bold;"><?php echo $r['points_required']; ?> pts</td>
                            <td>
                                <a href="rewards.php?action=delete&id=<?php echo $r['id']; ?>" style="color:var(--danger); text-decoration:none; font-size:16px;" onclick="return confirm('Delete this reward option?');"><i class="ri-delete-bin-line"></i></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" style="text-align:center;">No rewards registered.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
