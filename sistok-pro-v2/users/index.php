<?php
require_once __DIR__.'/../config.php';
Auth::check();
Auth::requireRole(Auth::ROLE_SUPER_ADMIN);
$um   = new User();
$user = Auth::user();
$csrf = Auth::generateCsrfToken();

// Handle AJAX
if($_SERVER['REQUEST_METHOD']==='POST' && !empty($_POST['_action'])){
    header('Content-Type: application/json');
    if(!Auth::verifyCsrf($_POST['csrf_token']??'')){ echo json_encode(['success'=>false,'message'=>'Token tidak valid.']);exit; }
    $action=$_POST['_action'];
    if($action==='create'){
        $res=$um->create(['nama'=>trim($_POST['nama']??''),'username'=>trim($_POST['username']??''),'password'=>$_POST['password']??'','email'=>trim($_POST['email']??''),'role'=>$_POST['role']??'staff_gudang']);
    } elseif($action==='update'){
        $res=$um->update((int)($_POST['id']??0),['nama'=>trim($_POST['nama']??''),'username'=>trim($_POST['username']??''),'password'=>$_POST['password']??'','email'=>trim($_POST['email']??''),'role'=>$_POST['role']??'staff_gudang','is_active'=>(int)($_POST['is_active']??1)]);
    } elseif($action==='delete'){
        $res=$um->delete((int)($_POST['id']??0),$user['id']);
    } elseif($action==='toggle'){
        $res=$um->toggleStatus((int)($_POST['id']??0),$user['id']);
    } elseif($action==='get'){
        $u=$um->getById((int)($_POST['id']??0));
        echo json_encode($u??['error'=>true]);exit;
    }
    echo json_encode($res??['success'=>false,'message'=>'Aksi tidak dikenal.']);exit;
}

