<?php
// create_booking.php - страница создания заявки
session_start();
require_once __DIR__ . '/config.php';

// Проверка авторизации
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Список доступных помещений
$room_types = ['зал', 'ресторан', 'летняя веранда', 'закрытая веранда'];

// Способы оплаты
$payment_methods = ['Наличные', 'Банковская карта', 'Безналичный расчет'];

// Получаем сегодняшнюю дату для минимального значения в поле даты
$today = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $room_type = $_POST['room_type'] ?? '';
    $banquet_date = $_POST['banquet_date'] ?? '';
    $payment_method = $_POST['payment_method'] ?? '';
    
    $errors = [];
    
    // Валидация
    if (empty($room_type)) {
        $errors[] = "Выберите помещение";
    }
    
    if (empty($banquet_date)) {
        $errors[] = "Укажите дату банкета";
    } else {
        // Преобразуем дату из формата ДД.ММ.ГГГГ в ГГГГ-ММ-ДД для MySQL
        if (preg_match('/^(\d{2})\.(\d{2})\.(\d{4})$/', $banquet_date, $matches)) {
            $mysql_date = $matches[3] . '-' . $matches[2] . '-' . $matches[1];
            
            // Проверяем, что дата корректная
            $timestamp = strtotime($mysql_date);
            if (!$timestamp) {
                $errors[] = "Некорректная дата";
            } else {
                // Проверяем, что дата не прошедшая
                $today_timestamp = strtotime(date('Y-m-d'));
                if ($timestamp < $today_timestamp) {
                    $errors[] = "Дата банкета не может быть в прошлом";
                }
            }
        } else {
            $errors[] = "Дата должна быть в формате ДД.ММ.ГГГГ";
        }
    }
    
    if (empty($payment_method)) {
        $errors[] = "Выберите способ оплаты";
    }
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO bookings (user_id, room_type, banquet_date, payment_method, status) VALUES (?, ?, ?, ?, 'Новая')");
            $stmt->execute([$user_id, $room_type, $mysql_date, $payment_method]);
            $success = "Заявка успешно создана и отправлена на согласование администратору!";
        } catch (PDOException $e) {
            $error = "Ошибка при создании заявки: " . $e->getMessage();
        }
    } else {
        $error = implode("<br>", $errors);
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Создание заявки на банкет</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="form-container">
        <h2>Создание новой заявки</h2>
        
        <p><a href="user_cabinet.php">← Вернуться в личный кабинет</a> | <a href="logout.php">Выйти</a></p>
        
        <hr>
        
        <?php if ($success): ?>
            <div class="alert alert-success">
                <h3 style="color: var(--dark-green);"><?php echo $success; ?></h3>
                <p><a href="user_cabinet.php">Перейти к списку заявок</a></p>
            </div>
        <?php else: ?>
        
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <h3 style="color: var(--crimson);">Ошибка:</h3>
                    <p><?php echo $error; ?></p>
                </div>
            <?php endif; ?>
            
            <form method="POST" id="bookingForm">
                <!-- Выбор помещения (выпадающий список) -->
                <div class="form-group">
                    <label for="room_type">Выберите помещение:</label>
                    <select name="room_type" id="room_type" required>
                        <option value="">-- Выберите помещение --</option>
                        <?php foreach ($room_types as $type): ?>
                            <option value="<?php echo $type; ?>" <?php echo (isset($_POST['room_type']) && $_POST['room_type'] == $type) ? 'selected' : ''; ?>>
                                <?php echo ucfirst($type); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- Дата банкета (формат ДД.ММ.ГГГГ) -->
                <div class="form-group">
                    <label for="banquet_date">Дата банкета:</label>
                    <input type="text" 
                           id="banquet_date" 
                           name="banquet_date" 
                           placeholder="ДД.ММ.ГГГГ" 
                           value="<?php echo isset($_POST['banquet_date']) ? htmlspecialchars($_POST['banquet_date']) : ''; ?>" 
                           required
                           pattern="\d{2}\.\d{2}\.\d{4}"
                           title="Введите дату в формате ДД.ММ.ГГГГ">
                    <div class="help-text">Формат: ДД.ММ.ГГГГ (например, 25.12.2026)</div>
                </div>
                
                <!-- Способ оплаты (выпадающий список) -->
                <div class="form-group">
                    <label for="payment_method">Способ оплаты:</label>
                    <select name="payment_method" id="payment_method" required>
                        <option value="">-- Выберите способ оплаты --</option>
                        <?php foreach ($payment_methods as $method): ?>
                            <option value="<?php echo $method; ?>" <?php echo (isset($_POST['payment_method']) && $_POST['payment_method'] == $method) ? 'selected' : ''; ?>>
                                <?php echo $method; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- Кнопки -->
                <div class="form-group" style="display: flex; gap: 10px;">
                    <button type="submit" style="flex: 2;">Создать заявку</button>
                    <button type="reset" onclick="window.location.href='create_booking.php'" style="flex: 1; background-color: var(--dark-green);">Очистить</button>
                </div>
            </form>
            
            <hr>
            
            <h3>Подсказка:</h3>
            <ul style="color: var(--dark-green); margin-left: 20px;">
                <li><strong>Помещение:</strong> зал, ресторан, летняя веранда, закрытая веранда</li>
                <li><strong>Дата:</strong> указывайте дату в формате ДД.ММ.ГГГГ (нельзя выбрать прошедшую дату)</li>
                <li><strong>Оплата:</strong> наличные, карта или безналичный расчет</li>
            </ul>
            
        <?php endif; ?>
        
        <hr>
        <p><a href="user_cabinet.php">← Вернуться в личный кабинет</a> | <a href="logout.php">Выйти</a></p>
    </div>
    
    <script>
    // Функция для форматирования даты
    document.getElementById('banquet_date').addEventListener('input', function(e) {
        let value = this.value.replace(/[^\d]/g, '');
        if (value.length >= 2 && value.length < 4) {
            this.value = value.slice(0, 2) + '.' + value.slice(2);
        } else if (value.length >= 4) {
            this.value = value.slice(0, 2) + '.' + value.slice(2, 4) + '.' + value.slice(4, 8);
        }
    });
    
    // Дополнительная проверка при отправке формы
    document.getElementById('bookingForm').addEventListener('submit', function(e) {
        const dateInput = document.getElementById('banquet_date').value;
        
        // Проверка формата
        if (!/^\d{2}\.\d{2}\.\d{4}$/.test(dateInput)) {
            e.preventDefault();
            alert('Пожалуйста, введите дату в формате ДД.ММ.ГГГГ');
            return;
        }
        
        // Разбираем дату
        const parts = dateInput.split('.');
        const day = parseInt(parts[0], 10);
        const month = parseInt(parts[1], 10) - 1; // Месяцы в JS от 0 до 11
        const year = parseInt(parts[2], 10);
        
        const selectedDate = new Date(year, month, day);
        const today = new Date();
        today.setHours(0, 0, 0, 0); // Обнуляем время для сравнения только дат
        
        // Проверка на прошедшую дату
        if (selectedDate < today) {
            e.preventDefault();
            alert('Дата банкета не может быть в прошлом');
        }
        
        // Проверка на корректность даты (например, 31 февраля)
        if (selectedDate.getDate() !== day || selectedDate.getMonth() !== month || selectedDate.getFullYear() !== year) {
            e.preventDefault();
            alert('Введена некорректная дата');
        }
    });
    
    
    </script>
</body>
</html>