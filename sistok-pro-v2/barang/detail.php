<?php
require_once __DIR__.'/../config.php';
Auth::check();
$bm=new Barang(); $id=(int)($_GET['id']??0);
if(!$id||!($b=$bm->getById($id))){ $_SESSION['flash_error']='Barang tidak ditemukan.'; header('Location:'.BASE_URL.'/barang/index.php');exit; }
$db=Database::getInstance();
$history=$db->fetchAll("SELECT sh.*,u.nama AS user_nama FROM stock_history sh LEFT JOIN users u ON sh.user_id=u.id WHERE sh.barang_id=? ORDER BY sh.created_at DESC LIMIT 25",[$id]);
$sc=$b['stok']==0?'zero':($b['stok']<=$b['stok_minimum']?'crit':'ok');
$pageTitle='Detail Barang'; $breadcrumbs=[['label'=>'Daftar Barang','url'=>BASE_URL.'/barang/index.php'],['label'=>$b['nama']]];
include ROOT_PATH.'/includes/header.php';
?>
<div class="d-flex">
<?php include ROOT_PATH.'/includes/sidebar.php'; ?>
<div class="main-wrap flex-fill">
<?php include ROOT_PATH.'/includes/navbar.php'; ?>
<main class="page-content">
  <div class="page-hdr">
    <div><h4><i class="fas fa-magnifying-glass text-primary me-2"></i>Detail Barang</h4><p><?=htmlspecialchars($b['nama'])?></p></div>
    <div class="d-flex gap-2">
      <?php if(Auth::hasAnyRole([Auth::ROLE_SUPER_ADMIN,Auth::ROLE_STAFF_GUDANG])): ?>
      <a href="<?=BASE_URL?>/stok/masuk.php?id=<?=$id?>" class="btn btn-sm btn-success"><i class="fas fa-plus me-1"></i>Stok Masuk</a>
      <?php endif; ?>
      <a href="<?=BASE_URL?>/barang/index.php" class="btn btn-sm btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>Kembali</a>
    </div>
  </div>
  <div class="row g-4">
    <div class="col-lg-5">
      <div class="card">
        <div class="card-hdr"><h6 class="card-title"><i class="fas fa-box text-primary me-2"></i>Informasi Barang</h6></div>
        <div class="card-body">
          <?php if($sc!=='ok'): ?>
          <div class="alert-kritis mb-3" style="font-size:.78rem">
            <div class="ico-wrap" style="width:36px;height:36px;font-size:.9rem"><i class="fas fa-triangle-exclamation"></i></div>
            <div class="text"><strong><?=$b['stok']==0?'Stok HABIS!':'Stok Mendekati Batas Minimum'?></strong></div>
          </div>
          <?php endif; ?>
          <table class="table table-sm mb-0" style="font-size:.82rem">
            <tr><td class="text-muted" width="130">SKU</td><td><span class="sku-tag"><?=htmlspecialchars($b['sku'])?></span></td></tr>
            <tr><td class="text-muted">Nama</td><td class="fw-600"><?=htmlspecialchars($b['nama'])?></td></tr>
            <tr><td class="text-muted">Kategori</td><td><?=htmlspecialchars($b['kategori_nama']??'—')?></td></tr>
            <tr><td class="text-muted">Satuan</td><td><?=htmlspecialchars($b['satuan'])?></td></tr>
            <tr><td class="text-muted">Harga</td><td class="fw-600">Rp <?=number_format($b['harga'],0,',','.')?></td></tr>
            <tr><td class="text-muted">Lokasi Rak</td><td><?=htmlspecialchars($b['lokasi_rak']??'—')?></td></tr>
            <tr><td class="text-muted">Deskripsi</td><td><?=nl2br(htmlspecialchars($b['deskripsi']??'—'))?></td></tr>
          </table>
        </div>
      </div>
    </div>
    <div class="col-lg-7">
      <div class="row g-3 mb-3">
        <div class="col-6"><div class="stat-card <?=$sc==='ok'?'green':($sc==='crit'?'red':'yellow')?>" style="padding:1rem"><div class="stat-val" style="font-size:2rem"><?=number_format($b['stok'])?></div><div class="stat-lbl">Stok Saat Ini</div></div></div>
        <div class="col-6"><div class="stat-card blue" style="padding:1rem"><div class="stat-val" style="font-size:1.1rem">Rp <?=number_format($b['harga']*$b['stok'],0,',','.')?></div><div class="stat-lbl">Total Nilai Stok</div></div></div>
      </div>
      <div class="card">
        <div class="card-hdr"><h6 class="card-title"><i class="fas fa-clock-rotate-left text-info me-2"></i>Riwayat Stok (25 terakhir)</h6></div>
        <div class="card-body p-0" style="max-height:340px;overflow-y:auto">
          <?php if(empty($history)): ?>
          <p class="text-center py-4 text-muted small">Belum ada riwayat.</p>
          <?php else: foreach($history as $h):
            $jMap=['masuk'=>['masuk','↑'],'keluar'=>['keluar','↓'],'adjustment'=>['adj','⇄']];
            [$jc,$jic]=$jMap[$h['jenis']]??['adj','?'];
          ?>
          <div class="d-flex align-items-center gap-3 border-bottom px-3 py-2" style="font-size:.75rem">
            <span class="jenis-badge <?=$jc?>" style="flex-shrink:0"><?=$jic?> <?=number_format($h['jumlah'])?></span>
            <div class="flex-grow-1">
              <div class="text-muted"><?=date('d M Y H:i',strtotime($h['created_at']))?> &nbsp;·&nbsp; <?=htmlspecialchars($h['user_nama']??'System')?></div>
              <div><?=htmlspecialchars($h['keterangan']??'—')?></div>
            </div>
            <span class="fw-600"><?=$h['stok_sesudah']?></span>
          </div>
          <?php endforeach; endif; ?>
        </div>
      </div>
    </div>
  </div>
</main>
</div>
</div>
<?php include ROOT_PATH.'/includes/footer.php'; ?>
