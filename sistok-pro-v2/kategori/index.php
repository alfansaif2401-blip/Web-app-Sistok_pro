<?php
require_once __DIR__.'/../config.php';
Auth::check();
Auth::requireRole(Auth::ROLE_SUPER_ADMIN);
$km=new Kategori(); $csrf=Auth::generateCsrfToken();

if($_SERVER['REQUEST_METHOD']==='POST'&&!empty($_POST['_action'])){
    header('Content-Type: application/json');
    if(!Auth::verifyCsrf($_POST['csrf_token']??'')){ echo json_encode(['success'=>false,'message'=>'Token tidak valid.']);exit; }
    $a=$_POST['_action'];
    if($a==='create') $res=$km->create(['nama'=>trim($_POST['nama']??''),'deskripsi'=>trim($_POST['deskripsi']??'')]);
    elseif($a==='update') $res=$km->update((int)($_POST['id']??0),['nama'=>trim($_POST['nama']??''),'deskripsi'=>trim($_POST['deskripsi']??'')]);
    elseif($a==='delete') $res=$km->delete((int)($_POST['id']??0));
    echo json_encode($res??['success'=>false,'message'=>'Aksi tidak dikenal.']);exit;
}

$allKat=$km->getAll();
$pageTitle='Kategori Barang';
$breadcrumbs=[['label'=>'Kategori Barang']];
include ROOT_PATH.'/includes/header.php';
?>
<div class="d-flex">
<?php include ROOT_PATH.'/includes/sidebar.php'; ?>
<div class="main-wrap flex-fill">
<?php include ROOT_PATH.'/includes/navbar.php'; ?>
<main class="page-content">

  <div class="page-hdr">
    <div><h4><i class="fas fa-tags text-primary me-2"></i>Kategori Barang</h4>
    <p>Kelola pengelompokan kategori inventori</p></div>
    <button class="btn btn-primary" onclick="openCreate()"><i class="fas fa-plus me-1"></i>+ Tambah Kategori</button>
  </div>

  <div class="table-wrap">
    <div class="table-responsive">
      <table id="tblKat" class="table" style="width:100%">
        <thead>
          <tr><th>#</th><th>Nama Kategori</th><th>Deskripsi</th><th class="text-center">Jumlah Barang</th><th>Aksi</th></tr>
        </thead>
        <tbody>
          <?php foreach($allKat as $i=>$k): ?>
          <tr>
            <td><?=$i+1?></td>
            <td>
              <div class="d-flex align-items-center gap-2">
                <div style="width:32px;height:32px;background:var(--primary-l);border-radius:8px;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                  <i class="fas fa-tag text-primary" style="font-size:.72rem"></i>
                </div>
                <span class="fw-600"><?=htmlspecialchars($k['nama'])?></span>
              </div>
            </td>
            <td style="font-size:.78rem;color:#64748b"><?=htmlspecialchars($k['deskripsi']??'—')?></td>
            <td class="text-center">
              <span class="badge bg-primary-subtle text-primary"><?=$k['jumlah']?> barang</span>
            </td>
            <td>
              <div class="tbl-actions">
                <button class="btn btn-xs btn-outline-warning" onclick="editKat(<?=$k['id']?>,'<?=addslashes(htmlspecialchars($k['nama']))?>','<?=addslashes(htmlspecialchars($k['deskripsi']??''))?>')">
                  <i class="fas fa-pen"></i> Edit
                </button>
                <button class="btn btn-xs btn-outline-danger" onclick="deleteKat(<?=$k['id']?>,'<?=addslashes(htmlspecialchars($k['nama']))?>')">
                  <i class="fas fa-trash"></i> Hapus
                </button>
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

<!-- Modal Tambah -->
<div class="modal fade" id="modalCreate" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header"><h6 class="modal-title fw-bold"><i class="fas fa-plus text-primary me-2"></i>Tambah Kategori</h6><button class="btn-close" data-bs-dismiss="modal"></button></div>
      <form id="formCreate"><input type="hidden" name="csrf_token" value="<?=$csrf?>"><input type="hidden" name="_action" value="create">
        <div class="modal-body">
          <div class="mb-3"><label class="form-label">Nama Kategori *</label><input type="text" name="nama" class="form-control" required placeholder="Nama kategori"></div>
          <div><label class="form-label">Deskripsi</label><textarea name="deskripsi" class="form-control" rows="2" placeholder="Keterangan (opsional)"></textarea></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button><button type="button" class="btn btn-primary" onclick="submitForm('formCreate')"><i class="fas fa-save me-1"></i>Simpan</button></div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Edit -->
<div class="modal fade" id="modalEdit" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header"><h6 class="modal-title fw-bold"><i class="fas fa-pen text-warning me-2"></i>Edit Kategori</h6><button class="btn-close" data-bs-dismiss="modal"></button></div>
      <form id="formEdit"><input type="hidden" name="csrf_token" value="<?=$csrf?>"><input type="hidden" name="_action" value="update"><input type="hidden" name="id" id="eId">
        <div class="modal-body">
          <div class="mb-3"><label class="form-label">Nama Kategori *</label><input type="text" name="nama" id="eNama" class="form-control" required></div>
          <div><label class="form-label">Deskripsi</label><textarea name="deskripsi" id="eDesc" class="form-control" rows="2"></textarea></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button><button type="button" class="btn btn-primary" onclick="submitForm('formEdit')"><i class="fas fa-save me-1"></i>Simpan</button></div>
      </form>
    </div>
  </div>
</div>

<?php
$extraJs='<script>
const csrf='.json_encode($csrf).';
$("#tblKat").DataTable({language:{search:"🔍 Cari:",paginate:{next:"›",previous:"‹"}},columnDefs:[{orderable:false,targets:[4]}]});
function openCreate(){ document.getElementById("formCreate").reset(); new bootstrap.Modal(document.getElementById("modalCreate")).show(); }
function editKat(id,nama,desc){ document.getElementById("eId").value=id; document.getElementById("eNama").value=nama; document.getElementById("eDesc").value=desc; new bootstrap.Modal(document.getElementById("modalEdit")).show(); }
async function submitForm(fid){
  const fd=new FormData(document.getElementById(fid));
  const r=await fetch(window.location.href,{method:"POST",body:fd});
  const d=await r.json();
  Swal.fire({icon:d.success?"success":"error",title:d.success?"Berhasil!":"Gagal!",text:d.message,timer:d.success?2000:4000,timerProgressBar:true,showConfirmButton:false,toast:true,position:"top-end"});
  if(d.success) setTimeout(()=>location.reload(),1500);
}
function deleteKat(id,nama){
  Swal.fire({title:"Hapus Kategori?",html:`Yakin hapus <strong>${nama}</strong>?`,icon:"warning",showCancelButton:true,confirmButtonColor:"#ef4444",cancelButtonColor:"#64748b",confirmButtonText:"Ya, Hapus",cancelButtonText:"Batal",customClass:{popup:"rounded-3"}
  }).then(async r=>{
    if(r.isConfirmed){
      const fd=new FormData();fd.append("csrf_token",csrf);fd.append("_action","delete");fd.append("id",id);
      const res=await fetch(window.location.href,{method:"POST",body:fd});
      const d=await res.json();
      Swal.fire({icon:d.success?"success":"error",title:d.success?"Berhasil!":"Gagal!",text:d.message,timer:2000,timerProgressBar:true,showConfirmButton:false,toast:true,position:"top-end"});
      if(d.success) setTimeout(()=>location.reload(),1500);
    }
  });
}
</script>';
?>
<?php include ROOT_PATH.'/includes/footer.php'; ?>
