<?php
// user/hotels.php
$page_title = 'Hotels';
$active_tab = 'trips';
require_once __DIR__ . '/../includes/header.php';
require_user_login();

$city = sanitize_input($_GET['city'] ?? '');

try {
    if (!empty($city)) {
        $stmt = $pdo->prepare("SELECT * FROM hotels WHERE city LIKE ? ORDER BY rating DESC");
        $stmt->execute(["%$city%"]);
    } else {
        $stmt = $pdo->prepare("SELECT * FROM hotels ORDER BY rating DESC");
        $stmt->execute();
    }
    $hotels = $stmt->fetchAll();
} catch (Exception $e) {
    $_SESSION['error'] = "Error loading hotels: " . $e->getMessage();
    $hotels = [];
}
?>

<div style="padding: 15px;">
    <!-- City Filter -->
    <form method="GET" action="hotels.php" style="margin-bottom: 20px; display:flex; gap: 8px;">
        <div style="position:relative; flex:1;">
            <i class="ri-search-line" style="position:absolute; left:12px; top:12px; color:var(--text-muted);"></i>
            <input type="text" name="city" class="form-control" placeholder="Search by city (e.g. Goa, Mumbai)..." value="<?php echo htmlspecialchars($city); ?>" style="padding-left:35px;">
        </div>
        <button type="submit" class="btn btn-primary btn-sm" style="width:auto; padding:0 15px;">Search</button>
    </form>

    <h2 style="font-size: 18px; margin-bottom: 15px; font-weight: 700;">Find Accommodations</h2>

    <!-- Hotel Card List -->
    <div style="display:flex; flex-direction:column; gap:15px;">
        <?php if (count($hotels) > 0): ?>
            <?php foreach ($hotels as $hotel): ?>
                <div class="glass-card" style="margin: 0; padding: 0; overflow:hidden; border-radius:18px;">
                    <img src="<?php echo $hotel['image']; ?>" alt="Hotel Cover" style="width:100%; height:140px; object-fit:cover;">
                    
                    <div style="padding: 15px;">
                        <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                            <span class="badge badge-info"><i class="ri-map-pin-line"></i> <?php echo $hotel['city']; ?></span>
                            <strong style="color: #00f2fe; font-size:16px;"><?php echo format_price($hotel['price_per_night']); ?> <span style="font-size:10px; color:var(--text-secondary); font-weight:normal;">/ night</span></strong>
                        </div>
                        
                        <h3 style="font-weight:700; font-size:15px; margin: 10px 0 5px 0;"><?php echo $hotel['name']; ?></h3>
                        <p style="font-size:12px; color:var(--text-secondary);"><?php echo $hotel['address']; ?></p>
                        
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-top: 15px; border-top:1px solid var(--border-color); padding-top:12px; font-size:12px; color:var(--text-secondary);">
                            <span style="color:#fbbf24; font-weight:600;"><i class="ri-star-fill"></i> <?php echo number_format($hotel['rating'], 1); ?> Rating</span>
                            <a href="hotel-details.php?hotel_id=<?php echo $hotel['id']; ?>" style="color:#00f2fe; text-decoration:none; font-weight:600;">Book Now <i class="ri-arrow-right-line"></i></a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="glass-card" style="margin: 0; text-align: center; padding: 30px;">
                <i class="ri-hotel-line" style="font-size:40px; color:var(--text-muted); display:block; margin-bottom:10px;"></i>
                <p>No hotels found in this city.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
