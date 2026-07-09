<?php
require_once __DIR__.'/../config.php';
Auth::check();
$bm   = new Barang();
$km   = new Kategori();
$user = Auth::user();

// Handle AJAX modal create/update
if($_SERVER['REQUEST_METHOD']==='POST' && !empty($_POST['_action'])){
    header('Content-Type: application/json');
    if(!Auth::verifyCsrf($_POST['csrf_token']??'')){ echo json_encode(['success'=>false,'message'=>'Token tidak valid.']);exit; }
    $action=$_POST['_action'];
    if($action==='create'){
        $res=$bm->create([
            'sku'=>trim($_POST['sku']??''),'nama'=>trim($_POST['nama']??''),
            'kategori_id'=>(int)($_POST['kategori_id']??0),'harga'=>(float)($_POST['harga']??0),
            'stok'=>(int)($_POST['stok']??0),'stok_minimum'=>(int)($_POST['stok_minimum']??STOK_MINIMUM),
            'lokasi_rak'=>trim($_POST['lokasi_rak']??''),'deskripsi'=>trim($_POST['deskripsi']??''),
            'satuan'=>trim($_POST['satuan']??'pcs'),'created_by'=>$user['id'],
        ]);
    } elseif($action==='update'){
        $id=(int)($_POST['id']??0);
        $res=$bm->update($id,[
            'sku'=>trim($_POST['sku']??''),'nama'=>trim($_POST['nama']??''),
            'kategori_id'=>(int)($_POST['kategori_id']??0),'harga'=>(float)($_POST['harga']??0),
            'stok'=>(int)($_POST['stok']??0),'stok_minimum'=>(int)($_POST['stok_minimum']??STOK_MINIMUM),
            'lokasi_rak'=>trim($_POST['lokasi_rak']??''),'deskripsi'=>trim($_POST['deskripsi']??''),
            'satuan'=>trim($_POST['satuan']??'pcs'),'updated_by'=>$user['id'],
        ]);
    } elseif($action==='delete'){
        Auth::requireRole([Auth::ROLE_SUPER_ADMIN]);
        $res=$bm->delete((int)($_POST['id']??0));
    } elseif($action==='get'){
        $item=$bm->getById((int)($_POST['id']??0));
        echo json_encode($item??['error'=>true]);exit;
    }
    echo json_encode($res??['success'=>false,'message'=>'Aksi tidak dikenal.']);exit;
}

$allBarang    = $bm->getAll();
$kategoriList = $km->getAllSimple();
$filterLow    = isset($_GET['filter']) && $_GET['filter']==='low_stock';
$csrf         = Auth::generateCsrfToken();
$satuanList   = ['pcs','unit','kg','gram','liter','ml','box','karton','lusin','meter','roll','lembar','buah','set','pasang'];

