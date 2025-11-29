# **Modul 1: CRUD Barang & Laporan Stok Dinamis**

### Selamat datang, Manajer Gudang Digital! 📦

Bayangkan Anda adalah kepala gudang sebuah toko elektronik. Setiap hari, barang masuk dan keluar. Tanpa sistem pencatatan yang baik, Anda akan kebingungan: "Apakah laptop masih ada stoknya? Berapa banyak mouse yang tersisa?"

Di modul pertama ini, kita akan membangun **fondasi sistem stok barang**. Anda akan belajar cara mencatat semua barang yang ada di gudang (CREATE), melihat daftar barang (READ), mengubah informasi barang (UPDATE), dan menghapus barang yang sudah tidak dijual (DELETE). Ini adalah inti dari CRUD—empat operasi fundamental dalam pengelolaan data.

Lebih dari itu, kita juga akan membuat **laporan stok dinamis**—sebuah halaman yang menghitung berapa banyak stok tersisa untuk setiap barang berdasarkan transaksi masuk dan keluar. Ini adalah jantung dari sistem inventory!

---

## **1. Tujuan yang Jelas & Terukur**

Setelah menyelesaikan modul ini, Anda akan mampu:

- **Membuat database MySQL** untuk sistem stok barang dengan 4 tabel utama.
- **Memahami dan mengimplementasikan CRUD** (Create, Read, Update, Delete) untuk data barang.
- **Menggunakan query JOIN** untuk menggabungkan data dari beberapa tabel.
- **Menghitung stok dinamis** menggunakan fungsi agregat SQL (SUM).
- **Membuat UI yang responsif** menggunakan Bootstrap 5 CDN.
- **Menghasilkan output konkret** berupa sistem manajemen barang yang berfungsi penuh dengan laporan stok real-time.

---

## **2. Pengantar Konsep dengan Analogi 🏪**

### **Gudang Fisik vs Gudang Digital**

Bayangkan gudang tradisional:

- **Rak Barang**: Di gudang, Anda punya rak-rak untuk menyimpan barang. Di sistem digital, ini adalah **tabel `barang`**.
- **Buku Catatan Masuk**: Setiap kali barang datang dari supplier, Anda mencatatnya di buku khusus. Ini adalah **tabel `barang_masuk`**.
- **Buku Catatan Keluar**: Setiap kali barang dijual, Anda mencatatnya di buku lain. Ini adalah **tabel `barang_keluar`**.
- **Laporan Stok**: Di akhir hari, Anda menghitung: `Stok Sekarang = Total Masuk - Total Keluar`. Ini yang akan kita buat secara otomatis dengan SQL!

Perbedaan utamanya? Di gudang digital, semua perhitungan dilakukan dalam hitungan milidetik, dan Anda bisa mengaksesnya dari mana saja!

---

## **3. Persiapan: Struktur Folder Proyek**

Sebelum coding, mari kita siapkan struktur folder yang rapi. Buat struktur berikut di dalam folder `htdocs/stok-barang/`:

```
stok-barang/
│
├── config/
│   └── koneksi.php
│
├── barang/
│   ├── index.php
│   ├── tambah.php
│   ├── edit.php
│   └── hapus.php
│
├── laporan/
│   └── stok.php
│
├── partials/
│   ├── header.php
│   └── footer.php
│
├── database.sql
└── index.php
```

---

## **4. Langkah 1: Membuat Database & Tabel**

### **4.1. Buka phpMyAdmin**

1. Pastikan XAMPP sudah berjalan (Apache + MySQL).
2. Buka browser, ketik `http://localhost/phpmyadmin`.
3. Klik tab **SQL** di bagian atas.

### **4.2. Copy & Paste Script SQL Berikut**

Buat file `database.sql` di folder proyek Anda, lalu salin kode berikut:

