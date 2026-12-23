<?php

declare(strict_types=1);

$settings = [
    'host' => getenv('RESTAURANT_DB_HOST') ?: '127.0.0.1',
    'port' => (int) (getenv('RESTAURANT_DB_PORT') ?: 3306),
    'database' => getenv('RESTAURANT_DB_NAME') ?: 'restaurant_booking',
    'user' => getenv('RESTAURANT_DB_USER') ?: 'root',
    'password' => getenv('RESTAURANT_DB_PASSWORD') ?: '',
];

$local = __DIR__ . '/config.local.php';
return is_file($local) ? array_replace($settings, require $local) : $settings;
