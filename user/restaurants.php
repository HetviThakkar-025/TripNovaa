<?php
// user/restaurants.php
$page_title = 'Restaurants';
$active_tab = 'trips';
require_once __DIR__ . '/../includes/header.php';
require_user_login();

$city = sanitize_input($_GET['city'] ?? '');
$action = sanitize_input($_GET['action'] ?? '');
$user_id = $_SESSION['user_id'];

// Handle reservation submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'reserve') {
    $rest_id = intval($_POST['restaurant_id'] ?? 0);
    $date = sanitize_input($_POST['reserve_date'] ?? '');
    $time = sanitize_input($_POST['reserve_time'] ?? '');
    $seats = intval($_POST['seats'] ?? 2);

    if ($rest_id <= 0 || empty($date) || empty($time) || $seats <= 0) {
        $_SESSION['error'] = "Please provide valid date, time, and seat counts.";
    } else {
        try {
            $ins = $pdo->prepare("INSERT INTO bookings (user_id, type, reference_id, amount, payment_status, details) VALUES (?, 'restaurant', ?, 0.00, 'paid', ?)");
            $details = json_encode(['date' => $date, 'time' => $time, 'seats' => $seats]);
            if ($ins->execute([$user_id, $rest_id, $details])) {
                $_SESSION['success'] = "Table reserved successfully!";
                redirect('my-bookings.php');
            } else {
                $_SESSION['error'] = "Failed to reserve table. Please try again.";
            }
        } catch (Exception $e) {
            $_SESSION['error'] = "Database error: " . $e->getMessage();
        }
    }
}

try {
    if (!empty($city)) {
        $stmt = $pdo->prepare("SELECT * FROM restaurants WHERE city LIKE ? ORDER BY rating DESC");
        $stmt->execute(["%$city%"]);
    } else {
        $stmt = $pdo->prepare("SELECT * FROM restaurants ORDER BY rating DESC");
        $stmt->execute();
    }
    $restaurants = $stmt->fetchAll();
} catch (Exception $e) {
    $_SESSION['error'] = "Error loading restaurants: " . $e->getMessage();
    $restaurants = [];
}
?>

<div style="padding: 15px;">
    <!-- City Filter -->
    <form method="GET" action="restaurants.php" style="margin-bottom: 20px; display:flex; gap: 8px;">
        <div style="position:relative; flex:1;">
            <i class="ri-search-line" style="position:absolute; left:12px; top:12px; color:var(--text-muted);"></i>
            <input type="text" name="city" class="form-control" placeholder="Search by city (e.g. Mumbai, Goa)..." value="<?php echo htmlspecialchars($city); ?>" style="padding-left:35px;">
        </div>
        <button type="submit" class="btn btn-primary btn-sm" style="width:auto; padding:0 15px;">Search</button>
    </form>

    <h2 style="font-size: 18px; margin-bottom: 15px; font-weight: 700;">Dine & Eat</h2>

    <!-- Restaurant Card List -->
    <div style="display:flex; flex-direction:column; gap:15px;">
        <?php if (count($restaurants) > 0): ?>
            <?php foreach ($restaurants as $rest): ?>
                <div class="glass-card" style="margin: 0; padding: 0; overflow:hidden; border-radius:18px;">
                    <img src="<?php echo $rest['image']; ?>" alt="Restaurant Cover" style="width:100%; height:140px; object-fit:cover;">
                    
                    <div style="padding: 15px;">
                        <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                            <span class="badge badge-info"><i class="ri-map-pin-line"></i> <?php echo $rest['city']; ?></span>
                            <span class="badge badge-success" style="background:rgba(16,185,129,0.1); color:#34d399;"><?php echo $rest['cuisine']; ?></span>
                        </div>
                        
                        <h3 style="font-weight:700; font-size:15px; margin: 10px 0 5px 0;"><?php echo $rest['name']; ?></h3>
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-top: 15px; border-top:1px solid var(--border-color); padding-top:12px; font-size:12px; color:var(--text-secondary);">
                            <span style="color:#fbbf24; font-weight:600;"><i class="ri-star-fill"></i> <?php echo number_format($rest['rating'], 1); ?> Rating</span>
                            <button class="btn btn-primary btn-sm" style="margin:0; padding:5px 12px; width:auto; font-size:11px;" onclick="openReserveModal(<?php echo $rest['id']; ?>, '<?php echo addslashes($rest['name']); ?>')">Book Table</button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="glass-card" style="margin: 0; text-align: center; padding: 30px;">
                <i class="ri-restaurant-line" style="font-size:40px; color:var(--text-muted); display:block; margin-bottom:10px;"></i>
                <p>No restaurants found in this city.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Table Reservation Modal -->
<div id="reserve-modal" class="glass-card" style="display: none; position: fixed; top: 15%; left: 5%; right: 5%; z-index: 10000; margin: 0; padding: 20px; box-shadow:0 0 30px rgba(0,0,0,0.8); border-color:#00f2fe;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px; border-bottom:1px solid var(--border-color); padding-bottom:10px;">
        <h3 id="modal-rest-name" style="font-size:16px; font-weight:700; color:#00f2fe;">Reserve Table</h3>
        <button onclick="closeReserveModal()" style="background:none; border:none; color:white; font-size:20px; cursor:pointer;"><i class="ri-close-line"></i></button>
    </div>

    <form method="POST" action="restaurants.php?action=reserve">
        <input type="hidden" name="restaurant_id" id="modal-rest-id">
        
        <div class="form-group">
            <label class="form-label">Reservation Date</label>
            <input type="date" name="reserve_date" class="form-control" required>
        </div>

        <div style="display:flex; gap:10px;">
            <div class="form-group" style="flex:1;">
                <label class="form-label">Time Slot</label>
                <input type="time" name="reserve_time" class="form-control" required>
            </div>
            <div class="form-group" style="flex:1;">
                <label class="form-label">Guests Count</label>
                <select name="seats" class="form-control" required>
                    <option value="1">1 Guest</option>
                    <option value="2" selected>2 Guests</option>
                    <option value="4">4 Guests</option>
                    <option value="6">6 Guests</option>
                    <option value="8">8 Guests</option>
                </select>
            </div>
        </div>

        <button type="submit" class="btn btn-primary" style="margin-top:10px; width:100%;">
            Confirm Reservation <i class="ri-checkbox-circle-line"></i>
        </button>
    </form>
</div>

<!-- Modal background overlay -->
<div id="modal-backdrop" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.6); z-index:9999;" onclick="closeReserveModal()"></div>

<script>
function openReserveModal(id, name) {
    document.getElementById('modal-rest-id').value = id;
    document.getElementById('modal-rest-name').innerText = 'Book Table @ ' + name;
    document.getElementById('reserve-modal').style.display = 'block';
    document.getElementById('modal-backdrop').style.display = 'block';
}

function closeReserveModal() {
    document.getElementById('reserve-modal').style.display = 'none';
    document.getElementById('modal-backdrop').style.display = 'none';
}
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
