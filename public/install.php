<?php
// Первый запуск: создаёт базу и импортирует дамп. Работает только с этого компьютера, существующие данные не трогает.
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (! (str_starts_with($ip, '127.') || $ip === '::1')) { http_response_code(403); exit('Forbidden'); }

$root = dirname(__DIR__);
$envText = file_get_contents("$root/.env");
$env = fn (string $k) => preg_match("/^$k=(.*)$/m", $envText, $m) ? trim($m[1], " \"\r") : '';
$hosts = array_unique(array_filter([$env('DB_HOST'), '127.0.0.1', 'MySQL-8.4', 'MySQL-8.0', 'MySQL-8.2',
    'MariaDB-11.4', 'MariaDB-11.2', 'MariaDB-10.11', 'MySQL-5.7']));
$name = str_replace('`', '', $env('DB_DATABASE'));
$pdo = null;
$error = '';
foreach ($hosts as $host) {
    try {
        $pdo = new PDO("mysql:host=$host;port=".($env('DB_PORT') ?: 3306).';charset=utf8mb4', $env('DB_USERNAME'), $env('DB_PASSWORD'),
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 2]);
        break;
    } catch (Throwable $e) { $error = $e->getMessage(); }
}
header('Content-Type: text/html; charset=utf-8');
if (! $pdo) exit('Не удалось подключиться к MySQL. Включите модуль MySQL в OSPanel и обновите страницу.<br>'.htmlspecialchars($error));

try {
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4");
    $pdo->exec("USE `$name`");
    if (! $pdo->query("SHOW TABLES LIKE 'events'")->fetch()) {
        foreach (['db-dump.sql', 'ratings.sql'] as $file) {
            $stmt = $pdo->query(file_get_contents("$root/database/$file"));
            while ($stmt->nextRowset()) {}   // проверяем ошибки всех запросов файла
        }
    }
} catch (Throwable $e) {
    exit('Ошибка импорта: '.htmlspecialchars($e->getMessage()));
}
if ($host !== $env('DB_HOST')) file_put_contents("$root/.env", preg_replace('/^DB_HOST=[^\r\n]*/m', "DB_HOST=$host", $envText));
@unlink("$root/bootstrap/cache/config.php");
header('Location: ./');
