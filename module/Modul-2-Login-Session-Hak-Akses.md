# **Modul 2: Sistem Login, Session, Logout & Hak Akses**

### Selamat datang kembali, Penjaga Keamanan Digital! 🔐

Di Modul 1, kita telah membangun sistem stok barang yang fungsional. Namun, ada masalah besar: **siapa saja bisa mengubah data!** Bayangkan kalau toko Anda punya gudang tanpa pintu—siapa saja bisa masuk, mengambil barang, bahkan menghapus catatan stok. Chaos total!

Di modul ini, kita akan memasang **sistem keamanan berlapis**. Kita akan belajar:

1. **Login** - Pintu masuk dengan kunci (username & password)
2. **Session** - Kartu tanda pengenal yang dibawa selama bekerja
3. **Logout** - Prosedur keluar dan mengembalikan kartu akses
4. **Hak Akses** - Pembatasan: siapa boleh apa

Setelah selesai, sistem kita akan punya aturan:
- **Pengunjung (tidak login)**: Hanya boleh melihat laporan stok dan daftar barang.
- **Admin/Staff (sudah login)**: Bisa CRUD barang dan transaksi.

Mari kita mulai memasang sistem keamanan profesional!

---

## **1. Tujuan yang Jelas & Terukur**

Setelah menyelesaikan modul ini, Anda akan mampu:

- **Memahami konsep Session** di PHP dan cara kerjanya.
- **Membuat sistem login** dengan validasi username dan password terenkripsi.
- **Menggunakan `password_hash()` dan `password_verify()`** untuk keamanan password.
- **Implementasi middleware** sederhana untuk cek status login.
- **Membatasi akses halaman** berdasarkan status login pengguna.
- **Membuat fungsi logout** yang menghapus session.
- **Menghasilkan output konkret** berupa sistem yang membedakan hak akses pengunjung dan admin.

---

## **2. Pengantar Konsep dengan Analogi 🏢**

### **Sistem Keamanan Gedung Perkantoran**

Bayangkan sebuah gedung kantor modern:

#### **A. Lobby (Halaman Login)**
Semua orang bisa masuk ke lobby. Di sini ada meja resepsionis dengan formulir:
- **Username**: Seperti "Nomor Karyawan"
- **Password**: Seperti "PIN Rahasia"

Resepsionis (PHP) akan mengecek database karyawan. Kalau cocok, Anda diberi **kartu akses**.

#### **B. Kartu Akses (Session)**
Setelah login, Anda diberi kartu akses elektronik. Kartu ini berisi:
- Nama Anda
- Posisi Anda (Admin/Staff)
- Waktu masuk

Selama di gedung, Anda membawa kartu ini. Setiap kali masuk ke ruangan, sensor akan scan kartu Anda. Di PHP, ini adalah **SESSION**.

#### **C. Ruangan Terbatas (Middleware/Cek Login)**
Tidak semua ruangan bisa dimasuki semua orang:
- **Ruang Arsip (CRUD Barang)**: Hanya yang punya kartu akses.
- **Ruang Transaksi**: Hanya yang punya kartu akses.
- **Lobby & Ruang Tunggu (Laporan Stok)**: Siapa saja boleh masuk.

Di pintu setiap ruangan ada **sensor (middleware)** yang cek: "Apakah Anda punya kartu akses?"

#### **D. Prosedur Keluar (Logout)**
Saat pulang, Anda kembalikan kartu akses ke resepsionis. Kartu dihancurkan (session di-destroy). Besok harus login lagi.

---

## **3. Memahami Session di PHP**

### **Apa itu Session?**

**Session** adalah cara PHP menyimpan informasi pengguna **selama mereka browsing** di website Anda. Data disimpan di server, bukan di browser (berbeda dengan cookies).

### **Cara Kerja Session:**

1. User login → PHP membuat **Session ID** unik (contoh: `as8d7f6g5h4j3k2l1`)
2. Session ID dikirim ke browser dalam bentuk **cookie**
3. Setiap request berikutnya, browser kirim Session ID ini
4. PHP pakai Session ID untuk mengambil data user dari server

### **Fungsi Penting:**

```php
session_start();              // Mulai session (WAJIB di awal setiap file yang pakai session)
$_SESSION['key'] = 'value';   // Simpan data ke session
echo $_SESSION['key'];        // Ambil data dari session
session_destroy();            // Hancurkan semua session (logout)
```

---

## **4. Langkah 1: Persiapan Folder Baru**

Tambahkan folder `auth` dan `middleware` ke struktur proyek:

