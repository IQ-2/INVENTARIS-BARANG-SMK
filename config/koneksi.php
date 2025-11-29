<?php
/**
 * ================================================
 * FILE KONEKSI DATABASE
 * ================================================
 * Analogi: File ini seperti "kunci pintu gudang".
 * Tanpa kunci ini, kita tidak bisa masuk ke database.
 * ================================================
 */

// KONFIGURASI DATABASE
$db_host = "localhost";      // Alamat server database (localhost = komputer kita sendiri)
$db_user = "root";           // Username MySQL (default XAMPP adalah 'root')
$db_pass = "";               // Password MySQL (default XAMPP kosong)
$db_name = "stok_barang_smk"; // Nama database yang kita buat tadi

// KONEKSI KE DATABASE
// mysqli_connect() seperti "membuka pintu ke gudang"
$koneksi = mysqli_connect($db_host, $db_user, $db_pass, $db_name);

// CEK KONEKSI BERHASIL ATAU TIDAK
// Kalau gagal, tampilkan pesan error dan hentikan program
if (!$koneksi) {
    die("Koneksi ke database gagal: " . mysqli_connect_error());
}

// Set karakter encoding ke UTF-8 (supaya bisa pakai bahasa Indonesia dengan benar)
mysqli_set_charset($koneksi, "utf8");

// CATATAN: File ini TIDAK PERLU di-close karena akan digunakan terus menerus
// oleh file-file lain yang me-require file ini
?>

