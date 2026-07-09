<?php include ROOT_PATH.'/includes/header.php'; ?>
<div style="min-height:100vh;display:flex;align-items:center;justify-content:center;background:#f1f5f9;font-family:'Inter',sans-serif">
  <div class="text-center p-4">
    <div style="font-size:5rem;font-weight:800;color:#ef4444;line-height:1">403</div>
    <h2 style="color:#1e293b;margin:.5rem 0">Akses Ditolak</h2>
    <p style="color:#64748b">Anda tidak memiliki izin mengakses halaman ini.</p>
    <a href="<?=BASE_URL?>/dashboard.php" style="background:#2563eb;color:#fff;padding:.75rem 1.5rem;border-radius:8px;text-decoration:none;font-weight:600;display:inline-block;margin-top:1rem"><i class="fas fa-home me-2"></i>Kembali ke Dashboard</a>
  </div>
</div>
<?php include ROOT_PATH.'/includes/footer.php'; ?>
