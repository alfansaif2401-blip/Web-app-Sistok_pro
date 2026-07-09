<?php
require_once __DIR__.'/../config.php';
Auth::check();
Auth::requireRole([Auth::ROLE_SUPER_ADMIN,Auth::ROLE_MANAGER]);
$bm=new Barang(); $km=new Kategori();
$allBarang=$bm->getAll(); $stokPerKat=$bm->getStokPerKategori();
$kritis=$bm->getBarangStokRendah(100); $totalNilai=$bm->getTotalNilaiStok();
$filterKat=(int)($_GET['kategori_id']??0);
$katList=$km->getAllSimple();
if($filterKat) $allBarang=array_filter($allBarang,fn($b)=>$b['kategori_id']==$filterKat);
$pageTitle='Laporan Stok'; $breadcrumbs=[['label'=>'Laporan & Analisis'],['label'=>'Ringkasan Stok']];
include ROOT_PATH.'/includes/header.php';
?>
<div class="d-flex">
<?php include ROOT_PATH.'/includes/sidebar.php'; ?>
<div class="main-wrap flex-fill">
<?php include ROOT_PATH.'/includes/navbar.php'; ?>
<main class="page-content">

  <div class="page-hdr">
    <div><h4><i class="fas fa-chart-bar text-primary me-2"></i>Laporan Stok Inventori</h4><p>Ringkasan dan analisis kondisi stok</p></div>
    <div class="d-flex gap-2">
      <button onclick="window.print()" class="btn btn-sm btn-outline-secondary"><i class="fas fa-print me-1"></i>Cetak</button>
      <a href="<?=BASE_URL?>/laporan/export.php" class="btn btn-sm btn-success"><i class="fas fa-file-csv me-1"></i>Export CSV</a>
    </div>
  </div>

  <!-- KPI -->
  <?php $lowCnt=count(array_filter($allBarang,fn($b)=>$b['stok']<=$b['stok_minimum'])); ?>
  <div class="row g-3 mb-4">
    <div class="col-md-3"><div class="stat-card blue" style="padding:1rem"><div class="stat-val" style="font-size:1.5rem"><?=count($allBarang)?></div><div class="stat-lbl">Total Jenis Barang</div></div></div>
    <div class="col-md-3"><div class="stat-card red" style="padding:1rem"><div class="stat-val" style="font-size:1.5rem"><?=count($kritis)?></div><div class="stat-lbl">Barang Stok Kritis</div></div></div>
    <div class="col-md-3"><div class="stat-card green" style="padding:1rem"><div class="stat-val" style="font-size:1.5rem"><?=count($stokPerKat)?></div><div class="stat-lbl">Kategori Aktif</div></div></div>
    <div class="col-md-3"><div class="stat-card yellow" style="padding:1rem"><div class="stat-val" style="font-size:.85rem">Rp <?=number_format($totalNilai,0,',','.')?></div><div class="stat-lbl">Nilai Total Inventori</div></div></div>
  </div>

  <!-- Charts -->
  <div class="row g-3 mb-4">
    <div class="col-lg-6">
      <div class="card h-100">
        <div class="card-hdr"><h6 class="card-title"><i class="fas fa-chart-pie text-primary me-2"></i>Komposisi Stok per Kategori</h6></div>
        <div class="card-body"><div class="chart-container"><canvas id="chartDoughnut"></canvas></div></div>
      </div>
    </div>
    <div class="col-lg-6">
      <div class="card h-100">
        <div class="card-hdr"><h6 class="card-title"><i class="fas fa-chart-bar text-success me-2"></i>Jumlah Barang per Kategori</h6></div>
        <div class="card-body"><div class="chart-container"><canvas id="chartBar2"></canvas></div></div>
      </div>
    </div>
  </div>

  <!-- Filter + Table -->
  <div class="card">
    <div class="card-hdr flex-wrap gap-2">
      <h6 class="card-title"><i class="fas fa-table text-info me-2"></i>Detail Laporan per Barang</h6>
      <form method="GET" class="d-flex gap-2 align-items-center">
        <select name="kategori_id" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
          <option value="">Semua Kategori</option>
          <?php foreach($katList as $k): ?>
          <option value="<?=$k['id']?>" <?=$filterKat==$k['id']?'selected':''?>><?=htmlspecialchars($k['nama'])?></option>
          <?php endforeach; ?>
        </select>
        <?php if($filterKat): ?><a href="<?=BASE_URL?>/laporan/index.php" class="btn btn-sm btn-outline-secondary"><i class="fas fa-times"></i></a><?php endif; ?>
      </form>
    </div>
    <div class="card-body p-0">
      <div class="table-responsive">
        <table id="tblLaporan" class="table" style="width:100%">
          <thead>
            <tr><th>SKU</th><th>Nama Barang</th><th>Kategori</th><th class="text-end">Harga</th>
            <th class="text-center">Stok</th><th class="text-center">Min</th><th class="text-end">Nilai Stok</th><th>Status</th><th>Lokasi</th></tr>
          </thead>
          <tbody>
            <?php foreach($allBarang as $item):
              $sc=$item['stok']==0?'zero':($item['stok']<=$item['stok_minimum']?'crit':'ok');
            ?>
            <tr>
              <td><span class="sku-tag"><?=htmlspecialchars($item['sku'])?></span></td>
              <td class="fw-600" style="font-size:.78rem"><?=htmlspecialchars($item['nama'])?></td>
              <td><span class="badge bg-primary-subtle text-primary" style="font-size:.68rem"><?=htmlspecialchars($item['kategori_nama']??'—')?></span></td>
              <td class="text-end" style="font-size:.75rem">Rp <?=number_format($item['harga'],0,',','.')?></td>
              <td class="text-center"><span class="stok-badge <?=$sc?>"><?=$item['stok']?></span></td>
              <td class="text-center text-muted" style="font-size:.75rem"><?=$item['stok_minimum']?></td>
              <td class="text-end fw-600" style="font-size:.75rem">Rp <?=number_format($item['harga']*$item['stok'],0,',','.')?></td>
              <td>
                <?php if($sc==='crit'||$sc==='zero'): ?><span class="badge bg-danger" style="font-size:.65rem">Kritis</span>
                <?php elseif($sc==='warn'): ?><span class="badge bg-warning text-dark" style="font-size:.65rem">Rendah</span>
                <?php else: ?><span class="badge bg-success" style="font-size:.65rem">Aman</span><?php endif; ?>
              </td>
              <td style="font-size:.73rem;color:#64748b"><?=htmlspecialchars($item['lokasi_rak']??'—')?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr style="font-weight:700;background:#f8fafc;font-size:.78rem">
              <td colspan="6" class="text-end">TOTAL NILAI INVENTORI:</td>
              <td class="text-end text-primary">Rp <?=number_format(array_sum(array_map(fn($b)=>$b['harga']*$b['stok'],$allBarang)),0,',','.')?></td>
              <td colspan="2"></td>
            </tr>
          </tfoot>
        </table>
      </div>
    </div>
  </div>

