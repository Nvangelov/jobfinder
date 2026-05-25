<?php
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$jobId = isset($_POST['job_id']) ? (int)$_POST['job_id'] : 0;
$message = trim($_POST['message'] ?? '');

if ($jobId <= 0 || $message === '' || !$pdo) {
    header('Location: job.php?id=' . $jobId);
    exit;
}

$stmt = $pdo->prepare('SELECT jobs.* FROM jobs WHERE jobs.id = ? LIMIT 1');
$stmt->execute([$jobId]);
$job = $stmt->fetch();

if (!$job) {
    header('Location: index.php');
    exit;
}

if ((int)$job['user_id'] === (int)$_SESSION['user_id']) {
    header('Location: job.php?id=' . $jobId . '&error=own_job');
    exit;
}

$existing = $pdo->prepare('SELECT id FROM applications WHERE user_id = ? AND job_id = ? LIMIT 1');
$existing->execute([$_SESSION['user_id'], $jobId]);

if (!$existing->fetch()) {
    $stmt = $pdo->prepare('INSERT INTO applications (user_id, job_id, message) VALUES (?, ?, ?)');
    $stmt->execute([$_SESSION['user_id'], $jobId, $message]);
}

header('Location: job.php?id=' . $jobId . '&applied=1');
exit;
