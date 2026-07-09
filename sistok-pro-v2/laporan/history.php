<?php
require_once __DIR__.'/../config.php';
Auth::check();
Auth::requireRole([Auth::ROLE_SUPER_ADMIN,Auth::ROLE_MANAGER]);
$db=Database::getInstance();
$dari=$_GET['dari']??date('Y-m-01');
$ke=$_GET['ke']??date('Y-m-d');
$jenis=$_GET['jenis']??'';

$sql="SELECT sh.*,b.nama AS barang_nama,b.sku,u.nama AS user_nama,k.nama AS kategori_nama
      FROM stock_history sh LEFT JOIN barang b ON sh.barang_id=b.id
      LEFT JOIN users u ON sh.user_id=u.id LEFT JOIN kategori k ON b.kategori_id=k.id
      WHERE DATE(sh.created_at) BETWEEN ? AND ?";
$params=[$dari,$ke];
if($jenis){ $sql.=" AND sh.jenis=?"; $params[]=$jenis; }
$sql.=" ORDER BY sh.created_at DESC";
$history=$db->fetchAll($sql,$params);

$totalMasuk=array_sum(array_map(fn($h)=>$h['jenis']==='masuk'?$h['jumlah']:0,$history));
$totalKeluar=array_sum(array_map(fn($h)=>$h['jenis']==='keluar'?$h['jumlah']:0,$history));

$pageTitle='Riwayat Mutasi Stok';
$breadcrumbs=[['label'=>'Laporan & Analisis'],['label'=>'Riwayat Mutasi']];
include ROOT_PATH.'/includes/header.php';
?>
<div class="d-flex">
<?php include ROOT_PATH.'/includes/sidebar.php'; ?>
<div class="main-wrap flex-fill">
<?php include ROOT_PATH.'/includes/navbar.php'; ?>
<main class="page-content">

  <div class="page-hdr">
    <div><h4><i class="fas fa-clock-rotate-left text-primary me-2"></i>Riwayat Mutasi Stok</h4><p>Rekam jejak semua perubahan stok barang</p></div>
    <button onclick="window.print()" class="btn btn-sm btn-outline-secondary"><i class="fas fa-print me-1"></i>Cetak</button>
  </div>

  <!-- Filter -->
  <div class="card mb-4">
    <div class="card-body py-3">
      <form method="GET" class="d-flex gap-3 align-items-end flex-wrap">
        <div><label class="form-label mb-1">Dari Tanggal</label>
          <input type="date" name="dari" class="form-control form-control-sm" value="<?=htmlspecialchars($dari)?>"></div>
        <div><label class="form-label mb-1">Sampai Tanggal</label>
          <input type="date" name="ke" class="form-control form-control-sm" value="<?=htmlspecialchars($ke)?>"></div>
        <div><label class="form-label mb-1">Jenis Transaksi</label>
          <select name="jenis" class="form-select form-select-sm">
            <option value="">Semua</option>
            <option value="masuk" <?=$jenis==='masuk'?'selected':''?>>Masuk</option>
            <option value="keluar" <?=$jenis==='keluar'?'selected':''?>>Keluar</option>
            <option value="adjustment" <?=$jenis==='adjustment'?'selected':''?>>Adjustment</option>
          </select></div>
        <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-filter me-1"></i>Filter</button>
        <a href="<?=BASE_URL?>/laporan/history.php" class="btn btn-outline-secondary btn-sm">Reset</a>
      </form>
    </div>
  </div>

  <!-- Summary -->
  <div class="row g-3 mb-4">
    <div class="col-md-4"><div class="stat-card blue" style="padding:1rem"><div class="stat-val" style="font-size:1.5rem"><?=count($history)?></div><div class="stat-lbl">Total Transaksi</div></div></div>
    <div class="col-md-4"><div class="stat-card green" style="padding:1rem"><div class="stat-val" style="font-size:1.5rem"><?=number_format($totalMasuk)?></div><div class="stat-lbl">Total Stok Masuk</div></div></div>
    <div class="col-md-4"><div class="stat-card red" style="padding:1rem"><div class="stat-val" style="font-size:1.5rem"><?=number_format($totalKeluar)?></div><div class="stat-lbl">Total Stok Keluar</div></div></div>
  </div>

  <!-- Table -->
  <div class="table-wrap">
    <div class="p-3 border-bottom d-flex align-items-center justify-content-between">
      <h6 class="mb-0 fw-600">Periode: <?=date('d M Y',strtotime($dari))?> — <?=date('d M Y',strtotime($ke))?> <span class="badge bg-primary-subtle text-primary ms-2"><?=count($history)?> transaksi</span></h6>
    </div>
    <div class="table-responsive">
      <table id="tblHistory" class="table" style="width:100%">
        <thead>
          <tr><th>Waktu</th><th>SKU</th><th>Barang</th><th>Kategori</th><th>Jenis</th>
          <th class="text-center">Jumlah</th><th class="text-center">Sebelum</th><th class="text-center">Sesudah</th>
          <th>Oleh</th><th>Keterangan</th></tr>
        </thead>
        <tbody>
          <?php if(empty($history)): ?>
          <tr><td colspan="10" class="text-center text-muted py-5"><i class="fas fa-inbox fa-3x mb-3 d-block opacity-25"></i>Tidak ada riwayat untuk periode ini.</td></tr>
          <?php else: foreach($history as $h):
            $jMap=['masuk'=>['masuk','↑ Masuk'],'keluar'=>['keluar','↓ Keluar'],'adjustment'=>['adj','⇄ Adjust']];
            [$jc,$jl]=$jMap[$h['jenis']]??['adj',$h['jenis']];
          ?>
          <tr>
            <td style="font-size:.72rem;white-space:nowrap"><?=date('d/m/Y',strtotime($h['created_at']))?><br><span class="text-muted"><?=date('H:i:s',strtotime($h['created_at']))?></span></td>
            <td><span class="sku-tag"><?=htmlspecialchars($h['sku']??'—')?></span></td>
            <td class="fw-600" style="font-size:.78rem"><?=htmlspecialchars($h['barang_nama']??'—')?></td>
            <td><span class="badge bg-primary-subtle text-primary" style="font-size:.65rem"><?=htmlspecialchars($h['kategori_nama']??'—')?></span></td>
            <td><span class="jenis-badge <?=$jc?>"><?=$jl?></span></td>
            <td class="text-center fw-600"><?=number_format($h['jumlah'])?></td>
            <td class="text-center text-muted"><?=number_format($h['stok_sebelum'])?></td>
            <td class="text-center fw-600"><?=number_format($h['stok_sesudah'])?></td>
            <td style="font-size:.75rem"><?=htmlspecialchars($h['user_nama']??'System')?></td>
            <td style="font-size:.72rem;color:#64748b;max-width:140px"><?=htmlspecialchars($h['keterangan']??'—')?></td>
          </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</main>
</div>
</div>
<?php
$extraJs='<script>$(()=>{ $("#tblHistory").DataTable({language:{search:"🔍 Cari:",paginate:{next:"›",previous:"‹"},info:"_START_-_END_ dari _TOTAL_"},order:[[0,"desc"]],pageLength:25}); });</script>';
?>
<?php include ROOT_PATH.'/includes/footer.php'; ?>