```sql
-- ================================================
-- DATABASE SISTEM STOK BARANG SMK
-- ================================================
-- Hapus database jika sudah ada (hati-hati di production!)
DROP DATABASE IF EXISTS stok_barang_smk;

-- Buat database baru
CREATE DATABASE stok_barang_smk;

-- Gunakan database yang baru dibuat
USE stok_barang_smk;

-- ================================================
-- TABEL 1: BARANG
-- Seperti "Daftar Master Barang" di gudang
-- ================================================
CREATE TABLE barang (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_barang VARCHAR(100) NOT NULL,
    satuan VARCHAR(20) DEFAULT 'pcs',
    keterangan TEXT,
    tanggal_dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ================================================
-- TABEL 2: BARANG MASUK
-- Seperti "Buku Catatan Barang Datang dari Supplier"
-- ================================================
CREATE TABLE barang_masuk (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_barang INT NOT NULL,
    jumlah INT NOT NULL,
    tanggal_masuk DATE NOT NULL,
    keterangan TEXT,
    FOREIGN KEY (id_barang) REFERENCES barang(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ================================================
-- TABEL 3: BARANG KELUAR
-- Seperti "Buku Catatan Barang Terjual/Keluar"
-- ================================================
CREATE TABLE barang_keluar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_barang INT NOT NULL,
    jumlah INT NOT NULL,
    tanggal_keluar DATE NOT NULL,
    keterangan TEXT,
    FOREIGN KEY (id_barang) REFERENCES barang(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ================================================
-- TABEL 4: PENGGUNA (Untuk Modul 2 nanti)
-- Seperti "Daftar Karyawan yang Punya Akses"
-- ================================================
CREATE TABLE pengguna (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'staff') DEFAULT 'staff',
    tanggal_dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ================================================
-- DUMMY DATA: ISI DATA CONTOH
-- ================================================

-- Insert data pengguna (password: admin123)
-- Password ini sudah di-hash menggunakan password_hash()
-- Catatan: Hash password berbeda setiap kali di-generate karena salt
INSERT INTO pengguna (nama, username, password, role) VALUES
('Administrator', 'admin', '$2y$10$Wm/EAkvjoVdTxXOO.kcNu.HOISX1C86yNzaMU71xi8kQLdW9eqawC', 'admin'),
('Staff Gudang', 'staff', '$2y$10$Wm/EAkvjoVdTxXOO.kcNu.HOISX1C86yNzaMU71xi8kQLdW9eqawC', 'staff');

-- Insert data barang
INSERT INTO barang (nama_barang, satuan, keterangan) VALUES
('Laptop ASUS ROG', 'unit', 'Laptop gaming high-end'),
('Mouse Logitech G502', 'pcs', 'Mouse gaming RGB'),
('Keyboard Mechanical', 'pcs', 'Keyboard RGB Blue Switch'),
('Monitor LG 24 inch', 'unit', 'Monitor IPS Full HD'),
('Headset Gaming', 'pcs', 'Headset 7.1 Surround Sound');

-- Insert data barang masuk
INSERT INTO barang_masuk (id_barang, jumlah, tanggal_masuk, keterangan) VALUES
(1, 10, '2024-01-15', 'Pembelian dari supplier A'),
(2, 50, '2024-01-15', 'Restock mouse'),
(3, 30, '2024-01-16', 'Pembelian keyboard'),
(4, 15, '2024-01-17', 'Monitor baru'),
(5, 25, '2024-01-18', 'Headset gaming'),
(1, 5, '2024-01-20', 'Tambahan laptop');

-- Insert data barang keluar
INSERT INTO barang_keluar (id_barang, jumlah, tanggal_keluar, keterangan) VALUES
(1, 3, '2024-01-16', 'Terjual ke pelanggan'),
(2, 20, '2024-01-17', 'Penjualan retail'),
(3, 10, '2024-01-18', 'Terjual'),
(4, 5, '2024-01-19', 'Terjual ke sekolah'),
(5, 8, '2024-01-20', 'Penjualan online');

-- ================================================
-- QUERY UNTUK CEK STOK (CONTOH)
-- Stok = Total Masuk - Total Keluar
-- ================================================
/*
SELECT
    b.id,
    b.nama_barang,
    b.satuan,
    COALESCE(SUM(bm.jumlah), 0) AS total_masuk,
    COALESCE(SUM(bk.jumlah), 0) AS total_keluar,
    COALESCE(SUM(bm.jumlah), 0) - COALESCE(SUM(bk.jumlah), 0) AS stok_tersedia
FROM barang b
LEFT JOIN barang_masuk bm ON b.id = bm.id_barang
LEFT JOIN barang_keluar bk ON b.id = bk.id_barang
GROUP BY b.id, b.nama_barang, b.satuan
ORDER BY b.nama_barang;
*/
```

**Penjelasan untuk Siswa:**
- `AUTO_INCREMENT`: Nomor ID otomatis bertambah sendiri (seperti nomor antrian).
- `FOREIGN KEY`: Seperti "kunci penghubung" antar tabel. Artinya, setiap transaksi harus merujuk ke barang yang sudah ada.
- `ON DELETE CASCADE`: Kalau barangnya dihapus, semua transaksi terkait juga ikut terhapus (seperti membakar semua catatan terkait barang itu).
- `COALESCE()`: Fungsi yang mengganti nilai NULL dengan 0 (karena kalau belum ada transaksi, hasilnya NULL, bukan 0).

### **4.3. Jalankan Script**

Paste script di atas ke tab SQL di phpMyAdmin, lalu klik **Go**. Database dan tabel akan dibuat otomatis beserta data contohnya!

---

## **5. Langkah 2: Membuat File Koneksi Database**

