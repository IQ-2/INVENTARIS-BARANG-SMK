<?php
/**
 * ================================================
 * HALAMAN TRANSAKSI BARANG KELUAR
 * ================================================
 * Analogi: Formulir pencatatan barang yang keluar dari gudang.
 * Setiap kali ada barang keluar (terjual/dikirim), kita catat di sini.
 * 
 * PENTING: Sebelum menyimpan, kita HARUS cek dulu apakah stok cukup!
 * Stok tidak boleh minus!
 * ================================================
 */

// CEK LOGIN (Hanya user yang login yang boleh akses)
require_once '../middleware/cek_login.php';

// Hubungkan ke database
require_once '../config/koneksi.php';

// Set judul halaman
$judul = "Transaksi Barang Keluar";

// Siapkan variabel error & sukses
$errors = [];
$success = false;
$stok_tersedia = null; // Untuk menampilkan stok saat validasi
$jumlah_sukses = 0; // Untuk notifikasi sukses
$nama_barang_sukses = ""; // Untuk notifikasi sukses
$stok_setelah_sukses = 0; // Untuk notifikasi sukses

// CEK APAKAH FORM SUDAH DI-SUBMIT
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Ambil data dari form
    $id_barang = intval($_POST['id_barang']);
    $jumlah = intval($_POST['jumlah']);
    $tanggal_keluar = trim($_POST['tanggal_keluar']);
    $keterangan = trim($_POST['keterangan']);

    // VALIDASI INPUT
    if (empty($id_barang) || $id_barang <= 0) {
        $errors[] = "Pilih barang yang akan dicatat keluar.";
    }

    if (empty($jumlah) || $jumlah <= 0) {
        $errors[] = "Jumlah barang harus lebih dari 0.";
    }

    if (empty($tanggal_keluar)) {
        $errors[] = "Tanggal keluar tidak boleh kosong.";
    }

    // CEK APAKAH BARANG ADA DI DATABASE
    if (empty($errors)) {
        $sql_cek = "SELECT id, nama_barang FROM barang WHERE id = ?";
        $stmt_cek = mysqli_prepare($koneksi, $sql_cek);
        mysqli_stmt_bind_param($stmt_cek, "i", $id_barang);
        mysqli_stmt_execute($stmt_cek);
        $result_cek = mysqli_stmt_get_result($stmt_cek);

        if (mysqli_num_rows($result_cek) == 0) {
            $errors[] = "Barang tidak ditemukan di database.";
        } else {
            $barang_info = mysqli_fetch_assoc($result_cek);
            $nama_barang = $barang_info['nama_barang'];
        }

        mysqli_stmt_close($stmt_cek);
    }

    // VALIDASI STOK TERSEDIA (SANGAT PENTING!)
    // Analogi: "Cek dulu apakah stok cukup sebelum mengeluarkan barang"
    if (empty($errors)) {

        // QUERY: Hitung stok tersedia untuk barang ini
        // Rumus: Stok = Total Masuk - Total Keluar
        // PENTING: Gunakan subquery terpisah untuk menghindari Cartesian product
        // yang menyebabkan perhitungan SUM menjadi salah saat ada multiple rows
        $sql_stok = "
            SELECT
                COALESCE((SELECT SUM(jumlah) FROM barang_masuk WHERE id_barang = ?), 0) - 
                COALESCE((SELECT SUM(jumlah) FROM barang_keluar WHERE id_barang = ?), 0) AS stok_tersedia
        ";

        $stmt_stok = mysqli_prepare($koneksi, $sql_stok);
        mysqli_stmt_bind_param($stmt_stok, "ii", $id_barang, $id_barang); // Bind 2 kali untuk 2 subquery
        mysqli_stmt_execute($stmt_stok);
        $result_stok = mysqli_stmt_get_result($stmt_stok);
        $row_stok = mysqli_fetch_assoc($result_stok);
        $stok_tersedia = intval($row_stok['stok_tersedia']);
        mysqli_stmt_close($stmt_stok);

        // CEK APAKAH STOK CUKUP
        if ($stok_tersedia < $jumlah) {
            $errors[] = "Stok tidak cukup! Stok tersedia: <strong>" . number_format($stok_tersedia) . "</strong> unit. Anda ingin mengeluarkan: <strong>" . number_format($jumlah) . "</strong> unit.";
        }
    }

    // JIKA TIDAK ADA ERROR, SIMPAN KE DATABASE
    if (empty($errors)) {

        // QUERY INSERT ke tabel barang_keluar
        // Analogi: "Tulis catatan baru di buku catatan barang keluar"
        $sql = "INSERT INTO barang_keluar (id_barang, jumlah, tanggal_keluar, keterangan) VALUES (?, ?, ?, ?)";
        $stmt = mysqli_prepare($koneksi, $sql);

        // Bind parameter
        mysqli_stmt_bind_param($stmt, "iiss", $id_barang, $jumlah, $tanggal_keluar, $keterangan);

        // Eksekusi query
        if (mysqli_stmt_execute($stmt)) {
            // Jika berhasil, set flag sukses
            $success = true;

            // Hitung stok setelah transaksi
            $stok_setelah = $stok_tersedia - $jumlah;

            // Simpan nilai untuk notifikasi sukses SEBELUM reset form
            // Penting: Simpan ke variabel terpisah agar bisa digunakan di notifikasi
            $jumlah_sukses = $jumlah; // Simpan nilai integer sebelum di-reset
            $nama_barang_sukses = $nama_barang; // Simpan nama barang sebelum di-reset
            $stok_setelah_sukses = $stok_setelah; // Simpan stok setelah transaksi sebelum di-reset

            // Reset form
            $id_barang = "";
            $jumlah = "";
            $tanggal_keluar = date('Y-m-d');
            $keterangan = "";
            $stok_tersedia = null;
            $nama_barang = ""; // Reset nama_barang juga

        } else {
            $errors[] = "Error: " . mysqli_error($koneksi);
        }

        mysqli_stmt_close($stmt);
    }
}

