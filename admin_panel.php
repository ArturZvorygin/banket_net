<?php
// admin_panel.php
session_start();
require_once __DIR__ . '/config.php';

// Проверка прав
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// Пагинация
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Сортировка
$sort_field = isset($_GET['sort']) ? $_GET['sort'] : 'created_at';
$sort_order = isset($_GET['order']) && $_GET['order'] == 'asc' ? 'asc' : 'desc';
$next_order = $sort_order == 'asc' ? 'desc' : 'asc';

// Фильтры
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$room_filter = isset($_GET['room_type']) ? $_GET['room_type'] : '';
$date = isset($_GET['date']) ? $_GET['date'] : '';

$statuses = ['Новая', 'Банкет назначен', 'Банкет завершен'];
$room_types = ['зал', 'ресторан', 'летняя веранда', 'закрытая веранда'];

// Изменение статуса
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_status'])) {
    $booking_id = $_POST['booking_id'] ?? 0;
    $new_status = $_POST['new_status'] ?? '';
    
    if ($booking_id && in_array($new_status, $statuses)) {
        try {
            $stmt = $pdo->prepare("UPDATE bookings SET status = ? WHERE id = ?");
            $stmt->execute([$new_status, $booking_id]);
            
            $_SESSION['notification'] = [
                'type' => 'success',
                'message' => "Статус заявки #$booking_id изменен на '$new_status'"
            ];
            
            header("Location: admin_panel.php?" . http_build_query($_GET));
            exit;
        } catch (PDOException $e) {
            $_SESSION['notification'] = [
                'type' => 'error',
                'message' => "Ошибка: " . $e->getMessage()
            ];
        }
    }
}

$notification = null;
if (isset($_SESSION['notification'])) {
    $notification = $_SESSION['notification'];
    unset($_SESSION['notification']);
}

// SQL запрос
$sql = "
    SELECT 
        b.*, 
        u.login, 
        u.full_name, 
        u.phone, 
        u.email,
        r.id as review_id,
        r.comment as review_comment
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    LEFT JOIN reviews r ON b.id = r.booking_id
    WHERE 1=1
";
$count_sql = "SELECT COUNT(*) FROM bookings b WHERE 1=1";
$params = [];

if ($status_filter) {
    $sql .= " AND b.status = ?";
    $count_sql .= " AND status = ?";
    $params[] = $status_filter;
}

if ($room_filter) {
    $sql .= " AND b.room_type = ?";
    $count_sql .= " AND room_type = ?";
    $params[] = $room_filter;
}

if ($date) {
    $sql .= " AND b.banquet_date = ?";
    $count_sql .= " AND banquet_date = ?";
    $params[] = $date;
}

// Сортировка
$allowed_sort_fields = ['b.id', 'b.room_type', 'b.banquet_date', 'b.status', 'b.created_at', 'u.login', 'u.full_name'];
$sort_field = in_array($sort_field, $allowed_sort_fields) ? $sort_field : 'b.created_at';
$sql .= " ORDER BY $sort_field $sort_order";

// Пагинация
$stmt = $pdo->prepare($count_sql);
$stmt->execute($params);
$total_records = $stmt->fetchColumn();
$total_pages = ceil($total_records / $limit);

$sql .= " LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$bookings = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/style.css">
    <title>Панель администратора</title>
</head>
<body>

<!-- Уведомление -->
<?php if ($notification): ?>
    <div style="position: fixed; top: 20px; right: 20px; padding: 15px; border: 2px solid <?php echo $notification['type'] == 'success' ? 'green' : 'red'; ?>; background-color: <?php echo $notification['type'] == 'success' ? '#e8f5e8' : '#ffe8e8'; ?>; z-index: 1000;">
        <p style="margin: 0; font-weight: bold; color: <?php echo $notification['type'] == 'success' ? 'green' : 'red'; ?>;">
            <?php echo htmlspecialchars($notification['message']); ?>
        </p>
        <button onclick="this.parentElement.style.display='none'" style="margin-top: 10px;">Закрыть</button>
    </div>
<?php endif; ?>

<h2>Панель администратора</h2>

<p>
    <strong>Администратор:</strong> <?php echo htmlspecialchars($_SESSION['login']); ?> |
    <a href="logout.php">Выйти</a>
</p>

<hr>

<!-- Фильтры -->
<h3>Фильтры</h3>
<form method="GET" action="admin_panel.php">
    <table border="0" cellpadding="5" cellspacing="0">
        <tr>
            <td><label for="status">Статус:</label></td>
            <td>
                <select name="status" id="status">
                    <option value="">Все статусы</option>
                    <?php foreach ($statuses as $status): ?>
                        <option value="<?php echo $status; ?>" <?php echo $status_filter == $status ? 'selected' : ''; ?>>
                            <?php echo $status; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </td>
            
            <td><label for="room_type">Помещение:</label></td>
            <td>
                <select name="room_type" id="room_type">
                    <option value="">Все помещения</option>
                    <?php foreach ($room_types as $type): ?>
                        <option value="<?php echo $type; ?>" <?php echo $room_filter == $type ? 'selected' : ''; ?>>
                            <?php echo $type; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </td>
        </tr>
        <tr>
            <td><label for="date">Дата банкета:</label></td>
            <td colspan="3">
                <input type="date" name="date" id="date" value="<?php echo htmlspecialchars($date); ?>">
            </td>
        </tr>
        <tr>
            <td colspan="4" align="center">
                <button type="submit">Применить</button>
                <a href="admin_panel.php"><button type="button">Сбросить</button></a>
            </td>
        </tr>
    </table>
