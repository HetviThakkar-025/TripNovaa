<?php
// includes/header.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - ' . SITE_NAME : SITE_NAME; ?></title>
    <!-- Remix Icon -->
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
    <link rel="stylesheet" href="/assets/css/style.css">
    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <?php echo isset($extra_head) ? $extra_head : ''; ?>
</head>
<body>
    <div class="app-container <?php echo isset($no_nav) && $no_nav ? 'no-nav' : ''; ?>">
        <?php echo get_dev_otp_banner(); ?>
        
        <?php if (!isset($hide_header) || !$hide_header): ?>
        <header class="app-header">
            <div class="app-header-left">
                <?php if (isset($back_url)): ?>
                    <a href="<?php echo $back_url; ?>" class="back-btn"><i class="ri-arrow-left-line"></i></a>
                <?php endif; ?>
                <span class="app-header-title"><?php echo isset($page_title) ? $page_title : SITE_NAME; ?></span>
            </div>
            <div class="app-header-right">
                <?php if (is_user_logged_in()): ?>
                    <a href="/user/wallet.php" style="color: #00f2fe; text-decoration: none; font-size: 14px; font-weight: 600; display: flex; align-items: center; gap: 4px;">
                        <i class="ri-wallet-3-line"></i> 
                        <?php 
                        $stmt = $pdo->prepare("SELECT wallet_balance FROM users WHERE id = ?");
                        $stmt->execute([$_SESSION['user_id']]);
                        $bal = $stmt->fetchColumn();
                        echo format_price($bal);
                        ?>
                    </a>
                <?php elseif (is_captain_logged_in()): ?>
                    <?php
                    $stmt = $pdo->prepare("SELECT status FROM captains WHERE id = ?");
                    $stmt->execute([$_SESSION['captain_id']]);
                    $captain_status = $stmt->fetchColumn();
                    ?>
                    <span class="status-indicator <?php echo $captain_status === 'online' ? 'status-online' : 'status-offline'; ?>"></span>
                    <span style="font-size:12px; font-weight:600; color: #a0aec0;"><?php echo ucfirst($captain_status); ?></span>
                <?php endif; ?>
            </div>
        </header>
        <?php endif; ?>
        
        <?php show_alert(); ?>
