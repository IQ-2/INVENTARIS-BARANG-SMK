<?php
/**
 * ================================================
 * PROSES HAPUS BARANG (DELETE)
 * ================================================
 * Analogi: Seperti "merobek halaman katalog barang"
 * dan membuangnya ke tong sampah.
 * PERHATIAN: Semua transaksi terkait juga ikut terhapus!
 * ================================================
 */

// CEK LOGIN (MIDDLEWARE)
require_once '../middleware/cek_login.php';

require_once '../config/koneksi.php';

// CEK APAKAH ADA ID DI URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$id = intval($_GET['id']);

// QUERY DELETE
// Karena ada ON DELETE CASCADE di tabel barang_masuk dan barang_keluar,
// semua transaksi terkait akan otomatis terhapus juga
$sql = "DELETE FROM barang WHERE id = ?";
$stmt = mysqli_prepare($koneksi, $sql);
mysqli_stmt_bind_param($stmt, "i", $id);

if (mysqli_stmt_execute($stmt)) {
    // Jika berhasil, redirect dengan status sukses
    header("Location: index.php?status=sukses_hapus");
} else {
    // Jika gagal, redirect dengan status error
    header("Location: index.php?status=error_hapus");
}

mysqli_stmt_close($stmt);
mysqli_close($koneksi);
exit();
?>

