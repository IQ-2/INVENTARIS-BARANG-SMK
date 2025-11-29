<?php
/**
 * ================================================
 * HALAMAN TAMBAH BARANG BARU (CREATE)
 * ================================================
 * Analogi: Seperti "formulir pendaftaran barang baru"
 * yang harus diisi sebelum barang bisa masuk ke katalog.
 * ================================================
 */

// CEK LOGIN (MIDDLEWARE)
// Kalau belum login, otomatis di-redirect ke login.php
require_once '../middleware/cek_login.php';

require_once '../config/koneksi.php';
$judul = "Tambah Barang Baru";

// CEK APAKAH FORM SUDAH DI-SUBMIT
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Ambil data dari form dan bersihkan dari spasi berlebih
    $nama_barang = trim($_POST['nama_barang']);
    $satuan = trim($_POST['satuan']);
    $keterangan = trim($_POST['keterangan']);

    // Array untuk menampung error
    $errors = [];

    // VALIDASI: Nama barang tidak boleh kosong
    if (empty($nama_barang)) {
        $errors[] = "Nama barang tidak boleh kosong.";
    }

    // VALIDASI: Satuan tidak boleh kosong
    if (empty($satuan)) {
        $errors[] = "Satuan tidak boleh kosong.";
    }

    // JIKA TIDAK ADA ERROR, LANJUTKAN SIMPAN KE DATABASE
    if (empty($errors)) {

        // QUERY INSERT dengan PREPARED STATEMENT (lebih aman dari SQL Injection)
        // Analogi: Prepared statement seperti "formulir isian titik-titik",
        // kita isi titik-titiknya dengan data yang aman
        $sql = "INSERT INTO barang (nama_barang, satuan, keterangan) VALUES (?, ?, ?)";

        // Siapkan statement
        $stmt = mysqli_prepare($koneksi, $sql);

        // Bind parameter (ikat data ke tanda tanya)
        // "sss" = 3 parameter bertipe String
        mysqli_stmt_bind_param($stmt, "sss", $nama_barang, $satuan, $keterangan);

        // Eksekusi query
        if (mysqli_stmt_execute($stmt)) {
            // Jika berhasil, redirect ke halaman daftar dengan status sukses
            header("Location: index.php?status=sukses_tambah");
            exit();
        } else {
            $errors[] = "Error: " . mysqli_error($koneksi);
        }

        // Tutup statement
        mysqli_stmt_close($stmt);
    }
}

require_once '../partials/header.php';
?>

<!-- JUDUL HALAMAN -->
<div class="row mb-3">
    <div class="col-md-12">
        <h2><i class="fas fa-plus-circle"></i> Tambah Barang Baru</h2>
    </div>
</div>

<!-- TAMPILKAN ERROR JIKA ADA -->
<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<!-- FORM TAMBAH BARANG -->
<div class="card shadow">
    <div class="card-body">
        <form method="POST" action="">

            <!-- Input Nama Barang -->
            <div class="mb-3">
                <label for="nama_barang" class="form-label">Nama Barang <span class="text-danger">*</span></label>
                <input type="text"
                       class="form-control"
                       id="nama_barang"
                       name="nama_barang"
                       value="<?= isset($nama_barang) ? htmlspecialchars($nama_barang) : '' ?>"
                       placeholder="Contoh: Laptop ASUS ROG"
                       required>
            </div>

            <!-- Input Satuan -->
            <div class="mb-3">
                <label for="satuan" class="form-label">Satuan <span class="text-danger">*</span></label>
                <select class="form-select" id="satuan" name="satuan" required>
                    <option value="">-- Pilih Satuan --</option>
                    <option value="pcs">Pcs (Pieces)</option>
                    <option value="unit">Unit</option>
                    <option value="box">Box</option>
                    <option value="pack">Pack</option>
                    <option value="lusin">Lusin</option>
                </select>
            </div>

            <!-- Input Keterangan -->
            <div class="mb-3">
                <label for="keterangan" class="form-label">Keterangan</label>
                <textarea class="form-control"
                          id="keterangan"
                          name="keterangan"
                          rows="3"
                          placeholder="Deskripsi atau catatan tambahan tentang barang..."><?= isset($keterangan) ? htmlspecialchars($keterangan) : '' ?></textarea>
            </div>

            <!-- Tombol Submit -->
            <div class="d-flex justify-content-between">
                <a href="index.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-save"></i> Simpan Barang
                </button>
            </div>

        </form>
    </div>
</div>

<?php
mysqli_close($koneksi);
require_once '../partials/footer.php';
?>

