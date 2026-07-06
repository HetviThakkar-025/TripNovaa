<?php
// auth/register-captain.php
$page_title = 'Captain Registration';
$no_nav = true;
$hide_header = true;
require_once __DIR__ . '/../includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize_input($_POST['name'] ?? '');
    $phone = sanitize_input($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $vehicle_type = sanitize_input($_POST['vehicle_type'] ?? 'cab');
    $vehicle_number = sanitize_input($_POST['vehicle_number'] ?? '');
    $license_number = sanitize_input($_POST['license_number'] ?? '');

    if (empty($name) || empty($phone) || empty($password) || empty($vehicle_number) || empty($license_number)) {
        $_SESSION['error'] = "All fields are required.";
    } else {
        // Check if phone exists
        $stmt = $pdo->prepare("SELECT id FROM captains WHERE phone = ?");
        $stmt->execute([$phone]);
        if ($stmt->fetch()) {
            $_SESSION['error'] = "Phone number already registered.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $otp = sprintf("%06d", mt_rand(100000, 999999));
            $expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));

            // Default location in SQL can start at NULL or a center city lat/lng
            $insert = $pdo->prepare("INSERT INTO captains (name, phone, password_hash, vehicle_type, vehicle_number, license_number, otp, otp_expiry, current_lat, current_lng) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 19.0760, 72.8777)");
            if ($insert->execute([$name, $phone, $hash, $vehicle_type, $vehicle_number, $license_number, $otp, $expiry])) {
                $_SESSION['pending_captain_id'] = $pdo->lastInsertId();
                $_SESSION['role'] = 'captain';
                $_SESSION['success'] = "Account created. Please verify phone number.";
                redirect('otp-verify.php');
            } else {
                $_SESSION['error'] = "Registration failed. Try again.";
            }
        }
    }
}
?>

<div style="padding: 20px; display: flex; flex-direction: column; justify-content: center; min-height: 100vh;">
    <div style="text-align: center; margin-bottom: 20px;">
        <h1 style="font-weight: 800; background: linear-gradient(to right, #00f2fe, #8a2be2); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Register Captain</h1>
        <p style="color: var(--text-secondary); margin-top: 5px;">Earn money by driving with TripNovaa</p>
    </div>

    <?php show_alert(); ?>

    <div class="glass-card" style="margin: 0; max-height: 80vh; overflow-y: auto;">
        <form method="POST" action="register-captain.php">
            <div class="form-group">
                <label class="form-label">Full Name</label>
                <div style="position: relative;">
                    <i class="ri-user-line" style="position: absolute; left: 16px; top: 14px; color: var(--text-muted); font-size: 18px;"></i>
                    <input type="text" name="name" class="form-control" placeholder="Jane Doe" style="padding-left: 45px;" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Phone Number</label>
                <div style="position: relative;">
                    <i class="ri-phone-line" style="position: absolute; left: 16px; top: 14px; color: var(--text-muted); font-size: 18px;"></i>
                    <input type="text" name="phone" class="form-control" placeholder="10-digit phone number" style="padding-left: 45px;" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Password</label>
                <div style="position: relative;">
                    <i class="ri-lock-line" style="position: absolute; left: 16px; top: 14px; color: var(--text-muted); font-size: 18px;"></i>
                    <input type="password" name="password" class="form-control" placeholder="Create password" style="padding-left: 45px;" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Vehicle Type</label>
                <div style="position: relative;">
                    <i class="ri-car-fill" style="position: absolute; left: 16px; top: 14px; color: var(--text-muted); font-size: 18px;"></i>
                    <select name="vehicle_type" class="form-control" style="padding-left: 45px;" required>
                        <option value="bike">Bike</option>
                        <option value="auto">Auto</option>
                        <option value="cab" selected>Cab</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Vehicle Registration Number</label>
                <div style="position: relative;">
                    <i class="ri-steering-line" style="position: absolute; left: 16px; top: 14px; color: var(--text-muted); font-size: 18px;"></i>
                    <input type="text" name="vehicle_number" class="form-control" placeholder="MH-02-AB-1234" style="padding-left: 45px;" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Driver License Number</label>
                <div style="position: relative;">
                    <i class="ri-file-user-line" style="position: absolute; left: 16px; top: 14px; color: var(--text-muted); font-size: 18px;"></i>
                    <input type="text" name="license_number" class="form-control" placeholder="DL-123456789012" style="padding-left: 45px;" required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary" style="margin-top: 10px;">
                Register & Verify <i class="ri-arrow-right-line"></i>
            </button>
        </form>

        <div style="text-align: center; margin-top: 20px;">
            <p>Already registered? <a href="login.php" style="color: #00f2fe; text-decoration: none; font-weight: 500;">Login Here</a></p>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
