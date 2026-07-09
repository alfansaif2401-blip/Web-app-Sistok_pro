<?php
require_once __DIR__.'/config.php';
Auth::check();

$user = Auth::user();
$db   = Database::getInstance();

// Update profile
$success = ''; $errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && Auth::verifyCsrf($_POST['csrf_token'] ?? '')) {
    $nama  = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pwd   = $_POST['password'] ?? '';
    $cpwd  = $_POST['confirm_password'] ?? '';

    if (!$nama) {
        $errors[] = 'Nama tidak boleh kosong.';
    } else {
        if ($pwd) {
            if (strlen($pwd) < 6)      $errors[] = 'Password baru minimal 6 karakter.';
            elseif ($pwd !== $cpwd)    $errors[] = 'Konfirmasi password tidak cocok.';
        }
        if (empty($errors)) {
            if ($pwd) {
                $db->execute("UPDATE users SET nama=?, email=?, password=? WHERE id=?",
                    [$nama, $email ?: null, password_hash($pwd, PASSWORD_DEFAULT), $user['id']]);
            } else {
                $db->execute("UPDATE users SET nama=?, email=? WHERE id=?",
                    [$nama, $email ?: null, $user['id']]);
            }
            $_SESSION['user_nama'] = $nama;
            $_SESSION['user_email'] = $email;
            $success = 'Profil berhasil diperbarui!';
            $user = Auth::user();
        }
    }
}

// Get full user data
$fullUser = $db->fetchOne("SELECT * FROM users WHERE id=?", [$user['id']]);
$activityCount = $db->fetchOne("SELECT COUNT(*) AS t FROM stock_history WHERE user_id=?", [$user['id']]);
$lastActivity  = $db->fetchOne("SELECT created_at FROM stock_history WHERE user_id=? ORDER BY created_at DESC LIMIT 1", [$user['id']]);

$pageTitle   = 'Profil Saya';
$breadcrumbs = [['label' => 'Profil Saya']];
include ROOT_PATH . '/includes/header.php';
?>
<div class="d-flex">
<?php include ROOT_PATH.'/includes/sidebar.php'; ?>
<div class="main-wrap flex-fill">
<?php include ROOT_PATH.'/includes/navbar.php'; ?>
<main class="page-content">

  <div class="page-hdr">
    <div><h4><i class="fas fa-user-circle text-primary me-2"></i>Profil Saya</h4>
    <p>Kelola informasi akun dan keamanan login Anda</p></div>
  </div>

  <div class="row g-4">
    <!-- Profile Card -->
    <div class="col-lg-4">
      <div class="card text-center">
        <div class="card-body py-4">
          <div class="mx-auto mb-3" style="width:80px;height:80px;background:linear-gradient(135deg,#2563eb,#06b6d4);border-radius:20px;display:flex;align-items:center;justify-content:center;font-size:2rem;color:#fff;font-weight:700">
            <?=Auth::getInitials($fullUser['nama'])?>
          </div>
          <h5 class="fw-700 mb-1"><?=htmlspecialchars($fullUser['nama'])?></h5>
          <div class="mb-2"><code style="font-size:.8rem">@<?=htmlspecialchars($fullUser['username'])?></code></div>
          <span class="badge bg-<?=Auth::getRoleBadge($fullUser['role'])?> mb-3"><?=Auth::getRoleLabel($fullUser['role'])?></span>
          <div class="border rounded-3 p-3 mt-3" style="font-size:.78rem">
            <div class="d-flex justify-content-between mb-2">
              <span class="text-muted">Total Aktivitas</span>
              <strong><?=number_format((int)($activityCount['t']??0))?></strong>
            </div>
            <div class="d-flex justify-content-between mb-2">
              <span class="text-muted">Login Terakhir</span>
              <strong><?=$fullUser['last_login']?date('d M Y',strtotime($fullUser['last_login'])):'—'?></strong>
            </div>
            <div class="d-flex justify-content-between">
              <span class="text-muted">Aktivitas Terakhir</span>
              <strong><?=$lastActivity?date('d M Y',strtotime($lastActivity['created_at'])):'—'?></strong>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Edit Form -->
    <div class="col-lg-8">
      <?php if ($success): ?>
      <div class="alert alert-success alert-dismissible fade show mb-4" style="font-size:.82rem">
        <i class="fas fa-check-circle me-2"></i><?=htmlspecialchars($success)?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
      <?php endif; ?>
      <?php if ($errors): ?>
      <div class="alert alert-danger mb-4" style="font-size:.82rem">
        <i class="fas fa-circle-xmark me-2"></i><?=implode('<br>', array_map('htmlspecialchars', $errors))?>
      </div>
      <?php endif; ?>

      <div class="card">
        <div class="card-hdr"><h6 class="card-title"><i class="fas fa-pen-to-square text-primary me-2"></i>Edit Informasi Profil</h6></div>
        <div class="card-body">
          <form method="POST">
            <input type="hidden" name="csrf_token" value="<?=Auth::generateCsrfToken()?>">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label">Nama Lengkap *</label>
                <input type="text" name="nama" class="form-control" value="<?=htmlspecialchars($fullUser['nama'])?>" required>
              </div>
              <div class="col-md-6">
                <label class="form-label">Username <small class="text-muted">(tidak dapat diubah)</small></label>
                <input type="text" class="form-control" value="<?=htmlspecialchars($fullUser['username'])?>" disabled>
              </div>
              <div class="col-12">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" value="<?=htmlspecialchars($fullUser['email']??'')?>">
              </div>
            </div>

            <hr class="my-4">
            <h6 class="fw-600 mb-3"><i class="fas fa-lock text-warning me-2"></i>Ubah Password <small class="text-muted fw-normal">(kosongkan jika tidak ingin mengubah)</small></h6>
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label">Password Baru</label>
                <div class="input-group">
                  <input type="password" name="password" id="pwd1" class="form-control" minlength="6" placeholder="Min. 6 karakter">
                  <button type="button" class="input-group-text" onclick="tgl('pwd1','i1')"><i class="fas fa-eye" id="i1" style="font-size:.78rem"></i></button>
                </div>
              </div>
              <div class="col-md-6">
                <label class="form-label">Konfirmasi Password Baru</label>
                <div class="input-group">
                  <input type="password" name="confirm_password" id="pwd2" class="form-control" placeholder="Ulangi password baru">
                  <button type="button" class="input-group-text" onclick="tgl('pwd2','i2')"><i class="fas fa-eye" id="i2" style="font-size:.78rem"></i></button>
                </div>
              </div>
            </div>

            <div class="d-flex gap-2 justify-content-end mt-4">
              <button type="submit" class="btn btn-primary px-4">
                <i class="fas fa-save me-1"></i>Simpan Perubahan
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>

</main>
</div>
</div>
<script>
function tgl(inputId, iconId){
  const i=document.getElementById(inputId), ic=document.getElementById(iconId);
  i.type=i.type==='password'?'text':'password';
  ic.className='fas fa-'+(i.type==='text'?'eye-slash':'eye'); ic.style.fontSize='.78rem';
}
</script>
<?php include ROOT_PATH.'/includes/footer.php'; ?>
