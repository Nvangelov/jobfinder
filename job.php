<?php
require_once __DIR__ . '/db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$job = null;
$isOwner = false;
$hasApplied = false;
$applicationStatus = null;
$applications = [];
$contractorReputation = null;
$contractorRatingCount = 0;
$error = '';
$success = '';

if ($id && $pdo) {
    $githubExists = columnExists($pdo, 'users', 'github_url');
    $linkedinExists = columnExists($pdo, 'users', 'linkedin_url');
    $aboutMeExists = columnExists($pdo, 'users', 'about_me');
    $selects = [
        'jobs.*',
        'users.id AS contractor_id',
        'users.name AS contractor',
        'users.email AS contractor_email',
    ];

    $selects[] = $githubExists ? 'users.github_url AS contractor_github' : 'NULL AS contractor_github';
    $selects[] = $linkedinExists ? 'users.linkedin_url AS contractor_linkedin' : 'NULL AS contractor_linkedin';
    $selects[] = $aboutMeExists ? 'users.about_me AS contractor_about_me' : 'NULL AS contractor_about_me';

    $stmt = $pdo->prepare('SELECT ' . implode(', ', $selects) . ' FROM jobs JOIN users ON jobs.user_id = users.id WHERE jobs.id = ? LIMIT 1');
    $stmt->execute([$id]);
    $job = $stmt->fetch();

    if ($job) {
        $contractorReputation = null;
        $contractorRatingCount = 0;
    }
}

