<?php
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$applicationId = isset($_POST['application_id']) ? (int)$_POST['application_id'] : 0;
$jobId = isset($_POST['job_id']) ? (int)$_POST['job_id'] : 0;

if ($applicationId > 0 && $jobId > 0 && $pdo) {
    $stmt = $pdo->prepare('SELECT jobs.user_id FROM applications JOIN jobs ON applications.job_id = jobs.id WHERE applications.id = ? AND jobs.id = ? LIMIT 1');
    $stmt->execute([$applicationId, $jobId]);
    $job = $stmt->fetch();

    if ($job && (int)$job['user_id'] === (int)$_SESSION['user_id']) {
        $stmt = $pdo->prepare('UPDATE applications SET status = ? WHERE id = ?');
        $stmt->execute(['rejected', $applicationId]);
    }
}

header('Location: job.php?id=' . $jobId);
exit;
