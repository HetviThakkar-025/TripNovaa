<?php
// captain/create-tour.php
$page_title = 'Create Group Tour';
$active_tab = 'profile'; // active navigation tab
require_once __DIR__ . '/../includes/header.php';
require_captain_login();

$captain_id = $_SESSION['captain_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitize_input($_POST['title'] ?? '');
    $description = sanitize_input($_POST['description'] ?? '');
    $destination = sanitize_input($_POST['destination'] ?? '');
    $start_date = sanitize_input($_POST['start_date'] ?? '');
    $end_date = sanitize_input($_POST['end_date'] ?? '');
    $price_per_seat = floatval($_POST['price_per_seat'] ?? 0);
    $total_seats = intval($_POST['total_seats'] ?? 0);
    $cover_image = sanitize_input($_POST['cover_image'] ?? '');

    if (empty($title) || empty($description) || empty($destination) || empty($start_date) || empty($end_date) || $price_per_seat <= 0 || $total_seats <= 0) {
        $_SESSION['error'] = "All fields are required and must contain valid values.";
    } else {
        // Fallback cover image if none provided
        if (empty($cover_image)) {
            $cover_image = 'https://images.unsplash.com/photo-1469854523086-cc02fe5d8800?auto=format&fit=crop&w=400&q=80';
        }

        try {
            $stmt = $pdo->prepare("INSERT INTO group_tours (captain_id, title, description, destination, start_date, end_date, price_per_seat, total_seats, cover_image, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')");
            
            if ($stmt->execute([$captain_id, $title, $description, $destination, $start_date, $end_date, $price_per_seat, $total_seats, $cover_image])) {
                $_SESSION['success'] = "Group tour package created successfully!";
                redirect('home.php');
            } else {
                $_SESSION['error'] = "Failed to create tour package. Try again.";
            }
        } catch (Exception $e) {
            $_SESSION['error'] = "Database error: " . $e->getMessage();
        }
    }
}
?>

<div style="padding: 15px;">
    <h2 style="font-size:18px; margin-bottom: 15px; font-weight:700;">Host a Group Tour</h2>

    <div class="glass-card" style="margin: 0; max-height: 80vh; overflow-y: auto;">
        <form method="POST" action="create-tour.php">
            <div class="form-group">
                <label class="form-label">Tour Title</label>
                <input type="text" name="title" class="form-control" placeholder="Adventure trip to Ladakh" required>
            </div>

            <div class="form-group">
                <label class="form-label">Destination City</label>
                <input type="text" name="destination" class="form-control" placeholder="Ladakh, Leh" required>
            </div>

            <div class="form-group">
                <label class="form-label">Description & Itinerary</label>
                <textarea name="description" class="form-control" rows="4" placeholder="Briefly describe what sights you will cover, lodging details, inclusion of food, etc." required style="resize:none;"></textarea>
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

            <div style="display:flex; gap:10px;">
                <div class="form-group" style="flex:1;">
                    <label class="form-label">Seat Price (INR)</label>
                    <input type="number" name="price_per_seat" class="form-control" placeholder="4500" required>
                </div>
                <div class="form-group" style="flex:1;">
                    <label class="form-label">Total Seats</label>
                    <input type="number" name="total_seats" class="form-control" placeholder="12" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Cover Image URL (Optional)</label>
                <input type="url" name="cover_image" class="form-control" placeholder="https://unsplash.com/..." style="font-size:12px;">
            </div>

            <button type="submit" class="btn btn-primary" style="margin-top:10px;">
                Publish Tour <i class="ri-rocket-2-line"></i>
            </button>
        </form>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