function esc($value) {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

if (!$job) {
    header('Location: index.php');
    exit;
}

$currentUserId = $_SESSION['user_id'] ?? 0;
$isOwner = $currentUserId && $currentUserId === (int)$job['user_id'];
$currentApplication = null;
$currentMessages = [];

if ($currentUserId && !$isOwner && $pdo) {
    $stmt = $pdo->prepare('SELECT id, status, completion_note FROM applications WHERE user_id = ? AND job_id = ? LIMIT 1');
    $stmt->execute([$currentUserId, $job['id']]);
    $applied = $stmt->fetch();
    if ($applied) {
        $hasApplied = true;
        $applicationStatus = $applied['status'];
        $applicationId = $applied['id'];
        $currentApplication = $applied;

        if ($pdo) {
            $stmt = $pdo->prepare('SELECT m.*, u.name FROM messages m JOIN users u ON m.from_user_id = u.id WHERE m.application_id = ? ORDER BY m.created_at ASC');
            $stmt->execute([$applicationId]);
            $currentMessages = $stmt->fetchAll();
        }
    }
}

if ($isOwner && $pdo) {
    $githubExists = columnExists($pdo, 'users', 'github_url');
    $linkedinExists = columnExists($pdo, 'users', 'linkedin_url');
    $selects = [
        'applications.*',
        'users.name AS applicant_name',
        'users.email AS applicant_email',
    ];
    $selects[] = $githubExists ? 'users.github_url' : 'NULL AS github_url';
    $selects[] = $linkedinExists ? 'users.linkedin_url' : 'NULL AS linkedin_url';

    $stmt = $pdo->prepare('SELECT ' . implode(', ', $selects) . ' FROM applications JOIN users ON applications.user_id = users.id WHERE applications.job_id = ? ORDER BY applications.created_at DESC');
    $stmt->execute([$job['id']]);
    $applications = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($job['title']) ?> | JobFinder</title>
    <link rel="stylesheet" href="css/common.css">
    <link rel="stylesheet" href="css/job.css">
</head>
<body>
<div class="page">
    <header class="site-header">
        <div class="container header-inner">
            <a class="logo" href="index.php">Job<span>Finder</span></a>
            <div class="header-actions">
                <?php if ($currentUserId): ?>
                    <a class="btn-outline" href="dashboard.php">Табло</a>
                    <a class="btn-primary" href="logout.php">Изход</a>
                <?php else: ?>
                    <a class="btn-outline" href="login.php">Вход</a>
                    <a class="btn-primary" href="register.php">Регистрация</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <main class="container">
        <?php if ($error): ?>
            <div class="alert"><?= esc($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="success"><?= esc($success) ?></div>
        <?php endif; ?>
        <?php if (isset($_GET['applied'])): ?>
            <div class="success">Кандидатурата беше изпратена успешно.</div>
        <?php elseif (isset($_GET['approved'])): ?>
            <div class="success">Кандидатурата беше одобрена успешно.</div>
        <?php elseif (isset($_GET['error']) && $_GET['error'] === 'own_job'): ?>
            <div class="alert">Не можете да кандидатствате за собствената си обява.</div>
        <?php endif; ?>

        <div class="job-detail-container">
            <section class="job-detail-card">
                <span class="job-badge"><?= esc($job['category'] === 'website' ? 'Сайт' : ($job['category'] === 'design' ? 'Дизайн' : 'Приложение')) ?></span>
                <?php if (!empty($job['status'])): ?>
                    <?php if ($job['status'] === 'open'): ?>
                        <span class="job-status badge">Отворена</span>
                    <?php elseif ($job['status'] === 'in_progress'): ?>
                        <span class="job-status badge badge-approved">В процес</span>
                    <?php elseif ($job['status'] === 'completed'): ?>
                        <span class="job-status badge badge-rejected">Завършена</span>
                    <?php endif; ?>
                <?php endif; ?>
                <h2><?= esc($job['title']) ?></h2>
                <p class="job-price">Цена: <?= esc($job['price']) ?></p>
                <p><?= nl2br(esc($job['description'])) ?></p>
            </section>

            <section class="profile-card">
                <div class="profile-card-header">
                    <h3>Работодател</h3>
                    <a href="profile.php?id=<?= esc($job['contractor_id']) ?>" class="btn-outline" style="font-size: 0.85rem; padding: 8px 16px;">Виж профил</a>
                </div>
                <p class="job-meta"><strong>Име:</strong> <?= esc($job['contractor']) ?></p>
                <p class="job-meta"><strong>Email:</strong> <a href="mailto:<?= esc($job['contractor_email']) ?>" class="contractor-link"><?= esc($job['contractor_email']) ?></a></p>
                
                <?php if (!empty($job['contractor_about_me'])): ?>
                    <p class="job-meta"><strong>За мен:</strong> <?= nl2br(esc($job['contractor_about_me'])) ?></p>
                <?php endif; ?>
                <?php if ($job['contractor_github'] || $job['contractor_linkedin']): ?>
                    <div class="profile-links">
                        <?php if ($job['contractor_github']): ?>
                            <a href="<?= esc($job['contractor_github']) ?>" target="_blank" rel="noopener" class="profile-link">GitHub</a>
                        <?php endif; ?>
                        <?php if ($job['contractor_linkedin']): ?>
                            <a href="<?= esc($job['contractor_linkedin']) ?>" target="_blank" rel="noopener" class="profile-link">LinkedIn</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </section>

            <?php if ($isOwner): ?>
                <section class="applications-section">
                    <h3>Кандидатури за тази обява</h3>
                    <?php if (empty($applications)): ?>
                        <p>Все още няма кандидатури за тази обява.</p>
                    <?php else: ?>
                        <?php foreach ($applications as $application): ?>
                            <article class="job-card small-card">
                                <h4><?= esc($application['applicant_name']) ?></h4>
                                <p class="job-meta">Email: <a href="mailto:<?= esc($application['applicant_email']) ?>"><?= esc($application['applicant_email']) ?></a></p>
                                <?php if ($application['github_url']): ?>
                                    <p class="job-meta">GitHub: <a href="<?= esc($application['github_url']) ?>" target="_blank" rel="noopener"><?= esc($application['github_url']) ?></a></p>
                                <?php endif; ?>
                                <?php if ($application['linkedin_url']): ?>
                                    <p class="job-meta">LinkedIn: <a href="<?= esc($application['linkedin_url']) ?>" target="_blank" rel="noopener"><?= esc($application['linkedin_url']) ?></a></p>
                                <?php endif; ?>
                                <p><?= nl2br(esc($application['message'])) ?></p>
                                <p class="job-meta"><strong>Статус:</strong> <?= esc(ucfirst($application['status'])) ?></p>
                                <div class="job-actions">
                                    <?php if ($application['status'] === 'pending'): ?>
                                        <a class="btn-outline" href="approve.php?id=<?= esc($application['id']) ?>">Одобри</a>
                                        <form method="post" action="reject.php" class="inline-form">
                                            <input type="hidden" name="application_id" value="<?= esc($application['id']) ?>">
                                            <input type="hidden" name="job_id" value="<?= esc($job['id']) ?>">
                                            <button class="btn-primary" type="submit">Отхвърли</button>
                                        </form>
                                    <?php elseif ($application['status'] === 'approved'): ?>
                                        <span class="badge badge-approved">Одобрена</span>
                                        <a class="btn-primary" href="mailto:<?= esc($application['applicant_email']) ?>">Свържи се</a>
                                        <form method="post" action="complete.php?id=<?= esc($application['id']) ?>" class="form-panel" style="margin-top:12px;padding:12px;border:1px solid rgba(255,255,255,0.08);border-radius:12px;">
                                            <div class="form-group">
                                                <label for="completion_note_<?= esc($application['id']) ?>">Бележка при завършване (опция)</label>
                                                <textarea id="completion_note_<?= esc($application['id']) ?>" name="completion_note" class="textarea-field" rows="3" placeholder="Напиши кратка бележка за работника..."></textarea>
                                            </div>
                                            <button class="btn-primary" type="submit" onclick="return confirm('Маркирай ли задачата като завършена?')">Маркирай като завършена</button>
                                        </form>
                                    <?php elseif ($application['status'] === 'completed'): ?>
                                        <span class="badge badge-approved">Завършена</span>
                                    <?php elseif ($application['status'] === 'rejected'): ?>
                                        <span class="badge badge-rejected">Отхвърлена</span>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </section>
            <?php else: ?>
                <section class="applications-section">
                    <?php if ($currentUserId): ?>
                        <?php if ($job['user_id'] === $currentUserId): ?>
                            <div class="alert">Това е ваша собствена обява. Не можете да кандидатствате за собствен проект.</div>
                            <div class="job-actions">
                                <a class="btn-outline" href="dashboard.php">Назад</a>
                                <a class="btn-outline" href="edit_job.php?id=<?= esc($job['id']) ?>">Редактирай</a>
                                <form method="post" action="delete_job.php" class="inline-form">
                                    <input type="hidden" name="job_id" value="<?= esc($job['id']) ?>">
                                    <button class="btn-primary" type="submit" onclick="return confirm('Сигурни ли сте че искате да изтриете тази обява?')">Изтрий</button>
                                </form>
                            </div>
                        <?php elseif ($hasApplied): ?>
                            <div class="success">Вече кандидатствахте за тази обява.</div>
                            <p class="job-meta"><strong>Текущ статус:</strong> <?= esc(ucfirst($applicationStatus)) ?></p>
                            <?php if ($applicationStatus === 'approved' || $applicationStatus === 'completed'): ?>
                                <p class="job-meta"><strong>Поздравления!</strong> Одобрени сте. Можете да се свържете със създателя:</p>
                                <p class="job-meta">Email: <a href="mailto:<?= esc($job['contractor_email']) ?>"><?= esc($job['contractor_email']) ?></a></p>
                                <?php if ($job['contractor_github']): ?>
                                    <p class="job-meta">GitHub: <a href="<?= esc($job['contractor_github']) ?>" target="_blank" rel="noopener"><?= esc($job['contractor_github']) ?></a></p>
                                <?php endif; ?>
                                <?php if ($job['contractor_linkedin']): ?>
                                    <p class="job-meta">LinkedIn: <a href="<?= esc($job['contractor_linkedin']) ?>" target="_blank" rel="noopener"><?= esc($job['contractor_linkedin']) ?></a></p>
                                <?php endif; ?>

                                <div style="margin-top:28px;padding-top:28px;border-top:1px solid rgba(255,255,255,0.08);">
                                    <h4>Съобщения</h4>
                                    <?php if (!empty($currentMessages)): ?>
                                        <div style="background:rgba(255,255,255,0.03);border-radius:12px;padding:16px;margin-bottom:16px;max-height:300px;overflow-y:auto;">
                                            <?php foreach ($currentMessages as $msg): ?>
                                                <div style="margin-bottom:12px;padding-bottom:12px;border-bottom:1px solid rgba(255,255,255,0.05);">
                                                    <p style="margin:0;color:#cbd5e1;font-size:0.9rem;"><strong><?= esc($msg['name']) ?></strong> <small style="color:#64748b;"><?= esc(date('d.m.Y H:i', strtotime($msg['created_at']))) ?></small></p>
                                                    <p style="margin:8px 0 0;color:#e2e8f0;"><?= nl2br(esc($msg['message'])) ?></p>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <p style="color:#cbd5e1;margin-bottom:16px;">Все още няма съобщения.</p>
                                    <?php endif; ?>
                                    <form method="post" action="send_message.php" class="form-panel" style="padding:0;">
                                        <input type="hidden" name="application_id" value="<?= esc($applicationId) ?>">
                                        <input type="hidden" name="job_id" value="<?= esc($id) ?>">
                                        <div class="form-group" style="margin:0;">
                                            <textarea name="message" class="textarea-field" rows="3" placeholder="Напиши съобщение..." required></textarea>
                                        </div>
                                        <button class="btn-primary" type="submit">Изпрати</button>
                                    </form>
                                </div>

                                <?php if ($applicationStatus === 'completed' && !empty($currentApplication['completion_note'])): ?>
                                    <div style="margin-top:20px;padding:16px;background:rgba(34,197,94,0.1);border-left:3px solid #86efac;border-radius:8px;">
                                        <p style="color:#86efac;margin:0 0 8px;font-weight:600;">Бележка при завършване:</p>
                                        <p style="color:#e2e8f0;margin:0;"><?= nl2br(esc($currentApplication['completion_note'])) ?></p>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                            <form method="post" action="withdraw.php" class="form-panel" style="margin-top: 20px;">
                                <input type="hidden" name="job_id" value="<?= esc($job['id']) ?>">
                                <button class="btn-primary" type="submit" onclick="return confirm('Сигурни ли сте че искате да оттеглите заявката?')">Оттегли заявката</button>
                            </form>
                        <?php else: ?>
                            <h3>Кандидатствай за тази работа</h3>
                            <form method="post" action="apply.php" class="form-panel">
                                <input type="hidden" name="job_id" value="<?= esc($job['id']) ?>">
                                <div class="form-group">
                                    <label for="message">Съобщение към работодателя</label>
                                    <textarea id="message" name="message" class="textarea-field" rows="5" placeholder="Напиши кратко представяне..." required></textarea>
                                </div>
                                <button class="btn-primary" type="submit">Кандидатствай</button>
                            </form>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="alert">Моля влезте или се регистрирайте, за да кандидатствате.</div>
                        <div class="hero-actions">
                            <a class="btn-outline" href="login.php">Вход</a>
                            <a class="btn-primary" href="register.php">Регистрация</a>
                        </div>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
        </div>
    </main>
</div>
</body>
</html>