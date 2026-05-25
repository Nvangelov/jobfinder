<?php
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$applicationId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$completionNote = isset($_POST['completion_note']) ? trim($_POST['completion_note']) : '';

if ($applicationId <= 0 || !$pdo) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare('SELECT applications.job_id, applications.user_id AS applicant_id, jobs.user_id AS owner_id FROM applications JOIN jobs ON applications.job_id = jobs.id WHERE applications.id = ? LIMIT 1');
$stmt->execute([$applicationId]);
$application = $stmt->fetch();

if (!$application || $application['owner_id'] !== $_SESSION['user_id']) {
    // Only job owner can mark as completed
    header('Location: index.php');
    exit;
}

try {
    $pdo->beginTransaction();
    $updateApp = $pdo->prepare('UPDATE applications SET status = ?, completion_note = ? WHERE id = ?');
    $updateApp->execute(['completed', $completionNote, $applicationId]);

    $updateJob = $pdo->prepare('UPDATE jobs SET status = ? WHERE id = ?');
    $updateJob->execute(['completed', $application['job_id']]);

    $pdo->commit();
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
}

header('Location: job.php?id=' . $application['job_id'] . '&completed=1');
exit;
