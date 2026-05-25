<?php
require_once __DIR__ . '/db.php';

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = 'Въведете валиден имейл и парола.';
    } elseif (!$pdo) {
        $error = 'Системата не може да достигне базата данни в момента.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            header('Location: dashboard.php');
            exit;
        }

        $error = 'Невярна комбинация имейл / парола.';
    }
}

function esc($value) {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход | JobFinder</title>
    <link rel="stylesheet" href="css/common.css">
    <link rel="stylesheet" href="css/login.css">
</head>
<body>
<div class="page auth-page">
    <header class="site-header">
        <div class="container header-inner">
            <a class="logo" href="index.php">Job<span>Finder</span></a>
            <div class="header-actions">
                <a class="btn-outline" href="index.php">Начало</a>
                <a class="btn-primary" href="register.php">Регистрация</a>
            </div>
        </div>
    </header>

    <main class="container auth-card">
        <h2>Вход в акаунта</h2>
        <p>Влез с имейл и парола, за да управляваш своите обяви или да кандидатстваш за проекти.</p>
        <?php if ($error): ?>
            <div class="alert"><?= esc($error) ?></div>
        <?php endif; ?>
        <?php if (!empty($dbError)): ?>
            <div class="alert">Грешка при връзка към базата данни: <?= esc($dbError) ?></div>
        <?php endif; ?>

        <form method="post" action="login.php" class="form-panel">
            <div class="form-group">
                <label for="email">Имейл</label>
                <input id="email" name="email" type="email" class="input-field" value="<?= esc($email) ?>" required>
            </div>
            <div class="form-group">
                <label for="password">Парола</label>
                <input id="password" name="password" type="password" class="input-field" required>
            </div>
            <button class="btn-primary" type="submit">Влез</button>
        </form>

        <p class="form-note">Нямате акаунт? <a href="register.php">Регистрирайте се</a>.</p>
    </main>
</div>
</body>
</html>
