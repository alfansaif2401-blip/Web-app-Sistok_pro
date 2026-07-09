# 🏭 SiStok Pro v2 — Panduan Instalasi & Running

## ✅ Persyaratan
- PHP 8.0+  |  MySQL 5.7+ / MariaDB 10.3+  |  Apache (XAMPP/Laragon)

## 🚀 Instalasi 5 Langkah

### 1️⃣ Letakkan Folder
```
XAMPP  → C:\xampp\htdocs\sistok-pro-v2\
Laragon→ C:\laragon\www\sistok-pro-v2\
```

### 2️⃣ Import Database
- Buka http://localhost/phpmyadmin
- Klik tab **Import** → pilih **database.sql** → klik **Go**

### 3️⃣ Sesuaikan config.php (jika perlu)
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'sistok_pro');
define('DB_USER', 'root');
define('DB_PASS', '');          // kosong = XAMPP default
define('BASE_URL', '/sistok-pro-v2');
```

### 4️⃣ Fix Password (WAJIB, jalankan sekali!)
```
http://localhost/sistok-pro-v2/generate_password.php
```
**Hapus file ini setelah dijalankan!**

### 5️⃣ Login
```
http://localhost/sistok-pro-v2
```

## 🔑 Akun Demo
| Username    | Password   | Role         |
|-------------|------------|--------------|
| superadmin  | admin123   | Super Admin  |
| staff1      | staff123   | Staff Gudang |
| manager1    | manager123 | Manager      |

## 📦 Fitur Lengkap
- ✅ Login premium glassmorphism + toggle password
- ✅ Dashboard KPI cards + Chart.js grafik stok
- ✅ Alert kritis animasi + badge sidebar
- ✅ CRUD Barang via AJAX modal + SweetAlert2
- ✅ Stok Masuk / Keluar / Transfer / Penyesuaian
- ✅ Manajemen User RBAC (3 role)
- ✅ Manajemen Kategori + Pemasok + Pelanggan
- ✅ Laporan + Riwayat Mutasi + Audit Log
- ✅ Export CSV + Print
- ✅ DataTables search/sort/paginate
- ✅ CSRF Protection + bcrypt + Session Guard
