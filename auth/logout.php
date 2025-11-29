<?php
/**
 * ================================================
 * PROSES LOGOUT
 * ================================================
 * Analogi: Prosedur pulang kerja.
 * Kembalikan kartu akses ke resepsionis,
 * lalu kartu dihancurkan (session di-destroy).
 * ================================================
 */

// Mulai session
session_start();

// Hancurkan semua data session
// Analogi: "Robek kartu akses dan hapus semua catatan tentang kedatangan Anda hari ini"
session_unset();     // Hapus semua variabel session
session_destroy();   // Hancurkan session

// Redirect ke halaman login dengan pesan
header("Location: login.php?status=logout_sukses");
exit();
?>

