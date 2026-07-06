<?php
// admin/payments.php
$page_title = 'Bookings & Payments';
$no_nav = true;
$back_url = 'dashboard.php';
require_once __DIR__ . '/../includes/header.php';
require_admin_login();

try {
    $stmt = $pdo->query("
        SELECT b.*, u.name AS user_name, u.phone AS user_phone
        FROM bookings b
        JOIN users u ON b.user_id = u.id
        ORDER BY b.created_at DESC
    ");
    $bookings = $stmt->fetchAll();
} catch (Exception $e) {
    $_SESSION['error'] = "Error loading ledger: " . $e->getMessage();
    $bookings = [];
}
?>

<div style="padding: 15px;">
    <h2 style="font-size: 18px; margin-bottom: 15px; font-weight:700;">Novaa Ledger Transactions</h2>

    <div class="glass-card" style="margin:0; padding:15px; overflow-x:auto;">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Ref ID</th>
                    <th>User</th>
                    <th>Booking</th>
                    <th>Amount</th>
                    <th>Gateway ID / Status</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($bookings) > 0): ?>
                    <?php foreach ($bookings as $b): 
                        $statusBadge = 'badge-pending';
                        if ($b['payment_status'] === 'paid') $statusBadge = 'badge-success';
                        if ($b['payment_status'] === 'failed') $statusBadge = 'badge-danger';
                    ?>
                        <tr>
                            <td><?php echo $b['id']; ?></td>
                            <td>
                                <strong><?php echo $b['user_name']; ?></strong><br>
                                <span style="font-size:10px; color:var(--text-muted);"><?php echo $b['user_phone']; ?></span>
                            </td>
                            <td>
                                <span class="badge badge-info" style="text-transform:uppercase; font-size:9px;"><?php echo $b['type']; ?></span><br>
                                <span style="font-size:10px; color:var(--text-secondary);">Ref: #<?php echo $b['reference_id']; ?></span>
                            </td>
                            <td style="color:#00f2fe; font-weight:bold;"><?php echo format_price($b['amount']); ?></td>
                            <td>
                                <span class="badge <?php echo $statusBadge; ?>" style="text-transform:uppercase; font-size:9px;"><?php echo $b['payment_status']; ?></span><br>
                                <span style="font-size:10px; font-family:monospace; color:var(--text-muted);"><?php echo $b['cashfree_order_id'] ?: 'N/A'; ?></span>
                            </td>
                            <td style="font-size:11px; color:var(--text-secondary);"><?php echo date('d M Y', strtotime($b['created_at'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align:center;">No payment transactions recorded yet.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
