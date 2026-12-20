<?php
header('Content-Type: application/json');
require '../config.php';
cekLogin();

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $q = trim($_GET['q'] ?? '');
    $kategori = trim($_GET['kategori'] ?? '');
    $hampirHabis = isset($_GET['hampir_habis']) && $_GET['hampir_habis'] == '1';

    $sql = "SELECT *, (stok = 0) AS habis, (stok <= batas_minimum) AS hampir_habis FROM barang WHERE 1=1";
    $params = [];

    if ($q !== '') {
        $sql .= " AND nama_barang LIKE ?";
        $params[] = "%$q%";
    }
    if ($kategori !== '') {
        $sql .= " AND kategori = ?";
        $params[] = $kategori;
    }
    if ($hampirHabis) {
        $sql .= " AND stok <= batas_minimum";
    }
    $sql .= " ORDER BY nama_barang ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    echo json_encode($stmt->fetchAll());
} elseif ($method === 'POST') {
    $in = json_decode(file_get_contents('php://input'), true);
    $nama = trim($in['nama_barang'] ?? '');
    $kat = trim($in['kategori'] ?? '');
    $harga = (float)($in['harga'] ?? 0);
    $stok = (int)($in['stok'] ?? 0);
    $min = (int)($in['batas_minimum'] ?? 5);

    if (!$nama || !$kat || $harga <= 0 || $stok < 0 || $min < 0) {
        http_response_code(400);
        echo json_encode(['error' => 'Data barang tidak valid.']);
        exit;
    }

    $stmt = $pdo->prepare("INSERT INTO barang (nama_barang, kategori, harga, stok, batas_minimum) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$nama, $kat, $harga, $stok, $min]);
    http_response_code(201);
    echo json_encode(['status' => 'sukses', 'id' => $pdo->lastInsertId()]);
}