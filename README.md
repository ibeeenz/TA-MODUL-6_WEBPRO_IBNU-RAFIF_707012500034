# Telkom Medika – Aplikasi Web PHP

## Struktur Proyek

```
telkom-medika/
├── index.php           # Halaman Login
├── dashboard.php       # Dashboard (CRUD Pasien)
├── bootstrap.php       # Autoloader & session start
├── classes/
│   ├── Database.php    # Singleton DB (SQLite)
│   ├── Auth.php        # Autentikasi login/logout
│   └── Patient.php     # Model Pasien (CRUD + Upload)
├── uploads/            # Folder dokumen yang diupload
└── data/               # SQLite database (auto-dibuat)
```

## Cara Menjalankan

### Persyaratan
- PHP >= 7.4 dengan ekstensi `pdo_sqlite`
- Web server (Apache/Nginx) atau PHP built-in server

### Langkah Instalasi

1. **Copy folder** ke direktori web server Anda (misal: `htdocs/` atau `www/`)

2. **Jalankan dengan PHP built-in server:**
   ```bash
   cd telkom-medika
   php -S localhost:8080
   ```

3. **Buka browser:** http://localhost:8080

4. **Login dengan akun demo:**
   - Email: `sonic@telkommedika.id`
   - Password: `password123`

### Jika pakai XAMPP/WAMP:
- Copy folder ke `htdocs/telkom-medika/`
- Akses: http://localhost/telkom-medika/

## Fitur Aplikasi

### Autentikasi
- Login dengan email & password
- Session management
- Logout

### CRUD Pasien
- **Create:** Tambah pasien baru dengan generate No. Rekam Medis otomatis
- **Read:** Tampil tabel pasien per layanan
- **Update:** Edit data pasien (tombol Simpan yang sama)
- **Delete:** Hapus pasien dengan konfirmasi modal

### Upload File
- Upload dokumen (PDF/JPG/PNG) maks 5MB
- Tombol "Simpan" menangani CRUD + upload sekaligus
- Pratinjau/unduh dokumen dari tabel

### OOP
- `Database` – Singleton pattern untuk koneksi PDO
- `Auth` – Autentikasi & manajemen session
- `Patient` – Model dengan method `getAll()`, `getById()`, `save()`, `delete()`

## Catatan
- Database SQLite dibuat otomatis di folder `data/`
- Pastikan folder `uploads/` dan `data/` dapat ditulis (writable)