File ini adalah "jembatan" antara PHP dan MySQL. Semua file lain akan menggunakan file ini.

**File: `config/koneksi.php`**

```php
<?php
/**
 * ================================================
 * FILE KONEKSI DATABASE
 * ================================================
 * Analogi: File ini seperti "kunci pintu gudang".
 * Tanpa kunci ini, kita tidak bisa masuk ke database.
 * ================================================
 */

// KONFIGURASI DATABASE
$db_host = "localhost";      // Alamat server database (localhost = komputer kita sendiri)
$db_user = "root";           // Username MySQL (default XAMPP adalah 'root')
$db_pass = "";               // Password MySQL (default XAMPP kosong)
$db_name = "stok_barang_smk"; // Nama database yang kita buat tadi

// KONEKSI KE DATABASE
// mysqli_connect() seperti "membuka pintu ke gudang"
$koneksi = mysqli_connect($db_host, $db_user, $db_pass, $db_name);

// CEK KONEKSI BERHASIL ATAU TIDAK
// Kalau gagal, tampilkan pesan error dan hentikan program
if (!$koneksi) {
    die("Koneksi ke database gagal: " . mysqli_connect_error());
}

// Set karakter encoding ke UTF-8 (supaya bisa pakai bahasa Indonesia dengan benar)
mysqli_set_charset($koneksi, "utf8");

// CATATAN: File ini TIDAK PERLU di-close karena akan digunakan terus menerus
// oleh file-file lain yang me-require file ini
?>
```

---

## **6. Langkah 3: Membuat Header & Footer (Template)**

Agar tidak menulis kode HTML yang sama berkali-kali, kita pisahkan bagian header dan footer.

**File: `partials/header.php`**

```php
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($judul) ? $judul : 'Sistem Stok Barang SMK' ?></title>

    <!-- Bootstrap 5 CSS dari CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome untuk icon -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        /* Custom CSS untuk navigasi */
        .navbar-brand {
            font-weight: bold;
            font-size: 1.3rem;
        }
        .content-wrapper {
            min-height: calc(100vh - 200px);
            padding: 20px 0;
        }
    </style>
</head>
<body>

    <!-- NAVIGASI UTAMA -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="/stok-barang/index.php">
                <i class="fas fa-warehouse"></i> Stok Barang SMK
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="/stok-barang/barang/index.php">
                            <i class="fas fa-box"></i> Data Barang
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/stok-barang/laporan/stok.php">
                            <i class="fas fa-chart-line"></i> Laporan Stok
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- CONTENT AREA -->
    <div class="content-wrapper">
        <div class="container">
```

**File: `partials/footer.php`**

```php
        </div> <!-- End Container -->
    </div> <!-- End Content Wrapper -->

    <!-- FOOTER -->
    <footer class="bg-dark text-white text-center py-3 mt-5">
        <p class="mb-0">&copy; <?= date('Y') ?> Sistem Stok Barang SMK. Dibuat dengan ❤️ untuk belajar.</p>
    </footer>

    <!-- Bootstrap 5 JS dari CDN -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
```

---

## **7. Langkah 4: CRUD Barang - READ (Daftar Barang)**

Kita mulai dengan operasi **READ** dulu—menampilkan daftar semua barang.

**File: `barang/index.php`**

```php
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
        <a href="tambah.php" class="btn btn-success">
            <i class="fas fa-plus"></i> Tambah Barang Baru
        </a>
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
                    <th width="15%" class="text-center">Aksi</th>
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
                        </tr>
                        <?php
                    }
                } else {
                    // Kalau tidak ada data, tampilkan pesan
                    echo '<tr><td colspan="5" class="text-center">Belum ada data barang.</td></tr>';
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
```

**Penjelasan untuk Siswa:**
- `mysqli_query()`: Seperti "mengajukan pertanyaan" ke database.
- `mysqli_fetch_assoc()`: Mengambil 1 baris data dalam bentuk array asosiatif (key-value).
- `htmlspecialchars()`: Untuk keamanan, mencegah kode HTML jahat yang disisipkan user.
- `onclick="return confirm()"`: Menampilkan popup konfirmasi sebelum hapus.

---

## **8. Langkah 5: CRUD Barang - CREATE (Tambah Barang)**

**File: `barang/tambah.php`**

```php
<?php
/**
 * ================================================
 * HALAMAN TAMBAH BARANG BARU (CREATE)
 * ================================================
 * Analogi: Seperti "formulir pendaftaran barang baru"
 * yang harus diisi sebelum barang bisa masuk ke katalog.
 * ================================================
 */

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
```

---

## **9. Langkah 6: CRUD Barang - UPDATE (Edit Barang)**

**File: `barang/edit.php`**

