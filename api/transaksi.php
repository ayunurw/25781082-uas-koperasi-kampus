<?php
header('Content-Type: application/json');
require '../config.php';
cekLogin();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $pdo->query("SELECT t.*, u.nama_lengkap AS kasir FROM transaksi t JOIN users u ON t.user_id = u.id ORDER BY t.created_at DESC");
    echo json_encode($stmt->fetchAll());
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $in = json_decode(file_get_contents('php://input'), true);
    $items = $in['items'] ?? [];

    if (empty($items)) {
        http_response_code(400);
        echo json_encode(['error' => 'Keranjang belanja masih kosong.']);
        exit;
    }

    try {
        $pdo->beginTransaction();
        $totalHarga = 0;
        $detailSiap = [];

        foreach ($items as $item) {
            $id = (int)($item['barang_id'] ?? 0);
            $jml = (int)($item['jumlah'] ?? 0);

            $stmt = $pdo->prepare("SELECT * FROM barang WHERE id = ? FOR UPDATE");
            $stmt->execute([$id]);
            $barang = $stmt->fetch();

            if (!$barang) throw new Exception("Barang ID $id tidak ditemukan.");
            if ($barang['stok'] == 0) throw new Exception("Barang '{$barang['nama_barang']}' sudah HABIS.");
            if ($jml <= 0 || $jml > $barang['stok']) {
                throw new Exception("Jumlah '{$barang['nama_barang']}' ($jml) melebihi stok ({$barang['stok']}).");
            }

            $subtotal = $barang['harga'] * $jml;
            $totalHarga += $subtotal;
            $detailSiap[] = [
                'barang_id' => $id,
                'jumlah' => $jml,
                'harga_satuan' => $barang['harga'],
                'subtotal' => $subtotal
            ];

            $upd = $pdo->prepare("UPDATE barang SET stok = stok - ? WHERE id = ?");
            $upd->execute([$jml, $id]);
        }

        $stmtTr = $pdo->prepare("INSERT INTO transaksi (user_id, total_harga, status) VALUES (?, ?, 'selesai')");
        $stmtTr->execute([$_SESSION['user_id'], $totalHarga]);
        $transaksiId = $pdo->lastInsertId();

        $stmtDet = $pdo->prepare("INSERT INTO transaksi_detail (transaksi_id, barang_id, jumlah, harga_satuan, subtotal) VALUES (?, ?, ?, ?, ?)");
        foreach ($detailSiap as $d) {
            $stmtDet->execute([$transaksiId, $d['barang_id'], $d['jumlah'], $d['harga_satuan'], $d['subtotal']]);
        }

        $pdo->commit();
        http_response_code(201);
        echo json_encode(['status' => 'sukses', 'transaksi_id' => $transaksiId, 'total_harga' => $totalHarga]);
    } catch (Exception $e) {
        $pdo->rollBack();
        http_response_code(400);
        echo json_encode(['error' => $e->getMessage()]);
    }
}