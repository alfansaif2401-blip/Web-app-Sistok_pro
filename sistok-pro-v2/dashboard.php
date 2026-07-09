<?php
require_once __DIR__.'/config.php';
Auth::check();

// Jika role tidak valid (tidak match konstanta), arahkan ke login/atau fallback.
// Ini mencegah kondisi "halaman kosong" akibat role tidak dikenal.
if(!Auth::hasValidRoleInSession()){
  error_log('[SISTOK_DASHBOARD] Invalid session role. user_id='.(int)($_SESSION['user_id']??0).' role='.(string)($_SESSION['user_role']??''));
  header('Location:'.BASE_URL.'/login.php');
  exit;
}

if(Auth::hasRole(Auth::ROLE_STAFF_GUDANG)){ header('Location:'.BASE_URL.'/barang/index.php');exit; }


$bm = new Barang();
$km = new Kategori();
$um = new User();

$totalBarang   = $bm->getTotalBarang();
$stokKritis    = $bm->getStokRendahCount();
$totalKat      = $km->getTotalKategori();
$nilaiStok     = $bm->getTotalNilaiStok();
$barangKritis  = $bm->getBarangStokRendah(10);
$stokPerKat    = $bm->getStokPerKategori();
$recentHistory = $bm->getRecentHistory(10);
$user          = Auth::user();

$pageTitle   = 'Beranda Dashboard';
$breadcrumbs = [['label'=>'Beranda']];
include ROOT_PATH.'/includes/header.php';
?>
<div class="d-flex">
<?php include ROOT_PATH.'/includes/sidebar.php'; ?>

<div class="main-wrap flex-fill">
<?php include ROOT_PATH.'/includes/navbar.php'; ?>

