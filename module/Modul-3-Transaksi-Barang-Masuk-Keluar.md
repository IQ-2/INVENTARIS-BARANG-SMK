# **Modul 3: Transaksi Barang Masuk & Barang Keluar**

### Selamat datang kembali, Operator Transaksi Digital! 📥📤

Di Modul 1, kita sudah membuat sistem CRUD barang dan laporan stok. Di Modul 2, kita sudah mengamankan sistem dengan login dan hak akses. Sekarang, saatnya kita membuat **jantung dari sistem inventory**: transaksi barang masuk dan keluar!

Bayangkan gudang fisik: setiap hari ada truk yang datang membawa barang baru (barang masuk), dan setiap hari ada barang yang dikirim ke pelanggan (barang keluar). Tanpa pencatatan yang rapi, kepala gudang akan kebingungan: "Barang ini masuk kapan? Berapa banyak yang sudah keluar hari ini?"

Di modul ini, kita akan membuat sistem pencatatan transaksi yang otomatis meng-update stok. Setiap kali ada barang masuk atau keluar, sistem akan langsung menghitung ulang stok tersedia. Ini adalah inti dari sistem inventory management!

---

## **1. Tujuan yang Jelas & Terukur**

Setelah menyelesaikan modul ini, Anda akan mampu:

- **Membuat form transaksi barang masuk** dengan validasi lengkap.
- **Membuat form transaksi barang keluar** dengan validasi stok tidak boleh minus.
- **Memahami konsep validasi stok** sebelum melakukan transaksi keluar.
- **Menggunakan query INSERT** untuk mencatat transaksi ke database.
- **Mengintegrasikan transaksi dengan laporan stok** yang sudah dibuat di Modul 1.
- **Membuat UI yang user-friendly** dengan dropdown pilihan barang dan validasi real-time.
- **Menghasilkan output konkret** berupa sistem transaksi yang otomatis meng-update stok.

---

## **2. Pengantar Konsep dengan Analogi 🏭**

### **Gudang Fisik vs Sistem Digital**

Bayangkan gudang tradisional dengan dua buku catatan besar:

#### **A. Buku Catatan Barang Masuk (Barang Masuk)**

Setiap kali truk supplier datang, petugas gudang akan:
1. **Cek barang yang datang** → Di sistem: Pilih barang dari dropdown
2. **Hitung jumlah barang** → Di sistem: Input jumlah di form
3. **Catat tanggal masuk** → Di sistem: Input tanggal (default: hari ini)
4. **Tulis keterangan** → Di sistem: Input keterangan (opsional)
5. **Masukkan ke rak** → Di sistem: Otomatis terhitung di stok

**Contoh catatan:**
```
Tanggal: 15 Januari 2024
Barang: Laptop ASUS ROG
Jumlah: 10 unit
Keterangan: Pembelian dari supplier A
```

#### **B. Buku Catatan Barang Keluar (Barang Keluar)**

Setiap kali barang dikirim ke pelanggan, petugas gudang akan:
1. **Cek barang yang akan keluar** → Di sistem: Pilih barang dari dropdown
2. **Cek stok tersedia** → Di sistem: Validasi otomatis (tidak boleh minus!)
3. **Hitung jumlah keluar** → Di sistem: Input jumlah di form
4. **Catat tanggal keluar** → Di sistem: Input tanggal (default: hari ini)
5. **Tulis keterangan** → Di sistem: Input keterangan (opsional)
6. **Keluarkan dari rak** → Di sistem: Otomatis mengurangi stok

**Contoh catatan:**
```
Tanggal: 16 Januari 2024
Barang: Laptop ASUS ROG
Jumlah: 3 unit
Keterangan: Terjual ke pelanggan PT ABC
Stok Sebelumnya: 10 unit
Stok Setelahnya: 7 unit
```

#### **C. Validasi Stok (Sangat Penting!)**

Di gudang fisik, petugas akan cek dulu: "Apakah stok cukup?" sebelum mengeluarkan barang. Di sistem digital, kita harus melakukan hal yang sama!

