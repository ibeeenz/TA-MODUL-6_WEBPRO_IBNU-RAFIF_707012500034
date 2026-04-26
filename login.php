<?php
session_start();
require_once 'config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Metode tidak valid.']);
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
$role     = $_POST['role'] ?? 'pengguna';


if (empty($username) || empty($password)) {
    echo json_encode(['status' => 'error', 'message' => 'Username dan password wajib diisi.']);
    exit;
}


$stmt = $conn->prepare("SELECT id, nama_lengkap, username, email, password, role FROM users WHERE username = ? AND role = ?");
$stmt->bind_param("ss", $username, $role);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['status' => 'error', 'message' => 'Username tidak ditemukan atau role tidak sesuai.']);
    exit;
}

$user = $result->fetch_assoc();


if (!password_verify($password, $user['password'])) {
    echo json_encode(['status' => 'error', 'message' => 'Password salah. Silakan coba lagi.']);
    exit;
}

$_SESSION['user_id']       = $user['id'];
$_SESSION['nama_lengkap']  = $user['nama_lengkap'];
$_SESSION['username']      = $user['username'];
$_SESSION['email']         = $user['email'];
$_SESSION['role']          = $user['role'];
$_SESSION['logged_in']     = true;

$redirect = ($user['role'] === 'admin') ? 'dashboard_admin.php' : 'dashboard_user.php';

echo json_encode([
    'status'   => 'success',
    'message'  => 'Login berhasil! Selamat datang, ' . $user['nama_lengkap'] . '.',
    'nama'     => $user['nama_lengkap'],
    'role'     => $user['role'],
    'redirect' => $redirect
]);

$stmt->close();
$conn->close();
?>