```
stok-barang/
│
├── auth/
│   ├── login.php
│   └── logout.php
│
├── middleware/
│   └── cek_login.php
```

---

## **5. Langkah 2: Membuat Halaman Login**

**File: `auth/login.php`**

```php
<?php
/**
 * ================================================
 * HALAMAN LOGIN
 * ================================================
 * Analogi: Formulir check-in di meja resepsionis.
 * Pengguna harus isi username & password.
 * Kalau cocok, diberi "kartu akses" (session).
 * ================================================
 */

// Mulai session (WAJIB!)
// Seperti "menyalakan sistem kartu akses"
session_start();

// Jika sudah login, langsung redirect ke halaman barang
// Analogi: "Eh, kamu sudah punya kartu akses kok, langsung masuk aja!"
if (isset($_SESSION['user_id'])) {
    header("Location: ../barang/index.php");
    exit();
}

// Hubungkan ke database
require_once '../config/koneksi.php';

// Siapkan variabel error & sukses
$error = "";

// CEK APAKAH FORM SUDAH DI-SUBMIT
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Ambil data dari form
    $username = trim($_POST['username']);
    $password = $_POST['password']; // Password tidak perlu di-trim

    // VALIDASI SEDERHANA
    if (empty($username) || empty($password)) {
        $error = "Username dan password tidak boleh kosong.";
    } else {

        // QUERY: Cari user berdasarkan username
        // Analogi: "Cek apakah nama karyawan ini terdaftar di database"
        $sql = "SELECT * FROM pengguna WHERE username = ?";
        $stmt = mysqli_prepare($koneksi, $sql);
        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        // CEK APAKAH USER DITEMUKAN
        if (mysqli_num_rows($result) == 1) {

            $user = mysqli_fetch_assoc($result);

            // VERIFIKASI PASSWORD
            // Analogi: "Cocokkan PIN yang dimasukkan dengan PIN di database"
            // password_verify() akan otomatis decrypt password hash
            if (password_verify($password, $user['password'])) {

                // ========================================
                // LOGIN BERHASIL!
                // ========================================
                // Simpan data user ke SESSION (kartu akses)
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['nama'] = $user['nama'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];

                // Redirect ke halaman barang
                header("Location: ../barang/index.php?status=login_sukses");
                exit();

            } else {
                $error = "Password salah!";
            }

        } else {
            $error = "Username tidak ditemukan!";
        }

        mysqli_stmt_close($stmt);
    }
}

// Set judul halaman
$judul = "Login";
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $judul ?> - Sistem Stok Barang</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-card {
            max-width: 400px;
            width: 100%;
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        }
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px 15px 0 0 !important;
            padding: 20px;
        }
    </style>
</head>
<body>

<div class="login-card">
    <div class="card">
        <div class="card-header text-center">
            <h3 class="mb-0">
                <i class="fas fa-lock"></i> Login Sistem
            </h3>
            <p class="mb-0 mt-2">Stok Barang SMK</p>
        </div>
        <div class="card-body p-4">

            <!-- TAMPILKAN ERROR JIKA ADA -->
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle"></i> <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <!-- FORM LOGIN -->
            <form method="POST" action="">

                <!-- Username -->
                <div class="mb-3">
                    <label for="username" class="form-label">
                        <i class="fas fa-user"></i> Username
                    </label>
                    <input type="text"
                           class="form-control"
                           id="username"
                           name="username"
                           placeholder="Masukkan username"
                           value="<?= isset($username) ? htmlspecialchars($username) : '' ?>"
                           required
                           autofocus>
                </div>

                <!-- Password -->
                <div class="mb-3">
                    <label for="password" class="form-label">
                        <i class="fas fa-key"></i> Password
                    </label>
                    <input type="password"
                           class="form-control"
                           id="password"
                           name="password"
                           placeholder="Masukkan password"
                           required>
                </div>

                <!-- Tombol Login -->
                <div class="d-grid">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </button>
                </div>

            </form>

            <!-- Informasi Akun Demo -->
            <div class="alert alert-info mt-4 mb-0">
                <strong>Akun Demo:</strong><br>
                Username: <code>admin</code><br>
                Password: <code>admin123</code>
            </div>

        </div>
        <div class="card-footer text-center text-muted">
            <a href="../index.php" class="text-decoration-none">
                <i class="fas fa-home"></i> Kembali ke Beranda
            </a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php
mysqli_close($koneksi);
?>
```

**Penjelasan Penting untuk Siswa:**

