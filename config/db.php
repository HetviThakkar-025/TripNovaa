<?php
// config/db.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = 'localhost';
$port = '3306';
$db   = 'tripnovaa';
$user = 'root';
$pass = 'root';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;port=$port;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
     $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
     throw new \PDOException($e->getMessage(), (int)$e->getCode());
}

// Cashfree Sandbox Credentials (Defaults for sandbox testing, user can override)
define('CASHFREE_APP_ID', 'TEST10344445cbfda528574164b38d3554444301'); // Placeholder
define('CASHFREE_SECRET_KEY', 'TEST809c9164d1f2a37f2ee6b3341b52a926ba35e40a'); // Placeholder
define('CASHFREE_API_URL', 'https://sandbox.cashfree.com/pg');

// Basic site title or metadata
define('SITE_NAME', 'TripNovaa');
?>
