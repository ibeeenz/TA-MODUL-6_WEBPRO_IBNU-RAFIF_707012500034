<?php
class Database {
    private static $instance = null;
    private $pdo;

    private function __construct() {
        // Using SQLite for portability (no MySQL needed)
        $dbPath = __DIR__ . '/../data/telkom_medika.db';
        if (!is_dir(dirname($dbPath))) {
            mkdir(dirname($dbPath), 0777, true);
        }
        $this->pdo = new PDO('sqlite:' . $dbPath);
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $this->initTables();
    }

    public static function getInstance(): self {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getPdo(): PDO {
        return $this->pdo;
    }

    private function initTables(): void {
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                email TEXT UNIQUE NOT NULL,
                password TEXT NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            );

            CREATE TABLE IF NOT EXISTS patients (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                no_rekam_medis TEXT UNIQUE NOT NULL,
                nama TEXT NOT NULL,
                tanggal_lahir DATE,
                jenis_kelamin TEXT,
                alamat TEXT,
                no_telepon TEXT,
                file_dokumen TEXT,
                layanan TEXT DEFAULT 'Perawatan Umum',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
            );
        ");

        // Seed default user
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM users");
        $stmt->execute();
        if ($stmt->fetchColumn() == 0) {
            $hash = password_hash('password123', PASSWORD_DEFAULT);
            $this->pdo->exec("INSERT INTO users (name, email, password) VALUES ('Sonic Pratama', 'sonic@telkommedika.id', '$hash')");
        }

        // Seed sample patients
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM patients");
        $stmt->execute();
        if ($stmt->fetchColumn() == 0) {
            $this->pdo->exec("
                INSERT INTO patients (no_rekam_medis, nama, tanggal_lahir, jenis_kelamin, alamat, no_telepon, layanan) VALUES
                ('RM-2024-001', 'Budi Santoso', '1985-03-15', 'Laki-laki', 'Jl. Sudirman No. 10, Bandung', '08123456789', 'Perawatan Umum'),
                ('RM-2024-002', 'Siti Rahayu', '1990-07-22', 'Perempuan', 'Jl. Asia Afrika No. 5, Bandung', '08234567890', 'Rawat Jalan'),
                ('RM-2024-003', 'Ahmad Fauzi', '1978-11-30', 'Laki-laki', 'Jl. Braga No. 20, Bandung', '08345678901', 'Perawatan Gawat Darurat'),
                ('RM-2024-004', 'Dewi Lestari', '2000-01-10', 'Perempuan', 'Jl. Dago No. 8, Bandung', '08456789012', 'Apotik'),
                ('RM-2024-005', 'Rudi Hermawan', '1995-05-18', 'Laki-laki', 'Jl. Cihampelas No. 33, Bandung', '08567890123', 'Reservasi')
            ");
        }
    }
}
