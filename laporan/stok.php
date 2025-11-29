<?php
/**
 * ================================================
 * LAPORAN STOK DINAMIS
 * ================================================
 * Analogi: Seperti "buku laporan kepala gudang"
 * yang menghitung berapa stok tersisa untuk setiap barang.
 *
 * Rumus: STOK = TOTAL MASUK - TOTAL KELUAR
 * ================================================
 */

require_once '../config/koneksi.php';
$judul = "Laporan Stok Barang";
require_once '../partials/header.php';
?>

<div class="row mb-3">
    <div class="col-md-12">
        <h2><i class="fas fa-chart-line"></i> Laporan Stok Barang Real-Time</h2>
        <p class="text-muted">Data dihitung otomatis berdasarkan transaksi masuk dan keluar.</p>
    </div>
</div>

<div class="card shadow">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-striped table-hover">
                <thead class="table-success">
                    <tr>
                        <th width="5%">No</th>
                        <th width="30%">Nama Barang</th>
                        <th width="10%">Satuan</th>
                        <th width="15%" class="text-center">Total Masuk</th>
                        <th width="15%" class="text-center">Total Keluar</th>
                        <th width="15%" class="text-center">Stok Tersedia</th>
                        <th width="10%" class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    /**
                     * QUERY SQL DENGAN SUBQUERY TERPISAH
                     *
                     * Penjelasan:
                     * 1. Menggunakan subquery terpisah untuk menghitung SUM dari masing-masing tabel
                     * 2. Menghindari Cartesian product yang terjadi saat LEFT JOIN ke 2 tabel bersamaan
                     * 3. Cartesian product menyebabkan SUM dihitung berkali-kali jika ada multiple rows
                     * 
                     * Contoh masalah Cartesian product:
                     * - Barang masuk: 2 transaksi (10 + 5 = 15 unit)
                     * - Barang keluar: 1 transaksi (8 unit)
                     * - Dengan JOIN bersamaan: 2 rows × 1 row = 2 rows hasil
                     * - SUM(bm.jumlah) akan menghitung 10 + 5 + 10 + 5 = 30 (SALAH!)
                     * - Dengan subquery terpisah: SUM dihitung sekali per tabel = 15 (BENAR!)
                     */
                    $sql = "
                        SELECT
                            b.id,
                            b.nama_barang,
                            b.satuan,
                            COALESCE((SELECT SUM(jumlah) FROM barang_masuk WHERE id_barang = b.id), 0) AS total_masuk,
                            COALESCE((SELECT SUM(jumlah) FROM barang_keluar WHERE id_barang = b.id), 0) AS total_keluar,
                            COALESCE((SELECT SUM(jumlah) FROM barang_masuk WHERE id_barang = b.id), 0) - 
                            COALESCE((SELECT SUM(jumlah) FROM barang_keluar WHERE id_barang = b.id), 0) AS stok_tersedia
                        FROM barang b
                        ORDER BY b.nama_barang ASC
                    ";

                    $result = mysqli_query($koneksi, $sql);

                    if (mysqli_num_rows($result) > 0) {
                        $no = 1;

                        while ($row = mysqli_fetch_assoc($result)) {
                            $stok = $row['stok_tersedia'];

                            // Tentukan badge status berdasarkan stok
                            if ($stok == 0) {
                                $badge = '<span class="badge bg-danger">Habis</span>';
                            } elseif ($stok <= 5) {
                                $badge = '<span class="badge bg-warning text-dark">Stok Rendah</span>';
                            } else {
                                $badge = '<span class="badge bg-success">Tersedia</span>';
                            }
                            ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= htmlspecialchars($row['nama_barang']) ?></td>
                                <td><?= htmlspecialchars($row['satuan']) ?></td>
                                <td class="text-center"><?= number_format($row['total_masuk']) ?></td>
                                <td class="text-center"><?= number_format($row['total_keluar']) ?></td>
                                <td class="text-center">
                                    <strong><?= number_format($stok) ?></strong>
                                </td>
                                <td class="text-center"><?= $badge ?></td>
                            </tr>
                            <?php
                        }
                    } else {
                        echo '<tr><td colspan="7" class="text-center">Belum ada data barang.</td></tr>';
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- INFO BOX -->
<div class="alert alert-info mt-4">
    <h5><i class="fas fa-info-circle"></i> Cara Kerja Laporan Ini:</h5>
    <ul>
        <li><strong>Total Masuk:</strong> Dijumlahkan dari semua transaksi di tabel <code>barang_masuk</code></li>
        <li><strong>Total Keluar:</strong> Dijumlahkan dari semua transaksi di tabel <code>barang_keluar</code></li>
        <li><strong>Stok Tersedia:</strong> Dihitung dengan rumus: Total Masuk - Total Keluar</li>
        <li><strong>Status:</strong> Otomatis berubah berdasarkan jumlah stok (Habis / Stok Rendah / Tersedia)</li>
    </ul>
</div>

<?php
mysqli_close($koneksi);
require_once '../partials/footer.php';
?>

