<?php
/**
 * ================================================
 * HALAMAN EDIT BARANG (UPDATE)
 * ================================================
 * Analogi: Seperti "formulir perubahan data barang"
 * yang sudah terisi dengan data lama, siap diubah.
 * ================================================
 */

// CEK LOGIN (MIDDLEWARE)
require_once '../middleware/cek_login.php';

require_once '../config/koneksi.php';
$judul = "Edit Data Barang";

// CEK APAKAH ADA ID DI URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$id = intval($_GET['id']); // Konversi ke integer untuk keamanan

// AMBIL DATA BARANG BERDASARKAN ID
$sql = "SELECT * FROM barang WHERE id = ?";
$stmt = mysqli_prepare($koneksi, $sql);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// Jika data tidak ditemukan, redirect
if (mysqli_num_rows($result) == 0) {
    header("Location: index.php");
    exit();
}

$barang = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

// PROSES FORM JIKA DI-SUBMIT
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $nama_barang = trim($_POST['nama_barang']);
    $satuan = trim($_POST['satuan']);
    $keterangan = trim($_POST['keterangan']);

    $errors = [];

    if (empty($nama_barang)) {
        $errors[] = "Nama barang tidak boleh kosong.";
    }

    if (empty($satuan)) {
        $errors[] = "Satuan tidak boleh kosong.";
    }

    // JIKA TIDAK ADA ERROR, UPDATE DATA
    if (empty($errors)) {

        // QUERY UPDATE
        // Analogi: "Ganti data barang dengan ID tertentu dengan data baru ini"
        $sql = "UPDATE barang SET nama_barang = ?, satuan = ?, keterangan = ? WHERE id = ?";
        $stmt = mysqli_prepare($koneksi, $sql);

        // "sssi" = 3 String, 1 Integer
        mysqli_stmt_bind_param($stmt, "sssi", $nama_barang, $satuan, $keterangan, $id);

        if (mysqli_stmt_execute($stmt)) {
            header("Location: index.php?status=sukses_edit");
            exit();
        } else {
            $errors[] = "Error: " . mysqli_error($koneksi);
        }

        mysqli_stmt_close($stmt);
    }

} else {
    // Jika belum submit, isi form dengan data lama
    $nama_barang = $barang['nama_barang'];
    $satuan = $barang['satuan'];
    $keterangan = $barang['keterangan'];
}

require_once '../partials/header.php';
?>

<div class="row mb-3">
    <div class="col-md-12">
        <h2><i class="fas fa-edit"></i> Edit Data Barang</h2>
    </div>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card shadow">
    <div class="card-body">
        <form method="POST" action="">

            <div class="mb-3">
                <label for="nama_barang" class="form-label">Nama Barang <span class="text-danger">*</span></label>
                <input type="text"
                       class="form-control"
                       id="nama_barang"
                       name="nama_barang"
                       value="<?= htmlspecialchars($nama_barang) ?>"
                       required>
            </div>

            <div class="mb-3">
                <label for="satuan" class="form-label">Satuan <span class="text-danger">*</span></label>
                <select class="form-select" id="satuan" name="satuan" required>
                    <option value="">-- Pilih Satuan --</option>
                    <option value="pcs" <?= $satuan == 'pcs' ? 'selected' : '' ?>>Pcs (Pieces)</option>
                    <option value="unit" <?= $satuan == 'unit' ? 'selected' : '' ?>>Unit</option>
                    <option value="box" <?= $satuan == 'box' ? 'selected' : '' ?>>Box</option>
                    <option value="pack" <?= $satuan == 'pack' ? 'selected' : '' ?>>Pack</option>
                    <option value="lusin" <?= $satuan == 'lusin' ? 'selected' : '' ?>>Lusin</option>
                </select>
            </div>

            <div class="mb-3">
                <label for="keterangan" class="form-label">Keterangan</label>
                <textarea class="form-control"
                          id="keterangan"
                          name="keterangan"
                          rows="3"><?= htmlspecialchars($keterangan) ?></textarea>
            </div>

            <div class="d-flex justify-content-between">
                <a href="index.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Perbarui Data
                </button>
            </div>

        </form>
    </div>
</div>

<?php
mysqli_close($koneksi);
require_once '../partials/footer.php';
?>