1. **`session_start()`**: WAJIB dipanggil di awal. Seperti "menyalakan sistem kartu akses".
2. **`password_verify()`**: Fungsi PHP untuk mengecek apakah password yang diinput cocok dengan hash di database.
3. **`$_SESSION['user_id']`**: Kita simpan ID user ke session sebagai "kartu akses". Selama session aktif, user dianggap sudah login.

---

## **6. Langkah 3: Membuat Halaman Logout**

**File: `auth/logout.php`**

```php
<?php
/**
 * ================================================
 * PROSES LOGOUT
 * ================================================
 * Analogi: Prosedur pulang kerja.
 * Kembalikan kartu akses ke resepsionis,
 * lalu kartu dihancurkan (session di-destroy).
 * ================================================
 */

// Mulai session
session_start();

// Hancurkan semua data session
// Analogi: "Robek kartu akses dan hapus semua catatan tentang kedatangan Anda hari ini"
session_unset();     // Hapus semua variabel session
session_destroy();   // Hancurkan session

// Redirect ke halaman login dengan pesan
header("Location: login.php?status=logout_sukses");
exit();
?>
```

---

## **7. Langkah 4: Membuat Middleware (Cek Login)**

Middleware adalah "penjaga pintu" yang cek apakah user sudah login atau belum.

**File: `middleware/cek_login.php`**

```php
<?php
/**
 * ================================================
 * MIDDLEWARE: CEK STATUS LOGIN
 * ================================================
 * Analogi: Sensor kartu akses di pintu ruangan.
 * Kalau tidak punya kartu, tidak boleh masuk!
 *
 * CARA PAKAI:
 * Include file ini di awal halaman yang butuh login.
 * Contoh: require_once '../middleware/cek_login.php';
 * ================================================
 */

// Mulai session (kalau belum dimulai)
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// CEK APAKAH USER SUDAH LOGIN
// Caranya: cek apakah ada $_SESSION['user_id']
if (!isset($_SESSION['user_id'])) {
    // Jika TIDAK ada, artinya belum login
    // Redirect ke halaman login
    header("Location: ../auth/login.php?pesan=belum_login");
    exit();
}

// Jika sampai sini, berarti user SUDAH LOGIN
// Boleh lanjut akses halaman
?>
```

**Penjelasan:**
- File ini akan di-`require` di halaman-halaman yang butuh login (seperti tambah barang, edit barang, dll).
- Kalau user belum login, otomatis di-redirect ke login.php.

---

## **8. Langkah 5: Update Header dengan Status Login**

Sekarang kita ubah `partials/header.php` agar menampilkan nama user yang login dan tombol logout.

**File: `partials/header.php` (UPDATE)**

```php
<?php
// Mulai session kalau belum
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($judul) ? $judul : 'Sistem Stok Barang SMK' ?></title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        .navbar-brand {
            font-weight: bold;
            font-size: 1.3rem;
        }
        .content-wrapper {
            min-height: calc(100vh - 200px);
            padding: 20px 0;
        }
        .user-badge {
            background: rgba(255,255,255,0.2);
            padding: 5px 15px;
            border-radius: 20px;
        }
    </style>
</head>
<body>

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

                    <!-- TAMPILKAN MENU BERDASARKAN STATUS LOGIN -->
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <!-- JIKA SUDAH LOGIN -->
                        <li class="nav-item">
                            <span class="nav-link user-badge">
                                <i class="fas fa-user-circle"></i>
                                <?= htmlspecialchars($_SESSION['nama']) ?>
                            </span>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/stok-barang/auth/logout.php">
                                <i class="fas fa-sign-out-alt"></i> Logout
                            </a>
                        </li>
                    <?php else: ?>
                        <!-- JIKA BELUM LOGIN -->
                        <li class="nav-item">
                            <a class="nav-link" href="/stok-barang/auth/login.php">
                                <i class="fas fa-sign-in-alt"></i> Login
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <div class="content-wrapper">
        <div class="container">
```

---

## **9. Langkah 6: Pasang Middleware di Halaman CRUD**

Sekarang kita pasang "sensor keamanan" di halaman-halaman yang harus dilindungi.

### **Update: `barang/tambah.php`**

Tambahkan di awal file (setelah `<?php`):

```php
<?php
/**
 * HALAMAN TAMBAH BARANG - HANYA UNTUK USER LOGIN
 */

// CEK LOGIN (MIDDLEWARE)
// Kalau belum login, otomatis di-redirect ke login.php
require_once '../middleware/cek_login.php';

require_once '../config/koneksi.php';
$judul = "Tambah Barang Baru";

// ... kode selanjutnya tetap sama
```

