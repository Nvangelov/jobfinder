<?php
require_once __DIR__ . '/db.php';

if (!$pdo) {
    echo "Не може да се свърже с базата данни. Проверете настройките в db.php.";
    exit;
}

$changes = [];

function escapeIdentifier($identifier) {
    return '`' . str_replace('`', '``', $identifier) . '`';
}

function columnExists($pdo, $table, $column) {
    $table = escapeIdentifier($table);
    $column = addslashes($column);
    $stmt = $pdo->query("SHOW COLUMNS FROM {$table} LIKE '{$column}'");
    return (bool) $stmt->fetch();
}

if (!columnExists($pdo, 'users', 'github_url')) {
    $pdo->exec("ALTER TABLE users ADD COLUMN github_url VARCHAR(255) NULL AFTER password_hash");
    $changes[] = 'Добавен github_url към таблицата users.';
}

if (!columnExists($pdo, 'users', 'linkedin_url')) {
    $pdo->exec("ALTER TABLE users ADD COLUMN linkedin_url VARCHAR(255) NULL AFTER github_url");
    $changes[] = 'Добавен linkedin_url към таблицата users.';
}

if (!columnExists($pdo, 'applications', 'status')) {
    $pdo->exec("ALTER TABLE applications ADD COLUMN status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending' AFTER message");
    $changes[] = 'Добавен status към таблицата applications.';
}

if (empty($changes)) {
    echo 'Всички необходими колони вече съществуват.';
} else {
    echo implode('<br>', $changes);
}
