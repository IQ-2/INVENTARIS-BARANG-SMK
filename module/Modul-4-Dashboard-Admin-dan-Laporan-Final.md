# **Modul 4: Dashboard Admin & Laporan Stok Lengkap**

### Selamat datang kembali, Administrator Sistem! 📊

Di Modul 1, kita sudah membuat sistem CRUD barang dan laporan stok. Di Modul 2, kita sudah mengamankan sistem dengan login dan hak akses. Di Modul 3, kita sudah membuat sistem transaksi barang masuk dan keluar. Sekarang, saatnya kita membuat **pusat kendali sistem**—Dashboard Admin!

Bayangkan Anda adalah kepala gudang yang setiap pagi melihat **papan informasi besar** di dinding kantor. Papan itu menampilkan:
- Berapa total barang yang ada di gudang?
- Berapa total stok keseluruhan?
- Berapa banyak transaksi masuk hari ini?
- Barang apa saja yang stoknya sudah menipis?

Dashboard Admin adalah **papan informasi digital** yang menampilkan semua informasi penting dalam satu halaman. Dengan satu pandangan, Anda bisa melihat kondisi gudang secara keseluruhan!

Lebih dari itu, kita juga akan membuat **Laporan Stok Lengkap** dengan detail transaksi—seperti laporan keuangan yang menampilkan semua pergerakan barang dengan jelas dan terstruktur.

---

## **1. Tujuan yang Jelas & Terukur**

Setelah menyelesaikan modul ini, Anda akan mampu:

- **Membuat dashboard admin** dengan statistik lengkap menggunakan query agregat SQL (COUNT, SUM).
- **Menampilkan kartu statistik** yang menarik dengan Bootstrap 5.
- **Membuat query kompleks** dengan JOIN 3 tabel untuk laporan detail.
- **Menggunakan fungsi agregat SQL** seperti COUNT, SUM, COALESCE untuk perhitungan statistik.
- **Membuat filter data** menggunakan WHERE dan HAVING untuk menampilkan barang stok rendah.
- **Mengimplementasikan fitur cetak** menggunakan JavaScript window.print().
- **Menghasilkan output konkret** berupa dashboard profesional dan laporan stok lengkap yang siap digunakan.

---

## **2. Pengantar Konsep dengan Analogi 🏢**

### **Papan Informasi Kepala Gudang**

Bayangkan Anda adalah kepala gudang yang setiap pagi datang ke kantor. Di dinding kantor ada **papan informasi besar** yang menampilkan:

#### **A. Statistik Utama (Card Statistik)**

Di papan informasi, ada 4 kotak besar berwarna-warni:

1. **Kotak Biru - Total Barang**
   - Menampilkan: "Total Barang: 25 jenis"
   - Artinya: Ada 25 jenis barang berbeda di gudang
   - Di sistem: COUNT dari tabel `barang`

2. **Kotak Hijau - Total Stok**
   - Menampilkan: "Total Stok: 150 unit"
   - Artinya: Jumlah keseluruhan semua barang di gudang
   - Di sistem: SUM dari semua stok tersedia

3. **Kotak Kuning - Transaksi Masuk**
   - Menampilkan: "Transaksi Masuk: 45 kali"
   - Artinya: Sudah ada 45 kali barang masuk ke gudang
   - Di sistem: COUNT dari tabel `barang_masuk`

4. **Kotak Merah - Transaksi Keluar**
   - Menampilkan: "Transaksi Keluar: 30 kali"
   - Artinya: Sudah ada 30 kali barang keluar dari gudang
   - Di sistem: COUNT dari tabel `barang_keluar`

#### **B. Daftar Barang Stok Rendah (Alert Box)**

Di bawah kotak statistik, ada **kotak peringatan merah** yang menampilkan:
- "⚠️ PERINGATAN: Ada 3 barang dengan stok rendah!"
- Daftar barang yang stoknya <= 5 unit

Ini seperti **alarm** yang memberitahu kepala gudang: "Hati-hati, barang ini perlu di-restock!"

#### **C. Laporan Stok Lengkap**

Di bagian bawah, ada **tabel besar** yang menampilkan:
- Semua barang
- Total masuk dan keluar untuk setiap barang
- Stok tersedia
- Status (Habis/Stok Rendah/Tersedia)

Ini seperti **buku laporan keuangan** yang mencatat semua pergerakan barang dengan detail.

---

## **3. Persiapan: Struktur Folder Proyek**

Tambahkan folder `dashboard` ke struktur proyek:

```
stok-barang/
│
├── dashboard/
│   └── index.php
│
├── laporan/
│   ├── stok.php (sudah ada di Modul 1)
│   └── stok-lengkap.php (BARU)
```

---

## **4. Langkah 1: Membuat Dashboard Admin**

**File: `dashboard/index.php`**