### **Update: `barang/edit.php`**

```php
<?php
require_once '../middleware/cek_login.php'; // TAMBAHKAN INI
require_once '../config/koneksi.php';
$judul = "Edit Data Barang";

// ... kode selanjutnya tetap sama
```

### **Update: `barang/hapus.php`**

```php
<?php
require_once '../middleware/cek_login.php'; // TAMBAHKAN INI
require_once '../config/koneksi.php';

// ... kode selanjutnya tetap sama
```

---

## **10. Langkah 7: Update Halaman Index Barang (Sembunyikan Tombol)**

Di `barang/index.php`, kita sembunyikan tombol "Tambah Barang" dan tombol "Edit/Hapus" jika user belum login.

**File: `barang/index.php` (UPDATE BAGIAN TOMBOL)**

```php
<?php
require_once '../config/koneksi.php';
$judul = "Daftar Barang";
require_once '../partials/header.php';
?>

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
// Notifikasi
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
                $sql = "SELECT * FROM barang ORDER BY nama_barang ASC";
                $result = mysqli_query($koneksi, $sql);

                if (mysqli_num_rows($result) > 0) {
                    $no = 1;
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
                                    <a href="edit.php?id=<?= $row['id'] ?>"
                                       class="btn btn-sm btn-warning">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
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
                    $colspan = isset($_SESSION['user_id']) ? 5 : 4;
                    echo '<tr><td colspan="' . $colspan . '" class="text-center">Belum ada data barang.</td></tr>';
                }
                ?>
            </tbody>
        </table>
    </div>
</div>

<?php
mysqli_close($koneksi);
require_once '../partials/footer.php';
?>
```

---

## **11. Langkah 8: Update Halaman Login (Pesan Notifikasi)**

Tambahkan notifikasi di halaman login untuk kasus-kasus tertentu.

**File: `auth/login.php` (UPDATE BAGIAN NOTIFIKASI)**

Tambahkan sebelum form:

```php
<!-- NOTIFIKASI DARI URL PARAMETER -->
<?php
if (isset($_GET['status']) && $_GET['status'] == 'logout_sukses') {
    echo '<div class="alert alert-success">Anda telah berhasil logout.</div>';
}

if (isset($_GET['pesan']) && $_GET['pesan'] == 'belum_login') {
    echo '<div class="alert alert-warning">Anda harus login terlebih dahulu untuk mengakses halaman tersebut.</div>';
}
?>
```

---

## **12. Diagram Alur Sistem Login**

```
┌─────────────────────────────────────────────────────────────┐
│                    ALUR SISTEM LOGIN                         │
└─────────────────────────────────────────────────────────────┘

1. USER BUKA HALAMAN LOGIN
   ↓
2. ISI USERNAME & PASSWORD
   ↓
3. SUBMIT FORM
   ↓
4. PHP CEK DATABASE
   ├─ Username TIDAK ADA → Tampil Error "Username tidak ditemukan"
   └─ Username ADA
      ↓
5. VERIFIKASI PASSWORD (password_verify)
   ├─ Password SALAH → Tampil Error "Password salah"
   └─ Password BENAR
      ↓
6. BUAT SESSION
   │  $_SESSION['user_id'] = ...
   │  $_SESSION['nama'] = ...
   │  $_SESSION['username'] = ...
   │  $_SESSION['role'] = ...
   ↓
7. REDIRECT ke barang/index.php
   ↓
8. USER AKSES HALAMAN LAIN (misal: tambah.php)
   ↓
9. MIDDLEWARE CEK LOGIN
   ├─ $_SESSION['user_id'] TIDAK ADA → Redirect ke login.php
   └─ $_SESSION['user_id'] ADA → Boleh akses halaman
   ↓
10. USER KLIK LOGOUT
    ↓
11. SESSION_DESTROY()
    ↓
12. REDIRECT ke login.php
```

---

## **13. Testing Sistem Login**

### **Skenario 1: Login Berhasil**

1. Buka `http://localhost/stok-barang/auth/login.php`
2. Masukkan:
   - Username: `admin`
   - Password: `admin123`
3. Klik **Login**
4. **Hasil yang diharapkan:**
   - Redirect ke halaman Data Barang
   - Navbar menampilkan nama "Administrator"
   - Tombol "Tambah Barang Baru" muncul
   - Tombol "Edit" dan "Hapus" muncul di tabel

### **Skenario 2: Login Gagal (Password Salah)**

