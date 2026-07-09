<?php
require_once __DIR__.'/../config.php';
Auth::check();
Auth::requireRole(Auth::ROLE_SUPER_ADMIN);
$db=Database::getInstance(); $csrf=Auth::generateCsrfToken();

// Ensure table exists
$db->execute("CREATE TABLE IF NOT EXISTS pemasok (id INT AUTO_INCREMENT PRIMARY KEY, nama VARCHAR(150) NOT NULL, kontak VARCHAR(100), email VARCHAR(100), alamat TEXT, keterangan TEXT, is_active TINYINT(1) DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

if($_SERVER['REQUEST_METHOD']==='POST'&&!empty($_POST['_action'])){
    header('Content-Type: application/json');
    if(!Auth::verifyCsrf($_POST['csrf_token']??'')){ echo json_encode(['success'=>false,'message'=>'Token tidak valid.']);exit; }
    $a=$_POST['_action']; $n=trim($_POST['nama']??'');
    if($a==='create'){ if(!$n){ echo json_encode(['success'=>false,'message'=>'Nama wajib diisi.']);exit; }
        $db->execute("INSERT INTO pemasok(nama,kontak,email,alamat,keterangan)VALUES(?,?,?,?,?)",[$n,trim($_POST['kontak']??''),trim($_POST['email']??''),trim($_POST['alamat']??''),trim($_POST['keterangan']??'')]);
        echo json_encode(['success'=>true,'message'=>'Pemasok berhasil ditambahkan!']);exit; }
    elseif($a==='update'){ $id=(int)($_POST['id']??0);
        $db->execute("UPDATE pemasok SET nama=?,kontak=?,email=?,alamat=?,keterangan=?,is_active=? WHERE id=?",[$n,trim($_POST['kontak']??''),trim($_POST['email']??''),trim($_POST['alamat']??''),trim($_POST['keterangan']??''),(int)($_POST['is_active']??1),$id]);
        echo json_encode(['success'=>true,'message'=>'Pemasok berhasil diperbarui!']);exit; }
    elseif($a==='delete'){ $id=(int)($_POST['id']??0);
        $db->execute("DELETE FROM pemasok WHERE id=?",[$id]);
        echo json_encode(['success'=>true,'message'=>'Pemasok dihapus.']);exit; }
    elseif($a==='get'){ $r=$db->fetchOne("SELECT * FROM pemasok WHERE id=?",[(int)($_POST['id']??0)]);echo json_encode($r??['error'=>true]);exit; }
}

$all=$db->fetchAll("SELECT * FROM pemasok ORDER BY nama");
$pageTitle='Manajemen Pemasok'; $breadcrumbs=[['label'=>'Pemasok (Supplier)']];
include ROOT_PATH.'/includes/header.php';
?>
<div class="d-flex">
<?php include ROOT_PATH.'/includes/sidebar.php'; ?>
<div class="main-wrap flex-fill">
<?php include ROOT_PATH.'/includes/navbar.php'; ?>
<main class="page-content">
  <div class="page-hdr">
    <div><h4><i class="fas fa-truck text-primary me-2"></i>Manajemen Pemasok</h4><p>Kelola data supplier dan vendor barang</p></div>
    <button class="btn btn-primary" onclick="openCreate()"><i class="fas fa-plus me-1"></i>+ Tambah Pemasok</button>
  </div>
  <div class="table-wrap">
    <div class="table-responsive">
      <table id="tblPemasok" class="table" style="width:100%">
        <thead><tr><th>#</th><th>Nama Pemasok</th><th>Kontak</th><th>Email</th><th>Alamat</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
          <?php foreach($all as $i=>$p): ?>
          <tr>
            <td><?=$i+1?></td>
            <td><div class="fw-600"><?=htmlspecialchars($p['nama'])?></div><small class="text-muted" style="font-size:.68rem">Terdaftar: <?=date('d M Y',strtotime($p['created_at']))?></small></td>
            <td style="font-size:.78rem"><?=htmlspecialchars($p['kontak']??'—')?></td>
            <td style="font-size:.78rem"><?=htmlspecialchars($p['email']??'—')?></td>
            <td style="font-size:.75rem;color:#64748b;max-width:150px"><?=htmlspecialchars($p['alamat']??'—')?></td>
            <td><span class="status-pill <?=$p['is_active']?'active':'inactive'?>"><?=$p['is_active']?'Aktif':'Non-aktif'?></span></td>
            <td>
              <div class="tbl-actions">
                <button class="btn btn-xs btn-outline-warning" onclick="editItem(<?=$p['id']?>)"><i class="fas fa-pen"></i> Edit</button>
                <button class="btn btn-xs btn-outline-danger" onclick="delItem(<?=$p['id']?>,'<?=addslashes(htmlspecialchars($p['nama']))?>')"><i class="fas fa-trash"></i> Hapus</button>
              </div>
            </td>
          </tr>
          <?php endforeach; if(empty($all)): ?>
          <tr><td colspan="7" class="text-center text-muted py-4">Belum ada data pemasok. <a href="#" onclick="openCreate()">Tambah sekarang</a></td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</main>
</div>
</div>

<div class="modal fade" id="modalCreate" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
  <div class="modal-header"><h6 class="modal-title fw-bold"><i class="fas fa-truck text-primary me-2"></i>Tambah Pemasok</h6><button class="btn-close" data-bs-dismiss="modal"></button></div>
  <form id="formCreate"><input type="hidden" name="csrf_token" value="<?=$csrf?>"><input type="hidden" name="_action" value="create">
    <div class="modal-body">
      <div class="mb-3"><label class="form-label">Nama Pemasok *</label><input type="text" name="nama" class="form-control" required placeholder="Nama perusahaan/vendor"></div>
      <div class="row g-3"><div class="col-6"><label class="form-label">Kontak</label><input type="text" name="kontak" class="form-control" placeholder="No. Telepon/HP"></div>
      <div class="col-6"><label class="form-label">Email</label><input type="email" name="email" class="form-control" placeholder="email@domain.com"></div></div>
      <div class="mt-3"><label class="form-label">Alamat</label><textarea name="alamat" class="form-control" rows="2" placeholder="Alamat lengkap"></textarea></div>
      <div class="mt-3"><label class="form-label">Keterangan</label><textarea name="keterangan" class="form-control" rows="2" placeholder="Catatan tambahan"></textarea></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button><button type="button" class="btn btn-primary" onclick="submit('formCreate')"><i class="fas fa-save me-1"></i>Simpan</button></div>
  </form>
</div></div></div>

<div class="modal fade" id="modalEdit" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
  <div class="modal-header"><h6 class="modal-title fw-bold"><i class="fas fa-pen text-warning me-2"></i>Edit Pemasok</h6><button class="btn-close" data-bs-dismiss="modal"></button></div>
  <form id="formEdit"><input type="hidden" name="csrf_token" value="<?=$csrf?>"><input type="hidden" name="_action" value="update"><input type="hidden" name="id" id="eId">
    <div class="modal-body">
      <div class="mb-3"><label class="form-label">Nama *</label><input type="text" name="nama" id="eNama" class="form-control" required></div>
      <div class="row g-3"><div class="col-6"><label class="form-label">Kontak</label><input type="text" name="kontak" id="eKontak" class="form-control"></div>
      <div class="col-6"><label class="form-label">Email</label><input type="email" name="email" id="eEmail" class="form-control"></div></div>
      <div class="mt-3"><label class="form-label">Alamat</label><textarea name="alamat" id="eAlamat" class="form-control" rows="2"></textarea></div>
      <div class="mt-3"><label class="form-label">Status</label><select name="is_active" id="eStatus" class="form-select"><option value="1">Aktif</option><option value="0">Non-aktif</option></select></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button><button type="button" class="btn btn-primary" onclick="submit('formEdit')"><i class="fas fa-save me-1"></i>Simpan</button></div>
  </form>
</div></div></div>

<?php $extraJs='<script>
const csrf='.json_encode($csrf).';
$("#tblPemasok").DataTable({language:{search:"🔍 Cari:",paginate:{next:"›",previous:"‹"}},columnDefs:[{orderable:false,targets:[6]}]});
function openCreate(){ document.getElementById("formCreate").reset(); new bootstrap.Modal(document.getElementById("modalCreate")).show(); }
async function editItem(id){
  const fd=new FormData();fd.append("csrf_token",csrf);fd.append("_action","get");fd.append("id",id);
  const r=await fetch(window.location.href,{method:"POST",body:fd}); const d=await r.json();
  document.getElementById("eId").value=id; document.getElementById("eNama").value=d.nama||"";
  document.getElementById("eKontak").value=d.kontak||""; document.getElementById("eEmail").value=d.email||"";
  document.getElementById("eAlamat").value=d.alamat||""; document.getElementById("eStatus").value=d.is_active||"1";
  new bootstrap.Modal(document.getElementById("modalEdit")).show();
}
async function submit(fid){
  const fd=new FormData(document.getElementById(fid));
  const r=await fetch(window.location.href,{method:"POST",body:fd}); const d=await r.json();
  Swal.fire({icon:d.success?"success":"error",title:d.success?"Berhasil!":"Gagal!",text:d.message,timer:d.success?2000:4000,timerProgressBar:true,showConfirmButton:false,toast:true,position:"top-end"});
  if(d.success) setTimeout(()=>location.reload(),1500);
}
function delItem(id,nama){
  Swal.fire({title:"Hapus Pemasok?",html:`Yakin hapus <strong>${nama}</strong>?`,icon:"warning",showCancelButton:true,confirmButtonColor:"#ef4444",cancelButtonColor:"#64748b",confirmButtonText:"Ya, Hapus",cancelButtonText:"Batal",customClass:{popup:"rounded-3"}
  }).then(async r=>{ if(r.isConfirmed){
    const fd=new FormData();fd.append("csrf_token",csrf);fd.append("_action","delete");fd.append("id",id);
    const res=await fetch(window.location.href,{method:"POST",body:fd}); const d=await res.json();
    Swal.fire({icon:d.success?"success":"error",title:d.success?"Berhasil!":"Gagal!",text:d.message,timer:2000,timerProgressBar:true,showConfirmButton:false,toast:true,position:"top-end"});
    if(d.success) setTimeout(()=>location.reload(),1500);
  }});
}
</script>'; ?>
<?php include ROOT_PATH.'/includes/footer.php'; ?>
