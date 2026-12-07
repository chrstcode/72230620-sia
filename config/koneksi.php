<?php
declare(strict_types=1);

// Nilai bawaan untuk Laragon. Di hosting, salin database.hosting.example.php
// menjadi database.local.php lalu isi data dari panel hosting.
$dbConfig = [
    'host' => '127.0.0.1',
    'user' => 'progweb',
    'password' => '',
    'name' => 'db_620',
];
$localConfig = __DIR__ . '/database.local.php';
if (is_file($localConfig)) {
    $override = require $localConfig;
    if (!is_array($override) || array_diff(['host', 'user', 'password', 'name'], array_keys($override))) {
        throw new RuntimeException('Konfigurasi database.local.php tidak lengkap.');
    }
    $dbConfig = $override;
}

if (!defined('DB_HOST')) {
    define('DB_HOST', $dbConfig['host']);
    define('DB_USER', $dbConfig['user']);
    define('DB_PASS', $dbConfig['password']);
    define('DB_NAME', $dbConfig['name']);
}

// Koneksi mysqli (opsional jika dibutuhkan modul)
mysqli_report(MYSQLI_REPORT_OFF);
$con = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

/**
 * Mengembalikan instance PDO tunggal (singleton) dengan Prepared Statements aktif.
 */
function getPdo(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}
