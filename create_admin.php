<?php
// create_admin.php - создание администратора
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'banket';

try {
    // Подключаемся к MySQL и выбираем БД
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
    
    $admin_login = 'Admin26';
    $admin_password = 'Demo20';
    $full_name = 'Administrator';
    $phone = '+70000000000';
    $email = 'admin@banket.local';
    
    // Хэшируем пароль
    $hashed_password = password_hash($admin_password, PASSWORD_DEFAULT);
    
    // Проверяем, существует ли уже админ
    $stmt = $pdo->prepare("SELECT id FROM users WHERE login = ?");
    $stmt->execute([$admin_login]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        // Обновляем данные администратора
        $update = $pdo->prepare("UPDATE users SET password = ?, full_name = ?, phone = ?, email = ?, role = 'admin' WHERE login = ?");
        $update->execute([$hashed_password, $full_name, $phone, $email, $admin_login]);
        echo "Администратор обновлён (пароль захэширован заново).<br>";
    } else {
        // Создаём нового админа
        $insert = $pdo->prepare("INSERT INTO users (login, password, full_name, phone, email, role) VALUES (?, ?, ?, ?, ?, 'admin')");
        $insert->execute([$admin_login, $hashed_password, $full_name, $phone, $email]);
        echo "Администратор успешно создан.<br>";
    }
    
    
    echo "<hr>";
    echo "Перенаправление на страницу входа через 3 секунды...<br>";
    header("refresh:3;url=login.php");
    echo "<a href='login.php'>Перейти к входу сейчас</a>";
    
} catch (PDOException $e) {
    // Если БД не существует, создаем её
    if ($e->getCode() == 1049) { // 1049 - Unknown database
        try {
            // Подключаемся без БД
            $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Создаем БД
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            echo "База данных '$dbname' создана.<br>";
            echo "Но таблицы ещё не созданы.<br>";
            echo "Перенаправление на установку таблиц через 2 секунды...<br>";
            header("refresh:2;url=install.php");
        } catch (PDOException $e2) {
            die("Критическая ошибка: " . $e2->getMessage());
        }
    } else {
        die("Ошибка: " . $e->getMessage());
    }
}
?>