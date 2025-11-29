<?php
/**
 * ================================================
 * MIDDLEWARE: CEK STATUS LOGIN
 * ================================================
 * Analogi: Sensor kartu akses di pintu ruangan.
 * Kalau tidak punya kartu, tidak boleh masuk!
 *
 * CARA PAKAI:
 * Include file ini di awal halaman yang butuh login.
 * Contoh: require_once '../middleware/cek_login.php';
 * ================================================
 */

// Mulai session (kalau belum dimulai)
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// CEK APAKAH USER SUDAH LOGIN
// Caranya: cek apakah ada $_SESSION['user_id']
if (!isset($_SESSION['user_id'])) {
    // Jika TIDAK ada, artinya belum login
    // Redirect ke halaman login
    header("Location: ../auth/login.php?pesan=belum_login");
    exit();
}

// Jika sampai sini, berarti user SUDAH LOGIN
// Boleh lanjut akses halaman
?>

