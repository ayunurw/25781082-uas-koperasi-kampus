<?php
header('Content-Type: application/json');
require '../config.php';
cekLogin();

$in = json_decode(file_get_contents('php://input'), true);
$transaksiId = (int)($in['transaksi_id'] ?? 0);

if (!$transaksiId) {
    http_response_code(400);
    echo json_encode(['error' => 'transaksi_id wajib diisi.']);
    exit;
}

try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("SELECT * FROM transaksi WHERE id = ? FOR UPDATE");
    $stmt->execute([$transaksiId]);
    $tr = $stmt->fetch();

    if (!$tr) throw new Exception("Transaksi tidak ditemukan.");
    if ($tr['status'] === 'dibatalkan') throw new Exception("Transaksi sudah dibatalkan sebelumnya.");

    $pdo->prepare("UPDATE transaksi SET status = 'dibatalkan' WHERE id = ?")->execute([$transaksiId]);

    $stmtDet = $pdo->prepare("SELECT barang_id, jumlah FROM transaksi_detail WHERE transaksi_id = ?");
    $stmtDet->execute([$transaksiId]);
    $details = $stmtDet->fetchAll();

    $updStok = $pdo->prepare("UPDATE barang SET stok = stok + ? WHERE id = ?");
    foreach ($details as $d) {
        $updStok->execute([$d['jumlah'], $d['barang_id']]);
    }

    $pdo->commit();
    echo json_encode(['status' => 'sukses', 'pesan' => 'Transaksi dibatalkan dan stok dikembalikan.']);
} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage()]);
}