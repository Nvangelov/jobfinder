<?php
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$applicationId = isset($_POST['application_id']) ? (int)$_POST['application_id'] : 0;

if ($applicationId > 0 && $pdo) {
    $stmt = $pdo->prepare('DELETE FROM applications WHERE id = ? AND user_id = ?');
    $stmt->execute([$applicationId, $_SESSION['user_id']]);
}

header('Location: dashboard.php');
exit;
