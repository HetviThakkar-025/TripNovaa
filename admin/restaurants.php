<?php
// admin/restaurants.php
$page_title = 'Manage Restaurants';
$no_nav = true;
$back_url = 'dashboard.php';
require_once __DIR__ . '/../includes/header.php';
require_admin_login();

$action = sanitize_input($_GET['action'] ?? '');

// Handle Add Restaurant
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'add') {
    $name = sanitize_input($_POST['name'] ?? '');
    $city = sanitize_input($_POST['city'] ?? '');
    $cuisine = sanitize_input($_POST['cuisine'] ?? '');
    $rating = floatval($_POST['rating'] ?? 5.0);
    $image = sanitize_input($_POST['image'] ?? '');

    if (empty($name) || empty($city) || empty($cuisine)) {
        $_SESSION['error'] = "All fields except image URL are required.";
    } else {
        if (empty($image)) {
            $image = 'https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?auto=format&fit=crop&w=400&q=80';
        }

        try {
            $stmt = $pdo->prepare("INSERT INTO restaurants (name, city, cuisine, rating, image) VALUES (?, ?, ?, ?, ?)");
            if ($stmt->execute([$name, $city, $cuisine, $rating, $image])) {
                $_SESSION['success'] = "New restaurant added successfully!";
            } else {
                $_SESSION['error'] = "Failed to add restaurant listing.";
            }
        } catch (Exception $e) {
            $_SESSION['error'] = "Database error: " . $e->getMessage();
        }
    }
    redirect('restaurants.php');
}

// Handle Delete Restaurant
if ($action === 'delete') {
    $rid = intval($_GET['id'] ?? 0);
    if ($rid > 0) {
        try {
            $stmt = $pdo->prepare("DELETE FROM restaurants WHERE id = ?");
            if ($stmt->execute([$rid])) {
                $_SESSION['success'] = "Restaurant listing deleted.";
            }
        } catch (Exception $e) {
            $_SESSION['error'] = "Cannot delete restaurant listing.";
        }
    }
    redirect('restaurants.php');
}

// Fetch restaurants
try {
    $stmt = $pdo->query("SELECT * FROM restaurants ORDER BY id DESC");
    $restaurants = $stmt->fetchAll();
} catch (Exception $e) {
    $_SESSION['error'] = "Error: " . $e->getMessage();
    $restaurants = [];
}
?>

<div style="padding: 15px;">
    <h2 style="font-size: 18px; margin-bottom: 15px; font-weight:700;">Novaa Restaurants Management</h2>

    <!-- Add Restaurant Form -->
    <div class="glass-card" style="margin:0 0 20px 0; padding:15px;">
        <h3 style="font-size: 14px; margin-bottom: 12px; font-weight:600;"><i class="ri-add-circle-fill" style="color:#00f2fe;"></i> Add New Restaurant</h3>
        <form method="POST" action="restaurants.php?action=add">
            <div class="form-group">
                <label class="form-label">Restaurant Name</label>
                <input type="text" name="name" class="form-control" placeholder="The Golden Tandoor" required>
            </div>
            
            <div style="display:flex; gap:10px;">
                <div class="form-group" style="flex:1;">
                    <label class="form-label">City</label>
                    <input type="text" name="city" class="form-control" placeholder="Mumbai" required>
                </div>
                <div class="form-group" style="flex:1;">
                    <label class="form-label">Cuisine Type</label>
                    <input type="text" name="cuisine" class="form-control" placeholder="Mughlai / North Indian" required>
                </div>
            </div>

            <div style="display:flex; gap:10px;">
                <div class="form-group" style="flex:1;">
                    <label class="form-label">Rating (1.0 to 5.0)</label>
                    <input type="number" step="0.1" min="1.0" max="5.0" name="rating" class="form-control" value="4.2" required>
                </div>
                <div class="form-group" style="flex:2;">
                    <label class="form-label">Image URL</label>
                    <input type="url" name="image" class="form-control" placeholder="https://unsplash.com/...">
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-sm" style="width:100%;">
                Publish Restaurant <i class="ri-checkbox-circle-line"></i>
            </button>
        </form>
    </div>

    <!-- Restaurant List -->
    <h3 style="font-size:15px; margin-bottom:12px; font-weight:600; padding-left:5px;">Existing Listings</h3>
    
    <div class="glass-card" style="margin:0; padding:15px; overflow-x:auto;">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>City</th>
                    <th>Cuisine</th>
                    <th>Rating</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($restaurants) > 0): ?>
                    <?php foreach ($restaurants as $r): ?>
                        <tr>
                            <td><?php echo $r['id']; ?></td>
                            <td><strong><?php echo $r['name']; ?></strong></td>
                            <td><?php echo $r['city']; ?></td>
                            <td style="color:#00f2fe;"><?php echo $r['cuisine']; ?></td>
                            <td><i class="ri-star-fill" style="color:#fbbf24;"></i> <?php echo number_format($r['rating'], 1); ?></td>
                            <td>
                                <a href="restaurants.php?action=delete&id=<?php echo $r['id']; ?>" style="color:var(--danger); text-decoration:none; font-size:16px;" onclick="return confirm('Delete this restaurant listing?');"><i class="ri-delete-bin-line"></i></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align:center;">No restaurants registered in database yet.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
