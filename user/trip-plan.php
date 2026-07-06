<?php
// user/trip-plan.php
$page_title = 'Trip Planner';
$active_tab = 'trips';
require_once __DIR__ . '/../includes/header.php';
require_user_login();

$user_id = $_SESSION['user_id'];
$action = sanitize_input($_GET['action'] ?? '');
$trip_id = intval($_GET['trip_id'] ?? 0);

// Handle new trip plan creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'save') {
    $title = sanitize_input($_POST['title'] ?? '');
    $start_date = sanitize_input($_POST['start_date'] ?? '');
    $end_date = sanitize_input($_POST['end_date'] ?? '');
    $budget = floatval($_POST['budget'] ?? 0);
    $destinations = sanitize_input($_POST['destinations'] ?? ''); // Comma-separated

    if (empty($title) || empty($start_date) || empty($end_date) || $budget <= 0) {
        $_SESSION['error'] = "All fields and a valid budget are required.";
        redirect('trip-plan.php?action=create');
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO trip_plans (user_id, title, start_date, end_date, destinations, budget, status) VALUES (?, ?, ?, ?, ?, ?, 'draft')");
            if ($stmt->execute([$user_id, $title, $start_date, $end_date, $destinations, $budget])) {
                $_SESSION['success'] = "Trip plan created successfully!";
                redirect('trip-plan.php');
            } else {
                $_SESSION['error'] = "Failed to save trip plan.";
                redirect('trip-plan.php?action=create');
            }
        } catch (Exception $e) {
            $_SESSION['error'] = "Database error: " . $e->getMessage();
            redirect('trip-plan.php?action=create');
        }
    }
}

// Render screens
if ($action === 'create'):
    $back_url = 'trip-plan.php';
?>
    <!-- Create Trip Form -->
    <div style="padding: 15px;">
        <h2 style="font-size:18px; margin-bottom: 15px; font-weight:700;">Create New Itinerary</h2>
        
        <div class="glass-card" style="margin:0;">
            <form method="POST" action="trip-plan.php?action=save">
                <div class="form-group">
                    <label class="form-label">Trip Title</label>
                    <input type="text" name="title" class="form-control" placeholder="Summer Getaway in Goa" required>
                </div>
                
                <div style="display:flex; gap:10px;">
                    <div class="form-group" style="flex:1;">
                        <label class="form-label">Start Date</label>
                        <input type="date" name="start_date" class="form-control" required>
                    </div>
                    <div class="form-group" style="flex:1;">
                        <label class="form-label">End Date</label>
                        <input type="date" name="end_date" class="form-control" required>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Total Budget (INR)</label>
                    <div style="position:relative;">
                        <span style="position:absolute; left:12px; top:12px; color:var(--text-muted); font-weight:600;">₹</span>
                        <input type="number" name="budget" class="form-control" placeholder="25000" style="padding-left:25px;" required>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Destinations (Comma-separated)</label>
                    <input type="text" name="destinations" class="form-control" placeholder="Mumbai, Pune, Goa" required>
                </div>

                <button type="submit" class="btn btn-primary" style="margin-top:10px;">
                    Save Plan <i class="ri-save-line"></i>
                </button>
            </form>
        </div>
    </div>

<?php elseif ($trip_id > 0):
    // View Trip Details
    $stmt = $pdo->prepare("SELECT * FROM trip_plans WHERE id = ? AND user_id = ?");
    $stmt->execute([$trip_id, $user_id]);
    $trip = $stmt->fetch();
    
    if (!$trip) {
        $_SESSION['error'] = "Trip not found.";
        redirect('trip-plan.php');
    }
    
    $dest_list = array_filter(array_map('trim', explode(',', $trip['destinations'])));
    $back_url = 'trip-plan.php';
