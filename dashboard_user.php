<?php
session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: index.php');
    exit;
}

$nama = $_SESSION['nama_lengkap'];
$role = $_SESSION['role'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users TelkomMedika</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header>
    <div class="brand">
        <img src="Logo.png" width="70px">
        <span>Telkom</span><span>Medika</span>
    </div>
    <div class="user-info">
        <div class="avatar"><?= strtoupper(substr($nama, 0, 1)) ?></div>
        <span><?= htmlspecialchars($nama) ?></span>
        <a href="logout.php"><button class="logout-btn">Logout</button></a>
    </div>
</header>
<?php
require_once __DIR__ . '/bootstrap.php';

$auth    = new Auth();
$auth->requireLogin();
$user    = $auth->getUser();

if (isset($_GET['logout'])) {
    $auth->logout();
}

$patient   = new Patient();
$layanan   = $_GET['layanan'] ?? 'Perawatan Umum';
$layananList = ['Perawatan Umum','Perawatan Gawat Darurat','Rawat Jalan','Apotik','Reservasi'];

$message   = '';
$msgType   = '';
$editData  = null;

// Handle CRUD actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $data = [
            'id'            => $_POST['id'] ?? '',
            'nama'          => trim($_POST['nama'] ?? ''),
            'tanggal_lahir' => $_POST['tanggal_lahir'] ?? '',
            'jenis_kelamin' => $_POST['jenis_kelamin'] ?? '',
            'alamat'        => trim($_POST['alamat'] ?? ''),
            'no_telepon'    => trim($_POST['no_telepon'] ?? ''),
            'layanan'       => $_POST['layanan'] ?? $layanan,
        ];
        $file   = $_FILES['file_dokumen'] ?? null;
        $result = $patient->save($data, $file);
        $message  = $result['message'];
        $msgType  = $result['success'] ? 'success' : 'error';
        if (!$result['success']) {
            // Re-populate form on error
            $editData = $data;
        }
    }

    if ($action === 'delete') {
        $id     = (int)($_POST['id'] ?? 0);
        $result = $patient->delete($id);
        $message = $result['message'];
        $msgType = $result['success'] ? 'success' : 'error';
    }
}

// Edit mode
if (isset($_GET['edit'])) {
    $editData = $patient->getById((int)$_GET['edit']);
    if ($editData) $layanan = $editData['layanan'];
}

$patients = $patient->getAll($layanan);
$totalAll = $patient->count();
?>
<style>
/* ── LAYOUT ── */
.page-wrap {
  display: flex;
  gap: 20px;
  padding: 24px;
  max-width: 1400px;
  margin: 0 auto;
}

