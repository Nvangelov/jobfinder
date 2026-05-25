<?php
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$jobId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$error = '';
$success = '';
$job = null;

if ($pdo && $jobId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM jobs WHERE id = ? LIMIT 1');
    $stmt->execute([$jobId]);
    $job = $stmt->fetch();
}

if (!$job || (int)$job['user_id'] !== (int)$_SESSION['user_id']) {
    header('Location: dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $price = trim($_POST['price'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($title === '' || $category === '' || $price === '' || $description === '') {
        $error = 'Попълнете всички полета, за да обновите обявата.';
    } elseif (!$pdo) {
        $error = 'Системата не може да достигне базата данни в момента.';
    } else {
        $stmt = $pdo->prepare('UPDATE jobs SET title = ?, category = ?, price = ?, description = ? WHERE id = ?');
        $stmt->execute([$title, $category, $price, $description, $jobId]);
        $success = 'Обявата беше обновена успешно.';
        $job['title'] = $title;
        $job['category'] = $category;
        $job['price'] = $price;
        $job['description'] = $description;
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
    <title>Редактирай обява | JobFinder</title>
    <link rel="stylesheet" href="css/common.css">
    <link rel="stylesheet" href="css/edit_job.css">
</head>
<body>
<div class="page auth-page">
    <header class="site-header">
        <div class="container header-inner">
            <a class="logo" href="index.php">Job<span>Finder</span></a>
            <div class="header-actions">
                <a class="btn-outline" href="dashboard.php">Табло</a>
                <a class="btn-primary" href="logout.php">Изход</a>
            </div>
        </div>
    </header>

    <main class="container auth-card">
        <h2>Редактирай обява</h2>
        <p>Промени информацията за публикуваната от теб обява.</p>
        <?php if ($error): ?>
            <div class="alert"><?= esc($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="success"><?= esc($success) ?></div>
        <?php endif; ?>
        <form method="post" action="edit_job.php?id=<?= esc($jobId) ?>" class="form-panel">
            <div class="form-group">
                <label for="title">Заглавие на работата</label>
                <input id="title" name="title" class="input-field" type="text" value="<?= esc($job['title']) ?>" required>
            </div>
            <div class="form-group">
                <label for="category">Категория</label>
                <select id="category" name="category" class="input-field" required>
                    <option value="website"<?= $job['category'] === 'website' ? ' selected' : '' ?>>Сайт</option>
                    <option value="design"<?= $job['category'] === 'design' ? ' selected' : '' ?>>Дизайн</option>
                    <option value="app"<?= $job['category'] === 'app' ? ' selected' : '' ?>>Приложение</option>
                </select>
            </div>
            <div class="form-group">
                <label for="price">Цена</label>
                <input id="price" name="price" class="input-field" type="text" value="<?= esc($job['price']) ?>" required>
            </div>
            <div class="form-group">
                <label for="description">Описание</label>
                <textarea id="description" name="description" class="textarea-field" rows="6" required><?= esc($job['description']) ?></textarea>
            </div>
            <button class="btn-primary" type="submit">Запази</button>
        </form>
    </main>
</div>
</body>
</html>
