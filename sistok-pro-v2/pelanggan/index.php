<?php
require_once __DIR__.'/../config.php';
Auth::check();
Auth::requireRole(Auth::ROLE_SUPER_ADMIN);
$db=Database::getInstance(); $csrf=Auth::generateCsrfToken();
$db->execute("CREATE TABLE IF NOT EXISTS pelanggan (id INT AUTO_INCREMENT PRIMARY KEY, nama VARCHAR(150) NOT NULL, kontak VARCHAR(100), email VARCHAR(100), alamat TEXT, is_active TINYINT(1) DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

if($_SERVER['REQUEST_METHOD']==='POST'&&!empty($_POST['_action'])){
    header('Content-Type: application/json');
    if(!Auth::verifyCsrf($_POST['csrf_token']??'')){ echo json_encode(['success'=>false,'message'=>'Token tidak valid.']);exit; }
    $a=$_POST['_action']; $n=trim($_POST['nama']??'');
    if($a==='create'){ $db->execute("INSERT INTO pelanggan(nama,kontak,email,alamat)VALUES(?,?,?,?)",[$n,trim($_POST['kontak']??''),trim($_POST['email']??''),trim($_POST['alamat']??'')]);echo json_encode(['success'=>true,'message'=>'Pelanggan ditambahkan!']);exit; }
    elseif($a==='delete'){ $db->execute("DELETE FROM pelanggan WHERE id=?",[(int)($_POST['id']??0)]);echo json_encode(['success'=>true,'message'=>'Pelanggan dihapus.']);exit; }
}

$all=$db->fetchAll("SELECT * FROM pelanggan ORDER BY nama");
$pageTitle='Manajemen Pelanggan'; $breadcrumbs=[['label'=>'Pelanggan']];
include ROOT_PATH.'/includes/header.php';
?>
<div class="d-flex">
<?php include ROOT_PATH.'/includes/sidebar.php'; ?>
<div class="main-wrap flex-fill">
<?php include ROOT_PATH.'/includes/navbar.php'; ?>
<main class="page-content">
  <div class="page-hdr">
    <div><h4><i class="fas fa-users text-primary me-2"></i>Manajemen Pelanggan</h4><p>Kelola data pelanggan dan mitra bisnis</p></div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalCreate"><i class="fas fa-plus me-1"></i>+ Tambah Pelanggan</button>
  </div>
  <div class="table-wrap">
    <div class="table-responsive">
      <table id="tblPel" class="table" style="width:100%">
        <thead><tr><th>#</th><th>Nama</th><th>Kontak</th><th>Email</th><th>Alamat</th><th>Aksi</th></tr></thead>
        <tbody>
          <?php foreach($all as $i=>$p): ?>
          <tr><td><?=$i+1?></td><td class="fw-600"><?=htmlspecialchars($p['nama'])?></td>
          <td style="font-size:.78rem"><?=htmlspecialchars($p['kontak']??'—')?></td>
          <td style="font-size:.78rem"><?=htmlspecialchars($p['email']??'—')?></td>
          <td style="font-size:.75rem;color:#64748b"><?=htmlspecialchars($p['alamat']??'—')?></td>
          <td><div class="tbl-actions">
            <button class="btn btn-xs btn-outline-danger" onclick="delPel(<?=$p['id']?>,'<?=addslashes(htmlspecialchars($p['nama']))?>')"><i class="fas fa-trash"></i> Hapus</button>
          </div></td></tr>
          <?php endforeach; if(empty($all)): ?>
          <tr><td colspan="6" class="text-center text-muted py-4">Belum ada data pelanggan.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</main>
</div>
</div>
<div class="modal fade" id="modalCreate" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
  <div class="modal-header"><h6 class="modal-title fw-bold"><i class="fas fa-user-plus text-primary me-2"></i>Tambah Pelanggan</h6><button class="btn-close" data-bs-dismiss="modal"></button></div>
  <form id="fCreate"><input type="hidden" name="csrf_token" value="<?=$csrf?>"><input type="hidden" name="_action" value="create">
    <div class="modal-body">
      <div class="mb-3"><label class="form-label">Nama *</label><input type="text" name="nama" class="form-control" required></div>
      <div class="row g-3"><div class="col-6"><label class="form-label">Kontak</label><input type="text" name="kontak" class="form-control"></div>
      <div class="col-6"><label class="form-label">Email</label><input type="email" name="email" class="form-control"></div></div>
      <div class="mt-3"><label class="form-label">Alamat</label><textarea name="alamat" class="form-control" rows="2"></textarea></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button><button type="button" class="btn btn-primary" onclick="submitPel()"><i class="fas fa-save me-1"></i>Simpan</button></div>
  </form>
</div></div></div>
<?php $extraJs='<script>
const csrf='.json_encode($csrf).';
$("#tblPel").DataTable({language:{search:"🔍 Cari:",paginate:{next:"›",previous:"‹"}},columnDefs:[{orderable:false,targets:[5]}]});
async function submitPel(){
  const fd=new FormData(document.getElementById("fCreate"));
  const r=await fetch(window.location.href,{method:"POST",body:fd});const d=await r.json();
  Swal.fire({icon:d.success?"success":"error",title:d.success?"Berhasil!":"Gagal!",text:d.message,timer:2000,timerProgressBar:true,showConfirmButton:false,toast:true,position:"top-end"});
  if(d.success) setTimeout(()=>location.reload(),1500);
}
function delPel(id,nama){
  Swal.fire({title:"Hapus?",text:"Hapus "+nama+"?",icon:"warning",showCancelButton:true,confirmButtonColor:"#ef4444",cancelButtonColor:"#64748b",confirmButtonText:"Ya",cancelButtonText:"Batal"
  }).then(async r=>{ if(r.isConfirmed){
    const fd=new FormData();fd.append("csrf_token",csrf);fd.append("_action","delete");fd.append("id",id);
    const res=await fetch(window.location.href,{method:"POST",body:fd});const d=await res.json();
    Swal.fire({icon:d.success?"success":"error",text:d.message,timer:2000,timerProgressBar:true,showConfirmButton:false,toast:true,position:"top-end"});
    if(d.success) setTimeout(()=>location.reload(),1500);
  }});
}
</script>'; ?>
<?php include ROOT_PATH.'/includes/footer.php'; ?>