**Aturan:**
- **Barang Masuk**: Tidak perlu validasi stok (boleh tambah berapa saja)
- **Barang Keluar**: WAJIB cek stok tersedia terlebih dahulu!

**Contoh kasus:**
- Stok Laptop tersedia: 5 unit
- User mau keluarkan: 10 unit
- **Sistem harus tolak!** → Muncul error: "Stok tidak cukup. Stok tersedia: 5 unit"

---

## **3. Struktur Database yang Sudah Ada**

Kita akan menggunakan tabel yang sudah dibuat di Modul 1:

### **Tabel `barang_masuk`**
```sql
CREATE TABLE barang_masuk (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_barang INT NOT NULL,
    jumlah INT NOT NULL,
    tanggal_masuk DATE NOT NULL,
    keterangan TEXT,
    FOREIGN KEY (id_barang) REFERENCES barang(id) ON DELETE CASCADE
);
```

### **Tabel `barang_keluar`**
```sql
CREATE TABLE barang_keluar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_barang INT NOT NULL,
    jumlah INT NOT NULL,
    tanggal_keluar DATE NOT NULL,
    keterangan TEXT,
    FOREIGN KEY (id_barang) REFERENCES barang(id) ON DELETE CASCADE
);
```

---

## **4. Langkah 1: Persiapan Folder Transaksi**

Tambahkan folder `transaksi` ke struktur proyek:

```
stok-barang/
│
├── transaksi/
│   ├── masuk.php
│   └── keluar.php
```

---

## **5. Langkah 2: Membuat Form Barang Masuk**

**File: `transaksi/masuk.php`**

```php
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

            // ⚠️ PENTING: Simpan nilai untuk notifikasi sukses SEBELUM reset form
            // Jika tidak disimpan, variabel akan menjadi string kosong dan menyebabkan error
            // saat digunakan di number_format() di notifikasi sukses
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
```

**Penjelasan untuk Siswa:**

1. **`require_once '../middleware/cek_login.php'`**: Hanya user yang sudah login yang boleh akses halaman ini.
2. **Validasi Input**: Kita cek apakah semua field sudah diisi dengan benar.
3. **Prepared Statement**: Menggunakan prepared statement untuk keamanan (mencegah SQL Injection).
4. **Dropdown Barang**: Mengambil semua barang dari database untuk dipilih user.
5. **Notifikasi Sukses**: Setelah berhasil, tampilkan pesan sukses dengan detail transaksi.

---

## **6. Langkah 3: Membuat Form Barang Keluar (Dengan Validasi Stok)**

**File: `transaksi/keluar.php`**

```php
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
        // ⚠️ PENTING: Gunakan subquery terpisah untuk menghindari Cartesian product
        // Cartesian product terjadi saat LEFT JOIN ke 2 tabel bersamaan dengan multiple rows
        // Contoh masalah: Jika ada 2 transaksi masuk dan 1 transaksi keluar,
        // JOIN bersamaan akan menghasilkan 2×1=2 rows, menyebabkan SUM dihitung double!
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

            // ⚠️ PENTING: Simpan nilai untuk notifikasi sukses SEBELUM reset form
            // Jika tidak disimpan, variabel akan menjadi string kosong/null dan menyebabkan error
            // saat digunakan di number_format() di notifikasi sukses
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
```

**Penjelasan Penting untuk Siswa:**

1. **Validasi Stok**: Sebelum menyimpan transaksi keluar, kita HARUS cek dulu apakah stok cukup.
2. **Query Stok**: Menggunakan query JOIN untuk menghitung stok tersedia (Total Masuk - Total Keluar).
3. **Error Handling**: Jika stok tidak cukup, tampilkan pesan error yang jelas dengan informasi stok tersedia.
4. **Keamanan**: Menggunakan prepared statement untuk mencegah SQL Injection.

---

## **7. Langkah 4: Update Header untuk Menu Transaksi**

Kita perlu menambahkan menu "Transaksi" di navbar. Update file `partials/header.php`:

**File: `partials/header.php` (UPDATE - Tambahkan Menu Transaksi)**

