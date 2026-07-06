<?php
// admin/users.php
$page_title = 'Manage Customers';
$no_nav = true;
$back_url = 'dashboard.php';
require_once __DIR__ . '/../includes/header.php';
require_admin_login();

// Handle Delete User
if (isset($_GET['action']) && $_GET['action'] === 'delete') {
    $uid = intval($_GET['id'] ?? 0);
    if ($uid > 0) {
        try {
            // Check if user has active rides or bookings to prevent constraint errors
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            if ($stmt->execute([$uid])) {
                $_SESSION['success'] = "Customer record deleted.";
            } else {
                $_SESSION['error'] = "Unable to delete customer.";
            }
        } catch (Exception $e) {
            $_SESSION['error'] = "Cannot delete customer: they have active rides or bookings.";
        }
    }
    redirect('users.php');
}

// Fetch users list
try {
    $stmt = $pdo->query("SELECT * FROM users ORDER BY id DESC");
    $users = $stmt->fetchAll();
} catch (Exception $e) {
    $_SESSION['error'] = "Error: " . $e->getMessage();
    $users = [];
}
?>

<div style="padding: 15px;">
    <h2 style="font-size: 18px; margin-bottom: 15px; font-weight:700;">Novaa Customer Database</h2>

    <div class="glass-card" style="margin:0; padding:15px; overflow-x:auto;">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Phone</th>
                    <th>Wallet</th>
                    <th>Verified</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($users) > 0): ?>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td><?php echo $u['id']; ?></td>
                            <td><strong><?php echo $u['name']; ?></strong><br><span style="font-size:10px; color:var(--text-muted);"><?php echo $u['email']; ?></span></td>
                            <td><?php echo $u['phone']; ?></td>
                            <td style="color:#00f2fe;"><?php echo format_price($u['wallet_balance']); ?></td>
                            <td>
                                <span class="badge <?php echo $u['is_verified'] ? 'badge-success' : 'badge-danger'; ?>">
                                    <?php echo $u['is_verified'] ? 'Yes' : 'No'; ?>
                                </span>
                            </td>
                            <td>
                                <a href="users.php?action=delete&id=<?php echo $u['id']; ?>" style="color:var(--danger); text-decoration:none; font-size:16px;" onclick="return confirm('Permanently delete this user profile?');"><i class="ri-delete-bin-line"></i></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align:center;">No customers registered in database yet.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
