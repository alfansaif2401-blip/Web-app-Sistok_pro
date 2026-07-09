# TODO — Perbaikan Dashboard Salah Role / Halaman Kosong

## Step 1
- Update mekanisme autentikasi/role agar lebih robust:
  - Tambahkan fallback redirect saat role tidak dikenal.
  - Tambahkan debug minimal (tanpa merusak UI) untuk membantu tracing session role.

## Step 2
- (Opsional tapi disarankan) Pastikan `Auth::ROLE_*` dan nilai di database `users.role` match.

## Step 3
- Test:
  - Login sebagai super_admin -> dashboard tampil & menu sesuai.
  - Login sebagai staff_gudang -> diarahkan ke halaman yang tepat (barang/index.php) dan bukan halaman kosong.
  - Login sebagai manager -> menu/akses sesuai.

## Step 4
- Update dokumentasi singkat di README bila diperlukan.

