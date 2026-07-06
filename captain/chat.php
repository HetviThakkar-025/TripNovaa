<?php
// captain/chat.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_captain_login();

// Redirect captains back to dashboard since that's where the active navigation and chat are drawn
redirect('home.php');
?>
