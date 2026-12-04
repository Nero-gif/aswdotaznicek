<?php

declare(strict_types=1);

use App\Helpers;

$rootDir = dirname(__DIR__);

spl_autoload_register(static function (string $class) use ($rootDir): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relativeClass = substr($class, strlen($prefix));
    $file = $rootDir . '/src/' . str_replace('\\', '/', $relativeClass) . '.php';

    if (is_file($file)) {
        require_once $file;
    }
});

Helpers::startSession();

$questions = require $rootDir . '/config/questions.php';
$config = null;
$setupError = null;

try {
    $config = Helpers::loadConfig($rootDir);
    $timezone = (string) ($config['app']['timezone'] ?? 'Europe/Prague');
    date_default_timezone_set($timezone);

    if (!empty($config['app']['debug'])) {
        ini_set('display_errors', '1');
        error_reporting(E_ALL);
    } else {
        ini_set('display_errors', '0');
    }
} catch (RuntimeException $e) {
    $setupError = $e->getMessage() === 'CONFIG_MISSING'
        ? 'Aplikace není nakonfigurována: zkopírujte config/config.example.php na config/config.php a vyplňte přístup k databázi.'
        : $e->getMessage();
}

return [
    'rootDir' => $rootDir,
    'config' => $config,
    'questions' => $questions,
    'setupError' => $setupError,
];