```php
<?php
/**
 * ================================================
 * DASHBOARD ADMIN - PUSAT KENDALI SISTEM
 * ================================================
 * Analogi: Papan informasi kepala gudang yang menampilkan
 * semua statistik penting dalam satu halaman.
 * 
 * Fitur:
 * - Statistik total barang, stok, transaksi
 * - Daftar barang stok rendah
 * - Quick access ke menu penting
 * ================================================
 */

// CEK LOGIN (Hanya user yang login yang boleh akses)
require_once '../middleware/cek_login.php';

// Hubungkan ke database
require_once '../config/koneksi.php';

// Set judul halaman
$judul = "Dashboard Admin";

// ================================================
// QUERY 1: TOTAL BARANG
// ================================================
// Analogi: "Hitung berapa banyak jenis barang yang ada di gudang"
$sql_total_barang = "SELECT COUNT(*) AS total FROM barang";
$result_total_barang = mysqli_query($koneksi, $sql_total_barang);
$row_total_barang = mysqli_fetch_assoc($result_total_barang);
$total_barang = $row_total_barang['total'];

// ================================================
// QUERY 2: TOTAL STOK (SUM dari semua stok tersedia)
// ================================================
// Analogi: "Hitung jumlah keseluruhan semua barang di gudang"
// Rumus: Untuk setiap barang, hitung (Total Masuk - Total Keluar)
// Lalu jumlahkan semuanya menggunakan subquery
// CATATAN: Tidak bisa menggunakan SUM() di dalam SUM() langsung dengan GROUP BY
// Harus menggunakan subquery untuk menghitung stok per barang dulu, baru di-SUM
// PENTING: Menggunakan subquery terpisah untuk menghindari Cartesian product
$sql_total_stok = "
    SELECT 
        SUM(stok_tersedia) AS total_stok
    FROM (
        SELECT 
            b.id,
            COALESCE((SELECT SUM(jumlah) FROM barang_masuk WHERE id_barang = b.id), 0) - 
            COALESCE((SELECT SUM(jumlah) FROM barang_keluar WHERE id_barang = b.id), 0) AS stok_tersedia
        FROM barang b
    ) AS stok_per_barang
";
$result_total_stok = mysqli_query($koneksi, $sql_total_stok);
$row_total_stok = mysqli_fetch_assoc($result_total_stok);
$total_stok = $row_total_stok['total_stok'] ?? 0;

// ================================================
// QUERY 3: TOTAL TRANSAKSI MASUK
// ================================================
// Analogi: "Hitung berapa kali ada barang masuk ke gudang"
$sql_total_masuk = "SELECT COUNT(*) AS total FROM barang_masuk";
$result_total_masuk = mysqli_query($koneksi, $sql_total_masuk);
$row_total_masuk = mysqli_fetch_assoc($result_total_masuk);
$total_masuk = $row_total_masuk['total'];

// ================================================
// QUERY 4: TOTAL TRANSAKSI KELUAR
// ================================================
// Analogi: "Hitung berapa kali ada barang keluar dari gudang"
$sql_total_keluar = "SELECT COUNT(*) AS total FROM barang_keluar";
$result_total_keluar = mysqli_query($koneksi, $sql_total_keluar);
$row_total_keluar = mysqli_fetch_assoc($result_total_keluar);
$total_keluar = $row_total_keluar['total'];

// ================================================
// QUERY 5: BARANG STOK RENDAH (stok <= 5)
// ================================================
// Analogi: "Tampilkan semua barang yang stoknya sudah menipis"
// PENTING: Menggunakan subquery terpisah untuk menghindari Cartesian product
$sql_stok_rendah = "
    SELECT 
        b.id,
        b.nama_barang,
        b.satuan,
        COALESCE((SELECT SUM(jumlah) FROM barang_masuk WHERE id_barang = b.id), 0) AS total_masuk,
        COALESCE((SELECT SUM(jumlah) FROM barang_keluar WHERE id_barang = b.id), 0) AS total_keluar,
        COALESCE((SELECT SUM(jumlah) FROM barang_masuk WHERE id_barang = b.id), 0) - 
        COALESCE((SELECT SUM(jumlah) FROM barang_keluar WHERE id_barang = b.id), 0) AS stok_tersedia
    FROM barang b
    HAVING stok_tersedia <= 5 AND stok_tersedia >= 0
    ORDER BY stok_tersedia ASC
";
$result_stok_rendah = mysqli_query($koneksi, $sql_stok_rendah);
$jumlah_stok_rendah = mysqli_num_rows($result_stok_rendah);

// Mulai tampilan HTML
require_once '../partials/header.php';
?>

<!-- JUDUL HALAMAN -->
<div class="row mb-4">
    <div class="col-md-12">
        <h2><i class="fas fa-tachometer-alt"></i> Dashboard Admin</h2>
        <p class="text-muted">Ringkasan statistik dan informasi penting sistem stok barang</p>
    </div>
</div>

<!-- CARD STATISTIK -->
<div class="row g-4 mb-4">
    
    <!-- Card 1: Total Barang -->
    <div class="col-md-3">
        <div class="card shadow border-primary">
            <div class="card-body text-center">
                <div class="mb-3">
                    <i class="fas fa-box fa-3x text-primary"></i>
                </div>
                <h3 class="text-primary"><?= number_format($total_barang) ?></h3>
                <p class="text-muted mb-0">Total Barang</p>
                <small class="text-muted">Jenis barang di gudang</small>
            </div>
        </div>
    </div>

    <!-- Card 2: Total Stok -->
    <div class="col-md-3">
        <div class="card shadow border-success">
            <div class="card-body text-center">
                <div class="mb-3">
                    <i class="fas fa-cubes fa-3x text-success"></i>
                </div>
                <h3 class="text-success"><?= number_format($total_stok) ?></h3>
                <p class="text-muted mb-0">Total Stok</p>
                <small class="text-muted">Jumlah keseluruhan barang</small>
            </div>
        </div>
    </div>

    <!-- Card 3: Total Transaksi Masuk -->
    <div class="col-md-3">
        <div class="card shadow border-warning">
            <div class="card-body text-center">
                <div class="mb-3">
                    <i class="fas fa-arrow-down fa-3x text-warning"></i>
                </div>
                <h3 class="text-warning"><?= number_format($total_masuk) ?></h3>
                <p class="text-muted mb-0">Transaksi Masuk</p>
                <small class="text-muted">Total barang masuk</small>
            </div>
        </div>
    </div>

    <!-- Card 4: Total Transaksi Keluar -->
    <div class="col-md-3">
        <div class="card shadow border-danger">
            <div class="card-body text-center">
                <div class="mb-3">
                    <i class="fas fa-arrow-up fa-3x text-danger"></i>
                </div>
                <h3 class="text-danger"><?= number_format($total_keluar) ?></h3>
                <p class="text-muted mb-0">Transaksi Keluar</p>
                <small class="text-muted">Total barang keluar</small>
            </div>
        </div>
    </div>

</div>

<!-- ALERT BARANG STOK RENDAH -->
<?php if ($jumlah_stok_rendah > 0): ?>
    <div class="alert alert-warning alert-dismissible fade show" role="alert">
        <h5><i class="fas fa-exclamation-triangle"></i> Peringatan: Barang Stok Rendah!</h5>
        <p class="mb-2">Ada <strong><?= $jumlah_stok_rendah ?></strong> barang dengan stok rendah (≤ 5 unit). Segera lakukan restock!</p>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- TABEL BARANG STOK RENDAH -->
<?php if ($jumlah_stok_rendah > 0): ?>
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card shadow">
                <div class="card-header bg-warning text-dark">
                    <h5 class="mb-0">
                        <i class="fas fa-exclamation-circle"></i> Daftar Barang Stok Rendah
                    </h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-hover">
                            <thead class="table-warning">
                                <tr>
                                    <th width="5%">No</th>
                                    <th width="40%">Nama Barang</th>
                                    <th width="15%">Satuan</th>
                                    <th width="15%" class="text-center">Total Masuk</th>
                                    <th width="15%" class="text-center">Total Keluar</th>
                                    <th width="10%" class="text-center">Stok Tersedia</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                mysqli_data_seek($result_stok_rendah, 0); // Reset pointer
                                $no = 1;
                                while ($row = mysqli_fetch_assoc($result_stok_rendah)) {
                                    $stok = $row['stok_tersedia'];
                                    $badge_class = ($stok == 0) ? 'bg-danger' : 'bg-warning text-dark';
                                    ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td><?= htmlspecialchars($row['nama_barang']) ?></td>
                                        <td><?= htmlspecialchars($row['satuan']) ?></td>
                                        <td class="text-center"><?= number_format($row['total_masuk']) ?></td>
                                        <td class="text-center"><?= number_format($row['total_keluar']) ?></td>
                                        <td class="text-center">
                                            <span class="badge <?= $badge_class ?>">
                                                <?= number_format($stok) ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i> Semua barang memiliki stok yang cukup!
    </div>
<?php endif; ?>

<!-- QUICK ACCESS MENU -->
<div class="row mb-4">
    <div class="col-md-12">
        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">
                    <i class="fas fa-bolt"></i> Quick Access
                </h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <a href="../barang/index.php" class="btn btn-outline-primary w-100">
                            <i class="fas fa-box"></i><br>
                            Data Barang
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="../transaksi/masuk.php" class="btn btn-outline-success w-100">
                            <i class="fas fa-arrow-down"></i><br>
                            Barang Masuk
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="../transaksi/keluar.php" class="btn btn-outline-danger w-100">
                            <i class="fas fa-arrow-up"></i><br>
                            Barang Keluar
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="../laporan/stok-lengkap.php" class="btn btn-outline-info w-100">
                            <i class="fas fa-file-alt"></i><br>
                            Laporan Lengkap
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- INFO BOX -->
<div class="row">
    <div class="col-md-12">
        <div class="alert alert-info">
            <h5><i class="fas fa-info-circle"></i> Informasi Dashboard:</h5>
            <ul class="mb-0">
                <li><strong>Total Barang:</strong> Menampilkan jumlah jenis barang yang terdaftar di sistem</li>
                <li><strong>Total Stok:</strong> Menampilkan jumlah keseluruhan semua barang di gudang (dihitung dari Total Masuk - Total Keluar)</li>
                <li><strong>Transaksi Masuk:</strong> Menampilkan jumlah kali transaksi barang masuk dilakukan</li>
                <li><strong>Transaksi Keluar:</strong> Menampilkan jumlah kali transaksi barang keluar dilakukan</li>
                <li><strong>Barang Stok Rendah:</strong> Barang dengan stok ≤ 5 unit akan muncul di daftar peringatan</li>
            </ul>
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

1. **Query COUNT**: `COUNT(*)` menghitung jumlah baris. Seperti menghitung berapa banyak item dalam daftar.
2. **Query SUM dengan Subquery**: Kita hitung stok per barang dulu, lalu jumlahkan semuanya. Seperti menghitung total uang di semua dompet.
3. **HAVING Clause**: Digunakan untuk filter setelah GROUP BY. Berbeda dengan WHERE yang filter sebelum GROUP BY.
4. **Card Bootstrap**: Menggunakan class `card` dan `border-*` untuk membuat kartu statistik yang menarik.
5. **Number Format**: `number_format()` untuk menampilkan angka dengan format yang rapi (misal: 1,000 bukan 1000).

---

## **5. Langkah 2: Membuat Laporan Stok Lengkap**

**File: `laporan/stok-lengkap.php`**

```php
<?php
/**
 * ================================================
 * LAPORAN STOK LENGKAP DENGAN JOIN 3 TABEL
 * ================================================
 * Analogi: Buku laporan keuangan yang menampilkan
 * semua pergerakan barang dengan detail lengkap.
 * 
 * Fitur:
 * - JOIN 3 tabel (barang, barang_masuk, barang_keluar)
 * - Menampilkan detail transaksi
 * - Tombol cetak untuk print laporan
 * ================================================
 */

