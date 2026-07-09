-- ============================================================
-- SiStok Pro v2 — Database Schema & Data Dummy
-- ============================================================
-- Cara Import:
--   1. Buka phpMyAdmin → http://localhost/phpmyadmin
--   2. Klik tab "Import"
--   3. Pilih file ini → Klik "Go"
-- ============================================================



SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS stock_history;
DROP TABLE IF EXISTS barang;
DROP TABLE IF EXISTS kategori;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS pemasok;
DROP TABLE IF EXISTS pelanggan;
SET FOREIGN_KEY_CHECKS = 1;

-- ── USERS ───────────────────────────────────────────────────
CREATE TABLE `users` (
  `id`         INT AUTO_INCREMENT PRIMARY KEY,
  `nama`       VARCHAR(100) NOT NULL,
  `username`   VARCHAR(50)  NOT NULL UNIQUE,
  `password`   VARCHAR(255) NOT NULL,
  `email`      VARCHAR(100) DEFAULT NULL,
  `role`       ENUM('super_admin','staff_gudang','manager') NOT NULL DEFAULT 'staff_gudang',
  `is_active`  TINYINT(1) NOT NULL DEFAULT 1,
  `last_login` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_role` (`role`), KEY `idx_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── KATEGORI ────────────────────────────────────────────────
CREATE TABLE `kategori` (
  `id`         INT AUTO_INCREMENT PRIMARY KEY,
  `nama`       VARCHAR(100) NOT NULL,
  `deskripsi`  TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── BARANG ──────────────────────────────────────────────────
CREATE TABLE `barang` (
  `id`            INT AUTO_INCREMENT PRIMARY KEY,
  `sku`           VARCHAR(50)   NOT NULL UNIQUE,
  `nama`          VARCHAR(200)  NOT NULL,
  `kategori_id`   INT DEFAULT NULL,
  `harga`         DECIMAL(15,2) NOT NULL DEFAULT 0,
  `stok`          INT NOT NULL DEFAULT 0,
  `stok_minimum`  INT NOT NULL DEFAULT 10,
  `lokasi_rak`    VARCHAR(100)  DEFAULT NULL,
  `deskripsi`     TEXT DEFAULT NULL,
  `satuan`        VARCHAR(20)   NOT NULL DEFAULT 'pcs',
  `created_by`    INT DEFAULT NULL,
  `updated_by`    INT DEFAULT NULL,
  `created_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_sku` (`sku`), KEY `idx_kategori` (`kategori_id`), KEY `idx_stok` (`stok`),
  CONSTRAINT `fk_barang_kat` FOREIGN KEY (`kategori_id`) REFERENCES `kategori` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── STOCK HISTORY ───────────────────────────────────────────
CREATE TABLE `stock_history` (
  `id`           INT AUTO_INCREMENT PRIMARY KEY,
  `barang_id`    INT NOT NULL,
  `user_id`      INT DEFAULT NULL,
  `jenis`        ENUM('masuk','keluar','adjustment') NOT NULL,
  `jumlah`       INT NOT NULL,
  `stok_sebelum` INT NOT NULL,
  `stok_sesudah` INT NOT NULL,
  `keterangan`   VARCHAR(500) DEFAULT NULL,
  `created_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_barang` (`barang_id`), KEY `idx_user` (`user_id`), KEY `idx_created` (`created_at`),
  CONSTRAINT `fk_hist_barang` FOREIGN KEY (`barang_id`) REFERENCES `barang` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_hist_user`   FOREIGN KEY (`user_id`)   REFERENCES `users`  (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── PEMASOK ─────────────────────────────────────────────────
CREATE TABLE `pemasok` (
  `id`         INT AUTO_INCREMENT PRIMARY KEY,
  `nama`       VARCHAR(150) NOT NULL,
  `kontak`     VARCHAR(100) DEFAULT NULL,
  `email`      VARCHAR(100) DEFAULT NULL,
  `alamat`     TEXT DEFAULT NULL,
  `keterangan` TEXT DEFAULT NULL,
  `is_active`  TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── PELANGGAN ───────────────────────────────────────────────
CREATE TABLE `pelanggan` (
  `id`         INT AUTO_INCREMENT PRIMARY KEY,
  `nama`       VARCHAR(150) NOT NULL,
  `kontak`     VARCHAR(100) DEFAULT NULL,
  `email`      VARCHAR(100) DEFAULT NULL,
  `alamat`     TEXT DEFAULT NULL,
  `is_active`  TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- DATA DUMMY
-- ============================================================

-- USERS (password diset lewat generate_password.php)
INSERT INTO `users` (`nama`,`username`,`password`,`email`,`role`) VALUES
('Budi Santoso (Super Admin)','superadmin','$2y$12$placeholder_run_generate','superadmin@sistokpro.id','super_admin'),
('Budi Santoso','staff1','$2y$12$placeholder_run_generate','budisantoso@gmail.com','staff_gudang'),
('Siti Rahayu','staff2','$2y$12$placeholder_run_generate','siti@sistokpro.id','staff_gudang'),
('Santoso','manager1','$2y$12$placeholder_run_generate','manager@gmail.com','manager'),
('Dewi Kusuma','manager2','$2y$12$placeholder_run_generate','dewi@sistokpro.id','manager');

-- KATEGORI
INSERT INTO `kategori` (`nama`,`deskripsi`) VALUES
('Elektronik','Produk elektronik, gadget, dan perangkat komputer'),
('Furnitur','Peralatan dan furnitur kantor'),
('Alat Tulis Kantor','ATK dan perlengkapan administrasi kantor'),
('Spare Part','Komponen dan spare part mesin produksi'),
('Konsumsi','Barang konsumsi harian operasional'),
('Keselamatan','Alat Pelindung Diri (APD) dan keselamatan K3'),
('Pakaian & APD','Seragam kerja dan alat pelindung diri'),
('Packaging','Material kemasan dan packaging barang');

-- BARANG (34 item — semua kategori terisi)
INSERT INTO `barang` (`sku`,`nama`,`kategori_id`,`harga`,`stok`,`stok_minimum`,`lokasi_rak`,`deskripsi`,`satuan`,`created_by`) VALUES
-- Elektronik (id=1)
('BRG-ELK-2401-0001','Laptop ASUS VivoBook 14 i5',         1,8500000, 15, 5,'A-01','Laptop 14" Intel Core i5 Gen 12, RAM 8GB, SSD 512GB','unit',1),
('BRG-ELK-2401-0002','Monitor LG 24 inch FHD IPS',          1,2750000,  8, 5,'A-02','Monitor 24 inch Full HD IPS 75Hz anti-glare','unit',1),
('BRG-ELK-2401-0003','Keyboard Wireless Logitech MK270',    1, 285000, 25,10,'A-03','Keyboard wireless combo set dengan mouse','pcs',1),
('BRG-ELK-2401-0004','Mouse Wireless Logitech M185',        1, 165000,  3,10,'A-04','Mouse wireless 2.4GHz nano receiver, baterai tahan 12 bulan','pcs',1),
('BRG-ELK-2401-0005','UPS APC Back-UPS 650VA',              1,1250000,  6, 3,'A-05','UPS 650VA / 400W, 8 outlet, AVR built-in','unit',1),
('BRG-ELK-2401-0006','Printer Canon PIXMA iP2870S',         1, 650000,  0, 3,'A-06','Printer inkjet warna, koneksi USB, cetak hingga A4','unit',1),
('BRG-ELK-2401-0007','Scanner Fujitsu ScanSnap iX1300',     1,3500000,  4, 2,'A-07','Scanner dokumen otomatis duplex ADF 40 lembar','unit',1),
('BRG-ELK-2401-0008','Router WiFi TP-Link Archer AX23',     1, 625000, 12, 5,'A-08','Wi-Fi 6 Dual Band AX1800, 4 antena, MU-MIMO','unit',1),
-- Furnitur (id=2)
('BRG-FUR-2401-0001','Kursi Ergonomis Kantor Premium',       2,1850000, 20, 8,'B-01','Kursi ergonomis mesh, sandaran kepala adjustable, armrest 4D','unit',1),
('BRG-FUR-2401-0002','Meja Kerja L-Shape 160x120cm',        2,2300000,  7, 3,'B-02','Meja kerja bentuk L, material MDF anti-gores, warna walnut','unit',1),
('BRG-FUR-2401-0003','Lemari Arsip Besi 4 Laci',            2,1650000,  5, 2,'B-03','Lemari arsip besi anti-karat, 4 laci lockable, warna grey','unit',1),
('BRG-FUR-2401-0004','Rak Buku Kayu Jati 5 Susun',          2, 875000,  2, 5,'B-04','Rak buku kayu solid 80x30x180cm, finishing natural jati','unit',1),
-- ATK (id=3)
('BRG-ATK-2401-0001','Kertas HVS A4 80gr Sinardunia (Rim)', 3,  58000, 85,20,'C-01','Kertas HVS A4 80gr per rim 500 lembar, putih cerah','rim',1),
('BRG-ATK-2401-0002','Pulpen Pilot BP-S Hitam',             3,   8500, 45,20,'C-02','Pulpen ballpoint oil-based tinta hitam, ukuran 0.7mm','pcs',1),
('BRG-ATK-2401-0003','Spidol Whiteboard Snowman 4-Set',     3,  45000,  8,10,'C-03','Set 4 warna spidol papan tulis (hitam, merah, biru, hijau)','set',1),
('BRG-ATK-2401-0004','Tinta Printer Canon PG-810 Black',    3,  95000,  4,10,'C-04','Tinta printer Canon original, warna hitam PG-810','pcs',1),
('BRG-ATK-2401-0005','Map Plastik Transparan Folio',        3,   5500,120,50,'C-05','Map plastik bening folio, tebal 0.15mm, mudah diselip','pcs',1),
('BRG-ATK-2401-0006','Stapler Joyko ST-188',                3,  35000, 18, 5,'C-06','Stapler heavy duty 24/6, kapasitas 30 lembar, warna hitam','pcs',1),
-- Spare Part (id=4)
('BRG-SPA-2401-0001','Baut M8 x 30mm Grade 8.8 (Pack 50)', 4,  25000, 40,15,'D-01','Baut besi hexagonal M8x30mm Grade 8.8, pack isi 50 pcs','pack',1),
('BRG-SPA-2401-0002','Oli Mesin Mineral SAE 40 (1L)',       4,  85000, 22,10,'D-02','Oli mesin mineral SAE 40 kemasan 1 liter, merk Prima XP','liter',1),
('BRG-SPA-2401-0003','V-Belt Industrial A-58',              4,  78000,  6, 5,'D-03','V-Belt standar industrial tipe A-58, panjang 1473mm','pcs',1),
('BRG-SPA-2401-0004','Bearing 6205 ZZ SKF',                 4, 125000,  2, 5,'D-04','Deep groove ball bearing 6205ZZ merk SKF, bore 25mm','pcs',1),
-- Konsumsi (id=5)
('BRG-KON-2401-0001','Kopi Nescafe Classic 250gr',          5,  65000, 30,10,'E-01','Kopi instant Nescafe Classic, botol 250 gram','botol',1),
('BRG-KON-2401-0002','Air Mineral Aqua 600ml (Karton 24)',  5,  48000, 50,20,'E-02','Air mineral Aqua 600ml per karton isi 24 botol','karton',1),
('BRG-KON-2401-0003','Tisu Meja Paseo 250 Lembar',         5,  18500,  7,15,'E-03','Tisu meja Paseo 2-ply 250 lembar per pak','pak',1),
('BRG-KON-2401-0004','Sabun Cuci Tangan Dettol 250ml',     5,  28000, 35,10,'E-04','Sabun cair antibakteri Dettol Original 250ml pump','botol',1),
-- Keselamatan (id=6)
('BRG-K3A-2401-0001','Helm Safety MSA V-Gard Kuning',       6, 125000, 15, 5,'F-01','Helm keselamatan MSA V-Gard, SNI certified, warna kuning','pcs',1),
('BRG-K3A-2401-0002','Sepatu Safety Krisbow 8 inch',        6, 345000,  4, 5,'F-02','Sepatu safety steel toe cap SNI, tinggi 8 inch, warna hitam','pasang',1),
('BRG-K3A-2401-0003','Rompi Hi-Vis Reflektif Kuning',       6,  85000, 20, 8,'F-03','Rompi keselamatan high-visibility reflektif, warna kuning lime','pcs',1),
('BRG-K3A-2401-0004','APAR CO2 3.5kg Fujiex',               6, 850000,  3, 3,'F-04','Alat pemadam api ringan CO2 kapasitas 3.5kg, merk Fujiex','unit',1),
('BRG-K3A-2401-0005','Masker N95 3M 8210 (Box 20)',         6, 285000,  9,10,'F-05','Masker respirator N95 particulate 3M 8210, per box isi 20','box',1),
-- Packaging (id=8)
('BRG-PAK-2401-0001','Kardus Box 30x20x20cm (Pack 20)',     8,  85000, 60,20,'H-01','Kardus corrugated 3-ply ukuran 30x20x20cm, pack isi 20 lembar','pack',1),
('BRG-PAK-2401-0002','Lakban Packing Coklat 2 inch',        8,  12500, 90,30,'H-02','Lakban OPP coklat 2 inch x 50 meter, kualitas premium','roll',1),
('BRG-PAK-2401-0003','Bubble Wrap 50cm x 10m Roll',         8,  55000, 25,10,'H-03','Bubble wrap proteksi barang 50cm x 10m, ukuran bubble 10mm','roll',1);

-- STOCK HISTORY (riwayat transaksi dummy)
INSERT INTO `stock_history` (`barang_id`,`user_id`,`jenis`,`jumlah`,`stok_sebelum`,`stok_sesudah`,`keterangan`,`created_at`) VALUES
(1,1,'masuk',15,0,15,'Stok awal penambahan barang','2024-01-10 08:00:00'),
(2,1,'masuk',10,0,10,'Stok awal penambahan barang','2024-01-10 08:05:00'),
(13,1,'masuk',100,0,100,'Pembelian kertas bulk Q1 2024 — PO-2024-001','2024-01-15 09:00:00'),
(1,2,'keluar',2,15,13,'Peminjaman untuk WFH karyawan baru','2024-02-10 13:00:00'),
(13,2,'keluar',15,100,85,'Distribusi ke Divisi HRD & Marketing','2024-02-01 10:30:00'),
(14,2,'keluar',5,50,45,'Kebutuhan operasional bulanan','2024-02-05 11:00:00'),
(4,2,'keluar',12,15,3,'Distribusi mouse untuk karyawan baru batch Feb','2024-03-05 14:00:00'),
(6,1,'keluar',2,2,0,'Printer rusak total, tidak dapat diperbaiki','2024-03-10 10:00:00'),
(27,1,'masuk',10,5,15,'Restock APD bulanan dari supplier','2024-03-15 08:00:00'),
(22,2,'keluar',3,25,22,'Penggunaan oli untuk maintenance mesin produksi','2024-03-20 13:30:00'),
(3,2,'keluar',5,30,25,'Distribusi keyboard ke tim IT','2024-03-01 08:30:00'),
(25,2,'masuk',20,10,30,'Restok bulanan kopi kantor','2024-02-15 09:00:00'),
(1,1,'masuk',4,13,17,'Pengadaan tambahan laptop Q2','2024-04-05 09:00:00'),
(13,2,'keluar',10,85,75,'Distribusi ke Divisi Keuangan','2024-04-10 14:00:00'),
(4,1,'adjustment',0,3,3,'Stock opname Q1 2024 — konfirmasi','2024-04-01 08:00:00'),
(6,1,'masuk',2,0,2,'Pengadaan printer baru pengganti','2024-04-12 10:00:00'),
(6,2,'keluar',2,2,0,'Printer rusak lagi, dikembalikan','2024-04-15 16:00:00'),
(9,2,'keluar',3,20,17,'Kursi untuk ruang rapat baru','2024-04-18 11:00:00'),
(28,2,'keluar',1,4,3,'Penggantian sepatu safety staff gudang','2024-04-20 08:30:00'),
(31,2,'masuk',5,9,14,'Restock APAR tahunan','2024-05-01 09:00:00');

-- PEMASOK (supplier data)
INSERT INTO `pemasok` (`nama`,`kontak`,`email`,`alamat`,`keterangan`) VALUES
('PT. Maju Jaya Elektronik','021-5551234','info@majujaya.co.id','Jl. Elektronik No.12, Jakarta Barat','Supplier utama produk elektronik dan komputer'),
('CV. Kertas Nusantara','031-7778888','sales@kertasnusantara.com','Jl. Industri Raya No.45, Surabaya','Pemasok kertas HVS dan ATK'),
('PT. Safety First Indonesia','022-4445566','order@safetyfirst.id','Jl. K3 No.7, Bandung','Supplier alat keselamatan dan APD bersertifikat SNI'),
('UD. Teknik Mandiri','0341-123456','teknikmandiri@gmail.com','Jl. Bengkel No.23, Malang','Supplier spare part mesin dan bearing industrial');

-- PELANGGAN
INSERT INTO `pelanggan` (`nama`,`kontak`,`email`,`alamat`) VALUES
('Divisi HRD PT. Nusantara','ext.201','hrd@nusantara.co.id','Gedung Nusantara Lt.3, Jakarta'),
('Departemen IT','ext.305','it@perusahaan.id','Ruang Server Lt.2'),
('Divisi Marketing','ext.412','marketing@perusahaan.id','Ruang Marketing Lt.4'),
('Departemen Produksi','ext.501','produksi@perusahaan.id','Gedung Produksi, Area Pabrik');

-- ============================================================
-- ✅ IMPORT SELESAI!
-- ============================================================
-- Langkah selanjutnya:
-- 1. Buka: http://localhost/sistok-pro-v2/generate_password.php
-- 2. Tunggu hingga password ter-update
-- 3. Login dengan: superadmin / admin123
-- ============================================================