Tambahkan menu transaksi setelah menu "Laporan Stok":

```php
<li class="nav-item">
    <a class="nav-link" href="/stok-barang/laporan/stok.php">
        <i class="fas fa-chart-line"></i> Laporan Stok
    </a>
</li>

<!-- TAMBAHKAN MENU TRANSAKSI (Hanya untuk user yang login) -->
<?php if (isset($_SESSION['user_id'])): ?>
    <li class="nav-item dropdown">
        <a class="nav-link dropdown-toggle" href="#" id="transaksiDropdown" role="button" data-bs-toggle="dropdown">
            <i class="fas fa-exchange-alt"></i> Transaksi
        </a>
        <ul class="dropdown-menu">
            <li>
                <a class="dropdown-item" href="/stok-barang/transaksi/masuk.php">
                    <i class="fas fa-arrow-down text-success"></i> Barang Masuk
                </a>
            </li>
            <li>
                <a class="dropdown-item" href="/stok-barang/transaksi/keluar.php">
                    <i class="fas fa-arrow-up text-danger"></i> Barang Keluar
                </a>
            </li>
        </ul>
    </li>
<?php endif; ?>
```

---

## **8. Diagram Alur Transaksi**

```
┌─────────────────────────────────────────────────────────────┐
│              ALUR TRANSAKSI BARANG MASUK                    │
└─────────────────────────────────────────────────────────────┘

1. USER BUKA HALAMAN transaksi/masuk.php
   ↓
2. ISI FORM (Pilih Barang, Jumlah, Tanggal, Keterangan)
   ↓
3. SUBMIT FORM
   ↓
4. VALIDASI INPUT
   ├─ Barang kosong? → Error
   ├─ Jumlah <= 0? → Error
   └─ Semua valid? → Lanjut
   ↓
5. INSERT ke tabel barang_masuk
   ↓
6. BERHASIL → Tampilkan notifikasi sukses
   ↓
7. STOK OTOMATIS BERTAMBAH (terlihat di laporan stok)

┌─────────────────────────────────────────────────────────────┐
│              ALUR TRANSAKSI BARANG KELUAR                    │
└─────────────────────────────────────────────────────────────┘

1. USER BUKA HALAMAN transaksi/keluar.php
   ↓
2. ISI FORM (Pilih Barang, Jumlah, Tanggal, Keterangan)
   ↓
3. SUBMIT FORM
   ↓
4. VALIDASI INPUT
   ├─ Barang kosong? → Error
   ├─ Jumlah <= 0? → Error
   └─ Semua valid? → Lanjut
   ↓
5. CEK STOK TERSEDIA
   │  Query: SUM(masuk) - SUM(keluar)
   │  ↓
   ├─ Stok < Jumlah? → ERROR: "Stok tidak cukup!"
   └─ Stok >= Jumlah? → Lanjut
   ↓
6. INSERT ke tabel barang_keluar
   ↓
7. BERHASIL → Tampilkan notifikasi sukses
   ↓
8. STOK OTOMATIS BERKURANG (terlihat di laporan stok)
```

---

## **9. Testing Sistem Transaksi**

### **Skenario 1: Transaksi Barang Masuk Berhasil**

1. Login sebagai admin
2. Buka `http://localhost/stok-barang/transaksi/masuk.php`
3. Pilih barang: "Laptop ASUS ROG"
4. Masukkan jumlah: 5
5. Pilih tanggal: hari ini
6. Keterangan: "Restock dari supplier"
7. Klik "Simpan Transaksi Masuk"
8. **Hasil yang diharapkan:**
   - Muncul notifikasi sukses
   - Stok Laptop bertambah 5 unit (cek di laporan stok)

### **Skenario 2: Transaksi Barang Keluar Berhasil**

1. Buka `http://localhost/stok-barang/transaksi/keluar.php`
2. Pilih barang: "Laptop ASUS ROG" (stok tersedia: misalnya 12 unit)
3. Masukkan jumlah: 3
4. Pilih tanggal: hari ini
5. Keterangan: "Terjual ke pelanggan"
6. Klik "Simpan Transaksi Keluar"
7. **Hasil yang diharapkan:**
   - Muncul notifikasi sukses
   - Stok Laptop berkurang menjadi 9 unit