// CEK LOGIN (Hanya user yang login yang boleh akses)
require_once '../middleware/cek_login.php';

// Hubungkan ke database
require_once '../config/koneksi.php';

// Set judul halaman
$judul = "Laporan Stok Lengkap";

// ================================================
// QUERY JOIN 3 TABEL UNTUK LAPORAN LENGKAP
// ================================================
// Analogi: "Gabungkan data dari 3 buku catatan:
// 1. Buku Master Barang (barang)
// 2. Buku Catatan Masuk (barang_masuk)
// 3. Buku Catatan Keluar (barang_keluar)
// 
// Lalu hitung untuk setiap barang:
// - Berapa total yang masuk?
// - Berapa total yang keluar?
// - Berapa stok tersedia sekarang?"
$sql = "
    SELECT 
        b.id,
        b.nama_barang,
        b.satuan,
        b.keterangan AS keterangan_barang,
        COALESCE((SELECT SUM(jumlah) FROM barang_masuk WHERE id_barang = b.id), 0) AS total_masuk,
        COALESCE((SELECT SUM(jumlah) FROM barang_keluar WHERE id_barang = b.id), 0) AS total_keluar,
        COALESCE((SELECT SUM(jumlah) FROM barang_masuk WHERE id_barang = b.id), 0) - 
        COALESCE((SELECT SUM(jumlah) FROM barang_keluar WHERE id_barang = b.id), 0) AS stok_tersedia,
        COALESCE((SELECT COUNT(*) FROM barang_masuk WHERE id_barang = b.id), 0) AS jumlah_transaksi_masuk,
        COALESCE((SELECT COUNT(*) FROM barang_keluar WHERE id_barang = b.id), 0) AS jumlah_transaksi_keluar
    FROM barang b
    ORDER BY b.nama_barang ASC