$pageTitle   = 'Daftar Barang';
$breadcrumbs = [['label'=>'Daftar Barang'],['label'=>$filterLow?'Stok Kritis':'Semua']];
include ROOT_PATH.'/includes/header.php';
?>
<div class="d-flex">
<?php include ROOT_PATH.'/includes/sidebar.php'; ?>
<div class="main-wrap flex-fill">
<?php include ROOT_PATH.'/includes/navbar.php'; ?>
<main class="page-content">

  <!-- Header -->
  <div class="page-hdr">
    <div>
      <h4><i class="fas fa-box-archive text-primary me-2"></i>Daftar Barang</h4>
      <p>Kelola seluruh data inventori barang gudang</p>
    </div>
    <?php if(Auth::hasAnyRole([Auth::ROLE_SUPER_ADMIN,Auth::ROLE_STAFF_GUDANG])): ?>
    <button class="btn btn-primary" onclick="openModal('create')">
      <i class="fas fa-plus me-1"></i>+ Tambah Barang Baru
    </button>
    <?php endif; ?>
  </div>

  <!-- Summary strip -->
  <?php
  $total   = count($allBarang);
  $lowCnt  = count(array_filter($allBarang,fn($b)=>$b['stok']<=$b['stok_minimum']));
  $nilaiAll= array_sum(array_map(fn($b)=>$b['harga']*$b['stok'],$allBarang));
  ?>
  <div class="row g-3 mb-3">
    <div class="col-6 col-md-3"><div class="stat-card blue" style="padding:1rem"><div class="stat-val" style="font-size:1.4rem"><?=$total?></div><div class="stat-lbl">Total Barang</div></div></div>
    <div class="col-6 col-md-3"><div class="stat-card red" style="padding:1rem"><div class="stat-val" style="font-size:1.4rem"><?=$lowCnt?></div><div class="stat-lbl">Stok Kritis</div></div></div>
    <div class="col-6 col-md-3"><div class="stat-card green" style="padding:1rem"><div class="stat-val" style="font-size:1.4rem"><?=$total-$lowCnt?></div><div class="stat-lbl">Stok Aman</div></div></div>
    <div class="col-6 col-md-3"><div class="stat-card yellow" style="padding:1rem"><div class="stat-val" style="font-size:.9rem">Rp <?=number_format($nilaiAll,0,',','.')?></div><div class="stat-lbl">Nilai Total</div></div></div>
  </div>

  <!-- Filter strip -->
  <div class="d-flex gap-2 mb-3 flex-wrap align-items-center">
    <a href="<?=BASE_URL?>/barang/index.php" class="btn btn-sm <?=$filterLow?'btn-outline-secondary':'btn-primary'?>">
      <i class="fas fa-list me-1"></i>Semua Barang
    </a>
    <a href="<?=BASE_URL?>/barang/index.php?filter=low_stock" class="btn btn-sm <?=$filterLow?'btn-danger':'btn-outline-danger'?>">
      <i class="fas fa-triangle-exclamation me-1"></i>Stok Kritis
      <?php if($lowCnt>0): ?><span class="badge bg-white text-danger ms-1"><?=$lowCnt?></span><?php endif; ?>
    </a>
    <select class="form-select form-select-sm" style="width:auto" id="filterKat" onchange="filterTable()">
      <option value="">Semua Kategori</option>
      <?php foreach($kategoriList as $k): ?>
      <option value="<?=htmlspecialchars($k['nama'])?>"><?=htmlspecialchars($k['nama'])?></option>
      <?php endforeach; ?>
    </select>
    <a href="<?=BASE_URL?>/laporan/export.php" class="btn btn-sm btn-outline-success ms-auto">
      <i class="fas fa-file-csv me-1"></i>Export CSV
    </a>
  </div>

  <!-- Table -->
  <div class="table-wrap">
    <div class="table-responsive">
      <table id="tblBarang" class="table" style="width:100%">
        <thead>
          <tr>
            <th>#</th><th>SKU</th><th>Nama Barang</th><th>Kategori</th>
            <th class="text-end">Harga</th><th class="text-center">Stok</th>
            <th>Satuan</th><th>Lokasi Rak</th><th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php $no=1; foreach($allBarang as $item):
            if($filterLow && $item['stok']>$item['stok_minimum']) continue;
            $sc=$item['stok']==0?'zero':($item['stok']<=$item['stok_minimum']?($item['stok']<=5?'crit':'warn'):'ok');
          ?>
          <tr data-kat="<?=htmlspecialchars($item['kategori_nama']??'')?>">
            <td><?=$no++?></td>
            <td><span class="sku-tag"><?=htmlspecialchars($item['sku'])?></span></td>
            <td>
              <div class="fw-600"><?=htmlspecialchars($item['nama'])?></div>
              <?php if($item['deskripsi']): ?>
              <small class="text-muted" style="font-size:.68rem"><?=htmlspecialchars(substr($item['deskripsi'],0,45))?>...</small>
              <?php endif; ?>
            </td>
            <td>
              <?php if($item['kategori_nama']): ?>
              <span class="badge bg-primary-subtle text-primary" style="font-size:.68rem"><?=htmlspecialchars($item['kategori_nama'])?></span>
              <?php else: ?><span class="text-muted">—</span><?php endif; ?>
            </td>
            <td class="text-end" style="font-size:.78rem;font-weight:500">Rp <?=number_format($item['harga'],0,',','.')?></td>
            <td class="text-center"><span class="stok-badge <?=$sc?>"><?=$item['stok']?></span></td>
            <td style="font-size:.75rem;color:#64748b"><?=htmlspecialchars($item['satuan'])?></td>
            <td>
              <?php if($item['lokasi_rak']): ?>
              <span class="badge bg-secondary-subtle text-secondary" style="font-size:.68rem"><i class="fas fa-location-dot me-1"></i><?=htmlspecialchars($item['lokasi_rak'])?></span>
              <?php else: ?><span class="text-muted">—</span><?php endif; ?>
            </td>
            <td>
              <div class="tbl-actions">
                <button class="btn btn-icon btn-outline-info" onclick="viewItem(<?=$item['id']?>)" data-bs-toggle="tooltip" title="Lihat Detail"><i class="fas fa-eye"></i></button>
                <?php if(Auth::hasAnyRole([Auth::ROLE_SUPER_ADMIN,Auth::ROLE_STAFF_GUDANG])): ?>
                <button class="btn btn-icon btn-outline-warning" onclick="editItem(<?=$item['id']?>)" data-bs-toggle="tooltip" title="Edit"><i class="fas fa-pen"></i></button>
                <a href="<?=BASE_URL?>/stok/masuk.php?id=<?=$item['id']?>" class="btn btn-icon btn-outline-success" data-bs-toggle="tooltip" title="Update Stok"><i class="fas fa-arrows-rotate"></i></a>
                <?php endif; ?>
                <?php if(Auth::hasRole(Auth::ROLE_SUPER_ADMIN)): ?>
                <button class="btn btn-icon btn-outline-danger" onclick="deleteItem(<?=$item['id']?>,'<?=addslashes(htmlspecialchars($item['nama']))?>')" data-bs-toggle="tooltip" title="Hapus"><i class="fas fa-trash"></i></button>
                <?php endif; ?>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

