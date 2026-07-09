<?php
require_once __DIR__.'/../config.php';
Auth::check();
Auth::requireRole([Auth::ROLE_SUPER_ADMIN,Auth::ROLE_STAFF_GUDANG]);
$bm=new Barang(); $user=Auth::user(); $allBarang=$bm->getAll(); $ok=''; $err='';

if($_SERVER['REQUEST_METHOD']==='POST'&&Auth::verifyCsrf($_POST['csrf_token']??'')){
    $from=(int)($_POST['from_id']??0);$to=(int)($_POST['to_id']??0);$jml=(int)($_POST['jumlah']??0);$ket=trim($_POST['keterangan']??'');
    if(!$from||!$to||$from===$to||$jml<=0) $err='Data tidak lengkap atau barang asal/tujuan sama.';
    else{
        $r1=$bm->updateStock($from,'keluar',$jml,'Transfer ke barang lain: '.$ket,$user['id']);
        if($r1['success']){ $r2=$bm->updateStock($to,'masuk',$jml,'Transfer dari barang lain: '.$ket,$user['id']); $ok=$r2['message']??'Transfer berhasil!'; }
        else $err=$r1['message'];
    }
}
$pageTitle='Transfer Stok'; $breadcrumbs=[['label'=>'Manajemen Stok'],['label'=>'Transfer Stok']];
include ROOT_PATH.'/includes/header.php';
?>
<div class="d-flex">
<?php include ROOT_PATH.'/includes/sidebar.php'; ?>
<div class="main-wrap flex-fill">
<?php include ROOT_PATH.'/includes/navbar.php'; ?>
<main class="page-content">
  <div class="page-hdr"><div><h4><i class="fas fa-shuffle text-info me-2"></i>Transfer Stok</h4><p>Pindahkan stok antar barang/lokasi</p></div><a href="<?=BASE_URL?>/barang/index.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>Kembali</a></div>
  <?php if($err): ?><div class="alert alert-danger"><?=htmlspecialchars($err)?></div><?php endif; ?>
  <?php if($ok): ?><div class="alert alert-success"><?=htmlspecialchars($ok)?></div><?php endif; ?>
  <div class="row justify-content-center">
    <div class="col-lg-7">
      <div class="card"><div class="card-hdr"><h6 class="card-title"><i class="fas fa-exchange-alt text-info me-2"></i>Form Transfer Stok</h6></div>
      <div class="card-body">
        <form method="POST">
          <input type="hidden" name="csrf_token" value="<?=Auth::generateCsrfToken()?>">
          <div class="mb-3"><label class="form-label">Barang Asal (Sumber) *</label>
            <select name="from_id" class="form-select" required>
              <option value="">— Barang Asal —</option>
              <?php foreach($allBarang as $b): ?><option value="<?=$b['id']?>">[<?=htmlspecialchars($b['sku'])?>] <?=htmlspecialchars($b['nama'])?> (Stok: <?=$b['stok']?>)</option><?php endforeach; ?>
            </select></div>
          <div class="mb-3"><label class="form-label">Barang Tujuan *</label>
            <select name="to_id" class="form-select" required>
              <option value="">— Barang Tujuan —</option>
              <?php foreach($allBarang as $b): ?><option value="<?=$b['id']?>">[<?=htmlspecialchars($b['sku'])?>] <?=htmlspecialchars($b['nama'])?>  (Stok: <?=$b['stok']?>)</option><?php endforeach; ?>
            </select></div>
          <div class="mb-3"><label class="form-label">Jumlah *</label>
            <input type="number" name="jumlah" class="form-control" min="1" required placeholder="0"></div>
          <div class="mb-4"><label class="form-label">Keterangan</label>
            <textarea name="keterangan" class="form-control" rows="2" placeholder="Alasan transfer..."></textarea></div>
          <div class="d-flex gap-2 justify-content-end">
            <a href="<?=BASE_URL?>/barang/index.php" class="btn btn-outline-secondary">Batal</a>
            <button type="submit" class="btn btn-info text-white px-4"><i class="fas fa-shuffle me-1"></i>Proses Transfer</button>
          </div>
        </form>
      </div></div>
    </div>
  </div>
</main></div></div>
<?php include ROOT_PATH.'/includes/footer.php'; ?>
