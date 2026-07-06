<?php
// admin/login.php
$page_title = 'Admin Login';
$no_nav = true;
$hide_header = true;
require_once __DIR__ . '/../includes/header.php';

if (is_admin_logged_in()) {
    redirect('dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize_input($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $_SESSION['error'] = "All fields are required.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
            $stmt->execute([$username]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password_hash'])) {
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_name'] = $admin['username'];
                $_SESSION['role'] = 'admin';
                $_SESSION['success'] = "Logged in successfully as Admin.";
                redirect('dashboard.php');
            } else {
                $_SESSION['error'] = "Invalid admin username or password.";
            }
        } catch (Exception $e) {
            $_SESSION['error'] = "Database error: " . $e->getMessage();
        }
    }
}
?>

<div style="padding: 20px; display: flex; flex-direction: column; justify-content: center; min-height: 100vh;">
    <div style="text-align: center; margin-bottom: 30px;">
        <h1 style="font-weight: 800; background: linear-gradient(to right, #00f2fe, #8a2be2); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">TripNovaa Admin</h1>
        <p style="color: var(--text-secondary); margin-top: 5px;">Management Console Portal</p>
    </div>

    <?php show_alert(); ?>

    <div class="glass-card" style="margin: 0;">
        <form method="POST" action="login.php">
            <div class="form-group">
                <label class="form-label">Username</label>
                <div style="position: relative;">
                    <i class="ri-admin-line" style="position: absolute; left: 16px; top: 14px; color: var(--text-muted); font-size: 18px;"></i>
                    <input type="text" name="username" class="form-control" placeholder="Admin username" style="padding-left: 45px;" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Password</label>
                <div style="position: relative;">
                    <i class="ri-lock-line" style="position: absolute; left: 16px; top: 14px; color: var(--text-muted); font-size: 18px;"></i>
                    <input type="password" name="password" class="form-control" placeholder="Admin password" style="padding-left: 45px;" required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary" style="margin-top: 10px;">
                Authenticate Login <i class="ri-shield-keyhole-line"></i>
            </button>
        </form>
        
        <div style="text-align: center; margin-top: 20px;">
            <a href="../auth/login.php" style="color: #00f2fe; text-decoration: none; font-size:13px; font-weight: 500;">
                <i class="ri-arrow-left-line"></i> Customer/Captain Login
            </a>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
