<?php
// auth/splash.php
$page_title = 'Welcome';
$no_nav = true;
$hide_header = true;
require_once __DIR__ . '/../includes/header.php';
?>

<div class="splash-container">
    <div class="splash-logo" style="margin-bottom: 5px;">TripNovaa</div>
    <div class="splash-tagline" style="margin-bottom: 40px;">Rides & Travel in One Super-App</div>
    
    <div class="glass-card-light" style="padding: 10px 20px; border-radius: 30px; display: inline-flex; align-items: center; gap: 8px; margin-top: 20px;">
        <i class="ri-loader-4-line ri-spin" style="color: #00f2fe; font-size: 20px;"></i>
        <span style="font-size: 14px; font-weight: 500; color: #a0aec0;">Loading your super-app...</span>
    </div>
</div>

<script>
setTimeout(function() {
    window.location.href = 'get-started.php';
}, 2500);
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
