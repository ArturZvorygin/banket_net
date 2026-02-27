<?php
// user_cabinet.php - личный кабинет пользователя
session_start();
require_once __DIR__ . '/config.php';

// Проверка авторизации
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Получаем информацию о пользователе
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Получаем историю заявок пользователя
$stmt = $pdo->prepare("
    SELECT b.*, r.id as review_id, r.comment as review_comment 
    FROM bookings b 
    LEFT JOIN reviews r ON b.id = r.booking_id 
    WHERE b.user_id = ? 
    ORDER BY b.created_at DESC
");
$stmt->execute([$user_id]);
$bookings = $stmt->fetchAll();

// Обработка отправки отзыва
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_review'])) {
    $booking_id = $_POST['booking_id'] ?? 0;
    $comment = trim($_POST['comment'] ?? '');
    
    $errors = [];
    
    // Проверяем, что заявка существует и принадлежит пользователю
    $stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ? AND user_id = ? AND status = 'Банкет завершен'");
    $stmt->execute([$booking_id, $user_id]);
    $booking = $stmt->fetch();
    
    if (!$booking) {
        $errors[] = "Нельзя оставить отзыв для этой заявки";
    }
    
    // Проверяем, нет ли уже отзыва
    $stmt = $pdo->prepare("SELECT id FROM reviews WHERE booking_id = ?");
    $stmt->execute([$booking_id]);
    if ($stmt->fetch()) {
        $errors[] = "Отзыв для этой заявки уже существует";
    }
    
    if (empty($comment)) {
        $errors[] = "Напишите текст отзыва";
    }
    
    if (empty($errors)) {
        try {
            // Вставляем отзыв без оценки
            $stmt = $pdo->prepare("INSERT INTO reviews (booking_id, user_id, comment) VALUES (?, ?, ?)");
            $stmt->execute([$booking_id, $user_id, $comment]);
            
            // Перенаправляем, чтобы избежать повторной отправки формы
            header("Location: user_cabinet.php?review_added=1");
            exit;
        } catch (PDOException $e) {
            $error = "Ошибка при сохранении отзыва: " . $e->getMessage();
        }
    }
}

