<?php
require_once __DIR__.'/../config.php';
Auth::check();
Auth::requireRole([Auth::ROLE_SUPER_ADMIN,Auth::ROLE_STAFF_GUDANG]);
$bm=new Barang(); $user=Auth::user(); $allBarang=$bm->getAll(); $errors=[];

if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!Auth::verifyCsrf($_POST['csrf_token']??'')){ $errors[]='Token tidak valid.'; }
    else{
        $bid=(int)($_POST['barang_id']??0); $jumlah=(int)($_POST['jumlah']??0); $ket=trim($_POST['keterangan']??'');
        if(!$bid||$jumlah<=0) $errors[]='Pilih barang dan masukkan jumlah yang valid (>0).';
        else{
            $r=$bm->updateStock($bid,'keluar',$jumlah,$ket,$user['id']);
            if($r['success']){ $_SESSION['flash_success']=$r['message'];header('Location:'.BASE_URL.'/stok/keluar.php');exit; }
            else $errors[]=$r['message'];
        }
    }
}
$pageTitle='Stok Keluar'; $breadcrumbs=[['label'=>'Manajemen Stok'],['label'=>'Stok Keluar']];
include ROOT_PATH.'/includes/header.php';
?>
<div class="d-flex">
<?php include ROOT_PATH.'/includes/sidebar.php'; ?>
<div class="main-wrap flex-fill">
<?php include ROOT_PATH.'/includes/navbar.php'; ?>
<main class="page-content">
  <div class="page-hdr">
    <div><h4><i class="fas fa-arrow-up-from-line text-danger me-2"></i>Stok Keluar</h4>
    <p>Catat pengeluaran/penggunaan barang dari gudang</p></div>
    <a href="<?=BASE_URL?>/barang/index.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>Kembali</a>
  </div>
  <?php if($errors): ?><div class="alert alert-danger mb-4"><?=implode('<br>',$errors)?></div><?php endif; ?>
  <div class="row justify-content-center">
    <div class="col-lg-7">
      <div class="card">
        <div class="card-hdr"><h6 class="card-title"><i class="fas fa-clipboard-list text-danger me-2"></i>Form Pengeluaran Barang</h6></div>
        <div class="card-body">
          <form method="POST">
            <input type="hidden" name="csrf_token" value="<?=Auth::generateCsrfToken()?>">
            <div class="mb-3">
              <label class="form-label">Pilih Barang *</label>
              <select name="barang_id" id="selB" class="form-select" required onchange="upd()">
                <option value="">— Pilih Barang —</option>
                <?php foreach($allBarang as $b): ?>
                <option value="<?=$b['id']?>" data-stok="<?=$b['stok']?>" data-satuan="<?=htmlspecialchars($b['satuan'])?>" <?=$b['id']==($_POST['barang_id']??0)?'selected':''?>>
                  [<?=htmlspecialchars($b['sku'])?>] <?=htmlspecialchars($b['nama'])?> — Stok: <?=$b['stok']?>
                </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div id="infoBox" class="alert alert-warning d-none mb-3" style="font-size:.8rem">
              <i class="fas fa-box me-2"></i>Stok tersedia: <strong id="stokNow">—</strong>
            </div>
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label">Jumlah Keluar *</label>
                <div class="input-group">
                  <span class="input-group-text"><i class="fas fa-hashtag"></i></span>
                  <input type="number" name="jumlah" class="form-control" value="<?=(int)($_POST['jumlah']??'')?:''?>" min="1" required>
                  <span class="input-group-text" id="satuanLbl">unit</span>
                </div>
              </div>
              <div class="col-md-6">
                <label class="form-label">Tujuan Pengeluaran</label>
                <input type="text" name="tujuan" class="form-control" placeholder="Divisi / Departemen">
              </div>
            </div>
            <div class="mt-3">
              <label class="form-label">Keterangan</label>
              <textarea name="keterangan" class="form-control" rows="2" placeholder="Contoh: Distribusi ke Divisi Marketing"><?=htmlspecialchars($_POST['keterangan']??'')?></textarea>
            </div>
            <div class="d-flex gap-2 justify-content-end mt-4">
              <a href="<?=BASE_URL?>/barang/index.php" class="btn btn-outline-secondary">Batal</a>
              <button type="submit" class="btn btn-danger px-4"><i class="fas fa-check me-1"></i>Simpan Keluar</button>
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
function upd(){const s=document.getElementById('selB');const o=s.options[s.selectedIndex];const box=document.getElementById('infoBox');if(o.dataset.stok!==undefined){document.getElementById('stokNow').textContent=o.dataset.stok+' '+(o.dataset.satuan||'unit');document.getElementById('satuanLbl').textContent=o.dataset.satuan||'unit';box.classList.remove('d-none');}else box.classList.add('d-none');}
document.addEventListener('DOMContentLoaded',upd);
</script>
<?php include ROOT_PATH.'/includes/footer.php'; ?>
