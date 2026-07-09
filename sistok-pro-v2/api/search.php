<?php
/**
 * SiStok Pro v2 — REST API: Search Barang
 */
require_once __DIR__.'/../config.php';
Auth::check();

header('Content-Type: application/json');

$q    = trim($_GET['q'] ?? '');
$katId= (int)($_GET['kategori_id'] ?? 0);
$db   = Database::getInstance();

$sql    = "SELECT b.id, b.sku, b.nama, b.stok, b.stok_minimum, b.satuan, b.harga, b.lokasi_rak, k.nama AS kategori_nama
           FROM barang b LEFT JOIN kategori k ON b.kategori_id = k.id WHERE 1=1";
$params = [];

if ($q) {
    $sql .= " AND (b.nama LIKE ? OR b.sku LIKE ?)";
    $params[] = "%$q%";
    $params[] = "%$q%";
}
if ($katId) {
    $sql .= " AND b.kategori_id = ?";
    $params[] = $katId;
}
$sql .= " ORDER BY b.nama LIMIT 50";

$results = $db->fetchAll($sql, $params);

echo json_encode([
    'success' => true,
    'count'   => count($results),
    'data'    => $results,
]);
