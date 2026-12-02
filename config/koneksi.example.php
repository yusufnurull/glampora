<?php
/**
 * KONFIGURASI KONEKSI — Penanggung jawab: BACKEND 1
 *
 * Salin file ini menjadi `config/koneksi.php`, lalu sesuaikan nilainya.
 * File `koneksi.php` berisi kredensial lokal/server dan tidak boleh di-commit.
 */

$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'glampora';

define('BASE_URL', '/glampora');
define('APP_DEBUG', true);

date_default_timezone_set('Asia/Jakarta');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = mysqli_connect($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
    mysqli_set_charset($conn, 'utf8mb4');
    mysqli_query($conn, "SET time_zone = '+07:00'");
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    exit(APP_DEBUG ? 'Koneksi database gagal: ' . $e->getMessage() : 'Koneksi database gagal.');
}