$allUsers = $um->getAll();
$pageTitle='Manajemen User & Role';
$breadcrumbs=[['label'=>'Pengaturan Sistem'],['label'=>'Manajemen User']];
include ROOT_PATH.'/includes/header.php';
?>
<div class="d-flex">
<?php include ROOT_PATH.'/includes/sidebar.php'; ?>
<div class="main-wrap flex-fill">
<?php include ROOT_PATH.'/includes/navbar.php'; ?>
<main class="page-content">

  <div class="page-hdr">
    <div>
      <h4><i class="fas fa-users-gear text-primary me-2"></i>Manajemen Pengguna & Role</h4>
      <p>Kelola akun pengguna dan hak akses sistem</p>
    </div>
    <button class="btn btn-primary" onclick="openCreate()">
      <i class="fas fa-user-plus me-1"></i>+ Tambah Data User
    </button>
  </div>

  <!-- Summary -->
  <?php
  $totalU   = count($allUsers);
  $aktifU   = count(array_filter($allUsers,fn($u)=>$u['is_active']));
  $adminU   = count(array_filter($allUsers,fn($u)=>$u['role']==='super_admin'));
  $staffU   = count(array_filter($allUsers,fn($u)=>$u['role']==='staff_gudang'));
  $managerU = count(array_filter($allUsers,fn($u)=>$u['role']==='manager'));
  ?>
  <div class="row g-3 mb-4">
    <div class="col-6 col-md-3"><div class="stat-card blue" style="padding:1rem"><div class="stat-val" style="font-size:1.5rem"><?=$totalU?></div><div class="stat-lbl">Total Pengguna</div></div></div>
    <div class="col-6 col-md-3"><div class="stat-card green" style="padding:1rem"><div class="stat-val" style="font-size:1.5rem"><?=$aktifU?></div><div class="stat-lbl">Pengguna Aktif</div></div></div>
    <div class="col-6 col-md-3"><div class="stat-card red" style="padding:1rem"><div class="stat-val" style="font-size:1.5rem"><?=$adminU?></div><div class="stat-lbl">Super Admin</div></div></div>
    <div class="col-6 col-md-3"><div class="stat-card yellow" style="padding:1rem"><div class="stat-val" style="font-size:1.5rem"><?=$staffU+$managerU?></div><div class="stat-lbl">Staff & Manager</div></div></div>
  </div>

  <!-- Filter strip -->
  <div class="d-flex gap-2 mb-3 flex-wrap">
    <input type="text" id="quickSearch" class="search-bar" placeholder="🔍 Cari nama / username / email...">
    <select id="filterRole" class="form-select form-select-sm" style="width:auto" onchange="filterUsers()">
      <option value="">Semua Role</option>
      <option value="super_admin">Super Admin</option>
      <option value="staff_gudang">Staff Gudang</option>
      <option value="manager">Manager</option>
    </select>
    <select id="filterStatus" class="form-select form-select-sm" style="width:auto" onchange="filterUsers()">
      <option value="">Semua Status</option>
      <option value="1">Aktif</option>
      <option value="0">Non-aktif</option>
    </select>
  </div>

  <!-- Table -->
  <div class="table-wrap">
    <div class="table-responsive">
      <table id="tblUsers" class="table" style="width:100%">
        <thead>
          <tr>
            <th>#</th><th>Nama Pengguna</th><th>Username</th><th>Email</th>
            <th>Role</th><th>Status</th><th>Login Terakhir</th><th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach($allUsers as $i=>$u): ?>
          <tr data-role="<?=$u['role']?>" data-status="<?=$u['is_active']?>">
            <td><?=$i+1?></td>
            <td>
              <div class="d-flex align-items-center gap-2">
                <div class="sb-avatar" style="width:32px;height:32px;font-size:.62rem;flex-shrink:0;border-radius:8px">
                  <?=Auth::getInitials($u['nama'])?>
                </div>
                <div>
                  <div class="fw-600" style="font-size:.8rem"><?=htmlspecialchars($u['nama'])?>
                    <?php if($u['id']==$user['id']): ?><span class="badge bg-info-subtle text-info ms-1" style="font-size:.58rem">Anda</span><?php endif; ?>
                  </div>
                  <div style="font-size:.68rem;color:#64748b">Terdaftar: <?=date('d M Y',strtotime($u['created_at']))?></div>
                </div>
              </div>
            </td>
            <td><code style="font-size:.75rem">@<?=htmlspecialchars($u['username'])?></code></td>
            <td style="font-size:.78rem"><?=htmlspecialchars($u['email']??'—')?></td>
            <td>
              <span class="role-pill bg-<?=Auth::getRoleBadge($u['role'])?>-subtle text-<?=Auth::getRoleBadge($u['role'])?>">
                <?=Auth::getRoleLabel($u['role'])?>
              </span>
            </td>
            <td>
              <?php if($u['is_active']): ?>
              <span class="status-pill active"><i class="fas fa-circle me-1" style="font-size:.5rem"></i>Aktif</span>
              <?php else: ?>
              <span class="status-pill inactive"><i class="fas fa-circle me-1" style="font-size:.5rem"></i>Non-aktif</span>
              <?php endif; ?>
            </td>
            <td style="font-size:.72rem;color:#64748b">
              <?=$u['last_login']?date('d M Y H:i',strtotime($u['last_login'])):'Belum pernah'?>
            </td>
            <td>
              <div class="tbl-actions">
                <button class="btn btn-xs btn-outline-info" onclick="viewUser(<?=$u['id']?>)" title="Lihat">
                  <i class="fas fa-eye"></i> Lihat
                </button>
                <button class="btn btn-xs btn-outline-warning" onclick="editUser(<?=$u['id']?>)" title="Edit">
                  <i class="fas fa-pen"></i> Edit
                </button>
                <?php if($u['id']!=$user['id']): ?>
                <button class="btn btn-xs <?=$u['is_active']?'btn-outline-secondary':'btn-outline-success'?>"
                        onclick="confirmToggle('<?=BASE_URL?>/users/toggle.php?id=<?=$u['id']?>','<?=addslashes(htmlspecialchars($u['nama']))?>','<?=$u['is_active']?>')">
                  <i class="fas fa-<?=$u['is_active']?'ban':'check'?>"></i>
                  <?=$u['is_active']?'Nonaktifkan':'Aktifkan'?>
                </button>
                <button class="btn btn-xs btn-outline-danger" onclick="deleteUser(<?=$u['id']?>,'<?=addslashes(htmlspecialchars($u['nama']))?>')" title="Hapus">
                  <i class="fas fa-trash"></i>
                </button>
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

