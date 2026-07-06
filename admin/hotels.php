<?php
// admin/hotels.php
$page_title = 'Manage Hotels';
$no_nav = true;
$back_url = 'dashboard.php';
require_once __DIR__ . '/../includes/header.php';
require_admin_login();

$action = sanitize_input($_GET['action'] ?? '');

// Handle Add Hotel
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'add') {
    $name = sanitize_input($_POST['name'] ?? '');
    $city = sanitize_input($_POST['city'] ?? '');
    $address = sanitize_input($_POST['address'] ?? '');
    $price = floatval($_POST['price_per_night'] ?? 0);
    $rating = floatval($_POST['rating'] ?? 5.0);
    $image = sanitize_input($_POST['image'] ?? '');

    if (empty($name) || empty($city) || empty($address) || $price <= 0) {
        $_SESSION['error'] = "All fields except image URL are required.";
    } else {
        if (empty($image)) {
            $image = 'https://images.unsplash.com/photo-1566073771259-6a8506099945?auto=format&fit=crop&w=400&q=80';
        }

        try {
            $stmt = $pdo->prepare("INSERT INTO hotels (name, city, address, price_per_night, rating, image) VALUES (?, ?, ?, ?, ?, ?)");
            if ($stmt->execute([$name, $city, $address, $price, $rating, $image])) {
                $_SESSION['success'] = "New hotel listing added successfully!";
            } else {
                $_SESSION['error'] = "Failed to add hotel listing.";
            }
        } catch (Exception $e) {
            $_SESSION['error'] = "Database error: " . $e->getMessage();
        }
    }
    redirect('hotels.php');
}

// Handle Delete Hotel
if ($action === 'delete') {
    $hid = intval($_GET['id'] ?? 0);
    if ($hid > 0) {
        try {
            $stmt = $pdo->prepare("DELETE FROM hotels WHERE id = ?");
            if ($stmt->execute([$hid])) {
                $_SESSION['success'] = "Hotel listing deleted.";
            }
        } catch (Exception $e) {
            $_SESSION['error'] = "Cannot delete hotel: active reservations exist.";
        }
    }
    redirect('hotels.php');
}

// Fetch hotels
try {
    $stmt = $pdo->query("SELECT * FROM hotels ORDER BY id DESC");
    $hotels = $stmt->fetchAll();
} catch (Exception $e) {
    $_SESSION['error'] = "Error: " . $e->getMessage();
    $hotels = [];
}
?>

<div style="padding: 15px;">
    <h2 style="font-size: 18px; margin-bottom: 15px; font-weight:700;">Novaa Hotels Management</h2>

    <!-- Add Hotel Form -->
    <div class="glass-card" style="margin:0 0 20px 0; padding:15px;">
        <h3 style="font-size: 14px; margin-bottom: 12px; font-weight:600;"><i class="ri-add-circle-fill" style="color:#00f2fe;"></i> Add New Hotel</h3>
        <form method="POST" action="hotels.php?action=add">
            <div class="form-group">
                <label class="form-label">Hotel Name</label>
                <input type="text" name="name" class="form-control" placeholder="The Plaza Grand" required>
            </div>
            
            <div style="display:flex; gap:10px;">
                <div class="form-group" style="flex:1;">
                    <label class="form-label">City</label>
                    <input type="text" name="city" class="form-control" placeholder="Goa" required>
                </div>
                <div class="form-group" style="flex:1;">
                    <label class="form-label">Price per night (INR)</label>
                    <input type="number" name="price_per_night" class="form-control" placeholder="5000" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Address</label>
                <input type="text" name="address" class="form-control" placeholder="Beach Road, Goa" required>
            </div>

            <div style="display:flex; gap:10px;">
                <div class="form-group" style="flex:1;">
                    <label class="form-label">Rating (1.0 to 5.0)</label>
                    <input type="number" step="0.1" min="1.0" max="5.0" name="rating" class="form-control" value="4.5" required>
                </div>
                <div class="form-group" style="flex:2;">
                    <label class="form-label">Image URL</label>
                    <input type="url" name="image" class="form-control" placeholder="https://unsplash.com/...">
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-sm" style="width:100%;">
                Publish Hotel Listing <i class="ri-checkbox-circle-line"></i>
            </button>
        </form>
    </div>

    <!-- Hotel List -->
    <h3 style="font-size:15px; margin-bottom:12px; font-weight:600; padding-left:5px;">Existing Listings</h3>
    
    <div class="glass-card" style="margin:0; padding:15px; overflow-x:auto;">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Hotel Name</th>
                    <th>City</th>
                    <th>Price/Night</th>
                    <th>Rating</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($hotels) > 0): ?>
                    <?php foreach ($hotels as $h): ?>
                        <tr>
                            <td><?php echo $h['id']; ?></td>
                            <td><strong><?php echo $h['name']; ?></strong><br><span style="font-size:10px; color:var(--text-muted);"><?php echo $h['address']; ?></span></td>
                            <td><?php echo $h['city']; ?></td>
                            <td style="color:#00f2fe;"><?php echo format_price($h['price_per_night']); ?></td>
                            <td><i class="ri-star-fill" style="color:#fbbf24;"></i> <?php echo number_format($h['rating'], 1); ?></td>
                            <td>
                                <a href="hotels.php?action=delete&id=<?php echo $h['id']; ?>" style="color:var(--danger); text-decoration:none; font-size:16px;" onclick="return confirm('Delete this hotel listing?');"><i class="ri-delete-bin-line"></i></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align:center;">No hotels registered in database yet.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
