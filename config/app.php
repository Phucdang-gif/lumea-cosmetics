<?php
/**
 * Khởi tạo cấu hình ứng dụng, múi giờ, BASE_URL và autoload nhẹ cho lớp trong src/.
 */

declare(strict_types=1);

require_once __DIR__ . '/env.php';

define('APP_ROOT', realpath(__DIR__ . '/..') ?: dirname(__DIR__));

load_env(APP_ROOT . '/.env');

date_default_timezone_set((string) env('APP_TIMEZONE', 'Asia/Ho_Chi_Minh'));

define('APP_NAME', (string) env('APP_NAME', 'Lumea Cosmetics'));
define('APP_ENV', (string) env('APP_ENV', 'local'));
define('APP_DEBUG', filter_var(env('APP_DEBUG', 'true'), FILTER_VALIDATE_BOOLEAN));

if (!defined('BASE_URL')) {
    $docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    $baseUrl = '';
    if ($docRoot) {
        $normDoc = rtrim(str_replace('\\', '/', $docRoot), '/');
        $normApp = rtrim(str_replace('\\', '/', APP_ROOT), '/');
        if (stripos($normApp, $normDoc) === 0) {
            $baseUrl = substr($normApp, strlen($normDoc));
        }
    }
    define('BASE_URL', rtrim($baseUrl, '/'));
}

function app_url(string $path = ''): string
{
    $path = ltrim($path, '/');
    return (BASE_URL !== '' ? BASE_URL : '') . '/' . $path;
}

// Autoloader PHP thuần cho các Service và Helper trong thư mục src/
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (strpos($class, $prefix) !== 0) {
        return;
    }
    $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
    $file = APP_ROOT . '/src/' . $relative . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});
