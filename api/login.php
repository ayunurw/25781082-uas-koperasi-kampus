<?php
header('Content-Type: application/json');
session_start();
require '../config.php';

$input = json_decode(file_get_contents('php://input'), true);
$username = trim($input['username'] ?? '');
$password = $input['password'] ?? '';

$stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
$stmt->execute([$username]);
$user = $stmt->fetch();

if ($user && password_verify($password, $user['password'])) {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['role'] = $user['role'];
    echo json_encode([
        'status' => 'sukses',
        'user' => ['id' => $user['id'], 'nama' => $user['nama_lengkap'], 'role' => $user['role']]
    ]);
} else {
    http_response_code(401);
    echo json_encode(['error' => 'Username atau password salah.']);
}