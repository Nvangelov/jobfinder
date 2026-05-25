<?php
require_once __DIR__ . '/db.php';

$userId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user = null;
$activeJobs = [];
$completedJobs = [];

if ($userId > 0 && $pdo) {
    $stmt = $pdo->prepare('SELECT id, name, email, github_url, linkedin_url, about_me FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if ($user && $pdo) {
        // Active jobs (open or in_progress)
        $stmt = $pdo->prepare('SELECT id, title, category, price, status FROM jobs WHERE user_id = ? AND (status = "open" OR status = "in_progress" OR status IS NULL) ORDER BY created_at DESC LIMIT 10');
        $stmt->execute([$userId]);
        $activeJobs = $stmt->fetchAll();

        // Completed jobs with notes (history)
        $stmt = $pdo->prepare('SELECT a.completion_note, j.id, j.title, j.category, j.price, j.status FROM applications a JOIN jobs j ON a.job_id = j.id WHERE j.user_id = ? AND j.status = "completed" ORDER BY a.created_at DESC LIMIT 10');
        $stmt->execute([$userId]);
        $completedJobs = $stmt->fetchAll();
    }
}

function esc($value) {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

if (!$user) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($user['name']) ?> | JobFinder</title>
    <link rel="stylesheet" href="css/common.css">
    <link rel="stylesheet" href="css/profile.css">
</head>
<body>
<div class="page">
    <header class="site-header">
        <div class="container header-inner">
            <a class="logo" href="index.php">Job<span>Finder</span></a>
            <div class="header-actions">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a class="btn-outline" href="dashboard.php">Табло</a>
                    <a class="btn-primary" href="logout.php">Изход</a>
                <?php else: ?>
                    <a class="btn-outline" href="login.php">Вход</a>
                    <a class="btn-primary" href="register.php">Регистрация</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <main class="container main-grid">
        <section class="profile-detail-card">
            <div class="profile-header">
                <div class="profile-avatar"><?= substr(esc($user['name']), 0, 1) ?></div>
                <div class="profile-info">
                    <h1><?= esc($user['name']) ?></h1>
                    <p class="profile-meta">Имейл: <a href="mailto:<?= esc($user['email']) ?>"><?= esc($user['email']) ?></a></p>
                </div>
            </div>

            


            <?php if (!empty($user['about_me'])): ?>

                <div class="profile-section">
                    <h3>За мен</h3>
                    <p><?= nl2br(esc($user['about_me'])) ?></p>
                </div>
            <?php endif; ?>

            <div class="profile-section">
                <h3>Линкове</h3>
                <div class="profile-links">
                    <?php if (!empty($user['github_url'])): ?>
                        <a href="<?= esc($user['github_url']) ?>" target="_blank" rel="noopener" class="profile-link">
                            <span>GitHub</span>
                        </a>
                    <?php endif; ?>
                    <?php if (!empty($user['linkedin_url'])): ?>
                        <a href="<?= esc($user['linkedin_url']) ?>" target="_blank" rel="noopener" class="profile-link">
                            <span>LinkedIn</span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (!empty($activeJobs)): ?>
                <div class="profile-section">
                    <h3>Активни обяви</h3>
                    <div class="jobs-list">
                        <?php foreach ($activeJobs as $job): ?>
                            <a href="job.php?id=<?= esc($job['id']) ?>" class="job-item">
                                <div class="job-item-title"><?= esc($job['title']) ?></div>
                                <div class="job-item-meta">
                                    <span class="job-item-category"><?= esc($job['category'] === 'website' ? 'Сайт' : ($job['category'] === 'design' ? 'Дизайн' : 'Приложение')) ?></span>
                                    <span class="job-item-price"><?= esc($job['price']) ?></span>
                                    <?php if (!empty($job['status'])): ?>
                                        <span class="job-item-category" style="background:rgba(56,189,248,0.12);color:#38bdf8;">
                                            <?= esc($job['status'] === 'in_progress' ? 'В процес' : 'Отворена') ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($completedJobs)): ?>
                <div class="profile-section">
                    <h3>История на завършени работи</h3>
                    <div class="jobs-list">
                        <?php foreach ($completedJobs as $job): ?>
                            <div style="margin-bottom:16px;">
                                <a href="job.php?id=<?= esc($job['id']) ?>" class="job-item">
                                    <div class="job-item-title"><?= esc($job['title']) ?></div>
                                    <div class="job-item-meta">
                                        <span class="job-item-category"><?= esc($job['category'] === 'website' ? 'Сайт' : ($job['category'] === 'design' ? 'Дизайн' : 'Приложение')) ?></span>
                                        <span class="job-item-price"><?= esc($job['price']) ?></span>
                                        <span class="job-item-category" style="background:rgba(34,197,94,0.12);color:#86efac;">Завършена</span>
                                    </div>
                                </a>
                                <?php if (!empty($job['completion_note'])): ?>
                                    <div style="margin-top:8px;padding:12px;background:rgba(34,197,94,0.08);border-left:3px solid #86efac;border-radius:8px;font-size:0.9rem;color:#cbd5e1;">
                                        <p style="margin:0;"><strong style="color:#86efac;">Бележка:</strong> <?= nl2br(esc($job['completion_note'])) ?></p>
                                    </div>
                                <?php endif; ?>
                                <?php if (isset($_SESSION['user_id']) && (int)$_SESSION['user_id'] === $userId): ?>
                                    <form method="post" action="delete_job.php" style="margin-top:10px;">
                                        <input type="hidden" name="job_id" value="<?= esc($job['id']) ?>">
                                        <input type="hidden" name="return_url" value="profile.php?id=<?= esc($userId) ?>">
                                        <button type="submit" class="btn-outline" style="padding:8px 12px;font-size:0.9rem;">Изтрий от история</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>            <div class="profile-actions">
                <a class="btn-outline" href="index.php">Назад</a>
            </div>
        </section>
    </main>
</div>
</body>
</html>