1. Buka halaman login
2. Masukkan username benar, tapi password salah
3. **Hasil yang diharapkan:**
   - Muncul pesan error: "Password salah!"

### **Skenario 3: Akses Halaman Tanpa Login**

1. Pastikan Anda logout dulu
2. Coba akses langsung: `http://localhost/stok-barang/barang/tambah.php`
3. **Hasil yang diharapkan:**
   - Otomatis di-redirect ke login.php
   - Muncul pesan: "Anda harus login terlebih dahulu..."

### **Skenario 4: Logout**

1. Setelah login, klik tombol **Logout** di navbar
2. **Hasil yang diharapkan:**
   - Redirect ke login.php
   - Muncul pesan: "Anda telah berhasil logout."
   - Tombol "Tambah/Edit/Hapus" hilang dari halaman Data Barang

### **Skenario 5: Pengunjung (Tidak Login)**

1. Logout terlebih dahulu
2. Klik "Daftar Barang" → **Boleh akses**, tapi tidak bisa Edit/Hapus
3. Klik "Laporan Stok" → **Boleh akses**
4. Coba akses `/barang/tambah.php` → **Ditolak**, redirect ke login

---

## **14. Penjelasan Keamanan Password**

### **Kenapa Pakai `password_hash()` dan `password_verify()`?**

**JANGAN PERNAH** simpan password dalam bentuk plain text (teks biasa) di database!

#### **Bahaya Plain Text:**

```sql
-- CONTOH BURUK (JANGAN DITIRU!)
INSERT INTO pengguna (username, password) VALUES ('admin', 'admin123');
```

Kalau database bocor (diretas), hacker langsung tahu password semua user!

#### **Solusi: Hash Password**

```php
// Saat REGISTRASI user baru:
$password = "admin123";
$hash = password_hash($password, PASSWORD_DEFAULT);
// Hasil contoh: $2y$10$Wm/EAkvjoVdTxXOO.kcNu.HOISX1C86yNzaMU71xi8kQLdW9eqawC
// Catatan: Hash akan berbeda setiap kali di-generate karena salt

// Simpan $hash ke database, BUKAN password aslinya
```

```php
// Saat LOGIN:
$password_input = "admin123"; // dari form
$password_db = "$2y$10$Wm/EAkvjoVdTxXOO.kcNu.HOISX1C86yNzaMU71xi8kQLdW9eqawC"; // dari database

if (password_verify($password_input, $password_db)) {
    echo "Login berhasil!";
} else {
    echo "Password salah!";
}
```

**Keuntungan:**
- Hash bersifat **satu arah** (tidak bisa di-decrypt kembali)
- Setiap hash unik (meskipun password sama, hash-nya beda karena ada "salt")
- Aman dari SQL Injection dan data breach

---

## **15. Tantangan Mikro**

### **Tantangan #1: Buat Halaman Registrasi**

Buat file `auth/register.php` yang memungkinkan user baru mendaftar. Form harus berisi:
- Nama Lengkap
- Username
- Password
- Konfirmasi Password

Validasi:
- Username harus unik (cek di database)
- Password minimal 6 karakter
- Password dan konfirmasi harus sama

Gunakan `password_hash()` saat menyimpan password.

### **Tantangan #2: Pembatasan Role**

Ubah middleware agar ada 2 level akses:
- **Admin**: Bisa CRUD barang + transaksi
- **Staff**: Hanya bisa lihat data barang, tidak bisa Edit/Hapus

Hint: Gunakan `$_SESSION['role']` dan buat middleware baru `cek_admin.php`.

### **Tantangan #3: Fitur "Remember Me"**

Tambahkan checkbox "Ingat Saya" di form login. Jika dicentang, buat cookie yang menyimpan username (BUKAN password!) selama 7 hari.

---

## **16. Kesimpulan Modul 2**

Selamat! Anda telah berhasil mengamankan sistem stok barang dengan sistem login dan hak akses. Kini Anda memahami:

✅ Cara kerja Session di PHP
✅ Implementasi login dengan `password_hash()` dan `password_verify()`
✅ Pembuatan middleware untuk proteksi halaman
✅ Pembatasan akses berdasarkan status login
✅ Proses logout yang aman

### **Lanjut ke Modul 3:**

Di modul selanjutnya, kita akan membuat **halaman transaksi barang masuk dan keluar**. Ini adalah inti dari sistem inventory—setiap kali barang datang atau terjual, stok otomatis ter-update!

**Sistem kita semakin profesional! Ayo lanjutkan! 🚀**