<!-- ── Modal Tambah User ─── -->
<div class="modal fade" id="modalCreate" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h6 class="modal-title fw-bold"><i class="fas fa-user-plus text-primary me-2"></i>Tambah User Baru</h6>
        <button class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="formCreate">
        <input type="hidden" name="csrf_token" value="<?=$csrf?>">
        <input type="hidden" name="_action" value="create">
        <div class="modal-body">
          <div class="mb-3"><label class="form-label">Nama Lengkap *</label>
            <input type="text" name="nama" class="form-control" required placeholder="Nama lengkap pengguna"></div>
          <div class="row g-3">
            <div class="col-6"><label class="form-label">Username *</label>
              <input type="text" name="username" class="form-control" required placeholder="username"></div>
            <div class="col-6"><label class="form-label">Role *</label>
              <select name="role" class="form-select" required>
                <option value="staff_gudang">Staff Gudang</option>
                <option value="manager">Manager</option>
                <option value="super_admin">Super Admin</option>
              </select></div>
          </div>
          <div class="mt-3 mb-3"><label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" placeholder="email@domain.com"></div>
          <div><label class="form-label">Password * <small class="text-muted">(min. 6 karakter)</small></label>
            <div class="input-group">
              <input type="password" name="password" id="cpwd" class="form-control" required minlength="6" placeholder="Password">
              <button type="button" class="input-group-text" onclick="togglePwd('cpwd','ci')"><i class="fas fa-eye" id="ci" style="font-size:.78rem"></i></button>
            </div></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="button" class="btn btn-primary" onclick="submitCreate()"><i class="fas fa-save me-1"></i>Simpan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ── Modal Edit User ─── -->
<div class="modal fade" id="modalEdit" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h6 class="modal-title fw-bold"><i class="fas fa-user-pen text-warning me-2"></i>Edit Data User</h6>
        <button class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="formEdit">
        <input type="hidden" name="csrf_token" value="<?=$csrf?>">
        <input type="hidden" name="_action" value="update">
        <input type="hidden" name="id" id="eId">
        <div class="modal-body">
          <div class="mb-3"><label class="form-label">Nama Lengkap *</label>
            <input type="text" name="nama" id="eNama" class="form-control" required></div>
          <div class="row g-3">
            <div class="col-6"><label class="form-label">Username *</label>
              <input type="text" name="username" id="eUsername" class="form-control" required></div>
            <div class="col-6"><label class="form-label">Role *</label>
              <select name="role" id="eRole" class="form-select">
                <option value="staff_gudang">Staff Gudang</option>
                <option value="manager">Manager</option>
                <option value="super_admin">Super Admin</option>
              </select></div>
          </div>
          <div class="row g-3 mt-0">
            <div class="col-6"><label class="form-label">Email</label>
              <input type="email" name="email" id="eEmail" class="form-control"></div>
            <div class="col-6"><label class="form-label">Status</label>
              <select name="is_active" id="eStatus" class="form-select">
                <option value="1">Aktif</option><option value="0">Non-aktif</option>
              </select></div>
          </div>
          <div class="mt-3"><label class="form-label">Password Baru <small class="text-muted">(kosongkan jika tidak diubah)</small></label>
            <div class="input-group">
              <input type="password" name="password" id="epwd" class="form-control" minlength="6" placeholder="Password baru...">
              <button type="button" class="input-group-text" onclick="togglePwd('epwd','ei')"><i class="fas fa-eye" id="ei" style="font-size:.78rem"></i></button>
            </div></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="button" class="btn btn-primary" onclick="submitEdit()"><i class="fas fa-save me-1"></i>Simpan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal View -->
<div class="modal fade" id="modalView" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header"><h6 class="modal-title fw-bold"><i class="fas fa-eye text-info me-2"></i>Detail Pengguna</h6><button class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body" id="viewContent"><div class="text-center py-3"><i class="fas fa-spinner fa-spin"></i></div></div>
    </div>
  </div>
</div>

<?php
$extraJs='<script>
const csrf='.json_encode($csrf).';
const BASE='.json_encode(BASE_URL).';

$("#tblUsers").DataTable({
  language:{search:"🔍 Filter & Cari:",paginate:{next:"›",previous:"‹"},info:"_START_-_END_ dari _TOTAL_ user"},
  pageLength:15,columnDefs:[{orderable:false,targets:[7]}]
});

