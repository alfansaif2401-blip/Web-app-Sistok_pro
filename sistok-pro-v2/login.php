<?php
require_once __DIR__.'/config.php';
require_once ROOT_PATH.'/classes/Database.php';
require_once ROOT_PATH.'/classes/Auth.php';

if(!empty($_SESSION['logged_in'])){ 
    header('Location:'.BASE_URL.'/dashboard.php');
    exit; 
}

$error='';$success='';
if(isset($_GET['logout'])) $success='Anda berhasil keluar dari sistem.';

if($_SERVER['REQUEST_METHOD']==='POST'){
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if(!empty($username) && !empty($password)){
        try {
            // Mengambil instance koneksi database bawaan sistem
            $db = Database::getInstance()->getConnection();
            
            // Mengambil data user berdasarkan username yang aktif
            $stmt = $db->prepare("SELECT * FROM users WHERE username = :username AND is_active = 1");
            $stmt->execute([':username' => $username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            // Sesuaikan dengan format password di database (bcrypt hash)
            if($user && password_verify($password, $user['password'])){

                session_regenerate_id(true);

                // Set session global yang dibutuhkan oleh dashboard sistem
                $_SESSION['logged_in']  = true;
                $_SESSION['user_id']    = (int)$user['id'];
                $_SESSION['user_uname']  = $user['username'];
                $_SESSION['user_nama']   = $user['nama'];
                $_SESSION['user_role']   = $user['role'];
                $_SESSION['user_email']  = $user['email'] ?? '';

                error_log('[SISTOK_LOGIN] success user_id='.(int)($_SESSION['user_id']??0).' role='.(string)($_SESSION['user_role']??'').' uname='.(string)($_SESSION['user_uname']??''));

                header('Location:'.BASE_URL.'/dashboard.php');
                exit;
            } else {
                error_log('[SISTOK_LOGIN] failed uname='.(string)$username.' msg=Username atau password salah.');
                $error = 'Username atau password salah.';
            }
        } catch (PDOException $e) {
            $error = 'Terjadi gangguan koneksi pada server database.';
        }
    } else {
        $error = 'Kolom username dan password wajib diisi.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Login — <?=APP_NAME?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="<?=BASE_URL?>/assets/css/app.css" rel="stylesheet">
<style>
.orb{position:absolute;border-radius:50%;pointer-events:none}
.orb1{width:500px;height:500px;background:radial-gradient(circle,rgba(37,99,235,.2),transparent 70%);top:-150px;right:-80px;animation:float 10s ease-in-out infinite}
.orb2{width:400px;height:400px;background:radial-gradient(circle,rgba(16,185,129,.1),transparent 70%);bottom:-100px;left:-80px;animation:float 10s ease-in-out infinite;animation-delay:-5s}
@keyframes float{0%,100%{transform:translate(0,0)}50%{transform:translate(20px,-20px)}}
</style>
</head>
<body class="login-page">
<div class="grid-bg"></div>
<div class="orb orb1"></div><div class="orb orb2"></div>

<div class="login-card">
  <div class="login-logo text-center mb-4">
    <div class="ico"><i class="fas fa-boxes-stacked"></i></div>
    <h1><?=APP_NAME?></h1>
    <p><?=APP_TAGLINE?></p>
  </div>

  <?php if($error): ?>
  <div class="mb-3 px-3 py-2 rounded-2" style="background:rgba(239,68,68,.15);border:1px solid rgba(239,68,68,.3);color:#fca5a5;font-size:.78rem">
    <i class="fas fa-circle-exclamation me-2"></i><?=htmlspecialchars($error)?>
  </div>
  <?php endif; ?>
  <?php if($success): ?>
  <div class="mb-3 px-3 py-2 rounded-2" style="background:rgba(16,185,129,.15);border:1px solid rgba(16,185,129,.3);color:#6ee7b7;font-size:.78rem">
    <i class="fas fa-circle-check me-2"></i><?=htmlspecialchars($success)?>
  </div>
  <?php endif; ?>

  <form method="POST">
    <div class="mb-3">
      <label class="form-label">Username</label>
      <div class="input-group">
        <span class="input-group-text"><i class="fas fa-user" style="font-size:.78rem"></i></span>
        <input type="text" name="username" class="form-control" placeholder="Masukkan username"
               value="<?=htmlspecialchars($_POST['username']??'')?>" required autofocus autocomplete="username">
      </div>
    </div>
    <div class="mb-4">
      <label class="form-label">Password</label>
      <div class="input-group">
        <span class="input-group-text"><i class="fas fa-lock" style="font-size:.78rem"></i></span>
        <input type="password" name="password" id="pwd" class="form-control" placeholder="Masukkan password" required autocomplete="current-password">
        <button type="button" class="input-group-text" onclick="togglePwd()" id="pwdToggle" style="cursor:pointer">
          <i class="fas fa-eye" style="font-size:.78rem"></i>
        </button>
      </div>
    </div>
    <button type="submit" class="btn btn-masuk">
      <i class="fas fa-right-to-bracket me-2"></i>Masuk ke Sistem
    </button>
  </form>

  <div style="border-top:1px solid rgba(255,255,255,.1);margin:1.5rem 0"></div>

  <div class="demo-box">
    <div class="hdr"><i class="fas fa-circle-info me-1"></i>Akun Demo — Siap Pakai:</div>
    <div class="demo-row"><span>Super Admin</span><code>superadmin / admin123</code></div>
    <div class="demo-row"><span>Staff Gudang</span><code>staff1 / staff123</code></div>
    <div class="demo-row"><span>Manager</span><code>manager1 / manager123</code></div>
  </div>

  <p class="text-center mt-3" style="color:rgba(255,255,255,.18);font-size:.62rem">
    <?=APP_NAME?> v<?=APP_VERSION?> &nbsp;·&nbsp; &copy; <?=date('Y')?>
  </p>
</div>

<script>
function togglePwd(){
  const i=document.getElementById('pwd'),t=document.querySelector('#pwdToggle i');
  i.type=i.type==='password'?'text':'password';
  t.className='fas fa-'+(i.type==='text'?'eye-slash':'eye')+' ';t.style.fontSize='.78rem';
}
</script>
</body></html>