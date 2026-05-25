<?php
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$applicationId = isset($_POST['application_id']) ? (int)$_POST['application_id'] : 0;
$message = isset($_POST['message']) ? trim($_POST['message']) : '';
$jobId = isset($_POST['job_id']) ? (int)$_POST['job_id'] : 0;

if ($applicationId <= 0 || empty($message) || !$pdo) {
    header('Location: index.php');
    exit;
}

// Verify user is part of this application (either employer or worker)
$stmt = $pdo->prepare('SELECT applications.user_id AS applicant_id, applications.status, jobs.user_id AS owner_id FROM applications JOIN jobs ON applications.job_id = jobs.id WHERE applications.id = ? LIMIT 1');
$stmt->execute([$applicationId]);
$application = $stmt->fetch();

if (!$application) {
    header('Location: index.php');
    exit;
}

$currentUserId = $_SESSION['user_id'];
$isApplicant = $currentUserId === (int)$application['applicant_id'];
$isOwner = $currentUserId === (int)$application['owner_id'];

if (!$isApplicant && !$isOwner) {
    header('Location: index.php');
    exit;
}

// Determine recipient
$toUserId = $isApplicant ? $application['owner_id'] : $application['applicant_id'];

try {
    $insert = $pdo->prepare('INSERT INTO messages (from_user_id, to_user_id, application_id, message) VALUES (?, ?, ?, ?)');
    $insert->execute([$currentUserId, $toUserId, $applicationId, $message]);
} catch (Exception $e) {
    // silently fail
}

header('Location: job.php?id=' . $jobId . '&msg=sent');
exit;
