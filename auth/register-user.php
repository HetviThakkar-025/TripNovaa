<?php
// auth/register-user.php
$page_title = 'Customer Registration';
$no_nav = true;
$hide_header = true;
require_once __DIR__ . '/../includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize_input($_POST['name'] ?? '');
    $phone = sanitize_input($_POST['phone'] ?? '');
    $email = sanitize_input($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($name) || empty($phone) || empty($email) || empty($password)) {
        $_SESSION['error'] = "All fields are required.";
    } else {
        // Check if phone exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE phone = ?");
        $stmt->execute([$phone]);
        if ($stmt->fetch()) {
            $_SESSION['error'] = "Phone number already registered.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $otp = sprintf("%06d", mt_rand(100000, 999999));
            $expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));

            $insert = $pdo->prepare("INSERT INTO users (name, phone, email, password_hash, otp, otp_expiry) VALUES (?, ?, ?, ?, ?, ?)");
            if ($insert->execute([$name, $phone, $email, $hash, $otp, $expiry])) {
                $_SESSION['pending_user_id'] = $pdo->lastInsertId();
                $_SESSION['role'] = 'user';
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
        <h1 style="font-weight: 800; background: linear-gradient(to right, #00f2fe, #8a2be2); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Register Customer</h1>
        <p style="color: var(--text-secondary); margin-top: 5px;">Join TripNovaa today</p>
    </div>

    <?php show_alert(); ?>

    <div class="glass-card" style="margin: 0;">
        <form method="POST" action="register-user.php">
            <div class="form-group">
                <label class="form-label">Full Name</label>
                <div style="position: relative;">
                    <i class="ri-user-line" style="position: absolute; left: 16px; top: 14px; color: var(--text-muted); font-size: 18px;"></i>
                    <input type="text" name="name" class="form-control" placeholder="John Doe" style="padding-left: 45px;" required>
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
                <label class="form-label">Email Address</label>
                <div style="position: relative;">
                    <i class="ri-mail-line" style="position: absolute; left: 16px; top: 14px; color: var(--text-muted); font-size: 18px;"></i>
                    <input type="email" name="email" class="form-control" placeholder="john@example.com" style="padding-left: 45px;" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Password</label>
                <div style="position: relative;">
                    <i class="ri-lock-line" style="position: absolute; left: 16px; top: 14px; color: var(--text-muted); font-size: 18px;"></i>
                    <input type="password" name="password" class="form-control" placeholder="Create password" style="padding-left: 45px;" required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary" style="margin-top: 10px;">
                Register & Verify <i class="ri-arrow-right-line"></i>
            </button>
        </form>

        <div style="text-align: center; margin-top: 20px;">
            <p>Already have an account? <a href="login.php" style="color: #00f2fe; text-decoration: none; font-weight: 500;">Login Here</a></p>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
