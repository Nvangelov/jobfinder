<?php
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$applicationId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($applicationId <= 0 || !$pdo) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare('SELECT applications.job_id, jobs.user_id FROM applications JOIN jobs ON applications.job_id = jobs.id WHERE applications.id = ? LIMIT 1');
$stmt->execute([$applicationId]);
$application = $stmt->fetch();

if (!$application || $application['user_id'] !== $_SESSION['user_id']) {
    header('Location: index.php');
    exit;
}

$update = $pdo->prepare('UPDATE applications SET status = ? WHERE id = ?');
$update->execute(['approved', $applicationId]);
// Set job status to in_progress when an application is approved
$updateJob = $pdo->prepare('UPDATE jobs SET status = ? WHERE id = ?');
$updateJob->execute(['in_progress', $application['job_id']]);

header('Location: job.php?id=' . $application['job_id'] . '&approved=1');
exit;
