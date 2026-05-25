<?php
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$jobId = isset($_POST['job_id']) ? (int)$_POST['job_id'] : 0;

$returnUrl = 'dashboard.php';
if (isset($_POST['return_url'])) {
    $requestedUrl = trim($_POST['return_url']);
    if ($requestedUrl === 'dashboard.php' || $requestedUrl === 'profile.php' || strpos($requestedUrl, 'profile.php?id=') === 0) {
        $returnUrl = $requestedUrl;
    }
}

if ($jobId > 0 && $pdo) {
    try {
        $stmt = $pdo->prepare('SELECT user_id FROM jobs WHERE id = ? LIMIT 1');
        $stmt->execute([$jobId]);
        $job = $stmt->fetch();

        if ($job && (int)$job['user_id'] === (int)$_SESSION['user_id']) {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('DELETE FROM jobs WHERE id = ?');
            $stmt->execute([$jobId]);
            $pdo->commit();
        }
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
    }
}

header('Location: ' . $returnUrl);
exit;
