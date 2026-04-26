<?php
session_start();
require_once 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$stmt = $conn->prepare("SELECT id, nama_lengkap, username, email, role, created_at FROM users ORDER BY id DESC LIMIT 100");
$stmt->execute();
$result = $stmt->get_result();

$rows = [];
while ($row = $result->fetch_assoc()) {
    $rows[] = $row;
}

echo json_encode([
    'status' => 'success',
    'total'  => count($rows),
    'data'   => $rows
]);

$stmt->close();
$conn->close();
?>
