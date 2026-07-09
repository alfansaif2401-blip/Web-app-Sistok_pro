<?php
require_once __DIR__.'/../config.php';
Auth::check();
Auth::requireRole(Auth::ROLE_SUPER_ADMIN);
$id=(int)($_GET['id']??0);
if($id){ $um=new User(); $r=$um->toggleStatus($id,Auth::user()['id']);
  $_SESSION[$r['success']?'flash_success':'flash_error']=$r['message']; }
header('Location:'.BASE_URL.'/users/index.php');exit;