// AMBIL DAFTAR BARANG UNTUK DROPDOWN
$sql_barang = "SELECT id, nama_barang FROM barang ORDER BY nama_barang ASC";
$result_barang = mysqli_query($koneksi, $sql_barang);

// Set default tanggal ke hari ini
if (!isset($tanggal_keluar)) {
    $tanggal_keluar = date('Y-m-d');
}

// Mulai tampilan HTML
require_once '../partials/header.php';
?>

<!-- JUDUL HALAMAN -->
<div class="row mb-3">
    <div class="col-md-12">
        <h2><i class="fas fa-arrow-up text-danger"></i> Transaksi Barang Keluar</h2>
        <p class="text-muted">Catat barang yang keluar dari gudang (terjual/dikirim)</p>
    </div>
</div>

<!-- NOTIFIKASI SUKSES -->
<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle"></i> 
        <strong>Berhasil!</strong> Barang keluar berhasil dicatat. 
        <strong><?= htmlspecialchars($nama_barang_sukses) ?></strong> sebanyak 
        <strong><?= number_format($jumlah_sukses) ?></strong> unit telah dikurangi dari stok.
        <br>
        <small>Stok setelah transaksi: <strong><?= number_format($stok_setelah_sukses) ?></strong> unit</small>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- TAMPILKAN ERROR JIKA ADA -->
<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-triangle"></i> <strong>Terjadi Kesalahan:</strong>
        <ul class="mb-0 mt-2">
            <?php foreach ($errors as $error): ?>
                <li><?= $error ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<!-- FORM TRANSAKSI BARANG KELUAR -->
