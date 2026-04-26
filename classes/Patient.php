<?php
class Patient {
    private $db;
    private $uploadDir;

    public function __construct() {
        $this->db = Database::getInstance()->getPdo();
        $this->uploadDir = __DIR__ . '/../uploads/';
        if (!is_dir($this->uploadDir)) {
            mkdir($this->uploadDir, 0777, true);
        }
    }

    public function getAll(string $layanan = ''): array {
        if ($layanan) {
            $stmt = $this->db->prepare("SELECT * FROM patients WHERE layanan = ? ORDER BY created_at DESC");
            $stmt->execute([$layanan]);
        } else {
            $stmt = $this->db->prepare("SELECT * FROM patients ORDER BY created_at DESC");
            $stmt->execute();
        }
        return $stmt->fetchAll();
    }

    public function getById(int $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM patients WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function generateNoRekamMedis(): string {
        $year = date('Y');
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM patients WHERE no_rekam_medis LIKE ?");
        $stmt->execute(["RM-$year-%"]);
        $count = (int)$stmt->fetchColumn() + 1;
        return sprintf("RM-%s-%03d", $year, $count);
    }

    public function save(array $data, ?array $file = null): array {
        $id = isset($data['id']) && $data['id'] ? (int)$data['id'] : null;

        // Handle file upload
        $fileName = null;
        if ($file && $file['error'] === UPLOAD_ERR_OK) {
            $result = $this->uploadFile($file);
            if (!$result['success']) {
                return ['success' => false, 'message' => $result['message']];
            }
            $fileName = $result['filename'];
        }

        if ($id) {
            return $this->update($id, $data, $fileName);
        } else {
            return $this->create($data, $fileName);
        }
    }

    private function create(array $data, ?string $fileName): array {
        try {
            $noRekamMedis = $this->generateNoRekamMedis();
            $stmt = $this->db->prepare("
                INSERT INTO patients (no_rekam_medis, nama, tanggal_lahir, jenis_kelamin, alamat, no_telepon, file_dokumen, layanan)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $noRekamMedis,
                $data['nama'],
                $data['tanggal_lahir'],
                $data['jenis_kelamin'],
                $data['alamat'],
                $data['no_telepon'],
                $fileName,
                $data['layanan'],
            ]);
            return ['success' => true, 'message' => 'Pasien berhasil ditambahkan.'];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Gagal menambahkan: ' . $e->getMessage()];
        }
    }

    private function update(int $id, array $data, ?string $fileName): array {
        try {
            if ($fileName) {
                // Delete old file
                $old = $this->getById($id);
                if ($old && $old['file_dokumen']) {
                    $oldPath = $this->uploadDir . $old['file_dokumen'];
                    if (file_exists($oldPath)) unlink($oldPath);
                }
                $stmt = $this->db->prepare("
                    UPDATE patients SET nama=?, tanggal_lahir=?, jenis_kelamin=?, alamat=?, no_telepon=?, file_dokumen=?, layanan=?, updated_at=CURRENT_TIMESTAMP WHERE id=?
                ");
                $stmt->execute([$data['nama'], $data['tanggal_lahir'], $data['jenis_kelamin'], $data['alamat'], $data['no_telepon'], $fileName, $data['layanan'], $id]);
            } else {
                $stmt = $this->db->prepare("
                    UPDATE patients SET nama=?, tanggal_lahir=?, jenis_kelamin=?, alamat=?, no_telepon=?, layanan=?, updated_at=CURRENT_TIMESTAMP WHERE id=?
                ");
                $stmt->execute([$data['nama'], $data['tanggal_lahir'], $data['jenis_kelamin'], $data['alamat'], $data['no_telepon'], $data['layanan'], $id]);
            }
            return ['success' => true, 'message' => 'Data pasien berhasil diperbarui.'];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Gagal memperbarui: ' . $e->getMessage()];
        }
    }

    public function delete(int $id): array {
        try {
            $patient = $this->getById($id);
            if ($patient && $patient['file_dokumen']) {
                $filePath = $this->uploadDir . $patient['file_dokumen'];
                if (file_exists($filePath)) unlink($filePath);
            }
            $stmt = $this->db->prepare("DELETE FROM patients WHERE id = ?");
            $stmt->execute([$id]);
            return ['success' => true, 'message' => 'Pasien berhasil dihapus.'];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Gagal menghapus: ' . $e->getMessage()];
        }
    }

    private function uploadFile(array $file): array {
        $allowedTypes = ['application/pdf', 'image/jpeg', 'image/png', 'image/jpg'];
        $maxSize = 5 * 1024 * 1024; // 5MB

        if (!in_array($file['type'], $allowedTypes)) {
            return ['success' => false, 'message' => 'Format file tidak diizinkan. Gunakan PDF, JPG, atau PNG.'];
        }
        if ($file['size'] > $maxSize) {
            return ['success' => false, 'message' => 'Ukuran file maksimal 5MB.'];
        }

        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $newName = 'dok_' . uniqid() . '.' . $ext;
        $dest = $this->uploadDir . $newName;

        if (move_uploaded_file($file['tmp_name'], $dest)) {
            return ['success' => true, 'filename' => $newName];
        }
        return ['success' => false, 'message' => 'Gagal mengupload file.'];
    }

    public function count(string $layanan = ''): int {
        if ($layanan) {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM patients WHERE layanan = ?");
            $stmt->execute([$layanan]);
        } else {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM patients");
            $stmt->execute();
        }
        return (int)$stmt->fetchColumn();
    }
}
