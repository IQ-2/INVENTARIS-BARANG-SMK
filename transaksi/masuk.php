<?php
/**
 * ================================================
 * HALAMAN TRANSAKSI BARANG MASUK
 * ================================================
 * Analogi: Formulir pencatatan barang yang datang dari supplier.
 * Setiap kali ada barang masuk, kita catat di sini.
 * Stok otomatis bertambah setelah transaksi disimpan.
 * ================================================
 */

// CEK LOGIN (Hanya user yang login yang boleh akses)
require_once '../middleware/cek_login.php';

// Hubungkan ke database
require_once '../config/koneksi.php';

// Set judul halaman
$judul = "Transaksi Barang Masuk";

// Siapkan variabel error & sukses
$errors = [];
$success = false;
$jumlah_sukses = 0; // Untuk notifikasi sukses
$nama_barang_sukses = ""; // Untuk notifikasi sukses

// CEK APAKAH FORM SUDAH DI-SUBMIT
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Ambil data dari form
    $id_barang = intval($_POST['id_barang']); // Konversi ke integer
    $jumlah = intval($_POST['jumlah']); // Konversi ke integer
    $tanggal_masuk = trim($_POST['tanggal_masuk']);
    $keterangan = trim($_POST['keterangan']);

    // VALIDASI INPUT
    if (empty($id_barang) || $id_barang <= 0) {
        $errors[] = "Pilih barang yang akan dicatat masuk.";
    }

    if (empty($jumlah) || $jumlah <= 0) {
        $errors[] = "Jumlah barang harus lebih dari 0.";
    }

    if (empty($tanggal_masuk)) {
        $errors[] = "Tanggal masuk tidak boleh kosong.";
    }

    // CEK APAKAH BARANG ADA DI DATABASE
    if (empty($errors)) {
        $sql_cek = "SELECT id FROM barang WHERE id = ?";
        $stmt_cek = mysqli_prepare($koneksi, $sql_cek);
        mysqli_stmt_bind_param($stmt_cek, "i", $id_barang);
        mysqli_stmt_execute($stmt_cek);
        $result_cek = mysqli_stmt_get_result($stmt_cek);

        if (mysqli_num_rows($result_cek) == 0) {
            $errors[] = "Barang tidak ditemukan di database.";
        }

        mysqli_stmt_close($stmt_cek);
    }

    // JIKA TIDAK ADA ERROR, SIMPAN KE DATABASE
    if (empty($errors)) {

        // QUERY INSERT ke tabel barang_masuk
        // Analogi: "Tulis catatan baru di buku catatan barang masuk"
        $sql = "INSERT INTO barang_masuk (id_barang, jumlah, tanggal_masuk, keterangan) VALUES (?, ?, ?, ?)";
        $stmt = mysqli_prepare($koneksi, $sql);

        // Bind parameter
        // "iiss" = 2 Integer, 2 String
        mysqli_stmt_bind_param($stmt, "iiss", $id_barang, $jumlah, $tanggal_masuk, $keterangan);

        // Eksekusi query
        if (mysqli_stmt_execute($stmt)) {
            // Jika berhasil, set flag sukses
            $success = true;

            // Ambil nama barang untuk ditampilkan di notifikasi
            $sql_barang = "SELECT nama_barang FROM barang WHERE id = ?";
            $stmt_barang = mysqli_prepare($koneksi, $sql_barang);
            mysqli_stmt_bind_param($stmt_barang, "i", $id_barang);
            mysqli_stmt_execute($stmt_barang);
            $result_barang = mysqli_stmt_get_result($stmt_barang);
            $barang = mysqli_fetch_assoc($result_barang);
            $nama_barang = $barang['nama_barang'];
            mysqli_stmt_close($stmt_barang);

            // Simpan nilai untuk notifikasi sukses SEBELUM reset form
            // Penting: Simpan ke variabel terpisah agar bisa digunakan di notifikasi
            $jumlah_sukses = $jumlah; // Simpan nilai integer sebelum di-reset
            $nama_barang_sukses = $nama_barang; // Simpan nama barang sebelum di-reset

            // Reset form (kosongkan semua field)
            $id_barang = "";
            $jumlah = "";
            $tanggal_masuk = date('Y-m-d'); // Set ke hari ini
            $keterangan = "";
            $nama_barang = ""; // Reset nama_barang juga

        } else {
            $errors[] = "Error: " . mysqli_error($koneksi);
        }

        mysqli_stmt_close($stmt);
    }
}

// AMBIL DAFTAR BARANG UNTUK DROPDOWN
// Analogi: "Ambil semua barang dari katalog untuk dipilih"
$sql_barang = "SELECT id, nama_barang FROM barang ORDER BY nama_barang ASC";
$result_barang = mysqli_query($koneksi, $sql_barang);