<div class="row">
    <div class="col-md-8">
        <div class="card shadow">
            <div class="card-header bg-danger text-white">
                <h5 class="mb-0"><i class="fas fa-minus-circle"></i> Form Barang Keluar</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="" id="formKeluar">

                    <!-- Pilih Barang -->
                    <div class="mb-3">
                        <label for="id_barang" class="form-label">
                            Pilih Barang <span class="text-danger">*</span>
                        </label>
                        <select class="form-select" id="id_barang" name="id_barang" required>
                            <option value="">-- Pilih Barang --</option>
                            <?php
                            mysqli_data_seek($result_barang, 0); // Reset pointer
                            while ($row = mysqli_fetch_assoc($result_barang)) {
                                $selected = (isset($id_barang) && $id_barang == $row['id']) ? 'selected' : '';
                                echo '<option value="' . $row['id'] . '" ' . $selected . '>';
                                echo htmlspecialchars($row['nama_barang']);
                                echo '</option>';
                            }
                            ?>
                        </select>
                        <small class="form-text text-muted">
                            Pilih barang yang akan dicatat keluar dari gudang.
                        </small>
                    </div>

                    <!-- Info Stok Tersedia (akan diisi via JavaScript) -->
                    <div class="mb-3" id="infoStok" style="display: none;">
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> 
                            <strong>Stok Tersedia:</strong> <span id="stokTersedia">0</span> unit
                        </div>
                    </div>

                    <!-- Input Jumlah -->
                    <div class="mb-3">
                        <label for="jumlah" class="form-label">
                            Jumlah Barang <span class="text-danger">*</span>
                        </label>
                        <input type="number"
                               class="form-control"
                               id="jumlah"
                               name="jumlah"
                               min="1"
                               value="<?= isset($jumlah) ? htmlspecialchars($jumlah) : '' ?>"
                               placeholder="Contoh: 5"
                               required>
                        <small class="form-text text-muted">
                            Masukkan jumlah barang yang keluar (harus lebih dari 0 dan tidak melebihi stok).
                        </small>
                    </div>

                    <!-- Input Tanggal Keluar -->
                    <div class="mb-3">
                        <label for="tanggal_keluar" class="form-label">
                            Tanggal Keluar <span class="text-danger">*</span>
                        </label>
                        <input type="date"
                               class="form-control"
                               id="tanggal_keluar"
                               name="tanggal_keluar"
                               value="<?= htmlspecialchars($tanggal_keluar) ?>"
                               required>
                        <small class="form-text text-muted">
                            Tanggal barang keluar dari gudang.
                        </small>
                    </div>

                    <!-- Input Keterangan -->
                    <div class="mb-3">
                        <label for="keterangan" class="form-label">Keterangan</label>
                        <textarea class="form-control"
                                  id="keterangan"
                                  name="keterangan"
                                  rows="3"
                                  placeholder="Contoh: Terjual ke pelanggan PT ABC, Dikirim ke cabang, dll"><?= isset($keterangan) ? htmlspecialchars($keterangan) : '' ?></textarea>
                        <small class="form-text text-muted">
                            Catatan tambahan tentang transaksi ini (opsional).
                        </small>
                    </div>

                    <!-- Tombol Submit -->
                    <div class="d-flex justify-content-between">
                        <a href="../barang/index.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Kembali
                        </a>
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-save"></i> Simpan Transaksi Keluar
                        </button>
                    </div>

                </form>
            </div>
        </div>
    </div>

    <!-- SIDEBAR: INFO BOX -->
    <div class="col-md-4">
        <div class="card shadow">
            <div class="card-header bg-warning text-dark">
                <h6 class="mb-0"><i class="fas fa-exclamation-triangle"></i> Peringatan</h6>
            </div>
            <div class="card-body">
                <h6>Validasi Stok:</h6>
                <ul class="small mb-3">
                    <li>Sistem akan <strong>otomatis mengecek stok</strong> sebelum menyimpan</li>
                    <li>Jika stok tidak cukup, transaksi akan <strong>ditolak</strong></li>
                    <li>Stok tidak boleh minus!</li>
                </ul>
                <hr>
                <h6>Cara Kerja:</h6>
                <ol class="small mb-0">
                    <li>Pilih barang yang akan keluar</li>
                    <li>Lihat stok tersedia (akan muncul otomatis)</li>
                    <li>Masukkan jumlah (tidak boleh melebihi stok)</li>
                    <li>Pilih tanggal keluar</li>
                    <li>Tambahkan keterangan (opsional)</li>
                    <li>Klik "Simpan Transaksi Keluar"</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript untuk cek stok real-time (opsional, bisa ditambahkan nanti) -->
<script>
// Script ini bisa dikembangkan untuk cek stok via AJAX saat user pilih barang
// Untuk sekarang, validasi dilakukan di server-side (PHP)
</script>

<?php
// Tutup koneksi database
mysqli_close($koneksi);

// Tampilkan footer
require_once '../partials/footer.php';
?>

