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
-- Jika perlu reset password, jalankan fix_password.php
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
-- 
-- ⚠️ PENTING: Menggunakan subquery terpisah untuk menghindari Cartesian product
-- yang menyebabkan perhitungan SUM menjadi salah saat ada multiple rows
-- ================================================
/*
SELECT
    b.id,
    b.nama_barang,
    b.satuan,
    COALESCE((SELECT SUM(jumlah) FROM barang_masuk WHERE id_barang = b.id), 0) AS total_masuk,
    COALESCE((SELECT SUM(jumlah) FROM barang_keluar WHERE id_barang = b.id), 0) AS total_keluar,
    COALESCE((SELECT SUM(jumlah) FROM barang_masuk WHERE id_barang = b.id), 0) - 
    COALESCE((SELECT SUM(jumlah) FROM barang_keluar WHERE id_barang = b.id), 0) AS stok_tersedia
FROM barang b
ORDER BY b.nama_barang;
*/

