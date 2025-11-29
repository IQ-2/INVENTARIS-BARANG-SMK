<?php
/**
 * ================================================
 * LAPORAN STOK LENGKAP DENGAN JOIN 3 TABEL
 * ================================================
 * Analogi: Buku laporan keuangan yang menampilkan
 * semua pergerakan barang dengan detail lengkap.
 * 
 * Fitur:
 * - JOIN 3 tabel (barang, barang_masuk, barang_keluar)
 * - Menampilkan detail transaksi
 * - Tombol cetak untuk print laporan
 * ================================================
 */

// CEK LOGIN (Hanya user yang login yang boleh akses)
require_once '../middleware/cek_login.php';

// Hubungkan ke database
require_once '../config/koneksi.php';

// Set judul halaman
$judul = "Laporan Stok Lengkap";

// ================================================
// QUERY DENGAN SUBQUERY TERPISAH UNTUK LAPORAN LENGKAP
// ================================================
// Analogi: "Gabungkan data dari 3 buku catatan:
// 1. Buku Master Barang (barang)
// 2. Buku Catatan Masuk (barang_masuk) - dihitung via subquery
// 3. Buku Catatan Keluar (barang_keluar) - dihitung via subquery
// 
// PENTING: Menggunakan subquery terpisah untuk menghindari Cartesian product
// yang menyebabkan perhitungan SUM menjadi salah saat ada multiple rows
// 
// Lalu hitung untuk setiap barang:
// - Berapa total yang masuk?
// - Berapa total yang keluar?
// - Berapa stok tersedia sekarang?"
$sql = "
    SELECT 
        b.id,
        b.nama_barang,
        b.satuan,
        b.keterangan AS keterangan_barang,
        COALESCE((SELECT SUM(jumlah) FROM barang_masuk WHERE id_barang = b.id), 0) AS total_masuk,
        COALESCE((SELECT SUM(jumlah) FROM barang_keluar WHERE id_barang = b.id), 0) AS total_keluar,
        COALESCE((SELECT SUM(jumlah) FROM barang_masuk WHERE id_barang = b.id), 0) - 
        COALESCE((SELECT SUM(jumlah) FROM barang_keluar WHERE id_barang = b.id), 0) AS stok_tersedia,
        COALESCE((SELECT COUNT(*) FROM barang_masuk WHERE id_barang = b.id), 0) AS jumlah_transaksi_masuk,
        COALESCE((SELECT COUNT(*) FROM barang_keluar WHERE id_barang = b.id), 0) AS jumlah_transaksi_keluar
    FROM barang b
    ORDER BY b.nama_barang ASC
";

$result = mysqli_query($koneksi, $sql);

// Hitung total untuk footer
$total_barang = mysqli_num_rows($result);
$total_stok = 0;
$total_masuk = 0;
$total_keluar = 0;

// Reset pointer untuk loop kedua
mysqli_data_seek($result, 0);
while ($row = mysqli_fetch_assoc($result)) {
    $total_stok += $row['stok_tersedia'];
    $total_masuk += $row['total_masuk'];
    $total_keluar += $row['total_keluar'];
}

// Reset pointer lagi untuk tampilan
mysqli_data_seek($result, 0);

// Mulai tampilan HTML
require_once '../partials/header.php';
?>

<!-- STYLING UNTUK PRINT -->
<style>
    @media print {
        /* Sembunyikan elemen yang tidak perlu saat print */
        .no-print {
            display: none !important;
        }
        
        /* Style untuk print */
        body {
            font-size: 12pt;
        }
        
        .card {
            border: none !important;
            box-shadow: none !important;
        }
        
        .table {
            font-size: 10pt;
        }
        
        /* Page break */
        .page-break {
            page-break-after: always;
        }
    }
</style>

<!-- JUDUL HALAMAN -->
<div class="row mb-3">
    <div class="col-md-8">
        <h2><i class="fas fa-file-alt"></i> Laporan Stok Lengkap</h2>
        <p class="text-muted">Laporan detail semua barang dengan perhitungan stok real-time</p>
    </div>
    <div class="col-md-4 text-end no-print">
        <button onclick="window.print()" class="btn btn-primary">
            <i class="fas fa-print"></i> Cetak Laporan
        </button>
        <a href="../dashboard/index.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
        </a>
    </div>
</div>

<!-- INFO SUMMARY -->
<div class="row mb-3 no-print">
    <div class="col-md-12">
        <div class="alert alert-info">
            <div class="row">
                <div class="col-md-3">
                    <strong>Total Barang:</strong> <?= number_format($total_barang) ?> jenis
                </div>
                <div class="col-md-3">
                    <strong>Total Stok:</strong> <?= number_format($total_stok) ?> unit
                </div>
                <div class="col-md-3">
                    <strong>Total Masuk:</strong> <?= number_format($total_masuk) ?> unit
                </div>
                <div class="col-md-3">
                    <strong>Total Keluar:</strong> <?= number_format($total_keluar) ?> unit
                </div>
            </div>
        </div>
    </div>