";

$result = mysqli_query($koneksi, $sql);

// Hitung total untuk footer
$total_barang = mysqli_num_rows($result);
$total_stok = 0;
$total_masuk = 0;
$total_keluar = 0;

// Reset pointer untuk loop kedua
mysqli_data_seek($result, 0);
while ($row = mysqli_fetch_assoc($result)) {
    $total_stok += $row['stok_tersedia'];
    $total_masuk += $row['total_masuk'];
    $total_keluar += $row['total_keluar'];
}

// Reset pointer lagi untuk tampilan
mysqli_data_seek($result, 0);

// Mulai tampilan HTML
require_once '../partials/header.php';
?>

<!-- STYLING UNTUK PRINT -->
<style>
    @media print {
        /* Sembunyikan elemen yang tidak perlu saat print */
        .no-print {
            display: none !important;
        }
        
        /* Style untuk print */
        body {
            font-size: 12pt;
        }
        
        .card {
            border: none !important;
            box-shadow: none !important;
        }
        
        .table {
            font-size: 10pt;
        }
        
        /* Page break */
        .page-break {
            page-break-after: always;
        }
    }
</style>

<!-- JUDUL HALAMAN -->
<div class="row mb-3">
    <div class="col-md-8">
        <h2><i class="fas fa-file-alt"></i> Laporan Stok Lengkap</h2>
        <p class="text-muted">Laporan detail semua barang dengan perhitungan stok real-time</p>
    </div>
    <div class="col-md-4 text-end no-print">
        <button onclick="window.print()" class="btn btn-primary">
            <i class="fas fa-print"></i> Cetak Laporan
        </button>
        <a href="../dashboard/index.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
        </a>
    </div>
