<?php
require_once __DIR__ . '/db.php';

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$name = '';
$email = '';
$github_url = '';
$linkedin_url = '';
$about_me = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $github_url = trim($_POST['github_url'] ?? '');
    $linkedin_url = trim($_POST['linkedin_url'] ?? '');
    $about_me = trim($_POST['about_me'] ?? '');

    if ($name === '' || $email === '' || $password === '') {
        $error = 'Попълнете всички полета.';
    } elseif (!$pdo) {
        $error = 'Системата не може да достигне базата данни в момента.';
    } else {
        $existing = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $existing->execute([$email]);

        if ($existing->fetch()) {
            $error = 'Вече има регистриран акаунт с този имейл.';
        } else {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $columns = ['name', 'email', 'password_hash'];
            $placeholders = ['?', '?', '?'];
            $values = [$name, $email, $passwordHash];

            if (columnExists($pdo, 'users', 'github_url')) {
                $columns[] = 'github_url';
                $placeholders[] = '?';
                $values[] = $github_url;
            }

            if (columnExists($pdo, 'users', 'linkedin_url')) {
                $columns[] = 'linkedin_url';
                $placeholders[] = '?';
                $values[] = $linkedin_url;
            }

            if (columnExists($pdo, 'users', 'about_me')) {
                $columns[] = 'about_me';
                $placeholders[] = '?';
                $values[] = $about_me;
            }

            $sql = sprintf('INSERT INTO users (%s) VALUES (%s)', implode(', ', $columns), implode(', ', $placeholders));
            $stmt = $pdo->prepare($sql);
            $stmt->execute($values);
            $userId = $pdo->lastInsertId();
            $_SESSION['user_id'] = $userId;
            $_SESSION['user_name'] = $name;
            header('Location: dashboard.php');
            exit;
        }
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
    <title>Регистрация | JobFinder</title>
    <link rel="stylesheet" href="css/common.css">
    <link rel="stylesheet" href="css/register.css">
</head>
<body>
<div class="page auth-page">
    <header class="site-header">
        <div class="container header-inner">
            <a class="logo" href="index.php">Job<span>Finder</span></a>
            <div class="header-actions">
                <a class="btn-outline" href="index.php">Начало</a>
                <a class="btn-primary" href="login.php">Вход</a>
            </div>
        </div>
    </header>

    <main class="container auth-card">
        <h2>Създай акаунт</h2>
        <p>Регистрирай се, за да публикуваш обяви или да кандидатстваш за работа.</p>
        <?php if ($error): ?>
            <div class="alert"><?= esc($error) ?></div>
        <?php endif; ?>
        <?php if (!empty($dbError)): ?>
            <div class="alert">Грешка при връзка към базата данни: <?= esc($dbError) ?></div>
        <?php endif; ?>

        <form method="post" action="register.php" class="form-panel">
            <div class="form-group">
                <label for="name">Име</label>
                <input id="name" name="name" type="text" class="input-field" value="<?= esc($name) ?>" required>
            </div>
            <div class="form-group">
                <label for="email">Имейл</label>
                <input id="email" name="email" type="email" class="input-field" value="<?= esc($email) ?>" required>
            </div>
            <div class="form-group">
                <label for="password">Парола</label>
                <input id="password" name="password" type="password" class="input-field" required>
            </div>
            <div class="form-group">
                <label for="github_url">GitHub профил (опция)</label>
                <input id="github_url" name="github_url" type="url" class="input-field" value="<?= esc($github_url) ?>" placeholder="https://github.com/yourname">
            </div>
            <div class="form-group">
                <label for="linkedin_url">LinkedIn профил (опция)</label>
                <input id="linkedin_url" name="linkedin_url" type="url" class="input-field" value="<?= esc($linkedin_url) ?>" placeholder="https://www.linkedin.com/in/yourname">
            </div>
            <div class="form-group">
                <label for="about_me">За мен (опция)</label>
                <textarea id="about_me" name="about_me" class="textarea-field" rows="4" placeholder="Разкажи малко за себе си..."><?= esc($about_me) ?></textarea>
            </div>
            <button class="btn-primary" type="submit">Регистрация</button>
        </form>

        <p class="form-note">Вече имаш акаунт? <a href="login.php">Вход</a></p>
    </main>
</div>
</body>
</html>