</main>
</div>
</div>

<?php
$labels=json_encode(array_map(fn($k)=>$k['kategori']?:'Lainnya',$stokPerKat));
$stoks=json_encode(array_map(fn($k)=>(int)$k['total_stok'],$stokPerKat));
$jumlah=json_encode(array_map(fn($k)=>(int)$k['jumlah_barang'],$stokPerKat));
$colors=json_encode(['#2563eb','#10b981','#f59e0b','#ef4444','#8b5cf6','#06b6d4','#f97316','#84cc16']);
$extraJs="<script>
$(()=>{ $('#tblLaporan').DataTable({language:{search:'🔍 Cari:',paginate:{next:'›',previous:'‹'}},order:[[4,'asc']]}); });
const labels=$labels, stoks=$stoks, jumlah=$jumlah, colors=$colors;
new Chart(document.getElementById('chartDoughnut'),{type:'doughnut',data:{labels,datasets:[{data:stoks,backgroundColor:colors.map(c=>c+'cc'),borderColor:colors,borderWidth:2}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{position:'bottom',labels:{font:{family:'Inter',size:10},padding:10}}},cutout:'60%'}});
new Chart(document.getElementById('chartBar2'),{type:'bar',data:{labels,datasets:[{label:'Jumlah Barang',data:jumlah,backgroundColor:colors.map(c=>c+'bb'),borderColor:colors,borderWidth:2,borderRadius:6}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false}},scales:{y:{beginAtZero:true,grid:{color:'#f1f5f9'},ticks:{font:{family:'Inter',size:10}}},x:{grid:{display:false},ticks:{font:{family:'Inter',size:10},maxRotation:25}}}}});
</script>";
?>
<?php include ROOT_PATH.'/includes/footer.php'; ?>