?>
    <!-- Trip Details screen -->
    <div style="padding:15px;">
        <div class="glass-card" style="margin: 0; padding:20px;">
            <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:15px; border-bottom:1px solid var(--border-color); padding-bottom:12px;">
                <div>
                    <span class="badge badge-info" style="text-transform:uppercase;"><?php echo $trip['status']; ?></span>
                    <h2 style="font-weight:700; font-size:18px; margin-top:5px;"><?php echo $trip['title']; ?></h2>
                    <p style="font-size:12px; color:var(--text-secondary); margin-top:2px;">
                        <i class="ri-calendar-line"></i> <?php echo date('d M', strtotime($trip['start_date'])); ?> to <?php echo date('d M Y', strtotime($trip['end_date'])); ?>
                    </p>
                </div>
                <div style="text-align:right;">
                    <span style="font-size:11px; color:var(--text-secondary); display:block;">Budget</span>
                    <strong style="font-size:18px; color:#00f2fe;"><?php echo format_price($trip['budget']); ?></strong>
                </div>
            </div>

            <h3 style="font-size:14px; margin-bottom:10px; font-weight:600; color:var(--text-secondary);">Destinations</h3>
            <div style="margin-bottom: 20px;">
                <?php foreach ($dest_list as $dest): ?>
                    <span class="destination-chip">
                        <i class="ri-map-pin-line" style="color:#00f2fe;"></i> <?php echo $dest; ?>
                    </span>
                <?php endforeach; ?>
            </div>

            <!-- Booking links shortcut -->
            <h3 style="font-size:14px; margin-bottom:12px; font-weight:600; color:var(--text-secondary);">Novaa Super-App Integrations</h3>
            <div style="display:flex; flex-direction:column; gap:8px;">
                <a href="hotels.php?city=<?php echo urlencode($dest_list[0] ?? ''); ?>" class="btn btn-secondary btn-sm" style="text-align:left; justify-content:flex-start; width:100%;">
                    <i class="ri-hotel-bed-line" style="color:#a855f7;"></i> Book Hotels in <?php echo $dest_list[0] ?? 'Destination'; ?>
                </a>
                <a href="restaurants.php?city=<?php echo urlencode($dest_list[0] ?? ''); ?>" class="btn btn-secondary btn-sm" style="text-align:left; justify-content:flex-start; width:100%;">
                    <i class="ri-restaurant-2-line" style="color:#10b981;"></i> Reserve Restaurants
                </a>
                <a href="trains.php?destination=<?php echo urlencode($dest_list[0] ?? ''); ?>" class="btn btn-secondary btn-sm" style="text-align:left; justify-content:flex-start; width:100%;">
                    <i class="ri-train-line" style="color:#fbbf24;"></i> Search Tickets
                </a>
            </div>
        </div>
    </div>

<?php else: ?>
    <!-- List Trip Plans -->
    <div style="padding:15px;">
        <div style="display:flex; justify-content:between; align-items:center; margin-bottom: 15px;">
            <h2 style="font-size:18px; font-weight:700; flex:1;">My Itineraries</h2>
            <a href="trip-plan.php?action=create" class="btn btn-primary btn-sm" style="width:auto; padding:8px 12px; font-size:12px;">
                <i class="ri-add-line"></i> New Plan
            </a>
        </div>

        <div class="card-list" style="padding: 0;">
            <?php
            $stmt = $pdo->prepare("SELECT * FROM trip_plans WHERE user_id = ? ORDER BY created_at DESC");
            $stmt->execute([$user_id]);
            $trips = $stmt->fetchAll();

            if (count($trips) > 0):
                foreach ($trips as $t):
                    $dests = array_filter(array_map('trim', explode(',', $t['destinations'])));
            ?>
                    <div class="card-list-item" onclick="window.location.href='trip-plan.php?trip_id=<?php echo $t['id']; ?>'" style="cursor:pointer; align-items: flex-start;">
                        <div class="card-list-left" style="align-items: flex-start;">
                            <div class="card-icon" style="background:rgba(0, 242, 254, 0.1); color:#00f2fe;">
                                <i class="ri-compass-line"></i>
                            </div>
                            <div>
                                <h4 style="font-size:14px; font-weight:600;"><?php echo $t['title']; ?></h4>
                                <p style="font-size:11px; color:var(--text-muted); margin-top:3px;">
                                    <?php echo date('d M', strtotime($t['start_date'])); ?> - <?php echo date('d M Y', strtotime($t['end_date'])); ?>
                                </p>
                                <div style="margin-top:6px;">
                                    <?php foreach (array_slice($dests, 0, 2) as $d): ?>
                                        <span style="font-size:10px; background:rgba(255,255,255,0.05); padding:2px 6px; border-radius:4px; margin-right:4px;"><?php echo $d; ?></span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                        <div class="card-list-right" style="text-align:right;">
                            <strong style="color:#00f2fe;"><?php echo format_price($t['budget']); ?></strong>
                            <span class="badge badge-info" style="display:block; margin-top:5px; font-size:9px;"><?php echo $t['status']; ?></span>
                        </div>
                    </div>
            <?php
                endforeach;
            else:
            ?>
                <div class="glass-card" style="margin:0; text-align:center; padding:30px;">
                    <i class="ri-map-pin-add-line" style="font-size:36px; color:var(--text-muted); display:block; margin-bottom:10px;"></i>
                    <p>No trip plans found. Start scheduling your vacations now!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
