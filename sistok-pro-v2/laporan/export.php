<?php
require_once __DIR__.'/../config.php';
Auth::check();
Auth::requireRole([Auth::ROLE_SUPER_ADMIN,Auth::ROLE_MANAGER]);
$bm=new Barang(); $all=$bm->getAll();
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="laporan-stok-'.date('Y-m-d').'.csv"');
header('Pragma: no-cache'); echo "\xEF\xBB\xBF";
$f=fopen('php://output','w');
fputcsv($f,['No','SKU','Nama Barang','Kategori','Harga','Stok','Min Stok','Nilai Stok','Satuan','Lokasi','Status'],';');
$n=1; foreach($all as $b){
  $s=$b['stok']==0?'HABIS':($b['stok']<=$b['stok_minimum']?'KRITIS':'AMAN');
  fputcsv($f,[$n++,$b['sku'],$b['nama'],$b['kategori_nama']??'-',$b['harga'],$b['stok'],$b['stok_minimum'],$b['harga']*$b['stok'],$b['satuan'],$b['lokasi_rak']??'-',$s],';');
}
fclose($f); exit;