### **Skenario 3: Transaksi Barang Keluar Gagal (Stok Tidak Cukup)**

1. Buka halaman barang keluar
2. Pilih barang yang stoknya rendah (misalnya: 2 unit)
3. Masukkan jumlah: 10 unit
4. Klik "Simpan Transaksi Keluar"
5. **Hasil yang diharapkan:**
   - Muncul error: "Stok tidak cukup! Stok tersedia: 2 unit. Anda ingin mengeluarkan: 10 unit."
   - Transaksi tidak tersimpan

### **Skenario 4: Akses Tanpa Login**

1. Logout terlebih dahulu
2. Coba akses: `http://localhost/stok-barang/transaksi/masuk.php`
3. **Hasil yang diharapkan:**
   - Otomatis di-redirect ke login.php
   - Muncul pesan: "Anda harus login terlebih dahulu..."

---

## **10. Penjelasan Query Validasi Stok**

### **⚠️ PENTING: Hindari Cartesian Product!**

Query untuk menghitung stok tersedia menggunakan **subquery terpisah** untuk menghindari masalah Cartesian product:

```sql
SELECT
    COALESCE((SELECT SUM(jumlah) FROM barang_masuk WHERE id_barang = ?), 0) - 
    COALESCE((SELECT SUM(jumlah) FROM barang_keluar WHERE id_barang = ?), 0) AS stok_tersedia
```

**Kenapa tidak menggunakan LEFT JOIN bersamaan?**

**❌ Query SALAH (menggunakan LEFT JOIN bersamaan):**
```sql
SELECT
    COALESCE(SUM(bm.jumlah), 0) - COALESCE(SUM(bk.jumlah), 0) AS stok_tersedia
FROM barang b
LEFT JOIN barang_masuk bm ON b.id = bm.id_barang
LEFT JOIN barang_keluar bk ON b.id = bk.id_barang
WHERE b.id = ?
GROUP BY b.id
```

**Masalah Cartesian Product:**
- Jika ada **2 transaksi masuk** (10 + 5 = 15 unit) dan **1 transaksi keluar** (8 unit)
- LEFT JOIN bersamaan akan menghasilkan: **2 rows × 1 row = 2 rows**
- `SUM(bm.jumlah)` akan menghitung: **10 + 5 + 10 + 5 = 30** (SALAH! Seharusnya 15)
- Stok = **30 - 8 = 22** (SALAH! Seharusnya 15 - 8 = 7)

**✅ Query BENAR (menggunakan subquery terpisah):**
- Setiap subquery menghitung SUM secara terpisah
- Tidak ada Cartesian product
- Hasil akurat: **15 - 8 = 7** ✓

**Penjelasan:**
- `(SELECT SUM(jumlah) FROM barang_masuk WHERE id_barang = ?)`: Hitung SUM transaksi masuk secara terpisah
- `(SELECT SUM(jumlah) FROM barang_keluar WHERE id_barang = ?)`: Hitung SUM transaksi keluar secara terpisah
- `COALESCE(..., 0)`: Jika NULL (belum ada transaksi), ganti dengan 0
- `stok_tersedia = masuk - keluar`: Hitung selisihnya

---

## **11. Catatan Penting: Penggunaan number_format()**

### **⚠️ Error yang Sering Terjadi**

Saat menggunakan `number_format()` di notifikasi sukses setelah reset form, sering terjadi error:

```
Fatal error: Uncaught TypeError: number_format(): Argument #1 ($num) must be of type float, string given
```

### **Penyebab Error**

Error ini terjadi karena variabel yang digunakan di `number_format()` sudah di-reset menjadi string kosong (`""`) atau `null` sebelum digunakan di notifikasi sukses.

