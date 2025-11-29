<?php
/**
 * ================================================
 * DASHBOARD ADMIN - PUSAT KENDALI SISTEM
 * ================================================
 * Analogi: Papan informasi kepala gudang yang menampilkan
 * semua statistik penting dalam satu halaman.
 * 
 * Fitur:
 * - Statistik total barang, stok, transaksi
 * - Daftar barang stok rendah
 * - Quick access ke menu penting
 * ================================================
 */

// CEK LOGIN (Hanya user yang login yang boleh akses)
require_once '../middleware/cek_login.php';

// Hubungkan ke database
require_once '../config/koneksi.php';

// Set judul halaman
$judul = "Dashboard Admin";

// ================================================
// QUERY 1: TOTAL BARANG
// ================================================
// Analogi: "Hitung berapa banyak jenis barang yang ada di gudang"
$sql_total_barang = "SELECT COUNT(*) AS total FROM barang";
$result_total_barang = mysqli_query($koneksi, $sql_total_barang);
$row_total_barang = mysqli_fetch_assoc($result_total_barang);
$total_barang = $row_total_barang['total'];

// ================================================
// QUERY 2: TOTAL STOK (SUM dari semua stok tersedia)
// ================================================
// Analogi: "Hitung jumlah keseluruhan semua barang di gudang"
// Rumus: Untuk setiap barang, hitung (Total Masuk - Total Keluar)
// Lalu jumlahkan semuanya menggunakan subquery
// PENTING: Menggunakan subquery terpisah untuk menghindari Cartesian product
$sql_total_stok = "
    SELECT 
        SUM(stok_tersedia) AS total_stok
    FROM (
        SELECT 
            b.id,
            COALESCE((SELECT SUM(jumlah) FROM barang_masuk WHERE id_barang = b.id), 0) - 
            COALESCE((SELECT SUM(jumlah) FROM barang_keluar WHERE id_barang = b.id), 0) AS stok_tersedia
        FROM barang b
    ) AS stok_per_barang
";
$result_total_stok = mysqli_query($koneksi, $sql_total_stok);
$row_total_stok = mysqli_fetch_assoc($result_total_stok);
$total_stok = $row_total_stok['total_stok'] ?? 0;

// ================================================
// QUERY 3: TOTAL TRANSAKSI MASUK
// ================================================
// Analogi: "Hitung berapa kali ada barang masuk ke gudang"
$sql_total_masuk = "SELECT COUNT(*) AS total FROM barang_masuk";
$result_total_masuk = mysqli_query($koneksi, $sql_total_masuk);
$row_total_masuk = mysqli_fetch_assoc($result_total_masuk);
$total_masuk = $row_total_masuk['total'];

// ================================================
// QUERY 4: TOTAL TRANSAKSI KELUAR
// ================================================
// Analogi: "Hitung berapa kali ada barang keluar dari gudang"
$sql_total_keluar = "SELECT COUNT(*) AS total FROM barang_keluar";
$result_total_keluar = mysqli_query($koneksi, $sql_total_keluar);
$row_total_keluar = mysqli_fetch_assoc($result_total_keluar);
$total_keluar = $row_total_keluar['total'];

// ================================================
// QUERY 5: BARANG STOK RENDAH (stok <= 5)
// ================================================
// Analogi: "Tampilkan semua barang yang stoknya sudah menipis"
// PENTING: Menggunakan subquery terpisah untuk menghindari Cartesian product
// yang menyebabkan perhitungan SUM menjadi salah saat ada multiple rows
$sql_stok_rendah = "
    SELECT 
        b.id,
        b.nama_barang,
        b.satuan,
        COALESCE((SELECT SUM(jumlah) FROM barang_masuk WHERE id_barang = b.id), 0) AS total_masuk,
        COALESCE((SELECT SUM(jumlah) FROM barang_keluar WHERE id_barang = b.id), 0) AS total_keluar,
        COALESCE((SELECT SUM(jumlah) FROM barang_masuk WHERE id_barang = b.id), 0) - 
        COALESCE((SELECT SUM(jumlah) FROM barang_keluar WHERE id_barang = b.id), 0) AS stok_tersedia
    FROM barang b
    HAVING stok_tersedia <= 5 AND stok_tersedia >= 0
    ORDER BY stok_tersedia ASC
";
$result_stok_rendah = mysqli_query($koneksi, $sql_stok_rendah);
$jumlah_stok_rendah = mysqli_num_rows($result_stok_rendah);

// Mulai tampilan HTML
require_once '../partials/header.php';
?>

<!-- JUDUL HALAMAN -->
<div class="row mb-4">
    <div class="col-md-12">
        <h2><i class="fas fa-tachometer-alt"></i> Dashboard Admin</h2>
        <p class="text-muted">Ringkasan statistik dan informasi penting sistem stok barang</p>
    </div>
</div>