// Set default tanggal ke hari ini
if (!isset($tanggal_masuk)) {
    $tanggal_masuk = date('Y-m-d');
}

// Mulai tampilan HTML
require_once '../partials/header.php';
?>

<!-- JUDUL HALAMAN -->
<div class="row mb-3">
    <div class="col-md-12">
        <h2><i class="fas fa-arrow-down text-success"></i> Transaksi Barang Masuk</h2>
        <p class="text-muted">Catat barang yang masuk ke gudang</p>
    </div>
</div>

<!-- NOTIFIKASI SUKSES -->
<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle"></i> 
        <strong>Berhasil!</strong> Barang masuk berhasil dicatat. 
        <strong><?= htmlspecialchars($nama_barang_sukses) ?></strong> sebanyak 
        <strong><?= number_format($jumlah_sukses) ?></strong> unit telah ditambahkan ke stok.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- TAMPILKAN ERROR JIKA ADA -->
<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-triangle"></i> <strong>Terjadi Kesalahan:</strong>
        <ul class="mb-0 mt-2">
            <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<!-- FORM TRANSAKSI BARANG MASUK -->
<div class="row">
    <div class="col-md-8">
        <div class="card shadow">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="fas fa-plus-circle"></i> Form Barang Masuk</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">

                    <!-- Pilih Barang -->
                    <div class="mb-3">
                        <label for="id_barang" class="form-label">
                            Pilih Barang <span class="text-danger">*</span>
                        </label>
                        <select class="form-select" id="id_barang" name="id_barang" required>
                            <option value="">-- Pilih Barang --</option>
                            <?php
                            // Tampilkan semua barang di dropdown
                            while ($row = mysqli_fetch_assoc($result_barang)) {
                                $selected = (isset($id_barang) && $id_barang == $row['id']) ? 'selected' : '';
                                echo '<option value="' . $row['id'] . '" ' . $selected . '>';
                                echo htmlspecialchars($row['nama_barang']);
                                echo '</option>';
                            }
                            ?>
                        </select>
                        <small class="form-text text-muted">
                            Pilih barang yang akan dicatat masuk ke gudang.
                        </small>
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
                               placeholder="Contoh: 10"
                               required>
                        <small class="form-text text-muted">
                            Masukkan jumlah barang yang masuk (harus lebih dari 0).
                        </small>
                    </div>

                    <!-- Input Tanggal Masuk -->
                    <div class="mb-3">
                        <label for="tanggal_masuk" class="form-label">
                            Tanggal Masuk <span class="text-danger">*</span>
                        </label>
                        <input type="date"
                               class="form-control"
                               id="tanggal_masuk"
                               name="tanggal_masuk"
                               value="<?= htmlspecialchars($tanggal_masuk) ?>"
                               required>
                        <small class="form-text text-muted">
                            Tanggal barang masuk ke gudang.
                        </small>
                    </div>

                    <!-- Input Keterangan -->
                    <div class="mb-3">
                        <label for="keterangan" class="form-label">Keterangan</label>
                        <textarea class="form-control"
                                  id="keterangan"
                                  name="keterangan"
                                  rows="3"
                                  placeholder="Contoh: Pembelian dari supplier A, Restock, dll"><?= isset($keterangan) ? htmlspecialchars($keterangan) : '' ?></textarea>
                        <small class="form-text text-muted">
                            Catatan tambahan tentang transaksi ini (opsional).
                        </small>
                    </div>

                    <!-- Tombol Submit -->
                    <div class="d-flex justify-content-between">
                        <a href="../barang/index.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Kembali
                        </a>
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-save"></i> Simpan Transaksi Masuk
                        </button>
                    </div>

                </form>
            </div>
        </div>
    </div>

    <!-- SIDEBAR: INFO BOX -->
    <div class="col-md-4">
        <div class="card shadow">
            <div class="card-header bg-info text-white">
                <h6 class="mb-0"><i class="fas fa-info-circle"></i> Informasi</h6>
            </div>
            <div class="card-body">
                <h6>Cara Kerja:</h6>
                <ol class="small">
                    <li>Pilih barang yang akan dicatat masuk</li>
                    <li>Masukkan jumlah barang</li>
                    <li>Pilih tanggal masuk</li>
                    <li>Tambahkan keterangan (opsional)</li>
                    <li>Klik "Simpan Transaksi Masuk"</li>
                </ol>
                <hr>
                <h6>Catatan Penting:</h6>
                <ul class="small mb-0">
                    <li>Transaksi masuk akan <strong>menambah stok</strong> barang</li>
                    <li>Stok akan otomatis ter-update di laporan stok</li>
                    <li>Pastikan jumlah yang diinput sudah benar</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php
// Tutup koneksi database
mysqli_close($koneksi);

// Tampilkan footer
require_once '../partials/footer.php';
?>