</main>
</div>
</div>

<!-- ── Modal Tambah/Edit Barang ──────────────────────────────── -->
<div class="modal fade" id="modalBarang" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h6 class="modal-title fw-bold" id="modalBarangTitle"><i class="fas fa-box me-2 text-primary"></i>Tambah Barang</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <form id="formBarang">
          <input type="hidden" name="csrf_token" value="<?=$csrf?>">
          <input type="hidden" name="_action" id="formAction" value="create">
          <input type="hidden" name="id" id="formId" value="">
          <div class="row g-3">
            <div class="col-md-5">
              <label class="form-label">SKU <small class="text-muted">(auto jika kosong)</small></label>
              <div class="input-group"><span class="input-group-text"><i class="fas fa-barcode"></i></span>
              <input type="text" name="sku" id="fSku" class="form-control text-uppercase" placeholder="Auto-generate"></div>
            </div>
            <div class="col-md-3">
              <label class="form-label">Satuan *</label>
              <select name="satuan" id="fSatuan" class="form-select" required>
                <?php foreach($satuanList as $s): ?><option value="<?=$s?>"><?=$s?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Kategori</label>
              <select name="kategori_id" id="fKat" class="form-select">
                <option value="">— Pilih Kategori —</option>
                <?php foreach($kategoriList as $k): ?><option value="<?=$k['id']?>"><?=htmlspecialchars($k['nama'])?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label">Nama Barang *</label>
              <input type="text" name="nama" id="fNama" class="form-control" placeholder="Nama lengkap barang" required maxlength="200">
            </div>
            <div class="col-md-4">
              <label class="form-label">Harga (Rp)</label>
              <div class="input-group"><span class="input-group-text">Rp</span>
              <input type="number" name="harga" id="fHarga" class="form-control" value="0" min="0"></div>
            </div>
            <div class="col-md-4">
              <label class="form-label">Stok</label>
              <input type="number" name="stok" id="fStok" class="form-control" value="0" min="0" required>
            </div>
            <div class="col-md-4">
              <label class="form-label">Stok Minimum</label>
              <input type="number" name="stok_minimum" id="fStokMin" class="form-control" value="<?=STOK_MINIMUM?>" min="0">
            </div>
            <div class="col-md-6">
              <label class="form-label">Lokasi Rak</label>
              <div class="input-group"><span class="input-group-text"><i class="fas fa-warehouse"></i></span>
              <input type="text" name="lokasi_rak" id="fLokasi" class="form-control" placeholder="Contoh: A-01, Rak-B2"></div>
            </div>
            <div class="col-12">
              <label class="form-label">Deskripsi</label>
              <textarea name="deskripsi" id="fDesc" class="form-control" rows="2" placeholder="Keterangan tambahan (opsional)"></textarea>
            </div>
          </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-primary" onclick="submitBarang()"><i class="fas fa-save me-1"></i>Simpan</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal View Detail -->
<div class="modal fade" id="modalView" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h6 class="modal-title fw-bold"><i class="fas fa-eye text-info me-2"></i>Detail Barang</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="viewContent"><div class="text-center py-3"><i class="fas fa-spinner fa-spin"></i></div></div>
    </div>
  </div>
</div>

<?php
$extraJs='<script>
const csrf='.json_encode($csrf).';
const BASE='.json_encode(BASE_URL).';

$("#tblBarang").DataTable({
  language:{search:"🔍 Filter & Cari:",lengthMenu:"Tampilkan _MENU_ data",
    info:"_START_-_END_ dari _TOTAL_ barang",paginate:{next:"›",previous:"‹"},
    zeroRecords:"Tidak ada barang yang cocok"},
  pageLength:15,columnDefs:[{orderable:false,targets:[8]}]
});

