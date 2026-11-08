<?php

$setting = static function (string $name, string $fallback = ''): string {
    if (function_exists('env')) {
        $value = env('database.default.' . $name, null);
        if ($value !== null && $value !== '') {
            return (string) $value;
        }
    }

    $value = getenv('DB_' . strtoupper($name));
    if ($value !== false && $value !== '') {
        return (string) $value;
    }

    static $fileConfig = null;
    if ($fileConfig === null) {
        $path       = __DIR__ . DIRECTORY_SEPARATOR . '.env';
        $fileConfig = is_readable($path) ? (parse_ini_file($path, false, INI_SCANNER_RAW) ?: []) : [];
    }

    $key = 'database.default.' . $name;
    foreach ([$key, str_replace('.', '_', $key)] as $candidate) {
        if (isset($fileConfig[$candidate]) && $fileConfig[$candidate] !== '') {
            return trim((string) $fileConfig[$candidate], " \t\r\n\"'");
        }
    }

    return $fallback;
};

$conn = false;

if (function_exists('db_connect')) {
    try {
        $db = db_connect();
        if (($db->connID ?? false) instanceof mysqli) {
            $conn = $db->connID;
        }
    } catch (\Throwable $e) {
        $conn = false;
    }
}

$servername = $setting('hostname', 'localhost');
$dbname     = $setting('database');
$username   = $setting('username');
$password   = $setting('password');
$port       = (int) $setting('port', '3306');

if (! $conn && $dbname !== '' && $username !== '' && extension_loaded('mysqli')) {
    mysqli_report(MYSQLI_REPORT_OFF);
    $conn = @mysqli_connect($servername, $username, $password, $dbname, $port);
    if ($conn) {
        mysqli_set_charset($conn, 'utf8mb4');
    }
}

if (function_exists('base_url')) {
    $BaseURL = base_url();
} else {
    $currentDomain = $_SERVER['SERVER_NAME'] ?? '';
    $BaseURL       = $currentDomain !== '' ? 'https://' . $currentDomain . '/' : '/';
}