function openCreate(){ new bootstrap.Modal(document.getElementById("modalCreate")).show(); }

async function editUser(id){
  const fd=new FormData();fd.append("csrf_token",csrf);fd.append("_action","get");fd.append("id",id);
  const r=await fetch(window.location.href,{method:"POST",body:fd});
  const d=await r.json();
  if(d){
    document.getElementById("eId").value=id;
    document.getElementById("eNama").value=d.nama||"";
    document.getElementById("eUsername").value=d.username||"";
    document.getElementById("eEmail").value=d.email||"";
    document.getElementById("eRole").value=d.role||"staff_gudang";
    document.getElementById("eStatus").value=d.is_active||"1";
    document.getElementById("epwd").value="";
    new bootstrap.Modal(document.getElementById("modalEdit")).show();
  }
}

async function viewUser(id){
  document.getElementById("viewContent").innerHTML=\'<div class="text-center py-3"><i class="fas fa-spinner fa-spin"></i></div>\';
  new bootstrap.Modal(document.getElementById("modalView")).show();
  const fd=new FormData();fd.append("csrf_token",csrf);fd.append("_action","get");fd.append("id",id);
  const r=await fetch(window.location.href,{method:"POST",body:fd});
  const d=await r.json();
  const roles={"super_admin":"Super Admin","staff_gudang":"Staff Gudang","manager":"Manager"};
  document.getElementById("viewContent").innerHTML=`
    <table class="table table-sm mb-0" style="font-size:.82rem">
      <tr><td class="text-muted" width="130">Nama</td><td class="fw-600">${d.nama}</td></tr>
      <tr><td class="text-muted">Username</td><td><code>@${d.username}</code></td></tr>
      <tr><td class="text-muted">Email</td><td>${d.email||"—"}</td></tr>
      <tr><td class="text-muted">Role</td><td>${roles[d.role]||d.role}</td></tr>
      <tr><td class="text-muted">Status</td><td>${d.is_active=="1"?"✅ Aktif":"❌ Non-aktif"}</td></tr>
    </table>`;
}

async function submitCreate(){
  const fd=new FormData(document.getElementById("formCreate"));
  const r=await fetch(window.location.href,{method:"POST",body:fd});
  const d=await r.json();
  Swal.fire({icon:d.success?"success":"error",title:d.success?"Berhasil!":"Gagal!",text:d.message,
    timer:d.success?2000:4000,timerProgressBar:true,showConfirmButton:false,toast:true,position:"top-end"});
  if(d.success) setTimeout(()=>location.reload(),1500);
}

async function submitEdit(){
  const fd=new FormData(document.getElementById("formEdit"));
  const r=await fetch(window.location.href,{method:"POST",body:fd});
  const d=await r.json();
  Swal.fire({icon:d.success?"success":"error",title:d.success?"Berhasil!":"Gagal!",text:d.message,
    timer:d.success?2000:4000,timerProgressBar:true,showConfirmButton:false,toast:true,position:"top-end"});
  if(d.success) setTimeout(()=>location.reload(),1500);
}

function deleteUser(id,nama){
  Swal.fire({title:"Hapus User?",html:`Yakin hapus <strong>${nama}</strong>?`,icon:"warning",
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

function togglePwd(inputId,iconId){
  const i=document.getElementById(inputId),ic=document.getElementById(iconId);
  i.type=i.type==="password"?"text":"password";
  ic.className="fas fa-"+(i.type==="text"?"eye-slash":"eye");ic.style.fontSize=".78rem";
}

function filterUsers(){
  const role=document.getElementById("filterRole").value;
  const status=document.getElementById("filterStatus").value;
  document.querySelectorAll("#tblUsers tbody tr").forEach(r=>{
    const rOk=!role||r.dataset.role===role;
    const sOk=!status||r.dataset.status===status;
    r.style.display=rOk&&sOk?"":"none";
  });
}

document.getElementById("quickSearch").addEventListener("input",function(){
  const q=this.value.toLowerCase();
  document.querySelectorAll("#tblUsers tbody tr").forEach(r=>{
    r.style.display=r.textContent.toLowerCase().includes(q)?"":"none";
  });
});
</script>';
?>
<?php include ROOT_PATH.'/includes/footer.php'; ?>