function filterTable(){
  const kat=document.getElementById("filterKat").value;
  $("#tblBarang").DataTable().search("").draw();
  if(kat) document.querySelectorAll("#tblBarang tbody tr").forEach(r=>{
    r.style.display=r.dataset.kat===kat?"":"none";
  });
  else document.querySelectorAll("#tblBarang tbody tr").forEach(r=>r.style.display="");
}

function openModal(mode){
  document.getElementById("formAction").value=mode;
  document.getElementById("formId").value="";
  document.getElementById("formBarang").reset();
  document.getElementById("modalBarangTitle").innerHTML=mode==="create"
    ?\'<i class="fas fa-plus text-primary me-2"></i>Tambah Barang Baru\'
    :\'<i class="fas fa-pen text-warning me-2"></i>Edit Data Barang\';
  new bootstrap.Modal(document.getElementById("modalBarang")).show();
}

async function editItem(id){
  openModal("update");
  document.getElementById("formId").value=id;
  const fd=new FormData();fd.append("csrf_token",csrf);fd.append("_action","get");fd.append("id",id);
  const r=await fetch(window.location.href,{method:"POST",body:fd});
  const d=await r.json();
  if(d){
    document.getElementById("fSku").value=d.sku||"";
    document.getElementById("fNama").value=d.nama||"";
    document.getElementById("fKat").value=d.kategori_id||"";
    document.getElementById("fHarga").value=d.harga||0;
    document.getElementById("fStok").value=d.stok||0;
    document.getElementById("fStokMin").value=d.stok_minimum||10;
    document.getElementById("fLokasi").value=d.lokasi_rak||"";
    document.getElementById("fDesc").value=d.deskripsi||"";
    document.getElementById("fSatuan").value=d.satuan||"pcs";
  }
}

async function viewItem(id){
  document.getElementById("viewContent").innerHTML=\'<div class="text-center py-3"><i class="fas fa-spinner fa-spin"></i></div>\';
  new bootstrap.Modal(document.getElementById("modalView")).show();
  const fd=new FormData();fd.append("csrf_token",csrf);fd.append("_action","get");fd.append("id",id);
  const r=await fetch(window.location.href,{method:"POST",body:fd});
  const d=await r.json();
  document.getElementById("viewContent").innerHTML=`
    <table class="table table-sm mb-0" style="font-size:.82rem">
      <tr><td class="text-muted" width="140">SKU</td><td><span class="sku-tag">${d.sku}</span></td></tr>
      <tr><td class="text-muted">Nama</td><td class="fw-600">${d.nama}</td></tr>
      <tr><td class="text-muted">Kategori</td><td>${d.kategori_nama||"—"}</td></tr>
      <tr><td class="text-muted">Harga</td><td>Rp ${parseInt(d.harga).toLocaleString("id-ID")}</td></tr>
      <tr><td class="text-muted">Stok</td><td class="fw-600">${d.stok} ${d.satuan}</td></tr>
      <tr><td class="text-muted">Stok Min.</td><td>${d.stok_minimum}</td></tr>
      <tr><td class="text-muted">Lokasi Rak</td><td>${d.lokasi_rak||"—"}</td></tr>
      <tr><td class="text-muted">Deskripsi</td><td>${d.deskripsi||"—"}</td></tr>
    </table>`;
}

async function submitBarang(){
  const fd=new FormData(document.getElementById("formBarang"));
  const r=await fetch(window.location.href,{method:"POST",body:fd});
  const d=await r.json();
  Swal.fire({icon:d.success?"success":"error",title:d.success?"Berhasil!":"Gagal!",text:d.message,
    timer:d.success?2000:4000,timerProgressBar:true,showConfirmButton:false,toast:true,position:"top-end"});
  if(d.success) setTimeout(()=>location.reload(),1500);
}

function deleteItem(id,nama){
  Swal.fire({title:"Hapus Barang?",html:`Yakin hapus <strong>${nama}</strong>?`,icon:"warning",
    showCancelButton:true,confirmButtonColor:"#ef4444",cancelButtonColor:"#64748b",
    confirmButtonText:"Ya, Hapus",cancelButtonText:"Batal",customClass:{popup:"rounded-3"}
  }).then(async r=>{
    if(r.isConfirmed){
      const fd=new FormData();fd.append("csrf_token",csrf);fd.append("_action","delete");fd.append("id",id);
      const res=await fetch(window.location.href,{method:"POST",body:fd});
      const d=await res.json();
      Swal.fire({icon:d.success?"success":"error",title:d.success?"Berhasil!":"Gagal!",text:d.message,
        timer:2000,timerProgressBar:true,showConfirmButton:false,toast:true,position:"top-end"});
      if(d.success) setTimeout(()=>location.reload(),1500);
    }
  });
}
</script>';
?>
<?php include ROOT_PATH.'/includes/footer.php'; ?>