</form>

<hr>

<!-- Инфо -->
<p>
    Всего: <strong><?php echo $total_records; ?></strong> | 
    Страница <?php echo $page; ?> из <?php echo $total_pages; ?>
</p>

<!-- Таблица -->
<table border="1" cellpadding="10" cellspacing="0" width="100%">
    <thead>
        <tr>
            <th><a href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'b.id', 'order' => $next_order])); ?>">ID <?php echo $sort_field == 'b.id' ? ($sort_order == 'asc' ? '↑' : '↓') : ''; ?></a></th>
            <th><a href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'u.login', 'order' => $next_order])); ?>">Логин <?php echo $sort_field == 'u.login' ? ($sort_order == 'asc' ? '↑' : '↓') : ''; ?></a></th>
            <th><a href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'u.full_name', 'order' => $next_order])); ?>">ФИО <?php echo $sort_field == 'u.full_name' ? ($sort_order == 'asc' ? '↑' : '↓') : ''; ?></a></th>
            <th>Телефон</th>
            <th>Email</th>
            <th><a href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'b.room_type', 'order' => $next_order])); ?>">Помещение <?php echo $sort_field == 'b.room_type' ? ($sort_order == 'asc' ? '↑' : '↓') : ''; ?></a></th>
            <th><a href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'b.banquet_date', 'order' => $next_order])); ?>">Дата банкета <?php echo $sort_field == 'b.banquet_date' ? ($sort_order == 'asc' ? '↑' : '↓') : ''; ?></a></th>
            <th>Способ оплаты</th>
            <th><a href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'b.status', 'order' => $next_order])); ?>">Статус <?php echo $sort_field == 'b.status' ? ($sort_order == 'asc' ? '↑' : '↓') : ''; ?></a></th>
            <th><a href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'b.created_at', 'order' => $next_order])); ?>">Дата создания <?php echo $sort_field == 'b.created_at' ? ($sort_order == 'asc' ? '↑' : '↓') : ''; ?></a></th>
            <th>Отзыв</th>
            <th>Действия</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($bookings)): ?>
            <tr><td colspan="12" align="center">Заявок нет</td></tr>
        <?php else: ?>
            <?php foreach ($bookings as $booking): ?>
                <tr>
                    <td><?php echo $booking['id']; ?></td>
                    <td><?php echo htmlspecialchars($booking['login']); ?></td>
                    <td><?php echo htmlspecialchars($booking['full_name']); ?></td>
                    <td><?php echo htmlspecialchars($booking['phone']); ?></td>
                    <td><?php echo htmlspecialchars($booking['email']); ?></td>
                    <td><?php echo htmlspecialchars($booking['room_type']); ?></td>
                    <td><?php echo date('d.m.Y', strtotime($booking['banquet_date'])); ?></td>
                    <td><?php echo htmlspecialchars($booking['payment_method']); ?></td>
                    <td>
                        <form method="POST" style="margin: 0; display: inline;" onsubmit="return confirm('Изменить статус?');">
                            <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                            <select name="new_status">
                                <?php foreach ($statuses as $status): ?>
                                    <option value="<?php echo $status; ?>" <?php echo $booking['status'] == $status ? 'selected' : ''; ?>>
                                        <?php echo $status; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" name="change_status">OK</button>
                        </form>
                    </td>
                    <td><?php echo date('d.m.Y H:i', strtotime($booking['created_at'])); ?></td>
                    <td>
                        <?php if ($booking['review_id']): ?>
                            <details>
                                <summary>Отзыв</summary>
                                <p><?php echo nl2br(htmlspecialchars($booking['review_comment'])); ?></p>
                            </details>
                        <?php else: ?>
                            <?php if ($booking['status'] == 'Банкет завершен'): ?>
                                <span style="color: orange;">Ожидает</span>
                            <?php else: ?>
                                <span>-</span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="#" onclick="alert('Просмотр заявки #<?php echo $booking['id']; ?>'); return false;">Просмотр</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<br>

<!-- Пагинация -->
<?php if ($total_pages > 1): ?>
    <div style="text-align: center;">
        <div>
            <?php if ($page > 1): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => 1])); ?>">«</a>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">‹</a>
            <?php endif; ?>
            
            <?php
            $start = max(1, $page - 2);
            $end = min($total_pages, $page + 2);
            
            if ($start > 1) echo '...';
            
            for ($i = $start; $i <= $end; $i++): 
            ?>
                <?php if ($i == $page): ?>
                    <strong><?php echo $i; ?></strong>
                <?php else: ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>"><?php echo $i; ?></a>
                <?php endif; ?>
            <?php endfor; ?>
            
            <?php if ($end < $total_pages) echo '...'; ?>
            
            <?php if ($page < $total_pages): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">›</a>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $total_pages])); ?>">»</a>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<hr>
<p><a href="logout.php">Выйти</a></p>

</body>
</html>