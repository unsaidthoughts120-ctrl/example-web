<?php
// Auto-detect environment (Vercel + Localhost)
if (getenv('VERCEL')) {
    $host = $_ENV['DB_HOST'] ?? 'localhost';
    $user = $_ENV['DB_USER'] ?? 'root';
    $pass = $_ENV['DB_PASSWORD'] ?? '';
    $db = $_ENV['DB_NAME'] ?? 'profile';
} else {
    $host = 'localhost';
    $user = 'root';
    $pass = '';
    $db = 'profile';
}

$BASE_URL = getenv('VERCEL_URL') ? 
    'https://' . $_ENV['VERCEL_URL'] : 
    (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . 
    '://' . $_SERVER['HTTP_HOST'];
?>