/* ── SIDEBAR ── */
.sidebar {
  background: #fff;
  border-radius: 12px;
  padding: 20px 0;
  width: 220px;
  flex-shrink: 0;
  box-shadow: 0 2px 8px rgba(0,0,0,.06);
  height: fit-content;
}
.sidebar-title {
  font-size: 13px; font-weight: 700;
  color: #c00; padding: 0 20px 14px;
  border-bottom: 2px solid #c00;
  margin-bottom: 8px;
  letter-spacing: .3px;
}
.sidebar-link {
  display: block;
  padding: 13px 20px;
  font-size: 13.5px;
  color: #555;
  text-decoration: none;
  border-radius: 0;
  transition: background .15s, color .15s;
  cursor: pointer;
}
.sidebar-link:hover { background: #fff0f0; color: #c00; }
.sidebar-link.active {
  background: #c00; color: #fff;
  font-weight: 600;
  border-radius: 6px;
  margin: 0 10px;
  padding: 11px 10px;
}

/* ── MAIN CONTENT ── */
.main { flex: 1; min-width: 0; }

/* Stats */
.stats-row {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
  gap: 14px;
  margin-bottom: 20px;
}
.stat-card {
  background: #fff;
  border-radius: 10px;
  padding: 16px 18px;
  box-shadow: 0 2px 8px rgba(0,0,0,.06);
  border-left: 4px solid #c00;
}
.stat-card .stat-num {
  font-size: 26px; font-weight: 700; color: #c00;
}
.stat-card .stat-label {
  font-size: 12px; color: #888; margin-top: 2px;
}

/* Alert */
.alert {
  padding: 12px 16px;
  border-radius: 8px;
  margin-bottom: 16px;
  font-size: 13.5px;
  font-weight: 500;
}
.alert.success { background: #e6f9ee; color: #1a7a3a; border: 1px solid #b3e6c8; }
.alert.error   { background: #fff0f0; color: #c00;    border: 1px solid #f5c6c6; }

/* Content card */
.content-card {
  background: #fff;
  border-radius: 12px;
  padding: 22px;
  box-shadow: 0 2px 8px rgba(0,0,0,.06);
  margin-bottom: 20px;
}
.card-header {
  display: flex; align-items: center; justify-content: space-between;
  margin-bottom: 18px;
}
.card-title {
  font-size: 16px; font-weight: 700; color: #222;
}
.card-subtitle { font-size: 12px; color: #999; margin-top: 2px; }

/* Form */
.form-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 14px 20px;
}
.form-group { display: flex; flex-direction: column; gap: 5px; }
.form-group.full { grid-column: 1 / -1; }
.form-group label { font-size: 12.5px; font-weight: 600; color: #555; }
.form-group input,
.form-group select,
.form-group textarea {
  border: 1.5px solid #e0e0e0;
  border-radius: 7px;
  padding: 9px 12px;
  font-size: 13.5px;
  outline: none;
  transition: border .2s;
  font-family: inherit;
}
.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus { border-color: #c00; }
.form-group textarea { resize: vertical; min-height: 68px; }

.file-input-wrap {
  position: relative;
}
.file-input-wrap input[type=file] {
  padding: 6px 12px;
  background: #fafafa;
}
.file-hint { font-size: 11px; color: #aaa; margin-top: 3px; }

.form-actions {
  display: flex; align-items: center; gap: 10px;
  margin-top: 6px;
}
.btn-simpan {
  background: #c00; color: #fff;
  border: none; border-radius: 7px;
  padding: 10px 28px; font-size: 14px; font-weight: 600;
  cursor: pointer; transition: background .2s;
}
.btn-simpan:hover { background: #a00; }
.btn-batal {
  background: #f5f5f5; color: #555;
  border: 1.5px solid #ddd; border-radius: 7px;
  padding: 9px 20px; font-size: 14px;
  cursor: pointer; text-decoration: none;
  transition: background .2s;
}
.btn-batal:hover { background: #eee; }

/* Table */
table {
  width: 100%; border-collapse: collapse; font-size: 13px;
}
thead th {
  background: #fafafa;
  border-bottom: 2px solid #f0f0f0;
  padding: 10px 12px;
  text-align: left;
  font-size: 12px;
  color: #888;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: .4px;
}
tbody td {
  padding: 11px 12px;
  border-bottom: 1px solid #f5f5f5;
  color: #333;
  vertical-align: middle;
}
tbody tr:hover { background: #fafafa; }
tbody tr:last-child td { border-bottom: none; }
.badge {
  display: inline-block;
  padding: 3px 10px;
  border-radius: 20px;
  font-size: 11px;
  font-weight: 600;
  background: #fff0f0;
  color: #c00;
}
.actions { display: flex; gap: 8px; }
.btn-edit {
  background: #fff8e1; color: #b07c00;
  border: none; border-radius: 5px;
  padding: 5px 12px; font-size: 12px; font-weight: 600;
  cursor: pointer; text-decoration: none;
  transition: background .15s;
}
.btn-edit:hover { background: #ffeaa0; }
.btn-delete {
  background: #fff0f0; color: #c00;
  border: none; border-radius: 5px;
  padding: 5px 12px; font-size: 12px; font-weight: 600;
  cursor: pointer;
  transition: background .15s;
}
.btn-delete:hover { background: #ffd0d0; }
.btn-file {
  background: #e8f4fd; color: #0066bb;
  border: none; border-radius: 5px;
  padding: 5px 12px; font-size: 12px; font-weight: 600;
  cursor: pointer; text-decoration: none;
  display: inline-block;
}
.no-data { text-align: center; color: #bbb; padding: 40px 0; font-size: 14px; }

/* Modal */
.modal-overlay {
  display: none; position: fixed; inset: 0;
  background: rgba(0,0,0,.45); z-index: 999;
  align-items: center; justify-content: center;
}
.modal-overlay.open { display: flex; }
.modal {
  background: #fff; border-radius: 12px;
  padding: 28px; width: 360px;
  box-shadow: 0 8px 40px rgba(0,0,0,.18);
}
.modal h3 { font-size: 16px; margin-bottom: 10px; color: #222; }
.modal p  { font-size: 13.5px; color: #666; margin-bottom: 22px; }
.modal-actions { display: flex; gap: 10px; justify-content: flex-end; }
.btn-confirm-delete {
  background: #c00; color: #fff;
  border: none; border-radius: 7px;
  padding: 9px 20px; font-size: 13.5px; font-weight: 600;
  cursor: pointer;
}
.btn-cancel-modal {
  background: #f5f5f5; color: #555;
  border: 1.5px solid #ddd; border-radius: 7px;
  padding: 8px 18px; font-size: 13.5px;
  cursor: pointer;
}

.rm-code { font-family: monospace; font-size: 12px; color: #888; }
</style>
</head>
<body>
<!-- PAGE -->
<div class="page-wrap">

  <!-- SIDEBAR -->
  

  <!-- MAIN -->
  <main class="main">

    <?php if ($message): ?>
    <div class="alert <?= $msgType ?>"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <!-- STATS -->
    <div class="stats-row">
      <?php
      foreach ($layananList as $l) {
          $cnt = $patient->count($l);
          $active = ($layanan === $l) ? 'style="border-left-color:#c00;"' : 'style="border-left-color:#ddd;"';
          echo "<div class='stat-card' $active>
                  <div class='stat-num'>$cnt</div>
                  <div class='stat-label'>".htmlspecialchars($l)."</div>
                </div>";
      }
      ?>
    </div>

    <!-- FORM: ADD / EDIT -->
    <div class="content-card">
      <div class="card-header">
        <div>
          <div class="card-title"><?= $editData ? 'Edit Data Pasien' : 'Reservasi' ?></div>
          <div class="card-subtitle"><?= htmlspecialchars($layanan) ?></div>
        </div>
      </div>

      <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= htmlspecialchars($editData['id'] ?? '') ?>">
        <input type="hidden" name="layanan" value="<?= htmlspecialchars($layanan) ?>">

        <div class="form-grid">
          <div class="form-group">
            <label>Nama Lengkap *</label>
            <input type="text" name="nama" required
                   value="<?= htmlspecialchars($editData['nama'] ?? '') ?>"
                   placeholder="Nama lengkap pasien">
          </div>
          <div class="form-group">
            <label>Tanggal Lahir</label>
            <input type="date" name="tanggal_lahir"
                   value="<?= htmlspecialchars($editData['tanggal_lahir'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label>Jenis Kelamin</label>
            <select name="jenis_kelamin">
              <option value="">-- Pilih --</option>
              <?php foreach (['Laki-laki','Perempuan'] as $jk): ?>
              <option value="<?= $jk ?>" <?= ($editData['jenis_kelamin'] ?? '') === $jk ? 'selected' : '' ?>><?= $jk ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label>No. Telepon</label>
            <input type="text" name="no_telepon"
                   value="<?= htmlspecialchars($editData['no_telepon'] ?? '') ?>"
                   placeholder="08xxxxxxxxxx">
          </div>
          <div class="form-group full">
            <label>Alamat</label>
            <textarea name="alamat" placeholder="Alamat lengkap..."><?= htmlspecialchars($editData['alamat'] ?? '') ?></textarea>
          </div>
          <div class="form-group full">
            <label>Upload Dokumen (PDF/JPG/PNG, maks 5MB)</label>
            <div class="file-input-wrap">
              <input type="file" name="file_dokumen" accept=".pdf,.jpg,.jpeg,.png">
            </div>
            <?php if (!empty($editData['file_dokumen'])): ?>
            <div class="file-hint"> File saat ini: <strong><?= htmlspecialchars($editData['file_dokumen']) ?></strong> (biarkan kosong untuk tidak mengganti)</div>
            <?php endif; ?>
          </div>
        </div>

        <div class="form-actions" style="margin-top:18px">
          <button type="submit" class="btn-simpan">Simpan</button>
          <?php if ($editData): ?>
          <a href="?layanan=<?= urlencode($layanan) ?>" class="btn-batal">Batal</a>
          <?php endif; ?>
        </div>
      </form>
    </div>

    <!-- TABLE -->
    <div class="content-card">
      <div class="card-header">
        <div>
          <div class="card-title">Daftar Pasien – <?= htmlspecialchars($layanan) ?></div>
          <div class="card-subtitle"><?= count($patients) ?> data ditemukan</div>
        </div>
      </div>

      <?php if (empty($patients)): ?>
      <div class="no-data">Belum ada data pasien untuk layanan ini.</div>
      <?php else: ?>
      <div style="overflow-x:auto">
        <table>
          <thead>
            <tr>
              <th>#</th>
              <th>No. Rekam Medis</th>
              <th>Nama Pasien</th>
              <th>Jenis Kelamin</th>
              <th>No. Telepon</th>
              <th>Dokumen</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($patients as $i => $p): ?>
            <tr>
              <td><?= $i + 1 ?></td>
              <td><span class="rm-code"><?= htmlspecialchars($p['no_rekam_medis']) ?></span></td>
              <td><strong><?= htmlspecialchars($p['nama']) ?></strong><br>
                  <small style="color:#aaa"><?= $p['tanggal_lahir'] ? date('d M Y', strtotime($p['tanggal_lahir'])) : '-' ?></small>
              </td>
              <td><?= htmlspecialchars($p['jenis_kelamin'] ?: '-') ?></td>
              <td><?= htmlspecialchars($p['no_telepon'] ?: '-') ?></td>
              <td>
                <?php if ($p['file_dokumen']): ?>
                <a href="uploads/<?= urlencode($p['file_dokumen']) ?>" target="_blank" class="btn-file">Lihat</a>
                <?php else: ?>
                <span style="color:#ccc;font-size:12px">-</span>
                <?php endif; ?>
              </td>
              <td>
                <div class="actions">
                  <a href="?layanan=<?= urlencode($layanan) ?>&edit=<?= $p['id'] ?>" class="btn-edit">Edit</a>
                  <button class="btn-delete" onclick="confirmDelete(<?= $p['id'] ?>, '<?= htmlspecialchars(addslashes($p['nama'])) ?>')">Hapus</button>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>

  </main>
</div>

<!-- DELETE MODAL -->
<div class="modal-overlay" id="deleteModal">
  <div class="modal">
    <h3>Konfirmasi Hapus</h3>
    <p id="deleteMsg">Apakah Anda yakin ingin menghapus data pasien ini?</p>
    <form method="POST" id="deleteForm">
      <input type="hidden" name="action" value="delete">
      <input type="hidden" name="id" id="deleteId">
      <div class="modal-actions">
        <button type="button" class="btn-cancel-modal" onclick="closeModal()">Batal</button>
        <button type="submit" class="btn-confirm-delete">Hapus</button>
      </div>
    </form>
  </div>
</div>

<script>
function confirmDelete(id, name) {
  document.getElementById('deleteId').value = id;
  document.getElementById('deleteMsg').textContent = 'Hapus data pasien "' + name + '"? Tindakan ini tidak dapat dibatalkan.';
  document.getElementById('deleteModal').classList.add('open');
}
function closeModal() {
  document.getElementById('deleteModal').classList.remove('open');
}
document.getElementById('deleteModal').addEventListener('click', function(e) {
  if (e.target === this) closeModal();
});
</script>

</body>
</html>

</body>
</html>

