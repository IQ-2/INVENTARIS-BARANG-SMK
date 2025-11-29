<?php
/**
 * ================================================
 * HALAMAN DAFTAR BARANG (READ)
 * ================================================
 * Analogi: Ini seperti "buku katalog barang" di gudang.
 * Kita bisa lihat semua barang yang ada.
 * ================================================
 */

// Hubungkan ke database
require_once '../config/koneksi.php';

// Set judul halaman
$judul = "Daftar Barang";

// Mulai tampilan HTML dengan header
require_once '../partials/header.php';
?>

<!-- JUDUL HALAMAN -->
<div class="row mb-3">
    <div class="col-md-8">
        <h2><i class="fas fa-box"></i> Daftar Barang</h2>
    </div>
    <div class="col-md-4 text-end">
        <?php if (isset($_SESSION['user_id'])): ?>
            <!-- HANYA TAMPIL KALAU SUDAH LOGIN -->
            <a href="tambah.php" class="btn btn-success">
                <i class="fas fa-plus"></i> Tambah Barang Baru
            </a>
        <?php else: ?>
            <span class="text-muted">
                <i class="fas fa-info-circle"></i> Login untuk mengelola barang
            </span>
        <?php endif; ?>
    </div>
</div>

<?php
// CEK APAKAH ADA NOTIFIKASI (dari proses tambah/edit/hapus)
if (isset($_GET['status'])) {
    if ($_GET['status'] == 'sukses_tambah') {
        echo '<div class="alert alert-success">Barang baru berhasil ditambahkan!</div>';
    } elseif ($_GET['status'] == 'sukses_edit') {
        echo '<div class="alert alert-info">Data barang berhasil diperbarui!</div>';
    } elseif ($_GET['status'] == 'sukses_hapus') {
        echo '<div class="alert alert-warning">Barang berhasil dihapus!</div>';
    } elseif ($_GET['status'] == 'login_sukses') {
        echo '<div class="alert alert-success">Selamat datang, ' . htmlspecialchars($_SESSION['nama']) . '!</div>';
    }
}
?>

<!-- TABEL DAFTAR BARANG -->
<div class="card shadow">
    <div class="card-body">
        <table class="table table-bordered table-striped table-hover">
            <thead class="table-primary">
                <tr>
                    <th width="5%">No</th>
                    <th width="35%">Nama Barang</th>
                    <th width="15%">Satuan</th>
                    <th width="30%">Keterangan</th>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <!-- Kolom Aksi hanya muncul kalau sudah login -->
                        <th width="15%" class="text-center">Aksi</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php
                // QUERY SQL: Ambil semua data dari tabel barang
                // Seperti bilang ke database: "Tolong ambilkan semua data barang, urutkan dari A-Z"
                $sql = "SELECT * FROM barang ORDER BY nama_barang ASC";
                $result = mysqli_query($koneksi, $sql);

                // CEK APAKAH ADA DATA
                if (mysqli_num_rows($result) > 0) {
                    $no = 1; // Nomor urut

                    // LOOPING: Tampilkan setiap baris data
                    while ($row = mysqli_fetch_assoc($result)) {
                        ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= htmlspecialchars($row['nama_barang']) ?></td>
                            <td><?= htmlspecialchars($row['satuan']) ?></td>
                            <td><?= htmlspecialchars($row['keterangan']) ?></td>
                            <?php if (isset($_SESSION['user_id'])): ?>
                                <!-- Tombol Edit/Hapus hanya muncul kalau sudah login -->
                                <td class="text-center">
                                    <!-- Tombol Edit -->
                                    <a href="edit.php?id=<?= $row['id'] ?>"
                                       class="btn btn-sm btn-warning">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>

                                    <!-- Tombol Hapus dengan konfirmasi JavaScript -->
                                    <a href="hapus.php?id=<?= $row['id'] ?>"
                                       class="btn btn-sm btn-danger"
                                       onclick="return confirm('Yakin ingin menghapus barang ini?')">
                                        <i class="fas fa-trash"></i> Hapus
                                    </a>
                                </td>
                            <?php endif; ?>
                        </tr>
                        <?php
                    }
                } else {
                    // Kalau tidak ada data, tampilkan pesan
                    $colspan = isset($_SESSION['user_id']) ? 5 : 4;
                    echo '<tr><td colspan="' . $colspan . '" class="text-center">Belum ada data barang.</td></tr>';
                }
                ?>
            </tbody>
        </table>
    </div>
</div>

<?php
// Tutup koneksi database
mysqli_close($koneksi);

// Tampilkan footer
require_once '../partials/footer.php';
?>

