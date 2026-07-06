<?php
// admin/tours.php
$page_title = 'Manage Group Tours';
$no_nav = true;
$back_url = 'dashboard.php';
require_once __DIR__ . '/../includes/header.php';
require_admin_login();

$action = sanitize_input($_GET['action'] ?? '');
$tid = intval($_GET['id'] ?? 0);

if ($action === 'delete' && $tid > 0) {
    try {
        $stmt = $pdo->prepare("DELETE FROM group_tours WHERE id = ?");
        if ($stmt->execute([$tid])) {
            $_SESSION['success'] = "Group tour package deleted.";
        }
    } catch (Exception $e) {
        $_SESSION['error'] = "Cannot delete tour: bookings exist for this package.";
    }
    redirect('tours.php');
}

try {
    $stmt = $pdo->query("
        SELECT gt.*, c.name AS captain_name 
        FROM group_tours gt 
        JOIN captains c ON gt.captain_id = c.id 
        ORDER BY gt.start_date ASC
    ");
    $tours = $stmt->fetchAll();
} catch (Exception $e) {
    $_SESSION['error'] = "Error loading tours: " . $e->getMessage();
    $tours = [];
}
?>

<div style="padding: 15px;">
    <h2 style="font-size: 18px; margin-bottom: 15px; font-weight:700;">Novaa Group Tours</h2>

    <div class="glass-card" style="margin:0; padding:15px; overflow-x:auto;">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tour Details</th>
                    <th>Destination</th>
                    <th>Price</th>
                    <th>Seats</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($tours) > 0): ?>
                    <?php foreach ($tours as $t): ?>
                        <tr>
                            <td><?php echo $t['id']; ?></td>
                            <td>
                                <strong><?php echo $t['title']; ?></strong><br>
                                <span style="font-size:10px; color:var(--text-secondary);">Guide: Capt. <?php echo $t['captain_name']; ?></span><br>
                                <span style="font-size:10px; color:var(--text-muted);"><?php echo date('d M Y', strtotime($t['start_date'])); ?> to <?php echo date('d M Y', strtotime($t['end_date'])); ?></span>
                            </td>
                            <td><span class="badge badge-info"><?php echo $t['destination']; ?></span></td>
                            <td style="color:#00f2fe; font-weight:bold;"><?php echo format_price($t['price_per_seat']); ?></td>
                            <td><?php echo $t['seats_booked']; ?> / <?php echo $t['total_seats']; ?></td>
                            <td>
                                <a href="tours.php?action=delete&id=<?php echo $t['id']; ?>" style="color:var(--danger); text-decoration:none; font-size:16px;" onclick="return confirm('Delete this group tour?');"><i class="ri-delete-bin-line"></i></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align:center;">No group tours published yet.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
