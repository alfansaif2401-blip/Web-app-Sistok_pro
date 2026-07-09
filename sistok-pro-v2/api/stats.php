<?php
/**
 * SiStok Pro v2 — REST API: Live Stats
 * Digunakan oleh dashboard untuk auto-refresh KPI cards
 */
require_once __DIR__.'/../config.php';
Auth::check();

header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');

$bm = new Barang();
$km = new Kategori();

echo json_encode([
    'total_barang'   => $bm->getTotalBarang(),
    'stok_kritis'    => $bm->getStokRendahCount(),
    'total_kategori' => $km->getTotalKategori(),
    'nilai_inventori'=> $bm->getTotalNilaiStok(),
    'timestamp'      => date('H:i:s'),
    'date'           => date('d M Y'),
]);
