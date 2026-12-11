<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use PDO;
use Throwable;

// Локальный запуск: сам находит MySQL (в OSPanel 6 хост = имя модуля) и при пустой базе импортирует дамп
class EnsureDatabase
{
    public function handle(Request $request, Closure $next)
    {
        if (! app()->environment('local')) return $next($request);

        $db = config('database.connections.mysql');
        $cache = storage_path('framework/db_host');
        // папки в OSPanel\modules называются так же, как хосты модулей
        $modules = array_map('basename', glob(base_path('../../modules/{MySQL,MariaDB}-*'), GLOB_BRACE | GLOB_ONLYDIR) ?: []);
        $hosts = array_unique(array_filter([@file_get_contents($cache), $db['host'], ...$modules,
            '127.0.0.1', 'MySQL-8.4', 'MySQL-8.0', 'MySQL-8.2', 'MariaDB-11.4', 'MariaDB-10.11', 'MySQL-5.7']));

        $pdo = null;
        $error = '';
        foreach ($hosts as $host) {
            try {
                $pdo = new PDO("mysql:host=$host;port={$db['port']};charset=utf8mb4", $db['username'], $db['password'],
                    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 2]);
                break;
            } catch (Throwable $e) {
                $error = $e->getMessage();
            }
        }
        if (! $pdo) {
            $message = 'MySQL is not running or is not accepting connections. Open the OSPanel icon → Modules → MySQL → Enable, then refresh the page.';
            return $request->is('api/*')
                ? response()->json(['message' => $message], 503)
                : response('<meta charset="utf-8"><h2>'.$message.'</h2><p>'.e($error).'</p>', 503);
        }

        $name = str_replace('`', '', $db['database']);
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4");
        $pdo->exec("USE `$name`");
        if (! $pdo->query("SHOW TABLES LIKE 'events'")->fetch()) {
            $pdo->query("SELECT GET_LOCK('ws_install', 60)")->fetchAll();
            if (! $pdo->query("SHOW TABLES LIKE 'events'")->fetch()) {
                foreach (['db-dump.sql', 'ratings.sql'] as $file) {
                    $stmt = $pdo->query(file_get_contents(database_path($file)));
                    while ($stmt->nextRowset()) {}
                }
            }
        }
        @file_put_contents($cache, $host);
        config(['database.connections.mysql.host' => $host]);

        return $next($request);
    }
}
