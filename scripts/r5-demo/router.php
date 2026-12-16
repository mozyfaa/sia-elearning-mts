<?php

declare(strict_types=1);

$database = getenv('R5_DEMO_DATABASE') ?: '';
$storage = realpath(getenv('R5_DEMO_LARAVEL_STORAGE') ?: '');
$temp = realpath(sys_get_temp_dir());

if (getenv('APP_ENV') !== 'testing' || getenv('DB_CONNECTION') !== 'mysql'
    || getenv('DB_HOST') !== '127.0.0.1' || getenv('DB_PORT') !== '3306'
    || getenv('DB_DATABASE') !== $database || ! preg_match('/^sia_r5_demo_[a-f0-9]{12}$/D', $database)
    || getenv('DB_URL') || ! $storage || ! $temp
    || ! str_starts_with(strtolower($storage), strtolower($temp.DIRECTORY_SEPARATOR))
    || is_file(dirname(__DIR__, 2).'/bootstrap/cache/config.php')) {
    http_response_code(503);
    exit('Konfigurasi server demo ditolak.');
}

$_ENV['LARAVEL_STORAGE_PATH'] = $storage;
$_SERVER['LARAVEL_STORAGE_PATH'] = $storage;

chdir(dirname(__DIR__, 2).'/public');

return require dirname(__DIR__, 2).'/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php';
