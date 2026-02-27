<?php
// install.php - создание базы данных и таблиц
// Подключение к MySQL без выбора базы данных
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'banket';

try {
    // Сначала подключаемся к MySQL без указания БД
    $pdo = new PDO(
        "mysql:host=$host;charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
    
    // Создаем базу данных, если её нет
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "База данных '$dbname' создана или уже существует.<br>";
    
    // Выбираем созданную БД
    $pdo->exec("USE `$dbname`");
    
    // SQL для создания таблиц
    $sql = "
    CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        login VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        full_name VARCHAR(100) NOT NULL,
        phone VARCHAR(20) NOT NULL,
        email VARCHAR(100) NOT NULL,
        role ENUM('user','admin') DEFAULT 'user',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    
    CREATE TABLE IF NOT EXISTS bookings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        room_type ENUM('зал', 'ресторан', 'летняя веранда', 'закрытая веранда') NOT NULL,
        banquet_date DATE NOT NULL,
        payment_method VARCHAR(50) NOT NULL,
        status ENUM('Новая', 'Банкет назначен', 'Банкет завершен') DEFAULT 'Новая',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    
    CREATE TABLE IF NOT EXISTS reviews (
        id INT AUTO_INCREMENT PRIMARY KEY,
        booking_id INT NOT NULL UNIQUE,
        user_id INT NOT NULL,
        rating TINYINT,
        comment TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ";
    
    // Выполняем создание таблиц
    $pdo->exec($sql);
    echo "Таблицы успешно созданы или уже существуют.<br>";
    echo "Используется база данных: <strong>$dbname</strong><br>";
    echo "<hr>";
    
    // Проверяем, есть ли уже админ в системе
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'");
    $adminCount = $stmt->fetchColumn();
    
    if ($adminCount == 0) {
        echo "В системе нет администратора.<br>";
        echo "Перенаправление на создание администратора через 2 секунды...<br>";
        header("refresh:2;url=create_admin.php");
    } else {
        echo "Администратор уже существует в системе.<br>";
        echo "Перенаправление на страницу входа через 2 секунды...<br>";
        header("refresh:2;url=login.php");
    }
    
    echo "<br>";
    echo "<a href='create_admin.php'>Создать/обновить администратора вручную</a><br>";
    echo "<a href='login.php'>👉 Перейти к входу</a>";
    
} catch (PDOException $e) {
    die("Ошибка: " . $e->getMessage());
}
?>