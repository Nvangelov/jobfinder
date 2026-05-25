<?php
session_start();

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'jobfinder');
define('DB_USER', 'root');
define('DB_PASS', '');

define('DB_CHARSET', 'utf8mb4');

$pdo = null;
$dbError = '';

function escapeIdentifier(string $identifier): string {
    return '`' . str_replace('`', '``', $identifier) . '`';
}

function tableExists(PDO $pdo, string $table): bool {
    $table = addslashes($table);
    $stmt = $pdo->query("SHOW TABLES LIKE '{$table}'");
    return (bool) $stmt->fetchColumn();
}

function columnExists(PDO $pdo, string $table, string $column): bool {
    $table = escapeIdentifier($table);
    $column = addslashes($column);
    $stmt = $pdo->query("SHOW COLUMNS FROM {$table} LIKE '{$column}'");
    return (bool) $stmt->fetchColumn();
}

function ensureColumn(PDO $pdo, string $table, string $column, string $definition): void {
    if (!columnExists($pdo, $table, $column)) {
        $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
    }
}

function ensureDatabaseSchema(PDO $pdo): void {
    if (!tableExists($pdo, 'users')) {
        return;
    }

    ensureColumn($pdo, 'users', 'github_url', 'VARCHAR(255) NULL AFTER password_hash');
    ensureColumn($pdo, 'users', 'linkedin_url', 'VARCHAR(255) NULL AFTER github_url');
    ensureColumn($pdo, 'users', 'about_me', 'TEXT NULL AFTER linkedin_url');

    if (tableExists($pdo, 'applications')) {
        ensureColumn($pdo, 'applications', 'status', "ENUM('pending','approved','rejected','completed') NOT NULL DEFAULT 'pending' AFTER message");
        ensureColumn($pdo, 'applications', 'completion_note', 'TEXT NULL AFTER status');
    }

    // Ensure jobs have a status (open, in_progress, completed)
    if (tableExists($pdo, 'jobs')) {
        ensureColumn($pdo, 'jobs', 'status', "ENUM('open','in_progress','completed') NOT NULL DEFAULT 'open' AFTER description");
    }

    // Create messages table for internal communication
    if (!tableExists($pdo, 'messages')) {
        $pdo->exec(
            "CREATE TABLE messages (
                id INT AUTO_INCREMENT PRIMARY KEY,
                from_user_id INT NOT NULL,
                to_user_id INT NOT NULL,
                application_id INT NOT NULL,
                message TEXT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (from_user_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (to_user_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE,
                INDEX idx_application (application_id),
                INDEX idx_users (from_user_id, to_user_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
    }
}

try {
    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    ensureDatabaseSchema($pdo);
} catch (PDOException $exception) {
    $dbError = $exception->getMessage();
    $pdo = null;
}
