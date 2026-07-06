<?php
// auth/otp-verify.php
$page_title = 'Verify OTP';
$no_nav = true;
$hide_header = true;
require_once __DIR__ . '/../includes/header.php';

// Verify there is a pending login attempt
if (!isset($_SESSION['pending_user_id']) && !isset($_SESSION['pending_captain_id'])) {
    $_SESSION['error'] = "No pending authentication found.";
    redirect('login.php');
}

$role = $_SESSION['role'];
$pending_id = ($role === 'user') ? $_SESSION['pending_user_id'] : $_SESSION['pending_captain_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $otp = sanitize_input($_POST['otp'] ?? '');

    if (empty($otp)) {
        $_SESSION['error'] = "Please enter the OTP.";
    } else {
        if ($role === 'user') {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$pending_id]);
            $user = $stmt->fetch();

            if ($user && $user['otp'] === $otp && strtotime($user['otp_expiry']) > time()) {
                // Verify user
                $update = $pdo->prepare("UPDATE users SET is_verified = 1, otp = NULL, otp_expiry = NULL WHERE id = ?");
                $update->execute([$pending_id]);

                // Set active session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                unset($_SESSION['pending_user_id']);
                
                $_SESSION['success'] = "Verification successful. Welcome, " . $user['name'] . "!";
                redirect('../user/home.php');
            } else {
                $_SESSION['error'] = "Invalid or expired OTP.";
            }
        } else {
            // Captain verification
            $stmt = $pdo->prepare("SELECT * FROM captains WHERE id = ?");
            $stmt->execute([$pending_id]);
            $captain = $stmt->fetch();

            if ($captain && $captain['otp'] === $otp && strtotime($captain['otp_expiry']) > time()) {
                // Verify captain
                $update = $pdo->prepare("UPDATE captains SET is_verified = 1, otp = NULL, otp_expiry = NULL WHERE id = ?");
                $update->execute([$pending_id]);

                // Set active session
                $_SESSION['captain_id'] = $captain['id'];
                $_SESSION['captain_name'] = $captain['name'];
                $_SESSION['captain_status'] = $captain['status'];
                unset($_SESSION['pending_captain_id']);

                $_SESSION['success'] = "Verification successful. Welcome back, " . $captain['name'] . "!";
                redirect('../captain/home.php');
            } else {
                $_SESSION['error'] = "Invalid or expired OTP.";
            }
        }
    }
}
?>

<div style="padding: 20px; display: flex; flex-direction: column; justify-content: center; min-height: 100vh;">
    <div style="text-align: center; margin-bottom: 30px;">
        <h1 style="font-weight: 800; background: linear-gradient(to right, #00f2fe, #8a2be2); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Verify Phone</h1>
        <p style="color: var(--text-secondary); margin-top: 5px;">We have sent a 6-digit OTP code.</p>
    </div>

    <?php show_alert(); ?>

    <div class="glass-card" style="margin: 0;">
        <div style="text-align: center; margin-bottom: 20px;">
            <i class="ri-shield-check-line" style="font-size: 48px; color: #00f2fe;"></i>
        </div>

        <form method="POST" action="otp-verify.php">
            <div class="form-group">
                <label class="form-label" style="text-align: center;">Enter 6-Digit OTP</label>
                <input type="text" name="otp" class="form-control" placeholder="123456" maxlength="6" style="text-align: center; font-size: 24px; letter-spacing: 6px; font-weight: 700;" required autocomplete="off">
            </div>

            <button type="submit" class="btn btn-primary" style="margin-top: 10px;">
                Verify & Proceed <i class="ri-checkbox-circle-line"></i>
            </button>
        </form>

        <div style="text-align: center; margin-top: 20px;">
            <p style="font-size: 13px;">Didn't get the code? <a href="login.php" style="color: #8a2be2; text-decoration: none; font-weight: 500;">Go Back to Login</a></p>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
