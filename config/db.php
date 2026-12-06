<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Konfigurasi database lokal (XAMPP)
const DB_HOST = '127.0.0.1';
const DB_USER = 'root';
const DB_PASS = '';
const DB_NAME = 'mystok_elektronik';

// Base URL proyek (sesuaikan jika nama folder di htdocs diubah)
const BASE_URL = '/mystok-elektronik';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    die('Koneksi database gagal: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
}

/**
 * Redirect aman ke path relatif di dalam proyek.
 */
function redirect_to(string $path): never
{
    $target = BASE_URL . '/' . ltrim($path, '/');
    header('Location: ' . $target);
    exit;
}

/**
 * Wajibkan user sudah login sebelum mengakses halaman tertentu.
 */
function wajib_login(): void
{
    if (empty($_SESSION['user_id'])) {
        redirect_to('auth/login.php');
    }
}

/**
 * Escape output HTML biar aman dari XSS.
 */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}