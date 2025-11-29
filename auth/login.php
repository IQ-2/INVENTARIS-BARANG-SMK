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

            <!-- NOTIFIKASI DARI URL PARAMETER -->
            <?php
            if (isset($_GET['status']) && $_GET['status'] == 'logout_sukses') {
                echo '<div class="alert alert-success">Anda telah berhasil logout.</div>';
            }

            if (isset($_GET['pesan']) && $_GET['pesan'] == 'belum_login') {
                echo '<div class="alert alert-warning">Anda harus login terlebih dahulu untuk mengakses halaman tersebut.</div>';
            }
            ?>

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

