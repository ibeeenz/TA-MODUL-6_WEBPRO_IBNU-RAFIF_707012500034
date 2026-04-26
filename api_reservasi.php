<?php
session_start();
require_once 'config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$method = $_SERVER['REQUEST_METHOD'];

// ── GET: fetch reservations (admin only) ──────────────────────────────────
if ($method === 'GET') {
    if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'admin') {
        echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
        exit;
    }

    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
    $date  = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

    $stmt = $conn->prepare("
        SELECT id, nama_pasien, telpon, dokter, layanan, tanggal, jam, jaminan, catatan, status, created_at
        FROM reservasi
        WHERE tanggal = ?
        ORDER BY created_at DESC
        LIMIT ?
    ");
    $stmt->bind_param("si", $date, $limit);
    $stmt->execute();
    $result = $stmt->get_result();

    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }

    $countStmt = $conn->prepare("SELECT COUNT(*) as total FROM reservasi WHERE tanggal = ?");
    $countStmt->bind_param("s", $date);
    $countStmt->execute();
    $countResult = $countStmt->get_result()->fetch_assoc();

    echo json_encode([
        'status' => 'success',
        'date'   => $date,
        'total'  => (int)$countResult['total'],
        'data'   => $rows
    ]);
    $stmt->close();
    $countStmt->close();
    exit;
}

// ── POST: save reservation (logged-in user) ───────────────────────────────
if ($method === 'POST') {
    if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
        echo json_encode(['status' => 'error', 'message' => 'Silakan login terlebih dahulu.']);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        $input = $_POST;
    }

    $nama     = trim($input['nama'] ?? '');
    $telp     = trim($input['telp'] ?? '');
    $dokter   = trim($input['dokter'] ?? '');
    $layanan  = trim($input['layanan'] ?? '');
    $tanggal  = trim($input['tanggal'] ?? '');
    $jam      = trim($input['jam'] ?? '');
    $jaminan  = trim($input['jaminan'] ?? 'Umum / Mandiri');
    $catatan  = trim($input['catatan'] ?? '');
    $user_id  = $_SESSION['user_id'] ?? 0;

    if (!$nama || !$telp || !$dokter || !$layanan || !$tanggal || !$jam) {
        echo json_encode(['status' => 'error', 'message' => 'Field wajib tidak lengkap.']);
        exit;
    }

    // Auto-create table if not exists
    $conn->query("
        CREATE TABLE IF NOT EXISTS reservasi (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT DEFAULT 0,
            nama_pasien VARCHAR(150) NOT NULL,
            telpon VARCHAR(20) NOT NULL,
            dokter VARCHAR(150) NOT NULL,
            layanan VARCHAR(100) NOT NULL,
            tanggal DATE NOT NULL,
            jam VARCHAR(10) NOT NULL,
            jaminan VARCHAR(50) DEFAULT 'Umum / Mandiri',
            catatan TEXT,
            status ENUM('menunggu','terkonfirmasi','dibatalkan','selesai') DEFAULT 'menunggu',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8
    ");

    $stmt = $conn->prepare("
        INSERT INTO reservasi (user_id, nama_pasien, telpon, dokter, layanan, tanggal, jam, jaminan, catatan)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->bind_param("issssssss", $user_id, $nama, $telp, $dokter, $layanan, $tanggal, $jam, $jaminan, $catatan);

    if ($stmt->execute()) {
        $id = $stmt->insert_id;
        echo json_encode([
            'status'  => 'success',
            'message' => 'Reservasi berhasil disimpan.',
            'id'      => $id
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Gagal menyimpan reservasi.']);
    }
    $stmt->close();
    exit;
}

// ── PATCH: update status (admin only) ────────────────────────────────────
if ($method === 'PATCH') {
    if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'admin') {
        echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
        exit;
    }

    $input  = json_decode(file_get_contents('php://input'), true);
    $id     = (int)($input['id'] ?? 0);
    $status = $input['status'] ?? '';

    $allowed = ['menunggu','terkonfirmasi','dibatalkan','selesai'];
    if (!$id || !in_array($status, $allowed)) {
        echo json_encode(['status' => 'error', 'message' => 'Data tidak valid.']);
        exit;
    }

    $stmt = $conn->prepare("UPDATE reservasi SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $status, $id);
    $stmt->execute();
    echo json_encode(['status' => 'success', 'message' => 'Status diperbarui.']);
    $stmt->close();
    exit;
}

echo json_encode(['status' => 'error', 'message' => 'Metode tidak didukung.']);
$conn->close();
?>