<main class="page-content">

  <!-- Welcome Banner -->
  <div class="welcome-banner">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
      <div>
        <h5 class="position-relative">Selamat Datang, <?=htmlspecialchars($user['nama'])?> (<?=Auth::getRoleLabel($user['role'])?>)! 👋</h5>
        <p class="position-relative">Sistem Inventori & Logistik Terintegrasi — Pantau & Kelola Stok dengan Mudah</p>
      </div>
      <div class="position-relative"><span class="date-badge"><i class="fas fa-calendar-alt me-2"></i><?=date('d M Y')?></span></div>
    </div>
  </div>

  <!-- Alert Stok Kritis -->
  <?php if($stokKritis>0): ?>
  <div class="alert-kritis">
    <div class="d-flex align-items-center gap-3 flex-grow-1">
      <div class="ico-wrap"><i class="fas fa-triangle-exclamation"></i></div>
      <div class="text">
        <strong>⚠️ PERINGATAN STOK SANGAT KRITIS!</strong>
        <span>Terdapat <strong><?=$stokKritis?> barang</strong> dengan stok di bawah batas minimum. Segera lakukan restocking!</span>
      </div>
    </div>
    <?php if(Auth::hasAnyRole([Auth::ROLE_SUPER_ADMIN,Auth::ROLE_STAFF_GUDANG])): ?>
    <a href="<?=BASE_URL?>/stok/masuk.php" class="btn-kritis">
      <i class="fas fa-cart-plus"></i> Segera Buat Pesanan
    </a>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <!-- KPI Cards -->
  <div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
      <div class="stat-card blue">
        <div class="stat-ico blue"><i class="fas fa-box-archive"></i></div>
        <div class="stat-val"><?=number_format($totalBarang)?></div>
        <div class="stat-lbl">Total Jenis Barang</div>
        <div class="stat-trend info"><i class="fas fa-arrow-trend-up"></i> +5% vs. bulan lalu</div>
      </div>
    </div>
    <div class="col-sm-6 col-xl-3">
      <div class="stat-card red">
        <div class="stat-ico red"><i class="fas fa-circle-exclamation"></i></div>
        <div class="stat-val"><?=number_format($stokKritis)?></div>
        <div class="stat-lbl">Stok Kritis (≤ Minimum)</div>
        <div class="stat-trend down"><i class="fas fa-arrow-trend-up"></i> ↑ <?=$stokKritis?> item baru kritis</div>
      </div>
    </div>
    <div class="col-sm-6 col-xl-3">
      <div class="stat-card green">
        <div class="stat-ico green"><i class="fas fa-tags"></i></div>
        <div class="stat-val"><?=number_format($totalKat)?></div>
        <div class="stat-lbl">Total Kategori</div>
        <div class="stat-trend up"><i class="fas fa-plus-circle"></i> 2 kategori baru terdaftar</div>
      </div>
    </div>
    <div class="col-sm-6 col-xl-3">
      <div class="stat-card yellow">
        <div class="stat-ico yellow"><i class="fas fa-coins"></i></div>
        <div class="stat-val" style="font-size:1.1rem">Rp <?=number_format($nilaiStok,0,',','.')?></div>
        <div class="stat-lbl">Nilai Total Inventori</div>
        <div class="stat-trend up"><i class="fas fa-chart-line"></i> ↑ Nilai total aset aktif</div>
      </div>
    </div>
  </div>

  <!-- Charts + Critical Stock -->
  <div class="row g-3 mb-4">

    <!-- Bar Chart -->
    <div class="col-lg-7">
      <div class="card h-100">
        <div class="card-hdr">
          <h6 class="card-title"><i class="fas fa-chart-bar text-primary me-2"></i>Distribusi Stok per Kategori</h6>
          <span class="badge bg-primary-subtle text-primary" style="font-size:.68rem">Live Data</span>
        </div>
        <div class="card-body">
          <div class="chart-container"><canvas id="chartBar"></canvas></div>
          <!-- Legend -->
          <div class="d-flex flex-wrap gap-2 mt-3" id="chartLegend"></div>
        </div>
      </div>
    </div>

    <!-- Critical Stock Table -->
    <div class="col-lg-5">
      <div class="card h-100">
        <div class="card-hdr">
          <h6 class="card-title"><i class="fas fa-fire text-danger me-2"></i>Barang Stok Kritis</h6>
          <a href="<?=BASE_URL?>/barang/index.php?filter=low_stock" class="btn btn-sm btn-outline-danger">Lihat Semua</a>
        </div>
        <div class="card-body p-0" style="overflow-y:auto;max-height:340px">
          <?php if(empty($barangKritis)): ?>
          <div class="text-center py-5 text-muted">
            <i class="fas fa-check-circle text-success fa-2x mb-2 d-block"></i>
            <small>Semua stok dalam kondisi aman!</small>
          </div>
          <?php else: ?>
          <table class="table mb-0">
            <thead>
              <tr><th>Barang</th><th>Lokasi</th><th class="text-center">Stok</th></tr>
            </thead>
            <tbody>
              <?php foreach($barangKritis as $item):
                $sc = $item['stok']==0?'zero':($item['stok']<=5?'crit':'warn');
              ?>
              <tr>
                <td>
                  <div class="fw-600" style="font-size:.78rem"><?=htmlspecialchars($item['nama'])?></div>
                  <span class="sku-tag"><?=htmlspecialchars($item['sku'])?></span>
                </td>
                <td><small class="text-muted"><?=htmlspecialchars($item['lokasi_rak']??'Gudang Utama')?></small></td>
                <td class="text-center">
                  <span class="stok-badge <?=$sc?>">
                    <?=$item['stok']?> <?=htmlspecialchars($item['satuan'])?>
                  </span>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          <?php endif; ?>
        </div>
      </div>
    </div>

  </div><!-- /.row charts -->

  <!-- Recent Activity -->
  <div class="card">
    <div class="card-hdr">
      <h6 class="card-title"><i class="fas fa-clock-rotate-left text-info me-2"></i>Aktivitas Stok Terbaru</h6>
      <div class="d-flex gap-2">
        <button onclick="window.print()" class="btn btn-sm btn-outline-secondary">
          <i class="fas fa-file-pdf me-1"></i>Unduh Laporan PDF
        </button>
        <?php if(Auth::hasAnyRole([Auth::ROLE_SUPER_ADMIN,Auth::ROLE_STAFF_GUDANG])): ?>
        <a href="<?=BASE_URL?>/stok/masuk.php" class="btn btn-sm btn-primary">
          <i class="fas fa-plus me-1"></i>Tambah Catatan
        </a>
        <?php endif; ?>
      </div>
    </div>
    <div class="card-body p-0">
      <div class="table-responsive">
        <table id="tblActivity" class="table" style="width:100%">
          <thead>
            <tr>
              <th>Barang</th><th>Jenis</th><th class="text-center">Jumlah</th>
              <th class="text-center">Stok Sesudah</th><th>Oleh</th><th>Keterangan</th><th>Waktu</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if(empty($recentHistory)): ?>
            <tr><td colspan="8" class="text-center text-muted py-4">Belum ada aktivitas stok.</td></tr>
            <?php else: foreach($recentHistory as $h):
              $jMap=['masuk'=>['masuk','↑ Masuk'],'keluar'=>['keluar','↓ Keluar'],'adjustment'=>['adj','⇄ Adjust']];
              [$jClass,$jLabel]=$jMap[$h['jenis']]??['adj',$h['jenis']];
            ?>
            <tr>
              <td>
                <div class="fw-600" style="font-size:.78rem"><?=htmlspecialchars($h['barang_nama']??'—')?></div>
                <span class="sku-tag"><?=htmlspecialchars($h['sku']??'')?></span>
              </td>
              <td><span class="jenis-badge <?=$jClass?>"><?=$jLabel?></span></td>
              <td class="text-center fw-600"><?=number_format($h['jumlah'])?></td>
              <td class="text-center"><?=number_format($h['stok_sesudah'])?></td>
              <td style="font-size:.75rem"><?=htmlspecialchars($h['user_nama']??'System')?></td>
              <td style="font-size:.73rem;color:#64748b;max-width:130px"><?=htmlspecialchars($h['keterangan']??'—')?></td>
              <td style="font-size:.72rem;white-space:nowrap;color:#64748b"><?=date('d M Y H:i',strtotime($h['created_at']))?></td>
              <td>
                <div class="tbl-actions">
                  <a href="<?=BASE_URL?>/barang/detail.php?id=<?=$h['barang_id']?>" class="btn btn-xs btn-outline-info" title="Lihat Detail"><i class="fas fa-eye"></i></a>
                  <?php if(Auth::hasAnyRole([Auth::ROLE_SUPER_ADMIN,Auth::ROLE_STAFF_GUDANG])): ?>
                  <a href="<?=BASE_URL?>/stok/masuk.php?id=<?=$h['barang_id']?>" class="btn btn-xs btn-outline-warning" title="Koreksi"><i class="fas fa-pen"></i></a>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

