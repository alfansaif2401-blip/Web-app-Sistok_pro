<?php
require_once __DIR__.'/../config.php';
Auth::check();
Auth::requireRole(Auth::ROLE_SUPER_ADMIN);
$db=Database::getInstance();
$logs=$db->fetchAll("SELECT sh.*,b.nama AS barang_nama,b.sku,u.nama AS user_nama FROM stock_history sh LEFT JOIN barang b ON sh.barang_id=b.id LEFT JOIN users u ON sh.user_id=u.id ORDER BY sh.created_at DESC LIMIT 200");
$pageTitle='Aktivitas Audit'; $breadcrumbs=[['label'=>'Pengaturan Sistem'],['label'=>'Audit Log']];
include ROOT_PATH.'/includes/header.php';
?>
<div class="d-flex">
<?php include ROOT_PATH.'/includes/sidebar.php'; ?>
<div class="main-wrap flex-fill">
<?php include ROOT_PATH.'/includes/navbar.php'; ?>
<main class="page-content">
  <div class="page-hdr"><div><h4><i class="fas fa-shield-halved text-primary me-2"></i>Aktivitas Audit Log</h4><p>Rekam jejak semua aktivitas transaksi sistem (200 terbaru)</p></div></div>
  <div class="table-wrap">
    <div class="table-responsive">
      <table id="tblAudit" class="table" style="width:100%">
        <thead><tr><th>Waktu</th><th>User</th><th>Barang</th><th>Aksi</th><th class="text-center">Jumlah</th><th class="text-center">Stok Sesudah</th><th>Keterangan</th></tr></thead>
        <tbody>
          <?php foreach($logs as $l):
            $jMap=['masuk'=>['masuk','↑ Masuk'],'keluar'=>['keluar','↓ Keluar'],'adjustment'=>['adj','⇄ Adjust']];
            [$jc,$jlbl]=$jMap[$l['jenis']]??['adj',$l['jenis']];
          ?>
          <tr>
            <td style="font-size:.72rem;white-space:nowrap"><?=date('d M Y H:i:s',strtotime($l['created_at']))?></td>
            <td style="font-size:.78rem;font-weight:600"><?=htmlspecialchars($l['user_nama']??'System')?></td>
            <td>
              <div style="font-size:.78rem;font-weight:600"><?=htmlspecialchars($l['barang_nama']??'—')?></div>
              <span class="sku-tag"><?=htmlspecialchars($l['sku']??'')?></span>
            </td>
            <td><span class="jenis-badge <?=$jc?>"><?=$jlbl?></span></td>
            <td class="text-center fw-600"><?=number_format($l['jumlah'])?></td>
            <td class="text-center"><?=number_format($l['stok_sesudah'])?></td>
            <td style="font-size:.72rem;color:#64748b"><?=htmlspecialchars($l['keterangan']??'—')?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</main>
</div>
</div>
<?php $extraJs='<script>$(()=>{ $("#tblAudit").DataTable({language:{search:"🔍 Cari:",paginate:{next:"›",previous:"‹"}},order:[[0,"desc"]],pageLength:25}); });</script>'; ?>
<?php include ROOT_PATH.'/includes/footer.php'; ?>