**Contoh Kode yang SALAH:**
```php
// Setelah query berhasil
$success = true;
$jumlah = ""; // Reset form
$nama_barang = ""; // Reset form

// Di HTML, akan error karena $jumlah sudah string kosong
<?= number_format($jumlah) ?> // ❌ ERROR!
```

### **Solusi yang Benar**

Simpan nilai ke variabel terpisah **SEBELUM** reset form:

```php
// Setelah query berhasil
$success = true;

// ⚠️ PENTING: Simpan nilai SEBELUM reset form
$jumlah_sukses = $jumlah; // Simpan nilai integer
$nama_barang_sukses = $nama_barang; // Simpan nama barang

// Baru reset form
$jumlah = "";
$nama_barang = "";

// Di HTML, gunakan variabel yang sudah disimpan
<?= number_format($jumlah_sukses) ?> // ✅ AMAN!
```

### **Aturan Penting**

1. **Selalu simpan nilai ke variabel terpisah** jika akan digunakan setelah reset form
2. **Pastikan nilai yang dikirim ke `number_format()` adalah numeric** (integer atau float)
3. **Jangan reset variabel** yang masih akan digunakan di notifikasi atau tampilan

### **Contoh Implementasi yang Benar**

**File: transaksi/masuk.php**
```php
// Di awal file, inisialisasi variabel
$jumlah_sukses = 0;
$nama_barang_sukses = "";

// Setelah query berhasil
if (mysqli_stmt_execute($stmt)) {
    $success = true;
    
    // Ambil nama barang
    // ... query untuk ambil nama barang ...
    $nama_barang = $barang['nama_barang'];
    
    // Simpan nilai SEBELUM reset
    $jumlah_sukses = $jumlah;
    $nama_barang_sukses = $nama_barang;
    
    // Reset form
    $jumlah = "";
    $nama_barang = "";
}
```

**Di HTML:**
```php
<?php if ($success): ?>
    <div class="alert alert-success">
        Barang <strong><?= htmlspecialchars($nama_barang_sukses) ?></strong> 
        sebanyak <strong><?= number_format($jumlah_sukses) ?></strong> unit.
    </div>
<?php endif; ?>
```

---

## **12. Tantangan Mikro**

### **Tantangan #1: Tampilkan Stok Real-Time**

Tambahkan JavaScript/AJAX di form barang keluar agar saat user memilih barang, stok tersedia langsung muncul tanpa perlu submit form.

**Hint:** Buat file `ajax/cek_stok.php` yang return JSON, lalu panggil via JavaScript saat dropdown berubah.

### **Tantangan #2: History Transaksi**

Buat halaman `transaksi/history.php` yang menampilkan:
- Daftar semua transaksi masuk (dengan nama barang)
- Daftar semua transaksi keluar (dengan nama barang)
- Filter berdasarkan tanggal
- Pagination (10 transaksi per halaman)

### **Tantangan #3: Validasi Tanggal**

Tambahkan validasi:
- Tanggal masuk tidak boleh lebih dari hari ini (tidak boleh tanggal masa depan)
- Tanggal keluar tidak boleh lebih dari hari ini
- Tanggal keluar tidak boleh lebih awal dari tanggal masuk pertama kali barang tersebut masuk

---

## **12. Kesimpulan Modul 3**

Selamat! Anda telah berhasil membuat sistem transaksi barang masuk dan keluar. Kini Anda memahami:

✅ Cara membuat form transaksi dengan validasi lengkap
✅ Implementasi validasi stok sebelum transaksi keluar
✅ Query JOIN untuk menghitung stok tersedia
✅ Insert data ke tabel transaksi dengan prepared statement
✅ Integrasi transaksi dengan sistem login dan hak akses
✅ UI yang user-friendly dengan Bootstrap

### **Lanjut ke Modul 4:**

Di modul selanjutnya, kita akan membuat **Dashboard Admin** yang menampilkan ringkasan statistik lengkap dan **Laporan Stok Final** dengan detail transaksi. Ini akan membuat sistem kita semakin profesional dan mudah digunakan!

**Sistem transaksi sudah berjalan dengan baik! Ayo lanjutkan ke dashboard! 🚀**


