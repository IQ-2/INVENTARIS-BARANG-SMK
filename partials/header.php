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
        /* Custom CSS untuk navigasi */
        .navbar-brand {
            font-weight: bold;
            font-size: 1.3rem;
        }

        .content-wrapper {
            min-height: calc(100vh - 200px);
            padding: 20px 0;
        }

        .user-badge {
            background: rgba(255, 255, 255, 0.2);
            padding: 5px 15px;
            border-radius: 20px;
        }
    </style>
</head>

<body>

    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="/stok-barang/index.php">
                <i class="fas fa-warehouse"></i>
                <?php
                if (isset($_SESSION['user_id'])) {
                    echo $_SESSION['nama'];

                } else {
                    echo 'Sistem Stok Barang SMK';
                }
                ?>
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
                    <?php
                    if ($_SESSION['role'] == "contoh") {
                        echo "<h1>MENU KHUSUS Contoh</h1>"; 
                        //logika sederhana role
                    }
                    ?>

                    <!-- TAMBAHKAN MENU DASHBOARD (Hanya untuk user yang login) -->
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="/stok-barang/dashboard/index.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                    <?php endif; ?>

                    <li class="nav-item">
                        <a class="nav-link" href="/stok-barang/laporan/stok.php">
                            <i class="fas fa-chart-line"></i> Laporan Stok
                        </a>
                    </li>

                    <!-- TAMBAHKAN MENU TRANSAKSI (Hanya untuk user yang login) -->
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="transaksiDropdown" role="button"
                                data-bs-toggle="dropdown">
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