<?php
require_once __DIR__ . '/db.php';

$loggedIn = isset($_SESSION['user_id']);
$userName = $_SESSION['user_name'] ?? '';
$error = '';
$jobs = [];
$currentUserId = $_SESSION['user_id'] ?? 0;

if ($pdo) {
    try {
        $stmt = $pdo->query(
            'SELECT jobs.*, jobs.user_id AS owner_id, users.id AS contractor_id, users.name AS contractor
             FROM jobs 
             JOIN users ON jobs.user_id = users.id
             WHERE jobs.status = "open" OR jobs.status IS NULL
             ORDER BY jobs.created_at DESC'
        );
        $jobs = $stmt->fetchAll();
    } catch (PDOException $e) {
        $error = 'Неуспешна връзка с базата данни. Покажете примерни обяви.';
    }
}

if (empty($jobs)) {
    $jobs = [
        [
            'id' => 1,
            'title' => 'Изработка на корпоративен сайт',
            'category' => 'website',
            'price' => '1200 €',
            'description' => 'Пълна разработка на фирмен уеб сайт с адаптивен дизайн и администраторски панел.',
            'contractor' => 'Мария',
            'contractor_id' => 0, // Добавено, за да не гърми профилният линк
            'owner_id' => 0       // Добавено, за да не гърми проверката за авторство
        ],
        [
            'id' => 2,
            'title' => 'Дизайн на лого и брандинг',
            'category' => 'design',
            'price' => '500 €',
            'description' => 'Създаване на персонализирано лого, цветова схема и графичен стил за вашия бизнес.',
            'contractor' => 'Алекс',
            'contractor_id' => 0, // Добавено
            'owner_id' => 0       // Добавено
        ],
        [
            'id' => 3,
            'title' => 'Мобилно приложение за резервации',
            'category' => 'app',
            'price' => '2200 €',
            'description' => 'Разработка на мобилно приложение за Android и iOS с регистрация и запис на потребители.',
            'contractor' => 'Стефан',
            'contractor_id' => 0, // Добавено
            'owner_id' => 0       // Добавено
        ],
    ];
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
    <title>JobFinder - Намери работа или публикувай обява</title>
    <link rel="stylesheet" href="css/common.css">
    <link rel="stylesheet" href="css/index.css">
</head>
<body>
<div class="page">
    <header class="site-header">
        <div class="container header-inner">
            <a class="logo" href="index.php">Job<span>Finder</span></a>
            <nav class="site-nav" aria-label="Основно меню">
                <ul>
                    <li><a href="#about">За нас</a></li>
                    <li><a href="#jobs">Работи</a></li>
                    <li><a href="#contact">Контакт</a></li>
                </ul>
            </nav>
            <div class="header-actions">
                <?php if ($loggedIn): ?>
                    <span class="header-user">Здравей, <?= esc($userName) ?></span>
                    <a class="btn-outline" href="dashboard.php">Табло</a>
                    <a class="btn-primary" href="logout.php">Изход</a>
                <?php else: ?>
                    <a class="btn-outline" href="login.php">Вход</a>
                    <a class="btn-primary" href="register.php">Регистрация</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <section class="hero">
        <div class="container hero-content">
            <span class="eyebrow">Мястото за твоите мечти</span>
            <h1>Намери работа или публикувай обява за проекти</h1>
            <p>Създай профил, публикувай оферти или кандидатствай за работа. Филтрирай по категория и виж подробности за всяка обява бързо и лесно.</p>
            <?php if (!$pdo): ?>
                <div class="alert">Няма връзка с базата данни. Моля провери XAMPP / phpMyAdmin и името на базата.<?php if (!empty($dbError)): ?> (<?= esc($dbError) ?>)<?php endif; ?></div>
            <?php endif; ?>
            <div class="hero-actions">
                <a class="btn-primary" href="#jobs">Виж обяви</a>
                <?php if ($loggedIn): ?>
                    <a class="btn-outline" href="dashboard.php">Моите обяви</a>
                <?php else: ?>
                    <a class="btn-outline" href="register.php">Създай акаунт</a>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <main class="container main-grid">
        <section id="about" class="intro-card">
            <h2>Платформа за фрийлансъри и работодатели</h2>
            <p>JobFinder свързва изпълнители и клиенти за проекти в категории сайт, дизайн, приложение и др. Създайте акаунт, публикувайте обява или кандидатствайте за вече налични проекти.</p>
        </section>

        <section class="filter-panel">
            <div>
                <h3>Филтрирай обяви</h3>
                <?php if ($error): ?>
                    <div class="alert"><?= esc($error) ?></div>
                <?php endif; ?>
            </div>
            <div class="filter-controls">
                <label>
                    Категория
                    <select id="categoryFilter" name="category">
                        <option value="all">Всички категории</option>
                        <option value="website">Сайт</option>
                        <option value="design">Дизайн</option>
                        <option value="app">Приложение</option>
                    </select>
                </label>
                <label>
                    Търси
                    <input id="searchInput" type="text" placeholder="Търси по заглавие или описание...">
                </label>
            </div>
        </section>

        <section id="jobs" class="jobs-grid">
            <?php foreach ($jobs as $job): ?>
                <article class="job-card" data-category="<?= esc($job['category']) ?>" data-title="<?= esc($job['title']) ?>" data-description="<?= esc($job['description']) ?>" data-price="<?= esc($job['price']) ?>" data-contractor="<?= esc($job['contractor']) ?>">
                    <span class="job-badge"><?= esc($job['category'] === 'website' ? 'Сайт' : ($job['category'] === 'design' ? 'Дизайн' : 'Приложение')) ?></span>
                    <?php if (!empty($job['status']) && $job['status'] === 'in_progress'): ?>
                        <span class="job-status badge" style="background:rgba(56,189,248,0.12);color:#38bdf8;margin-left:8px;">В процес</span>
                    <?php endif; ?>
                    <h3><?= esc($job['title']) ?></h3>
                    <p class="job-price"><?= esc($job['price']) ?></p>
                    <p><?= esc(mb_substr($job['description'], 0, 110)) ?>…</p>
                    <div class="job-meta">
                        Работодател: <a href="profile.php?id=<?= esc($job['contractor_id'] ?? 0) ?>" class="contractor-link"><?= esc($job['contractor']) ?></a>
                        <?php if (!empty($job['status'])): ?>
                            | <span class="job-meta">Статус: <?= esc($job['status'] === 'open' ? 'Отворена' : ($job['status'] === 'in_progress' ? 'В процес' : 'Завършена')) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="job-actions">
                        <button class="btn-outline view-detail" type="button">Детайли</button>
                        <?php if ($loggedIn && $currentUserId === (int)($job['owner_id'] ?? 0)): ?>
                            <a class="btn-primary" href="job.php?id=<?= esc($job['id']) ?>">Виж</a>
                        <?php else: ?>
                            <a class="btn-primary" href="job.php?id=<?= esc($job['id']) ?>">Кандидатствай</a>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>
    </main>

    <footer id="contact" class="site-footer">
        <div class="container footer-inner">
            <div>
                <p>JobFinder © 2026. Всички права запазени.</p>
                <p>Свържете се на <a href="mailto:JobFinder@gmail.com">JobFinder@gmail.com</a>.</p>
            </div>
            <?php if (!$loggedIn): ?>
                <a class="btn-primary" href="register.php">Създай акаунт</a>
            <?php endif; ?>
        </div>
    </footer>

    <div class="modal" id="detailModal" aria-hidden="true">
        <div class="modal-content" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
            <button class="close-modal" id="closeModal" aria-label="Затвори">×</button>
            <h3 id="modalTitle"></h3>
            <p class="job-price" id="modalPrice"></p>
            <p id="modalDescription"></p>
            <p class="job-meta"><strong>Работодател:</strong> <span id="modalContractor"></span></p>
            <button class="btn-primary" id="modalCloseBtn" type="button">Затвори</button>
        </div>
    </div>
</div>
<script src="js/script.js"></script>
</body>
</html>