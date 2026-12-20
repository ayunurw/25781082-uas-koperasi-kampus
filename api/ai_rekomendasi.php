<?php
header('Content-Type: application/json');
require '../config.php';
cekLogin();

$input = json_decode(file_get_contents('php://input'), true);
$kebutuhan = trim($input['kebutuhan'] ?? '');
$budget = (int)($input['budget'] ?? 0);

if (!$kebutuhan || $budget <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Kebutuhan dan budget wajib diisi dengan benar.']);
    exit;
}

$stmt = $pdo->query("SELECT id, nama_barang, kategori, harga, stok FROM barang WHERE stok > 0");
$stokTersedia = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($stokTersedia)) {
    echo json_encode(['error' => 'Semua barang sedang habis.']);
    exit;
}

$daftarBarangJson = json_encode($stokTersedia);
$prompt = "Kamu adalah asisten koperasi kampus. Pembeli butuh: '$kebutuhan' dengan uang maksimal Rp$budget. "
        . "Berikut daftar barang yang ADA di stok: $daftarBarangJson. "
        . "Pilih kombinasi barang HANYA dari daftar di atas (jangan mengarang barang), pastikan total harga <= $budget, dan jumlah tidak melebihi stok. "
        . "Jawab HANYA dalam format JSON array murni tanpa markdown, contoh: [{\"barang_id\":1,\"nama_barang\":\"...\",\"jumlah\":2,\"harga\":3000}]";

$ch = curl_init(OMNI_URL);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_TIMEOUT => 15,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'Authorization: Bearer ' . OMNI_API_KEY
    ],
    CURLOPT_POSTFIELDS => json_encode([
        'model' => OMNI_MODEL,
        'messages' => [['role' => 'user', 'content' => $prompt]],
        'temperature' => 0.2
    ])
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlErr = curl_error($ch);
curl_close($ch);

if ($curlErr || $httpCode !== 200) {
    http_response_code(503);
    echo json_encode(['error' => 'AI sedang tidak bisa dipakai (lagi merajuk). Silakan pilih barang secara manual.']);
    exit;
}

$resData = json_decode($response, true);
$rawContent = $resData['choices'][0]['message']['content'] ?? '[]';
$rawContent = preg_replace('/```json|```/', '', $rawContent);
$rekomendasi = json_decode(trim($rawContent), true);

if (!is_array($rekomendasi)) {
    http_response_code(500);
    echo json_encode(['error' => 'Format jawaban AI tidak valid. Silakan pilih barang manual.']);
    exit;
}

$total = 0;
$hasilValid = [];
$mapStok = [];
foreach ($stokTersedia as $b) {
    $mapStok[$b['id']] = $b;
}

foreach ($rekomendasi as $item) {
    $id = $item['barang_id'] ?? 0;
    $jml = (int)($item['jumlah'] ?? 0);
    if (isset($mapStok[$id]) && $jml > 0 && $jml <= $mapStok[$id]['stok']) {
        $harga = (float)$mapStok[$id]['harga'];
        if ($total + ($harga * $jml) <= $budget) {
            $total += ($harga * $jml);
            $hasilValid[] = [
                'barang_id' => $id,
                'nama_barang' => $mapStok[$id]['nama_barang'],
                'harga' => $harga,
                'jumlah' => $jml,
                'subtotal' => $harga * $jml
            ];
        }
    }
}

echo json_encode([
    'rekomendasi' => $hasilValid,
    'total_harga' => $total,
    'sisa_uang' => $budget - $total
]);