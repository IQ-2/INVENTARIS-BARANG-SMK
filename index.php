<?php
$judul = "Beranda";
require_once 'partials/header.php';
?>

<div class="row">
    <div class="col-md-12 text-center mb-5">
        <h1 class="display-4"><i class="fas fa-warehouse"></i> Selamat Datang!</h1>
        <p class="lead">Sistem Manajemen Stok Barang untuk SMK</p>
    </div>
</div>

<div class="row g-4">

    <!-- Card 1: Data Barang -->
    <div class="col-md-6">
        <div class="card shadow h-100">
            <div class="card-body text-center">
                <i class="fas fa-box fa-4x text-primary mb-3"></i>
                <h3>Data Barang</h3>
                <p class="text-muted">Kelola daftar barang (Tambah, Edit, Hapus)</p>
                <a href="barang/index.php" class="btn btn-primary">
                    <i class="fas fa-arrow-right"></i> Lihat Data Barang
                </a>
            </div>
        </div>
    </div>

    <!-- Card 2: Laporan Stok -->
    <div class="col-md-6">
        <div class="card shadow h-100">
            <div class="card-body text-center">
                <i class="fas fa-chart-line fa-4x text-success mb-3"></i>
                <h3>Laporan Stok</h3>
                <p class="text-muted">Lihat stok barang secara real-time</p>
                <a href="laporan/stok.php" class="btn btn-success">
                    <i class="fas fa-arrow-right"></i> Lihat Laporan Stok
                </a>
            </div>
        </div>
    </div>

</div>

<!-- Info Panel -->
<div class="row mt-5">
    <div class="col-md-12">
        <div class="alert alert-primary">
            <h5><i class="fas fa-graduation-cap"></i> Apa yang Sudah Kita Pelajari di Modul 1?</h5>
            <ul>
                <li>Membuat database dengan 4 tabel (barang, barang_masuk, barang_keluar, pengguna)</li>
                <li>Implementasi CRUD lengkap untuk data barang</li>
                <li>Query JOIN untuk menggabungkan data dari beberapa tabel</li>
                <li>Menghitung stok dinamis dengan rumus: Total Masuk - Total Keluar</li>
                <li>Membuat UI responsif dengan Bootstrap 5</li>
            </ul>
            <p class="mb-0"><strong>Modul selanjutnya:</strong> Sistem Login & Hak Akses</p>
        </div>
    </div>
</div>

<?php
require_once 'partials/footer.php';
?>

