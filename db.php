<?php
// db.php
$host = 'localhost';
$db   = 'order_system';
$user = 'root';
$pass = ''; // আপনার MySQL পাসওয়ার্ড দিন (XAMPP-এ সাধারণত ফাঁকা থাকে)
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // এরর ক্যাচ করার জন্য জরুরি
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed.']);
    exit;
}