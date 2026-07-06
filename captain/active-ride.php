<?php
// captain/active-ride.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_captain_login();

// Redirect captains back to dashboard home since active ride panel is integrated directly there
redirect('home.php');
?>
