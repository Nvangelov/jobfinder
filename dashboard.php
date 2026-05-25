<?php
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$error = '';
$success = '';
$github_url = '';
$linkedin_url = '';
$about_me = '';

if ($pdo) {
    $githubExists = columnExists($pdo, 'users', 'github_url');
    $linkedinExists = columnExists($pdo, 'users', 'linkedin_url');
    $aboutMeExists = columnExists($pdo, 'users', 'about_me');

    if ($githubExists || $linkedinExists || $aboutMeExists) {
        $selects = [];
        $selects[] = $githubExists ? 'github_url' : 'NULL AS github_url';
        $selects[] = $linkedinExists ? 'linkedin_url' : 'NULL AS linkedin_url';
        $selects[] = $aboutMeExists ? 'about_me' : 'NULL AS about_me';

        $stmt = $pdo->prepare('SELECT ' . implode(', ', $selects) . ' FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$_SESSION['user_id']]);
        $profile = $stmt->fetch();
        $github_url = $profile['github_url'] ?? '';
        $linkedin_url = $profile['linkedin_url'] ?? '';
        $about_me = $profile['about_me'] ?? '';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_job'])) {
        $title = trim($_POST['title'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $price = trim($_POST['price'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($title === '' || $category === '' || $price === '' || $description === '') {
            $error = 'Попълнете всички полета, за да публикувате обявата.';
        } elseif (!preg_match('/^[0-9]+$/', $price)) {
            $error = 'Цената може да съдържа само цифри.';
        } elseif (!$pdo) {
            $error = 'Системата не може да достигне базата данни в момента.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO jobs (user_id, title, category, price, description) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$_SESSION['user_id'], $title, $category, $price, $description]);
            $success = 'Обявата е публикувана успешно.';
        }
    }

    if (isset($_POST['update_profile'])) {
        $github_url = trim($_POST['github_url'] ?? '');
        $linkedin_url = trim($_POST['linkedin_url'] ?? '');
        $about_me = trim($_POST['about_me'] ?? '');

        if (!$pdo) {
            $error = 'Системата не може да достигне базата данни в момента.';
        } else {
            $updates = ['github_url = ?', 'linkedin_url = ?'];
            $values = [$github_url, $linkedin_url];

            if (columnExists($pdo, 'users', 'about_me')) {
                $updates[] = 'about_me = ?';
                $values[] = $about_me;
            }

            $values[] = $_SESSION['user_id'];
            $sql = 'UPDATE users SET ' . implode(', ', $updates) . ' WHERE id = ?';
            $stmt = $pdo->prepare($sql);
            $stmt->execute($values);
            $success = 'Профилът беше обновен успешно.';
        }
    }

    if (isset($_POST['change_password'])) {
        $currentPassword = trim($_POST['current_password'] ?? '');
        $newPassword = trim($_POST['new_password'] ?? '');
        $confirmPassword = trim($_POST['confirm_password'] ?? '');

        if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
            $error = 'Попълнете всички полета, за да смените паролата.';
        } elseif ($newPassword !== $confirmPassword) {
            $error = 'Новата парола и потвърждението не съвпадат.';
        } elseif (strlen($newPassword) < 8) {
            $error = 'Паролата трябва да е поне 8 символа.';
        } elseif (!$pdo) {
            $error = 'Системата не може да достигне базата данни в момента.';
        } else {
            $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($currentPassword, $user['password_hash'])) {
                $error = 'Текущата парола е неправилна.';
            } else {
                $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
                $stmt->execute([$newHash, $_SESSION['user_id']]);
                $success = 'Паролата беше сменена успешно.';
            }
        }
    }
}

$myJobs = [];
$myCompletedJobs = [];
$applicantsByJob = [];
$myApplications = [];
if ($pdo) {
    // Active jobs (open or in_progress)
    $stmt = $pdo->prepare('SELECT * FROM jobs WHERE user_id = ? AND (status = "open" OR status = "in_progress" OR status IS NULL) ORDER BY created_at DESC');
    $stmt->execute([$_SESSION['user_id']]);
    $myJobs = $stmt->fetchAll();

    // Completed jobs (history)
    $stmt = $pdo->prepare('SELECT * FROM jobs WHERE user_id = ? AND status = "completed" ORDER BY created_at DESC');
    $stmt->execute([$_SESSION['user_id']]);
    $myCompletedJobs = $stmt->fetchAll();

    if (!empty($myJobs) || !empty($myCompletedJobs)) {
        $stmt = $pdo->prepare('SELECT applications.*, users.name AS applicant_name, users.email AS applicant_email, users.github_url, users.linkedin_url, jobs.id AS job_id FROM applications JOIN users ON applications.user_id = users.id JOIN jobs ON applications.job_id = jobs.id WHERE jobs.user_id = ? ORDER BY applications.created_at DESC');
        $stmt->execute([$_SESSION['user_id']]);
        $applications = $stmt->fetchAll();

        foreach ($applications as $application) {
            $applicantsByJob[$application['job_id']][] = $application;
        }
    }

    $stmt = $pdo->prepare('SELECT applications.*, jobs.title AS job_title, jobs.category AS job_category, jobs.price AS job_price FROM applications JOIN jobs ON applications.job_id = jobs.id WHERE applications.user_id = ? ORDER BY applications.created_at DESC');
    $stmt->execute([$_SESSION['user_id']]);
    $myApplications = $stmt->fetchAll();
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
    <title>Табло | JobFinder</title>
    <link rel="stylesheet" href="css/common.css">
    <link rel="stylesheet" href="css/dashboard.css">
</head>
<body>
<div class="page">
    <header class="site-header">
        <div class="container header-inner">
            <a class="logo" href="index.php">Job<span>Finder</span></a>
            <div class="header-actions">
                <span class="header-user">Здравей, <?= esc($_SESSION['user_name']) ?></span>
                <a class="btn-outline" href="logout.php">Изход</a>
            </div>
        </div>
    </header>

    <main class="container dashboard-grid">
        <section class="dashboard-card">
            <h2>Създай обява</h2>
            <?php if ($error): ?><div class="alert"><?= esc($error) ?></div><?php endif; ?>
            <?php if (!empty($dbError)): ?><div class="alert">Грешка при връзка към базата данни: <?= esc($dbError) ?></div><?php endif; ?>
            <?php if ($success): ?><div class="success"><?= esc($success) ?></div><?php endif; ?>
            <form method="post" action="dashboard.php" class="form-panel">
                <input type="hidden" name="create_job" value="1">
                <div class="form-group">
                    <label for="title">Заглавие на работата</label>
                    <input id="title" name="title" class="input-field" type="text" required>
                </div>
                <div class="form-group">
                    <label for="category">Категория</label>
                    <select id="category" name="category" class="input-field" required>
                        <option value="website">Сайт</option>
                        <option value="design">Дизайн</option>
                        <option value="app">Приложение</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="price">Цена</label>
                    <input id="price" name="price" class="input-field" type="number" min="0" step="1" placeholder="Например 900" required>
                </div>
                <div class="form-group">
                    <label for="description">Описание</label>
                    <textarea id="description" name="description" class="textarea-field" rows="6" required></textarea>
                </div>
                <button class="btn-primary" type="submit">Публикувай</button>
            </form>
        </section>

        <section class="dashboard-card">
            <h2>Профил</h2>
            <form method="post" action="dashboard.php" class="form-panel">
                <input type="hidden" name="update_profile" value="1">
                <div class="form-group">
                    <label for="github_url">GitHub линк</label>
                    <input id="github_url" name="github_url" type="url" class="input-field" value="<?= esc($github_url) ?>" placeholder="https://github.com/yourname">
                </div>
                <div class="form-group">
                    <label for="linkedin_url">LinkedIn линк</label>
                    <input id="linkedin_url" name="linkedin_url" type="url" class="input-field" value="<?= esc($linkedin_url) ?>" placeholder="https://www.linkedin.com/in/yourname">
                </div>
                <div class="form-group">
                    <label for="about_me">За мен</label>
                    <textarea id="about_me" name="about_me" class="textarea-field" rows="4" placeholder="Разкажи малко за себе си..."><?= esc($about_me) ?></textarea>
                </div>
                <button class="btn-primary" type="submit">Запази профил</button>
            </form>
            <button type="button" id="togglePasswordForm" class="btn-outline" style="margin-top:16px;">Смяна на парола</button>
            <div id="passwordChangePanel" style="display:none; margin-top:16px;">
                <form method="post" action="dashboard.php" class="form-panel">
                    <input type="hidden" name="change_password" value="1">
                    <div class="form-group">
                        <label for="current_password">Текуща парола</label>
                        <input id="current_password" name="current_password" class="input-field" type="password" required>
                    </div>
                    <div class="form-group">
                        <label for="new_password">Нова парола</label>
                        <input id="new_password" name="new_password" class="input-field" type="password" required>
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Повтори новата парола</label>
                        <input id="confirm_password" name="confirm_password" class="input-field" type="password" required>
                    </div>
                    <button class="btn-primary" type="submit">Обнови паролата</button>
                </form>
            </div>
        </section>

        <section class="dashboard-card">
            <h2>Моите обяви</h2>
            <?php if (empty($myJobs)): ?>
                <p>Все още нямате публикувани обяви. Създайте първата си тема.</p>
            <?php else: ?>
                <div class="job-list">
                    <?php foreach ($myJobs as $job): ?>
                        <article class="job-card small-card">
                            <h3><?= esc($job['title']) ?></h3>
                            <div style="display:flex;gap:8px;align-items:center;">
                                <div class="job-badge"><?= esc($job['category'] === 'website' ? 'Сайт' : ($job['category'] === 'design' ? 'Дизайн' : 'Приложение')) ?></div>
                                <?php if (!empty($job['status'])): ?>
                                    <span class="badge" style="background:rgba(195,244,0,0.12);color:#c3f400;padding:4px 8px;font-size:0.8rem;">
                                        <?= esc($job['status'] === 'open' ? 'Отворена' : ($job['status'] === 'in_progress' ? 'В процес' : 'Завършена')) ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            <p class="job-price"><?= esc($job['price']) ?></p>
                            <p><?= esc(mb_substr($job['description'], 0, 110)) ?>…</p>
                            <?php $appCount = isset($applicantsByJob[$job['id']]) ? count($applicantsByJob[$job['id']]) : 0; ?>
                            <p class="job-meta">Кандидатури: <?= esc($appCount) ?></p>
                            <div class="job-actions">
                                <a class="btn-outline" href="job.php?id=<?= esc($job['id']) ?>">Виж</a>
                                <a class="btn-primary" href="edit_job.php?id=<?= esc($job['id']) ?>">Редактирай</a>
                                <form method="post" action="delete_job.php" class="inline-form" onsubmit="return confirm('Сигурни ли сте, че искате да изтриете тази обява?');">
                                    <input type="hidden" name="job_id" value="<?= esc($job['id']) ?>">
                                    <button class="btn-danger" type="submit">Изтрий</button>
                                </form>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <?php if (!empty($myCompletedJobs)): ?>
        <section class="dashboard-card">
            <h2>История на завършени работи</h2>
            <div class="job-list">
                <?php foreach ($myCompletedJobs as $job): ?>
                    <article class="job-card small-card">
                        <h3><?= esc($job['title']) ?></h3>
                        <div style="display:flex;gap:8px;align-items:center;">
                            <div class="job-badge"><?= esc($job['category'] === 'website' ? 'Сайт' : ($job['category'] === 'design' ? 'Дизайн' : 'Приложение')) ?></div>
                            <span class="badge" style="background:rgba(34,197,94,0.12);color:#86efac;padding:4px 8px;font-size:0.8rem;">Завършена</span>
                        </div>
                        <p class="job-price"><?= esc($job['price']) ?></p>
                        <p><?= esc(mb_substr($job['description'], 0, 110)) ?>…</p>
                        <div class="job-actions">
                            <a class="btn-outline" href="job.php?id=<?= esc($job['id']) ?>">Виж детайли</a>
                            <form method="post" action="delete_job.php" class="inline-form" onsubmit="return confirm('Сигурни ли сте, че искате да изтриете тази завършена работа от историята?');">
                                <input type="hidden" name="job_id" value="<?= esc($job['id']) ?>">
                                <input type="hidden" name="return_url" value="dashboard.php">
                                <button class="btn-danger" type="submit">Изтрий</button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <section class="dashboard-card">
            <h2>Моите кандидатури</h2>
            <?php if (empty($myApplications)): ?>
                <p>Все още нямате кандидатури за обяви.</p>
            <?php else: ?>
                <div class="job-list">
                    <?php foreach ($myApplications as $application): ?>
                        <article class="job-card small-card">
                            <h3><?= esc($application['job_title']) ?></h3>
                            <div class="job-badge"><?= esc($application['job_category'] === 'website' ? 'Сайт' : ($application['job_category'] === 'design' ? 'Дизайн' : 'Приложение')) ?></div>
                            <p class="job-price"><?= esc($application['job_price']) ?></p>
                            <p><?= esc(mb_substr($application['message'], 0, 120)) ?>…</p>
                            <p class="job-meta">Статус: <?= esc(ucfirst($application['status'])) ?></p>
                            <div class="job-actions">
                                <a class="btn-outline" href="job.php?id=<?= esc($application['job_id']) ?>">Виж обявата</a>
                                <form method="post" action="withdraw.php" class="inline-form">
                                    <input type="hidden" name="application_id" value="<?= esc($application['id']) ?>">
                                    <button class="btn-primary" type="submit">Откажи кандидатурата</button>
                                </form>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>
</div>
<script>
    const togglePasswordForm = document.getElementById('togglePasswordForm');
    const passwordChangePanel = document.getElementById('passwordChangePanel');
    if (togglePasswordForm && passwordChangePanel) {
        togglePasswordForm.addEventListener('click', function () {
            passwordChangePanel.style.display = passwordChangePanel.style.display === 'none' ? 'block' : 'none';
        });
    }
</script>
</body>
</html>