$success_message = '';
if (isset($_GET['review_added'])) {
    $success_message = "Отзыв успешно добавлен!";
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Личный кабинет</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        /* Дополнительные стили для слайдера без точек */
        .slider-dots {
            display: none; 
        }
        
        .slider-prev, .slider-next {
            background: var(--gold);
            color: var(--white);
            width: 45px;
            height: 45px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            opacity: 0.8;
            transition: all 0.3s;
        }
        
        .slider-prev:hover, .slider-next:hover {
            opacity: 1;
            background: var(--crimson);
            transform: translateY(-50%) scale(1.1);
        }
        
        .slider-wrapper {
            border: 3px solid var(--gold);
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
        }
        
        .slide p {
            background: linear-gradient(to top, rgba(0,0,0,0.8), transparent);
            color: white;
            font-size: 20px;
            padding: 15px;
        }
    </style>
</head>
<body>
    <div class="form-container" style="max-width: 900px;">
        <h2>Личный кабинет</h2>
        
        <div style="background: var(--cream); padding: 15px; border-radius: 8px; margin-bottom: 20px;">
            <p><strong>Добро пожаловать, <?php echo htmlspecialchars($user['full_name']); ?></strong></p>
            <p>Логин: <?php echo htmlspecialchars($user['login']); ?> | Телефон: <?php echo htmlspecialchars($user['phone']); ?> | Email: <?php echo htmlspecialchars($user['email']); ?></p>
        </div>
        
        <div style="margin-bottom: 20px;">
            <a href="create_booking.php" style="background: var(--gold); color: white; padding: 10px 20px; border-radius: 5px; text-decoration: none; margin-right: 10px;">+ Создать заявку</a>
            <a href="logout.php" style="background: var(--dark-green); color: white; padding: 10px 20px; border-radius: 5px; text-decoration: none;">Выйти</a>
        </div>
        
        <hr>
        
        <!-- СЛАЙДЕР  -->
        <h3 style="color: var(--gold);">Наши помещения</h3>
        <div class="slider-wrapper">
            <div class="slider-container">
                <div class="slide">
                    <img src="image/slide1.jpg" alt="Зал">
                    <p>Банкетный зал</p>
                </div>
                <div class="slide">
                    <img src="image/slide2.jpg" alt="Ресторан">
                    <p>Ресторан</p>
                </div>
                <div class="slide">
                    <img src="image/slide3.jpg" alt="Летняя веранда">
                    <p>Летняя веранда</p>
                </div>
                <div class="slide">
                    <img src="image/slide4.jpg" alt="Закрытая веранда">
                    <p>Закрытая веранда</p>
                </div>
            </div>
            
            <!-- Кнопки навигации -->
            <button class="slider-prev">←</button>
            <button class="slider-next">→</button>
            
            
            <div class="slider-dots"></div>
        </div>
        
        <hr>
        
        <h3 style="color: var(--gold);">История моих заявок</h3>
        
        <?php if ($success_message): ?>
            <div class="alert alert-success"><?php echo $success_message; ?></div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if (isset($errors) && !empty($errors)): ?>
            <div class="alert alert-error">
                <ul style="margin-left: 20px;">
                    <?php foreach ($errors as $err): ?>
                        <li><?php echo $err; ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <?php if (empty($bookings)): ?>
            <p>У вас пока нет заявок. <a href="create_booking.php">Создать первую заявку</a></p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>№</th>
                        <th>Помещение</th>
                        <th>Дата банкета</th>
                        <th>Способ оплаты</th>
                        <th>Статус</th>
                        <th>Дата создания</th>
                        <th>Отзыв</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bookings as $index => $booking): ?>
                        <tr>
                            <td><?php echo $index + 1; ?></td>
                            <td><?php echo htmlspecialchars($booking['room_type']); ?></td>
                            <td><?php echo date('d.m.Y', strtotime($booking['banquet_date'])); ?></td>
                            <td><?php echo htmlspecialchars($booking['payment_method']); ?></td>
                            <td class="<?php 
                                if ($booking['status'] == 'Новая') echo 'status-new';
                                elseif ($booking['status'] == 'Банкет назначен') echo 'status-assigned';
                                elseif ($booking['status'] == 'Банкет завершен') echo 'status-completed';
                            ?>">
                                <?php echo $booking['status']; ?>
                            </td>
                            <td><?php echo date('d.m.Y H:i', strtotime($booking['created_at'])); ?></td>
                            <td>
                                <?php if ($booking['status'] == 'Банкет завершен'): ?>
                                    <?php if ($booking['review_id']): ?>
                                        <!-- Отзыв уже есть -->
                                        <details>
                                            <summary>Отзыв оставлен</summary>
                                            <p><?php echo nl2br(htmlspecialchars($booking['review_comment'])); ?></p>
                                            <small>Дата: <?php echo date('d.m.Y H:i', strtotime($booking['created_at'])); ?></small>
                                        </details>
                                    <?php else: ?>
                                        <!-- Форма для отзыва -->
                                        <form method="POST" style="margin: 0;" onsubmit="return confirm('Отправить отзыв?');">
                                            <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                            <textarea name="comment" rows="2" cols="25" placeholder="Ваш отзыв..." required style="width: 100%;"></textarea>
                                            <button type="submit" name="add_review" style="margin-top: 5px; padding: 5px;">Отправить</button>
                                        </form>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span style="color: #999;">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
        
        <hr>
        <div style="text-align: center;">
            <a href="create_booking.php" style="color: var(--gold);">+ Создать новую заявку</a> | 
            <a href="logout.php" style="color: var(--dark-green);">Выйти</a>
        </div>
    </div>

    <!-- Подключение слайдера -->
    <script src="js/slider.js"></script>
</body>
</html>