</div>

<!-- TABEL LAPORAN LENGKAP -->
<div class="card shadow">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0">
            <i class="fas fa-list"></i> Daftar Barang dengan Detail Stok
        </h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-striped table-hover">
                <thead class="table-primary">
                    <tr>
                        <th width="5%" class="text-center">No</th>
                        <th width="25%">Nama Barang</th>
                        <th width="10%" class="text-center">Satuan</th>
                        <th width="12%" class="text-center">Total Masuk</th>
                        <th width="12%" class="text-center">Total Keluar</th>
                        <th width="12%" class="text-center">Stok Tersedia</th>
                        <th width="10%" class="text-center">Transaksi Masuk</th>
                        <th width="10%" class="text-center">Transaksi Keluar</th>
                        <th width="4%" class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if (mysqli_num_rows($result) > 0) {
                        $no = 1;
                        while ($row = mysqli_fetch_assoc($result)) {
                            $stok = $row['stok_tersedia'];
                            
                            // Tentukan badge status
                            if ($stok == 0) {
                                $badge = '<span class="badge bg-danger">Habis</span>';
                            } elseif ($stok <= 5) {
                                $badge = '<span class="badge bg-warning text-dark">Stok Rendah</span>';
                            } else {
                                $badge = '<span class="badge bg-success">Tersedia</span>';
                            }
                            ?>
                            <tr>
                                <td class="text-center"><?= $no++ ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($row['nama_barang']) ?></strong>
                                    <?php if (!empty($row['keterangan_barang'])): ?>
                                        <br><small class="text-muted"><?= htmlspecialchars($row['keterangan_barang']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center"><?= htmlspecialchars($row['satuan']) ?></td>
                                <td class="text-center">
                                    <span class="text-success">
                                        <i class="fas fa-arrow-down"></i> <?= number_format($row['total_masuk']) ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <span class="text-danger">
                                        <i class="fas fa-arrow-up"></i> <?= number_format($row['total_keluar']) ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <strong class="fs-5"><?= number_format($stok) ?></strong>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-info"><?= number_format($row['jumlah_transaksi_masuk']) ?></span>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-secondary"><?= number_format($row['jumlah_transaksi_keluar']) ?></span>
                                </td>
                                <td class="text-center"><?= $badge ?></td>
                            </tr>
                            <?php
                        }
                    } else {
                        echo '<tr><td colspan="9" class="text-center">Belum ada data barang.</td></tr>';
                    }
                    ?>
                </tbody>
                <tfoot class="table-secondary">
                    <tr>
                        <th colspan="2" class="text-end">TOTAL:</th>
                        <th class="text-center">-</th>
                        <th class="text-center">
                            <strong><?= number_format($total_masuk) ?></strong>
                        </th>
                        <th class="text-center">
                            <strong><?= number_format($total_keluar) ?></strong>
                        </th>
                        <th class="text-center">
                            <strong><?= number_format($total_stok) ?></strong>
                        </th>
                        <th class="text-center">-</th>
                        <th class="text-center">-</th>
                        <th class="text-center">-</th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<!-- FOOTER LAPORAN (untuk print) -->
<div class="row mt-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <p class="mb-0"><strong>Tanggal Laporan:</strong> <?= date('d F Y, H:i:s') ?></p>
                        <p class="mb-0"><strong>Dibuat oleh:</strong> <?= htmlspecialchars($_SESSION['nama']) ?></p>
                    </div>
                    <div class="col-md-6 text-end">
                        <p class="mb-0"><strong>Total Barang:</strong> <?= number_format($total_barang) ?> jenis</p>
                        <p class="mb-0"><strong>Total Stok:</strong> <?= number_format($total_stok) ?> unit</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- INFO BOX -->
<div class="alert alert-info mt-4 no-print">
    <h5><i class="fas fa-info-circle"></i> Penjelasan Laporan:</h5>
    <ul class="mb-0">
        <li><strong>Total Masuk:</strong> Jumlah keseluruhan barang yang pernah masuk untuk jenis barang tersebut</li>
        <li><strong>Total Keluar:</strong> Jumlah keseluruhan barang yang pernah keluar untuk jenis barang tersebut</li>
        <li><strong>Stok Tersedia:</strong> Dihitung dengan rumus: Total Masuk - Total Keluar</li>
        <li><strong>Transaksi Masuk/Keluar:</strong> Menampilkan berapa kali transaksi dilakukan untuk barang tersebut</li>
        <li><strong>Status:</strong> Otomatis ditentukan berdasarkan jumlah stok (Habis / Stok Rendah ≤5 / Tersedia)</li>
    </ul>
</div>

<?php
// Tutup koneksi database
mysqli_close($koneksi);

// Tampilkan footer
require_once '../partials/footer.php';
?>