</main>
</div><!-- /.main-wrap -->
</div><!-- /.d-flex -->

<?php
$katLabels = array_map(fn($k)=>$k['kategori']?:'Lainnya', $stokPerKat);
$katData   = array_map(fn($k)=>(int)$k['total_stok'], $stokPerKat);
$katColors = ['#2563eb','#10b981','#f59e0b','#ef4444','#8b5cf6','#06b6d4','#f97316','#84cc16'];

$extraJs = '
<script>
$(()=>{ $("#tblActivity").DataTable({language:{search:"🔍 Cari:",paginate:{next:"›",previous:"‹"},info:"Menampilkan _START_-_END_ dari _TOTAL_"},pageLength:10,columnDefs:[{orderable:false,targets:[7]}]}); });

const labels='.json_encode($katLabels).';
const data='.json_encode($katData).';
const colors='.json_encode(array_slice($katColors,0,count($katData))).';

const ctx=document.getElementById("chartBar").getContext("2d");
const chart=new Chart(ctx,{
  type:"bar",
  data:{labels,datasets:[{label:"Total Stok",data,backgroundColor:colors.map(c=>c+"cc"),borderColor:colors,borderWidth:2,borderRadius:8,borderSkipped:false}]},
  options:{responsive:true,maintainAspectRatio:false,
    plugins:{legend:{display:false},tooltip:{callbacks:{label:c=>" "+c.parsed.y.toLocaleString("id-ID")+" unit"}}},
    scales:{y:{beginAtZero:true,grid:{color:"#f1f5f9"},ticks:{font:{family:"Inter",size:11}}},
            x:{grid:{display:false},ticks:{font:{family:"Inter",size:10},maxRotation:30}}}
  }
});
// Build legend
const leg=document.getElementById("chartLegend");
labels.forEach((l,i)=>{
  const d=document.createElement("div");
  d.style.cssText="display:flex;align-items:center;gap:5px;font-size:.7rem;color:#64748b";
  d.innerHTML=`<span style="width:12px;height:12px;background:${colors[i]};border-radius:3px;flex-shrink:0"></span>${l}`;
  leg.appendChild(d);
});
</script>';
?>
<?php include ROOT_PATH.'/includes/footer.php'; ?>
