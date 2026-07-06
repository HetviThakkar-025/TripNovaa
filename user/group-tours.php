<?php
// user/group-tours.php
$page_title = 'Group Tours';
$active_tab = 'trips';
require_once __DIR__ . '/../includes/header.php';
require_user_login();

$search = sanitize_input($_GET['search'] ?? '');

try {
    if (!empty($search)) {
        $stmt = $pdo->prepare("SELECT gt.*, c.name AS captain_name FROM group_tours gt JOIN captains c ON gt.captain_id = c.id WHERE gt.status = 'active' AND (gt.destination LIKE ? OR gt.title LIKE ?) ORDER BY gt.start_date ASC");
        $stmt->execute(["%$search%", "%$search%"]);
    } else {
        $stmt = $pdo->prepare("SELECT gt.*, c.name AS captain_name FROM group_tours gt JOIN captains c ON gt.captain_id = c.id WHERE gt.status = 'active' ORDER BY gt.start_date ASC");
        $stmt->execute();
    }
    $tours = $stmt->fetchAll();
} catch (Exception $e) {
    $_SESSION['error'] = "Error loading tours: " . $e->getMessage();
    $tours = [];
}
?>

<div style="padding: 15px;">
    <!-- Search Bar -->
    <form method="GET" action="group-tours.php" style="margin-bottom: 20px; display:flex; gap: 8px;">
        <div style="position:relative; flex:1;">
            <i class="ri-search-line" style="position:absolute; left:12px; top:12px; color:var(--text-muted);"></i>
            <input type="text" name="search" class="form-control" placeholder="Search by destination..." value="<?php echo htmlspecialchars($search); ?>" style="padding-left:35px;">
        </div>
        <button type="submit" class="btn btn-primary btn-sm" style="width:auto; padding:0 15px;">Search</button>
    </form>

    <h2 style="font-size: 18px; margin-bottom: 15px; font-weight: 700;">Featured Captain Tours</h2>

    <!-- Grid List -->
    <div style="display:flex; flex-direction:column; gap:15px;">
        <?php if (count($tours) > 0): ?>
            <?php foreach ($tours as $tour): 
                $slots_left = $tour['total_seats'] - $tour['seats_booked'];
            ?>
                <div class="glass-card" style="margin: 0; padding: 0; overflow:hidden; border-radius:18px;">
                    <img src="<?php echo $tour['cover_image']; ?>" alt="Tour Cover" style="width:100%; height:160px; object-fit:cover;">
                    
                    <div style="padding: 15px;">
                        <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                            <span class="badge badge-info"><i class="ri-map-pin-line"></i> <?php echo $tour['destination']; ?></span>
                            <strong style="color: #00f2fe; font-size:16px;"><?php echo format_price($tour['price_per_seat']); ?> <span style="font-size:10px; color:var(--text-secondary); font-weight:normal;">/ seat</span></strong>
                        </div>
                        
                        <h3 style="font-weight:700; font-size:16px; margin: 10px 0 5px 0;"><?php echo $tour['title']; ?></h3>
                        <p style="font-size:12px; color:var(--text-secondary);"><i class="ri-user-star-line"></i> Guide: Captain <?php echo $tour['captain_name']; ?></p>
                        
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-top: 15px; border-top:1px solid var(--border-color); padding-top:12px; font-size:12px; color:var(--text-secondary);">
                            <span>
                                <i class="ri-calendar-event-line"></i> <?php echo date('d M', strtotime($tour['start_date'])); ?> - <?php echo date('d M Y', strtotime($tour['end_date'])); ?>
                            </span>
                            
                            <?php if ($slots_left > 0): ?>
                                <span style="color:var(--success); font-weight:600;"><?php echo $slots_left; ?> slots left</span>
                            <?php else: ?>
                                <span style="color:var(--danger); font-weight:600;">Fully Booked</span>
                            <?php endif; ?>
                        </div>
                        
                        <a href="tour-details.php?tour_id=<?php echo $tour['id']; ?>" class="btn btn-primary btn-sm" style="width:100%; margin-top:15px;">
                            View Tour Details <i class="ri-arrow-right-up-line"></i>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="glass-card" style="margin: 0; text-align: center; padding: 30px;">
                <i class="ri-compass-3-line" style="font-size:40px; color:var(--text-muted); display:block; margin-bottom:10px;"></i>
                <p>No group tours matching search criteria were found.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