</div>

<!-- INFO SUMMARY -->
<div class="row mb-3 no-print">
    <div class="col-md-12">
        <div class="alert alert-info">
            <div class="row">
                <div class="col-md-3">
                    <strong>Total Barang:</strong> <?= number_format($total_barang) ?> jenis
                </div>
                <div class="col-md-3">
                    <strong>Total Stok:</strong> <?= number_format($total_stok) ?> unit
                </div>
                <div class="col-md-3">
                    <strong>Total Masuk:</strong> <?= number_format($total_masuk) ?> unit
                </div>
                <div class="col-md-3">
                    <strong>Total Keluar:</strong> <?= number_format($total_keluar) ?> unit
                </div>
            </div>
        </div>
    </div>
</div>

<!-- TABEL LAPORAN LENGKAP -->
<div class="card shadow">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0">
            <i class="fas fa-list"></i> Daftar Barang dengan Detail Stok
        </h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-striped table-hover">
                <thead class="table-primary">
                    <tr>
                        <th width="5%" class="text-center">No</th>
                        <th width="25%">Nama Barang</th>
                        <th width="10%" class="text-center">Satuan</th>
                        <th width="12%" class="text-center">Total Masuk</th>
                        <th width="12%" class="text-center">Total Keluar</th>
                        <th width="12%" class="text-center">Stok Tersedia</th>
                        <th width="10%" class="text-center">Transaksi Masuk</th>
                        <th width="10%" class="text-center">Transaksi Keluar</th>
                        <th width="4%" class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if (mysqli_num_rows($result) > 0) {
                        $no = 1;
                        while ($row = mysqli_fetch_assoc($result)) {
                            $stok = $row['stok_tersedia'];
                            
                            // Tentukan badge status
                            if ($stok == 0) {
                                $badge = '<span class="badge bg-danger">Habis</span>';
                            } elseif ($stok <= 5) {
                                $badge = '<span class="badge bg-warning text-dark">Stok Rendah</span>';
                            } else {
                                $badge = '<span class="badge bg-success">Tersedia</span>';
                            }
                            ?>
                            <tr>
                                <td class="text-center"><?= $no++ ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($row['nama_barang']) ?></strong>
                                    <?php if (!empty($row['keterangan_barang'])): ?>
                                        <br><small class="text-muted"><?= htmlspecialchars($row['keterangan_barang']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center"><?= htmlspecialchars($row['satuan']) ?></td>
                                <td class="text-center">
                                    <span class="text-success">
                                        <i class="fas fa-arrow-down"></i> <?= number_format($row['total_masuk']) ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <span class="text-danger">
                                        <i class="fas fa-arrow-up"></i> <?= number_format($row['total_keluar']) ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <strong class="fs-5"><?= number_format($stok) ?></strong>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-info"><?= number_format($row['jumlah_transaksi_masuk']) ?></span>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-secondary"><?= number_format($row['jumlah_transaksi_keluar']) ?></span>
                                </td>
                                <td class="text-center"><?= $badge ?></td>
                            </tr>
                            <?php
                        }
                    } else {
                        echo '<tr><td colspan="9" class="text-center">Belum ada data barang.</td></tr>';
                    }
                    ?>
                </tbody>
                <tfoot class="table-secondary">
                    <tr>
                        <th colspan="2" class="text-end">TOTAL:</th>
                        <th class="text-center">-</th>
                        <th class="text-center">
                            <strong><?= number_format($total_masuk) ?></strong>
                        </th>
                        <th class="text-center">
                            <strong><?= number_format($total_keluar) ?></strong>
                        </th>
                        <th class="text-center">
                            <strong><?= number_format($total_stok) ?></strong>
                        </th>
                        <th class="text-center">-</th>
                        <th class="text-center">-</th>
                        <th class="text-center">-</th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<!-- FOOTER LAPORAN (untuk print) -->
<div class="row mt-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <p class="mb-0"><strong>Tanggal Laporan:</strong> <?= date('d F Y, H:i:s') ?></p>
                        <p class="mb-0"><strong>Dibuat oleh:</strong> <?= htmlspecialchars($_SESSION['nama']) ?></p>
                    </div>
                    <div class="col-md-6 text-end">
                        <p class="mb-0"><strong>Total Barang:</strong> <?= number_format($total_barang) ?> jenis</p>
                        <p class="mb-0"><strong>Total Stok:</strong> <?= number_format($total_stok) ?> unit</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- INFO BOX -->
<div class="alert alert-info mt-4 no-print">
    <h5><i class="fas fa-info-circle"></i> Penjelasan Laporan:</h5>
    <ul class="mb-0">
        <li><strong>Total Masuk:</strong> Jumlah keseluruhan barang yang pernah masuk untuk jenis barang tersebut</li>
        <li><strong>Total Keluar:</strong> Jumlah keseluruhan barang yang pernah keluar untuk jenis barang tersebut</li>
        <li><strong>Stok Tersedia:</strong> Dihitung dengan rumus: Total Masuk - Total Keluar</li>
        <li><strong>Transaksi Masuk/Keluar:</strong> Menampilkan berapa kali transaksi dilakukan untuk barang tersebut</li>
        <li><strong>Status:</strong> Otomatis ditentukan berdasarkan jumlah stok (Habis / Stok Rendah ≤5 / Tersedia)</li>
    </ul>
</div>

<?php
// Tutup koneksi database
mysqli_close($koneksi);

// Tampilkan footer
require_once '../partials/footer.php';
?>
```

**Penjelasan Penting untuk Siswa:**

1. **JOIN 3 Tabel**: Kita gabungkan data dari `barang`, `barang_masuk`, dan `barang_keluar` dalam satu query. Seperti menggabungkan 3 buku catatan menjadi satu laporan.
2. **COUNT(DISTINCT)**: Menghitung jumlah transaksi unik. Seperti menghitung berapa kali seseorang melakukan transaksi.
3. **Window.print()**: JavaScript untuk membuka dialog print browser. User bisa langsung cetak laporan.
4. **CSS @media print**: Style khusus untuk saat print. Elemen dengan class `no-print` akan disembunyikan saat print.
5. **Table Footer**: Menampilkan total di bagian bawah tabel menggunakan `<tfoot>`.

---

## **6. Langkah 3: Update Header untuk Menu Dashboard**

Kita perlu menambahkan menu "Dashboard" di navbar. Update file `partials/header.php`:

**File: `partials/header.php` (UPDATE - Tambahkan Menu Dashboard)**

Tambahkan menu Dashboard setelah menu "Data Barang" dan sebelum menu "Laporan Stok":

```php
<li class="nav-item">
    <a class="nav-link" href="/stok-barang/barang/index.php">
        <i class="fas fa-box"></i> Data Barang
    </a>
</li>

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
```

---

## **7. Diagram Alur Dashboard**

```
┌─────────────────────────────────────────────────────────────┐
│              ALUR DASHBOARD ADMIN                            │
└─────────────────────────────────────────────────────────────┘

1. USER LOGIN → Akses dashboard/index.php
   ↓
2. CEK LOGIN (Middleware)
   ├─ Belum login? → Redirect ke login.php
   └─ Sudah login? → Lanjut
   ↓
3. EKSEKUSI 5 QUERY PARALEL:
   ├─ Query 1: COUNT(*) FROM barang → Total Barang
   ├─ Query 2: SUM(stok) dengan JOIN → Total Stok
   ├─ Query 3: COUNT(*) FROM barang_masuk → Total Masuk
   ├─ Query 4: COUNT(*) FROM barang_keluar → Total Keluar
   └─ Query 5: JOIN dengan HAVING stok <= 5 → Stok Rendah
   ↓
4. TAMPILKAN HASIL:
   ├─ 4 Card Statistik (warna berbeda)
   ├─ Alert Barang Stok Rendah (jika ada)
   ├─ Tabel Barang Stok Rendah
   └─ Quick Access Menu
   ↓
5. USER KLIK "Laporan Lengkap"
   ↓
6. BUKA laporan/stok-lengkap.php
   ↓
7. QUERY JOIN 3 TABEL:
   │  SELECT ... FROM barang
   │  LEFT JOIN barang_masuk
   │  LEFT JOIN barang_keluar
   │  GROUP BY barang.id
   ↓
8. TAMPILKAN TABEL LENGKAP dengan:
   ├─ Detail setiap barang
   ├─ Total masuk & keluar
   ├─ Stok tersedia
   ├─ Jumlah transaksi
   └─ Status badge
   ↓
9. USER KLIK "Cetak" → window.print()
```

---

## **8. Penjelasan Query Kompleks**

### **Query Total Stok dengan Subquery**

**⚠️ PENTING: Gunakan subquery terpisah untuk menghindari Cartesian product!**

```sql
SELECT 
    SUM(stok_tersedia) AS total_stok
FROM (
    SELECT 
        b.id,
        COALESCE((SELECT SUM(jumlah) FROM barang_masuk WHERE id_barang = b.id), 0) - 
        COALESCE((SELECT SUM(jumlah) FROM barang_keluar WHERE id_barang = b.id), 0) AS stok_tersedia
    FROM barang b
) AS stok_per_barang
```

**Penjelasan:**
1. **Subquery (dalam kurung)**: Hitung stok untuk setiap barang menggunakan subquery terpisah
2. **Query luar**: Jumlahkan semua stok dari hasil subquery
3. **Alias `AS stok_per_barang`**: Nama sementara untuk hasil subquery

**Analogi:** Seperti menghitung total uang di semua dompet:
- Langkah 1: Hitung uang di setiap dompet (subquery dengan subquery terpisah)
- Langkah 2: Jumlahkan semua uang dari semua dompet (query luar)

**Kenapa menggunakan subquery terpisah?**
- Menghindari **Cartesian product** yang terjadi saat LEFT JOIN ke 2 tabel bersamaan
- Jika ada 2 transaksi masuk dan 1 transaksi keluar, JOIN bersamaan menghasilkan 2×1=2 rows
- SUM akan dihitung double: 10 + 5 + 10 + 5 = 30 (SALAH! Seharusnya 15)
- Dengan subquery terpisah: SUM dihitung sekali per tabel = 15 (BENAR!)

**⚠️ PENTING: Jangan gunakan query seperti ini (SALAH):**
```sql
-- ❌ SALAH: Akan menghasilkan error "Invalid use of group function"
SELECT 
    SUM(COALESCE(SUM(bm.jumlah), 0) - COALESCE(SUM(bk.jumlah), 0)) AS total_stok
FROM barang b
LEFT JOIN barang_masuk bm ON b.id = bm.id_barang
LEFT JOIN barang_keluar bk ON b.id = bk.id_barang
GROUP BY b.id
```

**Kenapa salah?**
- MySQL tidak mengizinkan penggunaan fungsi agregat (SUM) di dalam fungsi agregat lain (SUM) secara langsung dengan GROUP BY
- Harus menggunakan subquery untuk menghitung stok per barang dulu, baru kemudian di-SUM

### **Query Stok Rendah dengan HAVING**

**⚠️ PENTING: Gunakan subquery terpisah untuk menghindari Cartesian product!**

```sql
SELECT 
    b.id,
    b.nama_barang,
    b.satuan,
    COALESCE((SELECT SUM(jumlah) FROM barang_masuk WHERE id_barang = b.id), 0) AS total_masuk,
    COALESCE((SELECT SUM(jumlah) FROM barang_keluar WHERE id_barang = b.id), 0) AS total_keluar,
    COALESCE((SELECT SUM(jumlah) FROM barang_masuk WHERE id_barang = b.id), 0) - 
    COALESCE((SELECT SUM(jumlah) FROM barang_keluar WHERE id_barang = b.id), 0) AS stok_tersedia
FROM barang b
HAVING stok_tersedia <= 5 AND stok_tersedia >= 0
ORDER BY stok_tersedia ASC
```

**Perbedaan WHERE vs HAVING:**
- **WHERE**: Filter sebelum GROUP BY (filter data mentah)
- **HAVING**: Filter setelah GROUP BY (filter hasil agregat)

**Contoh:**
```sql
-- WHERE: Filter sebelum grouping
WHERE b.nama_barang LIKE '%Laptop%'  -- Filter nama barang

-- HAVING: Filter setelah grouping
HAVING stok_tersedia <= 5  -- Filter hasil perhitungan stok
```

---

## **9. Testing Dashboard & Laporan**

### **Skenario 1: Akses Dashboard**

1. Login sebagai admin
2. Buka `http://localhost/stok-barang/dashboard/index.php`
3. **Hasil yang diharapkan:**
   - Muncul 4 card statistik dengan angka yang benar
   - Jika ada barang stok rendah, muncul alert dan tabel
   - Quick access menu muncul dengan 4 tombol

### **Skenario 2: Cek Statistik**

1. Buka dashboard
2. Bandingkan angka di card dengan data di database:
   - Total Barang = jumlah baris di tabel `barang`
   - Total Stok = jumlah semua stok tersedia
   - Total Masuk = jumlah baris di tabel `barang_masuk`
   - Total Keluar = jumlah baris di tabel `barang_keluar`
3. **Hasil yang diharapkan:** Semua angka sesuai dengan data di database

### **Skenario 3: Barang Stok Rendah**

1. Pastikan ada barang dengan stok ≤ 5
2. Buka dashboard
3. **Hasil yang diharapkan:**
   - Muncul alert warning
   - Tabel barang stok rendah muncul
   - Barang dengan stok 0 muncul dengan badge merah

### **Skenario 4: Laporan Lengkap**

1. Buka `http://localhost/stok-barang/laporan/stok-lengkap.php`
2. **Hasil yang diharapkan:**
   - Tabel menampilkan semua barang
   - Kolom Total Masuk, Total Keluar, Stok Tersedia terisi dengan benar
   - Footer menampilkan total yang benar
   - Status badge sesuai dengan stok

### **Skenario 5: Fitur Cetak**

1. Buka laporan lengkap
2. Klik tombol "Cetak Laporan"
3. **Hasil yang diharapkan:**
   - Dialog print browser muncul
   - Tombol "Cetak" dan "Kembali" tidak muncul di preview print
   - Tabel dan data tampil rapi untuk print

### **Skenario 6: Akses Tanpa Login**

1. Logout terlebih dahulu
2. Coba akses: `http://localhost/stok-barang/dashboard/index.php`
3. **Hasil yang diharapkan:**
   - Otomatis di-redirect ke login.php
   - Muncul pesan: "Anda harus login terlebih dahulu..."

---

## **10. Tantangan Mikro**

### **Tantangan #1: Tambahkan Grafik/Chart**

Tambahkan library Chart.js untuk menampilkan grafik:
- Grafik pie chart untuk distribusi stok per barang
- Grafik bar chart untuk perbandingan masuk vs keluar

**Hint:** Gunakan CDN Chart.js dan buat canvas untuk chart.

### **Tantangan #2: Filter Laporan Berdasarkan Tanggal**

Tambahkan form filter di laporan lengkap:
- Filter berdasarkan tanggal mulai dan tanggal akhir
- Hanya tampilkan transaksi dalam rentang tanggal tersebut
- Update query dengan WHERE tanggal_masuk/tanggal_keluar BETWEEN

### **Tantangan #3: Export ke Excel/PDF**

Tambahkan tombol export:
- Export ke Excel menggunakan library PHPExcel atau PhpSpreadsheet
- Export ke PDF menggunakan library TCPDF atau FPDF
- File terdownload otomatis dengan nama: `Laporan_Stok_<?= date('Y-m-d') ?>.xlsx`

### **Tantangan #4: Dashboard Real-Time dengan AJAX**

Buat dashboard yang auto-refresh setiap 30 detik:
- Gunakan JavaScript setInterval()
- AJAX untuk update statistik tanpa reload halaman
- Tampilkan indikator "Data terakhir update: ..."

### **Tantangan #5: Statistik Per Periode**

Tambahkan card statistik tambahan:
- Transaksi masuk hari ini
- Transaksi keluar hari ini
- Transaksi masuk bulan ini
- Transaksi keluar bulan ini

---

## **11. Kesimpulan Modul 4**

Selamat! Anda telah berhasil membuat Dashboard Admin dan Laporan Stok Lengkap. Kini Anda memahami:

✅ Cara membuat dashboard dengan statistik menggunakan query agregat SQL
✅ Menggunakan COUNT, SUM, dan fungsi agregat lainnya
✅ Query JOIN 3 tabel untuk laporan detail
✅ Menggunakan HAVING untuk filter hasil agregat
✅ Membuat UI yang menarik dengan Bootstrap 5 card layout
✅ Implementasi fitur cetak dengan JavaScript window.print()
✅ CSS media query untuk styling khusus print

### **Rangkuman 4 Modul:**

**Modul 1:** CRUD Barang + Laporan Stok Dasar
- Fondasi sistem dengan operasi CRUD lengkap
- Query JOIN untuk menghitung stok dinamis

**Modul 2:** Login, Session, Logout, Hak Akses
- Sistem keamanan dengan session management
- Pembatasan akses berdasarkan status login

**Modul 3:** Transaksi Barang Masuk & Keluar
- Sistem pencatatan transaksi dengan validasi stok
- Integrasi transaksi dengan sistem stok

**Modul 4:** Dashboard Admin + Laporan Final
- Pusat kendali sistem dengan statistik lengkap
- Laporan detail dengan JOIN 3 tabel

### **Sistem Lengkap!**

Sekarang Anda telah memiliki **sistem manajemen stok barang yang lengkap dan profesional**! Sistem ini sudah siap digunakan untuk:
- Manajemen gudang kecil-menengah
- Proyek pembelajaran SMK
- Portfolio untuk melamar kerja
- Dasar untuk pengembangan sistem lebih lanjut

**Selamat! Anda sekarang adalah Full-Stack Developer yang mampu membuat sistem CRUD lengkap dengan keamanan dan dashboard profesional! 🎉🚀**

---

## **12. Referensi & Sumber Belajar**

### **Query SQL yang Dipelajari:**
- `COUNT(*)` - Menghitung jumlah baris
- `SUM()` - Menjumlahkan nilai
- `COALESCE()` - Mengganti NULL dengan nilai default
- `LEFT JOIN` - Menggabungkan tabel dengan kondisi
- `GROUP BY` - Mengelompokkan data
- `HAVING` - Filter setelah GROUP BY
- Subquery - Query di dalam query

### **Fungsi PHP yang Dipelajari:**
- `mysqli_query()` - Eksekusi query
- `mysqli_fetch_assoc()` - Ambil data dalam bentuk array
- `mysqli_num_rows()` - Hitung jumlah baris hasil
- `number_format()` - Format angka dengan pemisah ribuan
- `date()` - Format tanggal dan waktu

### **Fitur Bootstrap 5 yang Digunakan:**
- Card component
- Table component
- Alert component
- Badge component
- Grid system (row, col)

### **JavaScript yang Digunakan:**
- `window.print()` - Membuka dialog print

**Terus belajar dan kembangkan sistem ini lebih lanjut! Semoga sukses! 🌟**

