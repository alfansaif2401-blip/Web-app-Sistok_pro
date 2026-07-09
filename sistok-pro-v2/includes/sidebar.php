<?php
$u    = Auth::user();
$role = $u['role'];
$uri  = $_SERVER['REQUEST_URI'] ?? '';
$isA  = fn(string $p) => str_contains($uri, $p) ? 'active' : '';

$barangM = new Barang();
$kritis  = $barangM->getStokRendahCount();
?>
<nav class="sidebar" id="sidebar">

  <!-- Brand -->
  <a href="<?=BASE_URL?>/dashboard.php" class="sb-brand">
    <div class="icon"><i class="fas fa-boxes-stacked"></i></div>
    <div class="text">
      <h2><?=APP_NAME?></h2>
      <span>Inventory System</span>
    </div>
  </a>

  <div class="sb-nav">

    <!-- ── MENU UTAMA ─────────────────────────────────── -->
    <div class="sb-section">Menu Utama</div>

    <?php if(Auth::hasAnyRole([Auth::ROLE_SUPER_ADMIN,Auth::ROLE_MANAGER])): ?>
    <a href="<?=BASE_URL?>/dashboard.php" class="sb-link <?=$isA('/dashboard')?>">
      <span class="ico"><i class="fas fa-gauge-high"></i></span> Beranda
    </a>
    <?php endif; ?>

    <?php if(Auth::hasAnyRole([Auth::ROLE_SUPER_ADMIN,Auth::ROLE_STAFF_GUDANG])): ?>
    <!-- Manajemen Stok Dropdown -->
    <div class="sb-link <?=str_contains($uri,'/stok/')?'active':''?>" onclick="toggleDd('ddStok')">
      <span class="ico"><i class="fas fa-arrow-right-arrow-left"></i></span>
      Manajemen Stok
      <?php if($kritis>0): ?><span class="badge-count"><?=$kritis?></span><?php endif; ?>
      <i class="fas fa-chevron-down sb-chevron <?=str_contains($uri,'/stok/')?'open':''?>" id="chvStok"></i>
    </div>
    <div class="sb-dropdown-content <?=str_contains($uri,'/stok/')?'open':''?>" id="ddStok">
      <a href="<?=BASE_URL?>/stok/masuk.php" class="sb-link <?=$isA('/stok/masuk')?>">
        <span class="ico"><i class="fas fa-arrow-down-to-line"></i></span> Stok Masuk
      </a>
      <a href="<?=BASE_URL?>/stok/keluar.php" class="sb-link <?=$isA('/stok/keluar')?>">
        <span class="ico"><i class="fas fa-arrow-up-from-line"></i></span> Stok Keluar
      </a>
      <a href="<?=BASE_URL?>/stok/transfer.php" class="sb-link <?=$isA('/stok/transfer')?>">
        <span class="ico"><i class="fas fa-shuffle"></i></span> Transfer Stok
      </a>
      <a href="<?=BASE_URL?>/stok/penyesuaian.php" class="sb-link <?=$isA('/stok/penyesuaian')?>">
        <span class="ico"><i class="fas fa-sliders"></i></span> Penyesuaian Stok
      </a>
    </div>

    <a href="<?=BASE_URL?>/barang/index.php" class="sb-link <?=$isA('/barang/')?>">
      <span class="ico"><i class="fas fa-box-archive"></i></span>
      Daftar Barang
      <?php if($kritis>0): ?><span class="badge-count"><?=$kritis?></span><?php endif; ?>
    </a>

    <a href="<?=BASE_URL?>/kategori/index.php" class="sb-link <?=$isA('/kategori/')?>">
      <span class="ico"><i class="fas fa-tags"></i></span> Kategori
    </a>
    <?php endif; ?>

    <?php if(Auth::hasRole(Auth::ROLE_MANAGER)): ?>
    <a href="<?=BASE_URL?>/barang/index.php" class="sb-link <?=$isA('/barang/')?>">
      <span class="ico"><i class="fas fa-box-archive"></i></span> Daftar Barang
    </a>
    <a href="<?=BASE_URL?>/kategori/index.php" class="sb-link <?=$isA('/kategori/')?>">
      <span class="ico"><i class="fas fa-tags"></i></span> Kategori
    </a>
    <?php endif; ?>

    <?php if(Auth::hasRole(Auth::ROLE_SUPER_ADMIN)): ?>
    <a href="<?=BASE_URL?>/pemasok/index.php" class="sb-link <?=$isA('/pemasok/')?>">
      <span class="ico"><i class="fas fa-truck"></i></span> Pemasok (Supplier)
    </a>
    <a href="<?=BASE_URL?>/pelanggan/index.php" class="sb-link <?=$isA('/pelanggan/')?>">
      <span class="ico"><i class="fas fa-users"></i></span> Pelanggan
    </a>
    <?php endif; ?>

    <!-- ── LAPORAN & ANALISIS ─────────────────────────── -->
    <?php if(Auth::hasAnyRole([Auth::ROLE_SUPER_ADMIN,Auth::ROLE_MANAGER])): ?>
    <div class="sb-section">Laporan & Analisis</div>

    <div class="sb-link <?=str_contains($uri,'/laporan/')?'active':''?>" onclick="toggleDd('ddLap')">
      <span class="ico"><i class="fas fa-chart-bar"></i></span>
      Laporan & Analisis
      <i class="fas fa-chevron-down sb-chevron <?=str_contains($uri,'/laporan/')?'open':''?>" id="chvLap"></i>
    </div>
    <div class="sb-dropdown-content <?=str_contains($uri,'/laporan/')?'open':''?>" id="ddLap">
      <a href="<?=BASE_URL?>/laporan/index.php" class="sb-link <?=$isA('/laporan/index')?>">
        <span class="ico"><i class="fas fa-chart-pie"></i></span> Ringkasan Stok
      </a>
      <a href="<?=BASE_URL?>/laporan/history.php" class="sb-link <?=$isA('/laporan/history')?>">
        <span class="ico"><i class="fas fa-clock-rotate-left"></i></span> Riwayat Mutasi
      </a>
      <a href="<?=BASE_URL?>/laporan/export.php" class="sb-link <?=$isA('/laporan/export')?>">
        <span class="ico"><i class="fas fa-file-export"></i></span> Export Laporan
      </a>
    </div>
    <?php endif; ?>

    <!-- ── PENGATURAN SISTEM (Super Admin Only) ───────── -->
    <?php if(Auth::hasRole(Auth::ROLE_SUPER_ADMIN)): ?>
    <div class="sb-section">Pengaturan Sistem</div>

    <a href="<?=BASE_URL?>/users/index.php" class="sb-link <?=$isA('/users/')?>">
      <span class="ico"><i class="fas fa-users-gear"></i></span> Manajemen User & Role
    </a>
    <a href="<?=BASE_URL?>/laporan/audit.php" class="sb-link <?=$isA('/laporan/audit')?>">
      <span class="ico"><i class="fas fa-shield-halved"></i></span> Aktivitas Audit
    </a>
    <?php endif; ?>

    <!-- ── AKUN ───────────────────────────────────────── -->
    <div class="sb-section">Akun</div>
    <a href="#" class="sb-link" onclick="confirmLogout(event)">
      <span class="ico"><i class="fas fa-right-from-bracket"></i></span> Keluar
    </a>

  </div><!-- /.sb-nav -->

  <!-- User Footer -->
  <div class="sb-user">
    <div class="sb-user-card">
      <div class="sb-avatar"><?=Auth::getInitials($u['nama'])?></div>
      <div class="sb-user-info">
        <div class="name"><?=htmlspecialchars($u['nama'])?></div>
        <div class="role-tag">
          <span class="badge bg-<?=Auth::getRoleBadge($role)?>" style="font-size:.55rem">
            <?=Auth::getRoleLabel($role)?>
          </span>
        </div>
      </div>
    </div>
    <div class="sb-ver">Version <?=APP_VERSION?></div>
  </div>

</nav>
<script>
function toggleDd(id){
  const c=document.getElementById(id);
  const prv=c.previousElementSibling;
  const chv=prv?prv.querySelector('.sb-chevron'):null;
  c.classList.toggle('open');
  if(chv) chv.classList.toggle('open');
}
</script>
