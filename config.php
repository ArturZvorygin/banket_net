<?php
// config.php - конфигурация для остальных страниц
$host = 'localhost';
$dbname = 'banket';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    // Если БД не существует, перенаправляем на install.php
    if ($e->getCode() == 1049) { // Unknown database
        header("Location: install.php");
        exit;
    }
    die("Ошибка подключения к БД: " . $e->getMessage());
}
?>