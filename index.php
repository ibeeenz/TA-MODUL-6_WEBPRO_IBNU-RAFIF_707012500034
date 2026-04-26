<?php session_start(); ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TelkomMedika</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="login.css">
    <link rel="stylesheet" href="homepage.css">
</head>
<body>

<header>
    <img src="Logo.png" width="50px" alt="Logo Telkom Medika" class="logo">
    <div class="Judul1">
        <h2 style="color:#5b645b;">Telkom</h2>
        <h2 style="color:#bf0b0b;font-weight:700;">Medika</h2>
    </div>
    <div class="Navbar">
        <ul>
            <li><a href="#">Beranda</a></li>
            <li><a href="#layanan-conten">Layanan</a></li>
            <li><a href="#dokter">Dokter</a></li>
            <li><a href="#reservasi">Reservasi</a></li>
            <button onclick="openLogin()" class="login-btn">Login</button>
        </ul>
    </div>
</header>


<div class="login-wrapper" id="loginWrapper">

    <div class="overlay" onclick="closeLogin()"></div>

    <div class="modal">

        <div id="loginForm">
            <h2>Masuk ke <span>TelkomMedika</span></h2>

            <div class="alert" id="loginAlert"></div>

            <select id="loginRole">
                <option value="pengguna">Pengguna</option>
                <option value="admin">Admin</option>
            </select>

            <input type="text"     id="loginUsername" placeholder="Masukkan Username">
            <input type="password" id="loginPassword" placeholder="Masukkan Password">

            <button class="btn-primary" id="loginBtn" onclick="doLogin()">Login</button>
            <button class="btn-secondary" onclick="showRegister()">Belum punya akun? Registrasi</button>
        </div>

        <div id="registerForm" class="hidden">
            <h2>Daftar <span>Akun</span></h2>

            <div class="alert" id="registerAlert"></div>

            <input type="text"     id="regNama"     placeholder="Nama Lengkap">
            <input type="text"     id="regUsername"  placeholder="Username">
            <input type="email"    id="regEmail"     placeholder="Email">
            <input type="password" id="regPassword"  placeholder="Password (min. 6 karakter)">
            <input type="password" id="regKonfirm"   placeholder="Konfirmasi Password">

            <button class="btn-primary" id="regBtn" onclick="doRegister()">Daftar</button>
            <button class="btn-secondary" onclick="showLogin()">Sudah punya akun? Login</button>
        </div>

    </div>
</div>

<section class="hero">
    <div>
        <p class="hero-title1">Telkom</p>
        <p class="hero-title2">Medika</p>
    </div>
    <img src="image.png" alt="Hero">
</section>


<div class="info-wrapper">
    <div class="info-card">
        <h3>Jam Pelayanan</h3>
        Gawat Darurat: 24 Jam<br>Rawat Jalan: Senin–Sabtu 07.00–21.00 WIB
    </div>
    <div class="info-card">
        <h3>Gawat Darurat</h3>
        Kami siap melayani kebutuhan darurat medis 24 jam penuh.
    </div>
    <div class="info-card">
        <h3>Rawat Inap</h3>
        Kami menyediakan fasilitas rawat inap dengan kenyamanan terbaik.
    </div>
    <div class="info-card">
        <h3>Rawat Jalan</h3>
        Layanan rawat jalan tersedia setiap hari kerja dengan jadwal fleksibel.
    </div>
    <div class="info-card">
        <h3>Buat Reservasi</h3>
        <button class="btn" onclick="location.href='#reservasi'">Reservasi Sekarang</button>
    </div>
</div>
<script>
   
    function openLogin()  { document.getElementById('loginWrapper').classList.add('active'); }
    function closeLogin() { document.getElementById('loginWrapper').classList.remove('active'); }

    function showRegister() {
        document.getElementById('loginForm').classList.add('hidden');
        document.getElementById('registerForm').classList.remove('hidden');
        clearAlert('loginAlert');
    }
    function showLogin() {
        document.getElementById('registerForm').classList.add('hidden');
        document.getElementById('loginForm').classList.remove('hidden');
        clearAlert('registerAlert');
    }

    function showAlert(id, msg, type) {
        const el = document.getElementById(id);
        el.textContent = msg;
        el.className = 'alert ' + type;
        el.style.display = 'block';
    }
    function clearAlert(id) {
        const el = document.getElementById(id);
        el.style.display = 'none';
        el.textContent = '';
    }

    function setLoading(btnId, loading) {
        const btn = document.getElementById(btnId);
        if (!btn) return;
        if (loading) {
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner"></span>Memproses...';
        } else {
            btn.disabled = false;
            btn.textContent = btnId === 'loginBtn' ? 'Login' : 'Daftar';
        }
    }

    function doLogin() {
        const role     = document.getElementById('loginRole').value;
        const username = document.getElementById('loginUsername').value.trim();
        const password = document.getElementById('loginPassword').value;

        clearAlert('loginAlert');

        if (!username || !password) {
            showAlert('loginAlert', ' Username dan password wajib diisi.', 'error');
            return;
        }

        setLoading('loginBtn', true);

        const formData = new FormData();
        formData.append('role',     role);
        formData.append('username', username);
        formData.append('password', password);

        fetch('login.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                setLoading('loginBtn', false);
                if (data.status === 'success') {
                    showAlert('loginAlert', data.message, 'success');
                    setTimeout(() => { window.location.href = data.redirect; }, 1000);
                } else {
                    showAlert('loginAlert', data.message, 'error');
                }
            })
            .catch(() => {
                setLoading('loginBtn', false);
                showAlert('loginAlert', 'Terjadi kesalahan. Coba lagi.', 'error');
            });
    }

    function doRegister() {
        const nama    = document.getElementById('regNama').value.trim();
        const username = document.getElementById('regUsername').value.trim();
        const email   = document.getElementById('regEmail').value.trim();
        const password = document.getElementById('regPassword').value;
        const konfirm  = document.getElementById('regKonfirm').value;

        clearAlert('registerAlert');

        if (!nama || !username || !email || !password || !konfirm) {
            showAlert('registerAlert', ' Semua field wajib diisi.', 'error');
            return;
        }
        if (password !== konfirm) {
            showAlert('registerAlert', ' Password dan konfirmasi tidak cocok.', 'error');
            return;
        }
        if (password.length < 6) {
            showAlert('registerAlert', ' Password minimal 6 karakter.', 'error');
            return;
        }

        setLoading('regBtn', true);

        const formData = new FormData();
        formData.append('nama',      nama);
        formData.append('username',  username);
        formData.append('email',     email);
        formData.append('password',  password);
        formData.append('konfirmasi', konfirm);

        fetch('register.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                setLoading('regBtn', false);
                if (data.status === 'success') {
                    showAlert('registerAlert', data.message, 'success');
                    setTimeout(showLogin, 1500);
                } else {
                    showAlert('registerAlert', data.message, 'error');
                }
            })
            .catch(() => {
                setLoading('regBtn', false);
                showAlert('registerAlert', 'Terjadi kesalahan. Coba lagi.', 'error');
            });
    }
    document.addEventListener('keydown', e => { if (e.key === 'Escape') closeLogin(); });
</script>

</body>
</html>
