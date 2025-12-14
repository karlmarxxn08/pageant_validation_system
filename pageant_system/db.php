<?php
// --- FILE: ../db.php ---

$host = 'localhost';
$db   = 'pageant_db';
$user = 'root'; // Change this to your database username
$pass = '';     // Change this to your database password
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
     // This line creates the global $pdo variable
     $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
     // Display an error message and stop the script if connection fails
     echo "Database Connection Error: " . $e->getMessage();
     exit();
}
// Note: $pdo is now defined and holds the connection object.
?>