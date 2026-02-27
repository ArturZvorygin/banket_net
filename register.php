<?php
// register.php
require_once __DIR__ . '/config.php';

$error = '';
$success = '';
$formData = [
    'login' => '',
    'full_name' => '',
    'phone' => '',
    'email' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';
    $full_name = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    
    $formData = [
        'login' => $login,
        'full_name' => $full_name,
        'phone' => $phone,
        'email' => $email
    ];
    
    $errors = [];
    
    // ВАЛИДАЦИЯ ЛОГИНА
    if (empty($login)) {
        $errors['login'] = "Логин обязателен для заполнения";
    } elseif (!preg_match('/^(?=.*[a-zA-Z])[a-zA-Z0-9]+$/', $login)) {
        $errors['login'] = "Логин должен содержать латинские буквы и цифры (обязательно хотя бы одну букву)";
    } elseif (strlen($login) < 6) {
        $errors['login'] = "Логин должен быть не менее 6 символов";
    } else {
        // Проверка уникальности логина
        $stmt = $pdo->prepare("SELECT id FROM users WHERE login = ?");
        $stmt->execute([$login]);
        if ($stmt->fetch()) {
            $errors['login'] = "Пользователь с таким логином уже существует";
        }
    }
    
    // Валидация пароля
    if (empty($password)) {
        $errors['password'] = "Пароль обязателен для заполнения";
    } elseif (strlen($password) < 8) {
        $errors['password'] = "Пароль должен быть не менее 8 символов";
    }
    
    // Валидация ФИО
    if (empty($full_name)) {
        $errors['full_name'] = "ФИО обязательно для заполнения";
    }
    
    // Валидация телефона
    if (empty($phone)) {
        $errors['phone'] = "Телефон обязателен для заполнения";
    } else {
        $clean_phone = preg_replace('/[^0-9]/', '', $phone);
        
        if (!preg_match('/^[0-9]+$/', $clean_phone)) {
            $errors['phone'] = "Телефон должен содержать только цифры";
        } elseif (strlen($clean_phone) < 10 || strlen($clean_phone) > 11) {
            $errors['phone'] = "Телефон должен содержать 10 или 11 цифр";
        } elseif (strlen($clean_phone) == 11 && !in_array($clean_phone[0], ['7', '8'])) {
            $errors['phone'] = "Для 11-значного номера первая цифра должна быть 7 или 8";
        } else {
            if (strlen($clean_phone) == 10) {
                $phone = '+7' . $clean_phone;
            } elseif (strlen($clean_phone) == 11) {
                if ($clean_phone[0] == '8') {
                    $phone = '+7' . substr($clean_phone, 1);
                } else {
                    $phone = '+' . $clean_phone;
                }
            }
        }
    }
    
    // Валидация email
    if (empty($email)) {
        $errors['email'] = "Email обязателен для заполнения";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "Введите корректный email адрес";
    }
    
    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        try {
            $stmt = $pdo->prepare("INSERT INTO users (login, password, full_name, phone, email) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$login, $hashed_password, $full_name, $phone, $email]);
            $success = "Регистрация успешна! Теперь вы можете войти.";
            $formData = ['login' => '', 'full_name' => '', 'phone' => '', 'email' => ''];
        } catch (PDOException $e) {
            $errors['general'] = "Ошибка при регистрации: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регистрация</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .phone-input-container {
            position: relative;
        }
        .phone-input-container input {
            padding-left: 45px;
        }
        .phone-prefix {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gold);
            border-right: 1px solid var(--rose-dust);
            padding-right: 8px;
        }
    </style>
</head>
<body>
    <div class="form-container">
        <h2>Регистрация</h2>
        
        <?php if (!empty($errors['general'])): ?>
            <div class="alert alert-error"><?php echo $errors['general']; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success">
                <p><?php echo $success; ?></p>
                <p><a href="login.php">Войти</a></p>
            </div>
        <?php else: ?>
            <form method="POST" id="registerForm">
                <div class="form-group">
                    <label for="login">Логин</label>
                    <input type="text" 
                           id="login" 
                           name="login" 
                           value="<?php echo htmlspecialchars($formData['login']); ?>" 
                           required
                           pattern="(?=.*[a-zA-Z])[a-zA-Z0-9]{6,}"
                           title="Латинские буквы и цифры, минимум 6 символов, обязательно хотя бы одна буква">
                    <?php if (isset($errors['login'])): ?>
                        <div class="error-message"><?php echo $errors['login']; ?></div>
                    <?php endif; ?>
                    <div class="help-text">Латинские буквы и цифры, минимум 6 символов (обязательно хотя бы одна буква)</div>
                </div>
                
                <div class="form-group">
                    <label for="password">Пароль</label>
                    <input type="password" 
                           id="password" 
                           name="password" 
                           required
                           minlength="8"
                           title="Минимум 8 символов">
                    <?php if (isset($errors['password'])): ?>
                        <div class="error-message"><?php echo $errors['password']; ?></div>
                    <?php endif; ?>
                    <div class="help-text">Минимум 8 символов</div>
                </div>
                
                <div class="form-group">
                    <label for="full_name">ФИО</label>
                    <input type="text" 
                           id="full_name" 
                           name="full_name" 
                           value="<?php echo htmlspecialchars($formData['full_name']); ?>" 
                           required>
                    <?php if (isset($errors['full_name'])): ?>
                        <div class="error-message"><?php echo $errors['full_name']; ?></div>
                    <?php endif; ?>
                </div>
                
                <div class="form-group">
                    <label for="phone">Телефон</label>
                    <div class="phone-input-container">
                        <span class="phone-prefix">+7</span>
                        <input type="tel" 
                               id="phone" 
                               name="phone" 
                               value="<?php echo htmlspecialchars($formData['phone']); ?>" 
                               required
                               placeholder="9991234567"
                               maxlength="10"
                               pattern="[0-9]{10}"
                               title="Введите 10 цифр после +7"
                               oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                    </div>
                    <?php if (isset($errors['phone'])): ?>
                        <div class="error-message"><?php echo $errors['phone']; ?></div>
                    <?php endif; ?>
                    <div class="help-text">Введите 10 цифр после +7</div>
                </div>
                
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" 
                           id="email" 
                           name="email" 
                           value="<?php echo htmlspecialchars($formData['email']); ?>" 
                           required>
                    <?php if (isset($errors['email'])): ?>
                        <div class="error-message"><?php echo $errors['email']; ?></div>
                    <?php endif; ?>
                </div>
                
                <button type="submit">Зарегистрироваться</button>
            </form>
            
            <div class="nav-links">
                <p>Уже есть аккаунт? <a href="login.php">Войти</a></p>
            </div>
        <?php endif; ?>
    </div>
    
    <script>
    document.getElementById('phone').addEventListener('input', function(e) {
        this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10);
    });
    </script>
</body>
</html>