<!-- CARD STATISTIK -->
<div class="row g-4 mb-4">
    
    <!-- Card 1: Total Barang -->
    <div class="col-md-3">
        <div class="card shadow border-primary">
            <div class="card-body text-center">
                <div class="mb-3">
                    <i class="fas fa-box fa-3x text-primary"></i>
                </div>
                <h3 class="text-primary"><?= number_format($total_barang) ?></h3>
                <p class="text-muted mb-0">Total Barang</p>
                <small class="text-muted">Jenis barang di gudang</small>
            </div>
        </div>
    </div>

    <!-- Card 2: Total Stok -->
    <div class="col-md-3">
        <div class="card shadow border-success">
            <div class="card-body text-center">
                <div class="mb-3">
                    <i class="fas fa-cubes fa-3x text-success"></i>
                </div>
                <h3 class="text-success"><?= number_format($total_stok) ?></h3>
                <p class="text-muted mb-0">Total Stok</p>
                <small class="text-muted">Jumlah keseluruhan barang</small>
            </div>
        </div>
    </div>

    <!-- Card 3: Total Transaksi Masuk -->
    <div class="col-md-3">
        <div class="card shadow border-warning">
            <div class="card-body text-center">
                <div class="mb-3">
                    <i class="fas fa-arrow-down fa-3x text-warning"></i>
                </div>
                <h3 class="text-warning"><?= number_format($total_masuk) ?></h3>
                <p class="text-muted mb-0">Transaksi Masuk</p>
                <small class="text-muted">Total barang masuk</small>
            </div>
        </div>
    </div>

    <!-- Card 4: Total Transaksi Keluar -->
    <div class="col-md-3">
        <div class="card shadow border-danger">
            <div class="card-body text-center">
                <div class="mb-3">
                    <i class="fas fa-arrow-up fa-3x text-danger"></i>
                </div>
                <h3 class="text-danger"><?= number_format($total_keluar) ?></h3>
                <p class="text-muted mb-0">Transaksi Keluar</p>
                <small class="text-muted">Total barang keluar</small>
            </div>
        </div>
    </div>

</div>

<!-- ALERT BARANG STOK RENDAH -->
<?php if ($jumlah_stok_rendah > 0): ?>
    <div class="alert alert-warning alert-dismissible fade show" role="alert">
        <h5><i class="fas fa-exclamation-triangle"></i> Peringatan: Barang Stok Rendah!</h5>
        <p class="mb-2">Ada <strong><?= $jumlah_stok_rendah ?></strong> barang dengan stok rendah (≤ 5 unit). Segera lakukan restock!</p>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- TABEL BARANG STOK RENDAH -->
<?php if ($jumlah_stok_rendah > 0): ?>
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card shadow">
                <div class="card-header bg-warning text-dark">
                    <h5 class="mb-0">
                        <i class="fas fa-exclamation-circle"></i> Daftar Barang Stok Rendah
                    </h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-hover">
                            <thead class="table-warning">
                                <tr>
                                    <th width="5%">No</th>
                                    <th width="40%">Nama Barang</th>
                                    <th width="15%">Satuan</th>
                                    <th width="15%" class="text-center">Total Masuk</th>
                                    <th width="15%" class="text-center">Total Keluar</th>
                                    <th width="10%" class="text-center">Stok Tersedia</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                mysqli_data_seek($result_stok_rendah, 0); // Reset pointer
                                $no = 1;
                                while ($row = mysqli_fetch_assoc($result_stok_rendah)) {
                                    $stok = $row['stok_tersedia'];
                                    $badge_class = ($stok == 0) ? 'bg-danger' : 'bg-warning text-dark';
                                    ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td><?= htmlspecialchars($row['nama_barang']) ?></td>
                                        <td><?= htmlspecialchars($row['satuan']) ?></td>
                                        <td class="text-center"><?= number_format($row['total_masuk']) ?></td>
                                        <td class="text-center"><?= number_format($row['total_keluar']) ?></td>
                                        <td class="text-center">
                                            <span class="badge <?= $badge_class ?>">
                                                <?= number_format($stok) ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i> Semua barang memiliki stok yang cukup!
    </div>
<?php endif; ?>

<!-- QUICK ACCESS MENU -->
<div class="row mb-4">
    <div class="col-md-12">
        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">
                    <i class="fas fa-bolt"></i> Quick Access
                </h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <a href="../barang/index.php" class="btn btn-outline-primary w-100">
                            <i class="fas fa-box"></i><br>
                            Data Barang
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="../transaksi/masuk.php" class="btn btn-outline-success w-100">
                            <i class="fas fa-arrow-down"></i><br>
                            Barang Masuk
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="../transaksi/keluar.php" class="btn btn-outline-danger w-100">
                            <i class="fas fa-arrow-up"></i><br>
                            Barang Keluar
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="../laporan/stok-lengkap.php" class="btn btn-outline-info w-100">
                            <i class="fas fa-file-alt"></i><br>
                            Laporan Lengkap
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- INFO BOX -->
<div class="row">
    <div class="col-md-12">
        <div class="alert alert-info">
            <h5><i class="fas fa-info-circle"></i> Informasi Dashboard:</h5>
            <ul class="mb-0">
                <li><strong>Total Barang:</strong> Menampilkan jumlah jenis barang yang terdaftar di sistem</li>
                <li><strong>Total Stok:</strong> Menampilkan jumlah keseluruhan semua barang di gudang (dihitung dari Total Masuk - Total Keluar)</li>
                <li><strong>Transaksi Masuk:</strong> Menampilkan jumlah kali transaksi barang masuk dilakukan</li>
                <li><strong>Transaksi Keluar:</strong> Menampilkan jumlah kali transaksi barang keluar dilakukan</li>
                <li><strong>Barang Stok Rendah:</strong> Barang dengan stok ≤ 5 unit akan muncul di daftar peringatan</li>
            </ul>
        </div>
    </div>
</div>

<?php
// Tutup koneksi database
mysqli_close($koneksi);

// Tampilkan footer
require_once '../partials/footer.php';
?>

