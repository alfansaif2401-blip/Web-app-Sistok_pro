<?php
$u       = Auth::user();
$badge   = Auth::getRoleBadge($u['role']);
$label   = Auth::getRoleLabel($u['role']);
$init    = Auth::getInitials($u['nama']);
$bm      = new Barang();
$kritis  = $bm->getStokRendahCount();
$ptitle  = $pageTitle ?? 'Dashboard';
$bcrumbs = $breadcrumbs ?? [['label'=>$ptitle]];
?>
<header class="topbar">
  <div class="topbar-left d-flex align-items-center gap-3">
    <button class="btn d-md-none p-1 border-0" onclick="document.getElementById('sidebar').classList.toggle('show')">
      <i class="fas fa-bars text-secondary"></i>
    </button>
    <div>
      <h6 class="pg-title mb-0"><?=htmlspecialchars($ptitle)?></h6>
      <nav>
        <ol class="breadcrumb mb-0">
          <li class="breadcrumb-item"><a href="<?=BASE_URL?>/dashboard.php" class="text-decoration-none text-muted" style="font-size:.65rem"><i class="fas fa-home"></i></a></li>
          <?php foreach($bcrumbs as $i=>$b): ?>
            <?php if($i===count($bcrumbs)-1): ?>
              <li class="breadcrumb-item active" style="font-size:.65rem"><?=htmlspecialchars($b['label'])?></li>
            <?php else: ?>
              <li class="breadcrumb-item" style="font-size:.65rem"><a href="<?=htmlspecialchars($b['url']??'#')?>" class="text-decoration-none text-muted"><?=htmlspecialchars($b['label'])?></a></li>
            <?php endif; ?>
          <?php endforeach; ?>
        </ol>
      </nav>
    </div>
  </div>

  <div class="topbar-right">
    <!-- Language -->
    <div class="tb-btn" title="Bahasa"><i class="fas fa-globe"></i></div>

    <!-- Notifikasi -->
    <a href="<?=BASE_URL?>/barang/index.php?filter=low_stock" class="tb-btn <?=$kritis>0?'':''?>" title="<?=$kritis?> notifikasi stok kritis">
      <i class="fas fa-bell"></i>
      <?php if($kritis>0): ?><div class="dot"></div><?php endif; ?>
    </a>

    <!-- Settings -->
    <div class="tb-btn" title="Pengaturan"><i class="fas fa-gear"></i></div>

    <!-- User Dropdown -->
    <div class="dropdown">
      <button class="user-btn border-0" data-bs-toggle="dropdown">
        <div class="av"><?=$init?></div>
        <div class="inf d-none d-md-block text-start">
          <div class="n"><?=htmlspecialchars($u['nama'])?></div>
          <div class="r"><?=$label?></div>
        </div>
        <i class="fas fa-chevron-down text-secondary ms-1" style="font-size:.6rem"></i>
      </button>
      <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-1" style="min-width:200px;border-radius:12px;padding:.5rem">
        <li>
          <div class="px-3 py-2">
            <div style="font-size:.78rem;font-weight:600;color:#1e293b"><?=htmlspecialchars($u['nama'])?></div>
            <div style="font-size:.68rem;color:#64748b">@<?=htmlspecialchars($u['username'])?></div>
            <span class="badge bg-<?=$badge?> mt-1" style="font-size:.6rem"><?=$label?></span>
          </div>
        </li>
        <li><hr class="dropdown-divider my-1"></li>
        <li><a class="dropdown-item rounded-2 py-2" href="<?=BASE_URL?>/profil.php" style="font-size:.78rem"><i class="fas fa-user-circle me-2 text-primary"></i>Profil Saya</a></li>
        <li><hr class="dropdown-divider my-1"></li>
        <li><a class="dropdown-item rounded-2 py-2 text-danger" href="#" onclick="confirmLogout(event)" style="font-size:.78rem"><i class="fas fa-right-from-bracket me-2"></i>Keluar</a></li>
      </ul>
    </div>
  </div>
</header>

