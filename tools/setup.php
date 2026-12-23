<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../app/bootstrap.php';

try {
    $config = require __DIR__ . '/../app/config.php';
    $database = $config['database'];
    if (!preg_match('/^[a-zA-Z0-9_]{1,64}$/D', $database)) {
        throw new RuntimeException('Invalid database name in configuration.');
    }
    $adminEmail = getenv('RESTAURANT_ADMIN_EMAIL');
    $adminPassword = getenv('RESTAURANT_ADMIN_PASSWORD');
    if ($adminEmail !== false || $adminPassword !== false) {
        if (!$adminEmail || !filter_var($adminEmail, FILTER_VALIDATE_EMAIL) || strlen($adminEmail) > 254
            || !$adminPassword || mb_strlen($adminPassword) < 8 || strlen($adminPassword) > 72) {
            throw new RuntimeException('Set both admin environment variables with a valid email and a password of 8 characters to 72 bytes.');
        }
    }
    $server = db(false);
    $server->exec("CREATE DATABASE IF NOT EXISTS `$database` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $db = db();
    $db->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));
    $db->exec('CREATE TABLE IF NOT EXISTS schema_migrations (
        version VARCHAR(60) PRIMARY KEY
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    $migrationLock = 'restaurant-setup-' . substr(hash('sha256', $database), 0, 32);
    if (!(int) run($db, 'SELECT GET_LOCK(?, 10)', [$migrationLock])->fetchColumn()) {
        throw new RuntimeException('Another database setup is running.');
    }
    try {
        $appliedMigrations = $db->query('SELECT version FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);
        foreach (glob(__DIR__ . '/../database/migrations/*.sql') ?: [] as $migration) {
            $version = basename($migration, '.sql');
            if (!in_array($version, $appliedMigrations, true)) {
                $db->exec(file_get_contents($migration));
                run($db, 'INSERT INTO schema_migrations (version) VALUES (?)', [$version]);
            }
        }
    } finally {
        run($db, 'SELECT RELEASE_LOCK(?)', [$migrationLock]);
    }
    if (in_array('--demo', $argv, true)) {
        $db->exec(file_get_contents(__DIR__ . '/../database/demo.sql'));
    }
    if ($adminEmail !== false && $adminPassword !== false) {
        $existing = run($db, 'SELECT role FROM users WHERE email = ?', [$adminEmail])->fetchColumn();
        if ($existing === 'customer') {
            throw new RuntimeException('The admin email already belongs to a customer. Choose another email.');
        }
        if (!$existing) {
            run($db, "INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, 'admin')",
                ['ผู้ดูแลร้าน', mb_strtolower($adminEmail), password_hash($adminPassword, PASSWORD_DEFAULT)]);
            echo "Administrator created.\n";
        } else {
            echo "Administrator already exists.\n";
        }
    }
    echo "Database ready.\n";
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
