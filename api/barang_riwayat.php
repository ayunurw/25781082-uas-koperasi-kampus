<?php
header('Content-Type: application/json');
require '../config.php';
cekLogin();

$barang_id = (int)($_GET['id'] ?? 0);
if (!$barang_id) {
    http_response_code(400);
    echo json_encode(['error' => 'Parameter id barang wajib diisi.']);
    exit;
}

$sql = "SELECT t.id AS transaksi_id, t.created_at, t.status, td.jumlah, td.harga_satuan, td.subtotal
        FROM transaksi_detail td
        JOIN transaksi t ON td.transaksi_id = t.id
        WHERE td.barang_id = ?
        ORDER BY t.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$barang_id]);
echo json_encode($stmt->fetchAll());