```php
<?php
/**
 * ================================================
 * HALAMAN EDIT BARANG (UPDATE)
 * ================================================
 * Analogi: Seperti "formulir perubahan data barang"
 * yang sudah terisi dengan data lama, siap diubah.
 * ================================================
 */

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
```

---

## **10. Langkah 7: CRUD Barang - DELETE (Hapus Barang)**

**File: `barang/hapus.php`**

```php
<?php
/**
 * ================================================
 * PROSES HAPUS BARANG (DELETE)
 * ================================================
 * Analogi: Seperti "merobek halaman katalog barang"
 * dan membuangnya ke tong sampah.
 * PERHATIAN: Semua transaksi terkait juga ikut terhapus!
 * ================================================
 */

require_once '../config/koneksi.php';

// CEK APAKAH ADA ID DI URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$id = intval($_GET['id']);

// QUERY DELETE
// Karena ada ON DELETE CASCADE di tabel barang_masuk dan barang_keluar,
// semua transaksi terkait akan otomatis terhapus juga
$sql = "DELETE FROM barang WHERE id = ?";
$stmt = mysqli_prepare($koneksi, $sql);
mysqli_stmt_bind_param($stmt, "i", $id);

if (mysqli_stmt_execute($stmt)) {
    // Jika berhasil, redirect dengan status sukses
    header("Location: index.php?status=sukses_hapus");
} else {
    // Jika gagal, redirect dengan status error
    header("Location: index.php?status=error_hapus");
}

mysqli_stmt_close($stmt);
mysqli_close($koneksi);
exit();
?>
```

---

## **11. Langkah 8: Laporan Stok Dinamis (The Magic!)**

Ini adalah bagian paling penting—menghitung stok secara real-time menggunakan query JOIN dan SUM.

**File: `laporan/stok.php`**

```php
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
                     * ⚠️ PENTING: Menggunakan subquery terpisah untuk menghindari Cartesian product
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
```

---

## **12. Langkah 9: Halaman Utama (index.php)**

**File: `index.php` (di root folder stok-barang)**

```php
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
```

---

## **13. Uji Coba Aplikasi**

Sekarang saatnya testing! Ikuti langkah berikut:

1. **Buka Browser**, ketik: `http://localhost/stok-barang/`
2. **Klik "Lihat Data Barang"** → Anda akan melihat daftar 5 barang dari data dummy.
3. **Klik "Tambah Barang Baru"** → Coba tambahkan barang baru (misalnya: "Flashdisk 32GB").
4. **Klik tombol Edit** pada salah satu barang → Ubah namanya, lalu simpan.
5. **Klik tombol Hapus** → Konfirmasi penghapusan.
6. **Klik "Lihat Laporan Stok"** → Anda akan melihat perhitungan stok otomatis!

### **Ekspektasi Hasil:**

| Nama Barang | Total Masuk | Total Keluar | Stok Tersedia | Status |
|-------------|-------------|--------------|---------------|---------|
| Laptop ASUS ROG | 15 | 3 | 12 | Tersedia |
| Mouse Logitech | 50 | 20 | 30 | Tersedia |

---

## **14. Tantangan Mikro**

### **Tantangan #1: Tambahkan Kolom "Harga"**
- Tambahkan kolom `harga` di tabel `barang` (tipe: DECIMAL(10,2))
- Ubah form tambah dan edit agar bisa input harga
- Tampilkan harga di tabel daftar barang

### **Tantangan #2: Filter Stok Rendah**
- Di halaman laporan stok, tambahkan tombol "Tampilkan Hanya Stok Rendah"
- Gunakan query dengan WHERE untuk filter stok <= 5

### **Tantangan #3: Cetak Laporan**
- Tambahkan tombol "Cetak" di halaman laporan
- Gunakan `window.print()` JavaScript atau library TCPDF untuk generate PDF

---

## **15. Kesimpulan Modul 1**

Selamat! Anda telah berhasil membuat sistem CRUD barang dan laporan stok dinamis. Kini Anda memahami:

✅ Cara membuat database dengan relasi antar tabel (FOREIGN KEY)
✅ Operasi CRUD lengkap dengan keamanan Prepared Statements
✅ Query kompleks menggunakan JOIN dan fungsi agregat (SUM, COALESCE)
✅ Perhitungan stok real-time berdasarkan transaksi
✅ UI responsif dengan Bootstrap 5

### **Lanjut ke Modul 2:**
Di modul selanjutnya, kita akan menambahkan **sistem login**, **session management**, dan **hak akses**. Hanya user yang login yang bisa melakukan CRUD, sementara pengunjung hanya bisa melihat laporan stok.

**Siap menjadi Full-Stack Developer? Mari lanjutkan petualangan ini! 🚀**
