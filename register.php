<?php
session_start();
require_once 'config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Metode tidak valid.']);
    exit;
}

$nama     = trim($_POST['nama'] ?? '');
$username = trim($_POST['username'] ?? '');
$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$konfirm  = $_POST['konfirmasi'] ?? '';


if (empty($nama) || empty($username) || empty($email) || empty($password)) {
    echo json_encode(['status' => 'error', 'message' => 'Semua field wajib diisi.']);
    exit;
}


if ($password !== $konfirm) {
    echo json_encode(['status' => 'error', 'message' => 'Password dan konfirmasi tidak cocok.']);
    exit;
}


if (strlen($password) < 6) {
    echo json_encode(['status' => 'error', 'message' => 'Password minimal 6 karakter.']);
    exit;
}


if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['status' => 'error', 'message' => 'Format email tidak valid.']);
    exit;
}


$cek = $conn->prepare("SELECT id FROM users WHERE username = ?");
$cek->bind_param("s", $username);
$cek->execute();
$cek->store_result();
if ($cek->num_rows > 0) {
    echo json_encode(['status' => 'error', 'message' => 'Username sudah digunakan. Pilih username lain.']);
    exit;
}
$cek->close();


$cekEmail = $conn->prepare("SELECT id FROM users WHERE email = ?");
$cekEmail->bind_param("s", $email);
$cekEmail->execute();
$cekEmail->store_result();
if ($cekEmail->num_rows > 0) {
    echo json_encode(['status' => 'error', 'message' => 'Email sudah terdaftar.']);
    exit;
}
$cekEmail->close();


$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

$stmt = $conn->prepare("INSERT INTO users (nama_lengkap, username, email, password, role) VALUES (?, ?, ?, ?, 'pengguna')");
$stmt->bind_param("ssss", $nama, $username, $email, $hashedPassword);

if ($stmt->execute()) {
    echo json_encode([
        'status'  => 'success',
        'message' => 'Registrasi berhasil! Silakan login dengan akun Anda.'
    ]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Gagal mendaftar. Silakan coba lagi.']);
}

$stmt->close();
$conn->close();
?>
