<?php
require_once __DIR__.'/../config.php';
Auth::check();
Auth::requireRole([Auth::ROLE_SUPER_ADMIN,Auth::ROLE_STAFF_GUDANG]);
$bm=new Barang();
$db=Database::getInstance();
$user=Auth::user();
$allBarang=$bm->getAll();
$errors=[];

if($_SERVER['REQUEST_METHOD']==='POST'&&Auth::verifyCsrf($_POST['csrf_token']??'')){
    $bid=(int)($_POST['barang_id']??0);
    $newStok=(int)($_POST['new_stok']??0);
    $ket=trim($_POST['keterangan']??'Penyesuaian stok manual (stock opname)');
    if(!$bid) $errors[]='Pilih barang terlebih dahulu.';
    else{
        $b=$bm->getById($bid);
        if($b){
            $old=(int)$b['stok'];
            $db->execute("UPDATE barang SET stok=?,updated_at=NOW() WHERE id=?",[$newStok,$bid]);
            $bm->addHistory($bid,$user['id'],'adjustment',abs($newStok-$old),$old,$newStok,$ket);
            $_SESSION['flash_success']='Penyesuaian stok berhasil! Stok baru: '.$newStok.' '.$b['satuan'];
            header('Location:'.BASE_URL.'/stok/penyesuaian.php');exit;
        } else $errors[]='Barang tidak ditemukan.';
    }
}

$pageTitle='Penyesuaian Stok';
$breadcrumbs=[['label'=>'Manajemen Stok'],['label'=>'Penyesuaian Stok']];
include ROOT_PATH.'/includes/header.php';
?>
<div class="d-flex">
<?php include ROOT_PATH.'/includes/sidebar.php'; ?>
<div class="main-wrap flex-fill">
<?php include ROOT_PATH.'/includes/navbar.php'; ?>
<main class="page-content">
  <div class="page-hdr">
    <div><h4><i class="fas fa-sliders text-warning me-2"></i>Penyesuaian Stok</h4>
    <p>Koreksi stok aktual berdasarkan hasil penghitungan fisik (stock opname)</p></div>
    <a href="<?=BASE_URL?>/barang/index.php" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left me-1"></i>Kembali</a>
  </div>

  <div class="alert-kritis mb-4" style="background:linear-gradient(135deg,#fef3c7,#fde68a);border-left-color:#f59e0b">
    <div class="ico-wrap" style="background:#f59e0b;animation:none"><i class="fas fa-triangle-exclamation"></i></div>
    <div class="text">
      <strong style="color:#92400e">Perhatian — Penyesuaian Stok</strong>
      <span style="color:#b45309">Fitur ini akan langsung mengubah stok aktual. Pastikan data berasal dari penghitungan fisik yang valid. Setiap perubahan dicatat dalam audit trail.</span>
    </div>
  </div>

  <?php if($errors): ?>
  <div class="alert alert-danger mb-4"><i class="fas fa-circle-xmark me-2"></i><?=implode('<br>',$errors)?></div>
  <?php endif; ?>

  <div class="row g-4 justify-content-center">
    <div class="col-lg-7">
      <div class="card">
        <div class="card-hdr"><h6 class="card-title"><i class="fas fa-sliders text-warning me-2"></i>Form Penyesuaian Stok</h6></div>
        <div class="card-body">
          <form method="POST">
            <input type="hidden" name="csrf_token" value="<?=Auth::generateCsrfToken()?>">
            <div class="mb-3">
              <label class="form-label">Pilih Barang *</label>
              <select name="barang_id" id="selB" class="form-select" required onchange="updInfo()">
                <option value="">— Pilih Barang —</option>
                <?php foreach($allBarang as $b): ?>
                <option value="<?=$b['id']?>" data-stok="<?=$b['stok']?>" data-satuan="<?=htmlspecialchars($b['satuan'])?>">
                  [<?=htmlspecialchars($b['sku'])?>] <?=htmlspecialchars($b['nama'])?> — Stok Sistem: <?=$b['stok']?> <?=htmlspecialchars($b['satuan'])?>
                </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div id="infoBox" class="alert alert-info d-none mb-3" style="font-size:.8rem">
              <i class="fas fa-database me-2"></i>Stok terdaftar di sistem: <strong id="stokSys">—</strong>
            </div>
            <div class="mb-3">
              <label class="form-label">Stok Aktual Hasil Hitung Fisik *</label>
              <div class="input-group">
                <span class="input-group-text"><i class="fas fa-cubes"></i></span>
                <input type="number" name="new_stok" class="form-control" min="0" required placeholder="Masukkan jumlah stok aktual hasil hitung fisik">
                <span class="input-group-text" id="satuanLbl">unit</span>
              </div>
              <div class="form-text">Masukkan jumlah stok sesuai penghitungan fisik di gudang.</div>
            </div>
            <div class="mb-4">
              <label class="form-label">Alasan / Keterangan Penyesuaian *</label>
              <textarea name="keterangan" class="form-control" rows="2" required
                placeholder="Contoh: Stock opname Q2 2025 — selisih akibat barang rusak/susut alami"></textarea>
            </div>
            <div class="d-flex gap-2 justify-content-end">
              <a href="<?=BASE_URL?>/barang/index.php" class="btn btn-outline-secondary">Batal</a>
              <button type="submit" class="btn btn-warning text-dark fw-600 px-4">
                <i class="fas fa-check me-1"></i>Simpan Penyesuaian
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
    <!-- Info Panel -->
    <div class="col-lg-4">
      <div class="card">
        <div class="card-hdr"><h6 class="card-title"><i class="fas fa-circle-info text-info me-2"></i>Panduan Penggunaan</h6></div>
        <div class="card-body" style="font-size:.8rem">
          <div class="mb-3">
            <div class="fw-600 mb-1">📋 Kapan Digunakan?</div>
            <ul style="padding-left:1.2rem;color:#64748b;line-height:1.8">
              <li>Setelah stock opname fisik</li>
              <li>Barang rusak/kadaluarsa</li>
              <li>Koreksi kesalahan input sebelumnya</li>
              <li>Penyusutan alami barang</li>
            </ul>
          </div>
          <div>
            <div class="fw-600 mb-1">⚠️ Yang Perlu Diperhatikan:</div>
            <ul style="padding-left:1.2rem;color:#64748b;line-height:1.8">
              <li>Perubahan tidak bisa dibatalkan</li>
              <li>Semua penyesuaian dicatat di audit log</li>
              <li>Isi keterangan dengan jelas</li>
            </ul>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>
</div>
</div>
<script>
function updInfo(){
  const s=document.getElementById('selB');
  const o=s.options[s.selectedIndex];
  const b=document.getElementById('infoBox');
  if(o.dataset.stok!==undefined){
    document.getElementById('stokSys').textContent=o.dataset.stok+' '+(o.dataset.satuan||'unit');
    document.getElementById('satuanLbl').textContent=o.dataset.satuan||'unit';
    b.classList.remove('d-none');
  } else b.classList.add('d-none');
}
</script>
<?php include ROOT_PATH.'/includes/footer.php'; ?>
