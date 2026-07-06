<?php
// auth/login.php
$page_title = 'Login';
$no_nav = true;
$hide_header = true;
require_once __DIR__ . '/../includes/header.php';

// If already logged in, redirect accordingly
if (is_user_logged_in()) {
    redirect('../user/home.php');
} elseif (is_captain_logged_in()) {
    redirect('../captain/home.php');
}

$active_role = 'user'; // default active tab

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = sanitize_input($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = sanitize_input($_POST['role'] ?? 'user');
    $active_role = $role;

    if (empty($phone) || empty($password)) {
        $_SESSION['error'] = "All fields are required.";
    } else {
        if ($role === 'user') {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE phone = ?");
            $stmt->execute([$phone]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                // Generate OTP
                $otp = sprintf("%06d", mt_rand(100000, 999999));
                $expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));
                
                $update = $pdo->prepare("UPDATE users SET otp = ?, otp_expiry = ? WHERE id = ?");
                $update->execute([$otp, $expiry, $user['id']]);
                
                $_SESSION['pending_user_id'] = $user['id'];
                $_SESSION['role'] = 'user';
                redirect('otp-verify.php');
            } else {
                $_SESSION['error'] = "Invalid phone or password.";
            }
        } else {
            // Captain login
            $stmt = $pdo->prepare("SELECT * FROM captains WHERE phone = ?");
            $stmt->execute([$phone]);
            $captain = $stmt->fetch();

            if ($captain && password_verify($password, $captain['password_hash'])) {
                // Generate OTP
                $otp = sprintf("%06d", mt_rand(100000, 999999));
                $expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));
                
                $update = $pdo->prepare("UPDATE captains SET otp = ?, otp_expiry = ? WHERE id = ?");
                $update->execute([$otp, $expiry, $captain['id']]);
                
                $_SESSION['pending_captain_id'] = $captain['id'];
                $_SESSION['role'] = 'captain';
                redirect('otp-verify.php');
            } else {
                $_SESSION['error'] = "Invalid phone or password.";
            }
        }
    }
}
?>

<div style="padding: 20px; display: flex; flex-direction: column; justify-content: center; min-height: 100vh;">
    <div style="text-align: center; margin-bottom: 30px;">
        <h1 style="font-weight: 800; background: linear-gradient(to right, #00f2fe, #8a2be2); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">TripNovaa</h1>
        <p style="color: var(--text-secondary); margin-top: 5px;">Your journey starts here</p>
    </div>

    <?php show_alert(); ?>

    <div class="glass-card" style="margin: 0;">
        <div class="tab-container">
            <button type="button" class="tab-btn <?php echo $active_role === 'user' ? 'active' : ''; ?>" onclick="switchTab('user')">Customer</button>
            <button type="button" class="tab-btn <?php echo $active_role === 'captain' ? 'active' : ''; ?>" onclick="switchTab('captain')">Captain</button>
        </div>

        <!-- Customer Form -->
        <form id="login-form" method="POST" action="login.php">
            <input type="hidden" name="role" id="role-input" value="<?php echo $active_role; ?>">
            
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
                    <input type="password" name="password" class="form-control" placeholder="Enter password" style="padding-left: 45px;" required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary" style="margin-top: 10px;">
                Send OTP <i class="ri-arrow-right-line"></i>
            </button>
        </form>

        <div style="text-align: center; margin-top: 20px;">
            <p id="register-link-text">Don't have an account? <a href="register-user.php" style="color: #00f2fe; text-decoration: none; font-weight: 500;">Register User</a></p>
        </div>
    </div>

    <div style="text-align: center; margin-top: 30px;">
        <a href="../admin/login.php" style="color: var(--text-muted); text-decoration: none; font-size: 13px; font-weight: 500;">
            <i class="ri-shield-user-line"></i> Admin Portal
        </a>
    </div>
</div>

<script>
function switchTab(role) {
    document.getElementById('role-input').value = role;
    
    // Switch tab active classes
    const buttons = document.querySelectorAll('.tab-btn');
    buttons.forEach(btn => btn.classList.remove('active'));
    
    if (role === 'user') {
        buttons[0].classList.add('active');
        document.getElementById('register-link-text').innerHTML = 'Don\'t have an account? <a href="register-user.php" style="color: #00f2fe; text-decoration: none; font-weight: 500;">Register User</a>';
    } else {
        buttons[1].classList.add('active');
        document.getElementById('register-link-text').innerHTML = 'Join as a driver? <a href="register-captain.php" style="color: #00f2fe; text-decoration: none; font-weight: 500;">Register Captain</a>';
    }
}

// Initial setting if active_role was captain (e.g. after errors)
<?php if ($active_role === 'captain'): ?>
switchTab('captain');
<?php endif; ?>
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
