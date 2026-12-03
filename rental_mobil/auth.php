<?php
// Memuat file fungsi bantuan dan koneksi database.
require_once 'includes/functions.php';

// Mengecek apakah user sudah login. Jika sudah, langsung arahkan sesuai role (admin atau penyewa).
if (sudah_login()) {
    $role_sekarang = isset($_SESSION['role']) ? $_SESSION['role'] : 'user';
    if ($role_sekarang == 'admin') {
        header("Location: admin/dashboard.php");
    } else {
        header("Location: index.php");
    }
    exit();
}

// Menentukan tab awal yang aktif (Login atau Daftar) berdasarkan parameter ?tab di URL.
$tab_awal = 'login';
if (isset($_GET['tab']) && $_GET['tab'] == 'daftar') {
    $tab_awal = 'daftar';
}

$error = '';
$sukses = '';

// Proses Login ketika tombol Masuk ditekan.
if (isset($_POST['login'])) {
    $tab_awal = 'login';
    $email    = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    // Validasi agar email dan password tidak kosong.
    if ($email == '' || $password == '') {
        $error = "Email dan password wajib diisi.";
    } else {
        // Mengamankan input email lalu mencari data user di tabel users menggunakan SELECT.
        $email_aman = mysqli_real_escape_string($conn, $email);
        $sql = "SELECT id, nama, email, password, role FROM users WHERE email = '$email_aman' LIMIT 1";
        $result = mysqli_query($conn, $sql);

        if ($result && mysqli_num_rows($result) > 0) {
            $user = mysqli_fetch_assoc($result);
            // Memeriksa kecocokan password input dengan hash password yang tersimpan di database menggunakan password_verify().
            if (password_verify($password, $user['password'])) {
                // Menyimpan identitas user yang berhasil login ke dalam session.
                $_SESSION['user_id'] = (int)$user['id'];
                $_SESSION['nama']    = $user['nama'];
                $_SESSION['email']   = $user['email'];
                $_SESSION['role']    = $user['role'];

                set_flash('success', 'Selamat datang kembali, ' . $user['nama'] . '!');

                // Mengarahkan user ke halaman tujuan sesuai role atau halaman sebelumnya sebelum login.
                if ($user['role'] == 'admin') {
                    header("Location: admin/dashboard.php");
                } elseif (isset($_SESSION['redirect_setelah_login']) && $_SESSION['redirect_setelah_login'] != '') {
                    $tujuan = $_SESSION['redirect_setelah_login'];
                    unset($_SESSION['redirect_setelah_login']);
                    header("Location: " . $tujuan);
                } else {
                    header("Location: index.php");
                }
                exit();
            } else {
                $error = "Password yang Anda masukkan salah.";
            }
        } else {
            $error = "Akun dengan email tersebut tidak ditemukan.";
        }
    }
}

// Proses Pendaftaran Akun Baru ketika tombol Daftar Akun ditekan.
if (isset($_POST['register'])) {
    $tab_awal = 'daftar';
    $nama       = isset($_POST['nama']) ? trim($_POST['nama']) : '';
    $email      = isset($_POST['email']) ? trim($_POST['email']) : '';
    $no_hp      = isset($_POST['no_hp']) ? trim($_POST['no_hp']) : '';
    $password   = isset($_POST['password']) ? $_POST['password'] : '';
    $konfirmasi = isset($_POST['konfirmasi_password']) ? $_POST['konfirmasi_password'] : '';

    // Validasi kelengkapan kolom, format email, panjang password, dan kesamaan konfirmasi password.
    if ($nama == '' || $email == '' || $no_hp == '' || $password == '') {
        $error = "Semua kolom pendaftaran wajib diisi.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid.";
    } elseif (strlen($password) < 6) {
        $error = "Password minimal harus 6 karakter.";
    } elseif ($password != $konfirmasi) {
        $error = "Konfirmasi password tidak cocok.";
    } else {
        // Mengecek apakah email sudah pernah didaftarkan sebelumnya agar tidak duplikat.
        $email_aman = mysqli_real_escape_string($conn, $email);
        $cek = mysqli_query($conn, "SELECT id FROM users WHERE email = '$email_aman'");

        if ($cek && mysqli_num_rows($cek) > 0) {
            $error = "Email sudah terdaftar. Silakan gunakan email lain atau langsung login.";
        } else {
            // Mengacak password dengan password_hash() sebelum disimpan ke database menggunakan INSERT.
            $nama_aman  = mysqli_real_escape_string($conn, $nama);
            $no_hp_aman = mysqli_real_escape_string($conn, $no_hp);
            $hash       = mysqli_real_escape_string($conn, password_hash($password, PASSWORD_BCRYPT));

            $sql_ins = "INSERT INTO users (nama, email, no_hp, password, role) VALUES ('$nama_aman', '$email_aman', '$no_hp_aman', '$hash', 'user')";
            if (mysqli_query($conn, $sql_ins)) {
                $sukses = "Pendaftaran berhasil! Silakan masuk menggunakan akun yang baru dibuat.";
                $tab_awal = 'login';
            } else {
                $error = "Gagal mendaftar: " . mysqli_error($conn);
            }
        }
    }
}

$val_email = isset($_POST['email']) ? $_POST['email'] : '';
$val_nama  = isset($_POST['nama']) ? $_POST['nama'] : '';
$val_hp    = isset($_POST['no_hp']) ? $_POST['no_hp'] : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk &amp; Daftar - RentCar</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* Mengatur tata letak halaman login/daftar menjadi 2 kolom (form di kiri, foto armada di kanan). */
        /* Layout Split Screen Halaman Login & Daftar */
        body {
            background-color: #FFFFFF;
        }
        .auth-wrapper {
            min-height: 100vh;
            display: grid;
            grid-template-columns: 1fr 1fr;
        }
        .auth-left {
            background-color: #FFFFFF;
            padding: 36px 52px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }
        .auth-inner {
            width: 100%;
            max-width: 440px;
        }
        .auth-brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-size: 20px;
            font-weight: 800;
            color: #0F172A;
            text-decoration: none;
        }
        .auth-brand:hover {
            text-decoration: none;
        }
        .auth-title {
            font-size: 30px;
            font-weight: 800;
            color: #1D4ED8;
            line-height: 1.2;
            margin-top: 20px;
        }
        .auth-subtitle {
            color: #64748B;
            font-size: 14px;
            margin-top: 8px;
            margin-bottom: 22px;
        }
        .auth-card {
            background-color: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 16px;
            padding: 26px 28px;
            box-shadow: 0 6px 24px rgba(15, 23, 42, 0.05);
        }
        .auth-card-title {
            font-size: 20px;
            font-weight: 800;
            text-align: center;
            color: #0F172A;
        }
        .auth-card-sub {
            font-size: 12.5px;
            color: #94A3B8;
            text-align: center;
            margin-top: 4px;
        }
        .auth-input {
            background-color: #F8FAFC;
            border: 1px solid #E2E8F0;
        }
        .forgot-wrap {
            text-align: right;
            margin-top: -6px;
            margin-bottom: 14px;
        }
        .forgot-link {
            font-size: 12.5px;
            font-weight: 600;
            color: #2563EB;
        }
        .btn-auth-primary {
            background-color: #2563EB;
            color: #FFFFFF;
            border-radius: 10px;
            padding: 12px 20px;
            font-size: 14px;
            font-weight: 700;
        }
        .btn-auth-primary:hover {
            background-color: #1D4ED8;
        }
        .divider-atau {
            text-align: center;
            color: #94A3B8;
            font-size: 12.5px;
            margin: 14px 0;
        }
        .btn-google {
            width: 100%;
            background-color: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 10px;
            padding: 10px 16px;
            font-size: 13.5px;
            font-weight: 700;
            color: #0F172A;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            cursor: pointer;
        }
        .btn-google:hover {
            background-color: #F8FAFC;
        }
        .auth-right {
            background-color: #0F172A;
            min-height: 100vh;
            overflow: hidden;
        }
        .auth-right img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .demo-box {
            margin-top: 16px;
            background-color: #F8FAFC;
            border: 1px solid #E2E8F0;
            border-radius: 10px;
            padding: 10px 14px;
            font-size: 12px;
            color: #475569;
        }
        @media (max-width: 960px) {
            .auth-wrapper {
                grid-template-columns: 1fr;
            }
            .auth-right {
                display: none;
            }
            .auth-left {
                padding: 28px 20px;
            }
        }
    </style>
</head>
<body>
<div class="auth-wrapper">
    <!-- Kolom Kiri: Form Login & Daftar -->
    <div class="auth-left">
        <div class="auth-inner">
            <a href="index.php" class="auth-brand">
                <svg width="34" height="24" viewBox="0 0 36 24" fill="none" stroke="#1E293B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M5 15L8 7C9 5 11 4 14 4H22C25 4 27 5 28 7L31 15"/>
                    <rect x="3" y="13" width="30" height="7" rx="3"/>
                    <circle cx="9" cy="20" r="3" fill="#FFFFFF" stroke="#1E293B"/>
                    <circle cx="27" cy="20" r="3" fill="#FFFFFF" stroke="#1E293B"/>
                </svg>
                <span>RentCar</span>
            </a>

            <h1 class="auth-title">Selamat datang di Rental Mobil Kami</h1>
            <p class="auth-subtitle">Masuk untuk memesan mobil, cek riwayat sewa, dan kelola perjalanan Anda.</p>

            <div class="auth-card">
                <h2 class="auth-card-title" id="judulAuth"><?php echo ($tab_awal == 'daftar') ? 'Daftar akun baru' : 'Masuk ke akun'; ?></h2>
                <p class="auth-card-sub">Silakan masukkan data akun Anda.</p>

                <?php if ($error != ''): ?>
                    <div class="alert alert-danger mt-16"><?php echo e($error); ?></div>
                <?php endif; ?>
                <?php if ($sukses != ''): ?>
                    <div class="alert alert-success mt-16"><?php echo e($sukses); ?></div>
                <?php endif; ?>

                <div class="tab-switch" id="authTabs">
                    <button type="button" class="tab-btn <?php echo ($tab_awal == 'login') ? 'active' : ''; ?>" data-tab="login" onclick="gantiTabAuth('login')">Login</button>
                    <button type="button" class="tab-btn <?php echo ($tab_awal == 'daftar') ? 'active' : ''; ?>" data-tab="daftar" onclick="gantiTabAuth('daftar')">Daftar</button>
                </div>

                <!-- Form Login -->
                <form method="POST" action="auth.php" data-tab-panel="authTabs" data-panel="login" style="display: <?php echo ($tab_awal == 'login') ? 'block' : 'none'; ?>;">
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control auth-input" placeholder="nama@email.com" value="<?php echo e($val_email); ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control auth-input" placeholder="&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;" required>
                    </div>
                    <div class="forgot-wrap">
                        <a href="javascript:void(0)" class="forgot-link" onclick="bukaModal('modalLupaPassword')">Lupa password?</a>
                    </div>

                    <button type="submit" name="login" class="btn btn-auth-primary btn-block">Masuk &rarr;</button>

                    <div class="divider-atau">atau</div>

                    <button type="button" class="btn-google" onclick="alert('Login dengan Google hanya tampilan demo. Silakan masuk menggunakan Email dan Password.');">
                        <span>Lanjutkan dengan Google</span>
                        <svg width="18" height="18" viewBox="0 0 24 24">
                            <path fill="#EA4335" d="M12 5c1.6 0 3 .6 4.1 1.6l3.1-3.1C17.3 1.7 14.8 1 12 1 7.4 1 3.5 3.6 1.6 7.4l3.7 2.8C6.2 7.2 8.9 5 12 5z"/>
                            <path fill="#4285F4" d="M23.5 12.3c0-.8-.1-1.6-.2-2.3H12v4.5h6.5c-.3 1.5-1.1 2.7-2.4 3.6l3.7 2.9c2.2-2 3.7-5 3.7-8.7z"/>
                            <path fill="#FBBC05" d="M5.3 14.8c-.2-.8-.4-1.8-.4-2.8s.2-2 .4-2.8L1.6 6.4C.6 8.3 0 10.1 0 12s.6 3.7 1.6 5.6l3.7-2.8z"/>
                            <path fill="#34A853" d="M12 23c3.2 0 6-1.1 8-3l-3.7-2.9c-1.1.7-2.5 1.2-4.3 1.2-3.1 0-5.8-2.1-6.7-5l-3.7 2.8C3.5 20.4 7.4 23 12 23z"/>
                        </svg>
                    </button>

                    <p class="text-center mt-16" style="font-size: 13px;">
                        <a href="javascript:void(0)" onclick="gantiTabAuth('daftar')" style="color: #2563EB; font-weight: 600;">Belum punya akun? Daftar sekarang</a>
                    </p>
                </form>

                <!-- Form Daftar -->
                <form method="POST" action="auth.php?tab=daftar" data-tab-panel="authTabs" data-panel="daftar" style="display: <?php echo ($tab_awal == 'daftar') ? 'block' : 'none'; ?>;">
                    <div class="form-group">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" name="nama" class="form-control auth-input" placeholder="Contoh: Budi Santoso" value="<?php echo e($val_nama); ?>" required>
                    </div>
                    <div class="form-row-2">
                        <div class="form-group">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control auth-input" placeholder="nama@email.com" value="<?php echo e($val_email); ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">No. HP / WhatsApp</label>
                            <input type="text" name="no_hp" class="form-control auth-input" placeholder="0812xxxxxxxx" value="<?php echo e($val_hp); ?>" required>
                        </div>
                    </div>
                    <div class="form-row-2">
                        <div class="form-group">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control auth-input" placeholder="Min. 6 karakter" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Konfirmasi Password</label>
                            <input type="password" name="konfirmasi_password" class="form-control auth-input" placeholder="Ulangi password" required>
                        </div>
                    </div>

                    <button type="submit" name="register" class="btn btn-auth-primary btn-block mt-12">Daftar Akun &rarr;</button>

                    <p class="text-center mt-16" style="font-size: 13px;">
                        <a href="javascript:void(0)" onclick="gantiTabAuth('login')" style="color: #2563EB; font-weight: 600;">Sudah punya akun? Masuk di sini</a>
                    </p>
                </form>
            </div>

            <div class="demo-box">
                <strong>Akun Uji Coba:</strong> Penyewa: <code>andi@rentcar.id</code> / <code>user123</code> &bull; Admin: <code>admin@rentcar.id</code> / <code>admin123</code>
            </div>
        </div>
    </div>

    <!-- Kolom Kanan: Foto Armada -->
    <div class="auth-right">
        <img src="assets/img/armada-login.jpg" alt="Armada Mobil RentCar">
    </div>
</div>

<!-- Modal Lupa Password -->
<div class="modal-backdrop" id="modalLupaPassword">
    <div class="modal-box">
        <div class="modal-header">
            <h3>Lupa Password?</h3>
            <button type="button" class="modal-close" onclick="tutupModal('modalLupaPassword')">&times;</button>
        </div>
        <p class="text-muted" style="font-size: 14px; margin-bottom: 16px;">
            Untuk keamanan akun, silakan hubungi admin RentCar melalui WhatsApp <strong>0822-8064-18393</strong> untuk melakukan reset password akun Anda.
        </p>
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
            <a href="https://wa.me/62822806418393?text=<?php echo urlencode('Halo Admin RentCar, saya lupa password akun saya.'); ?>" target="_blank" class="btn btn-primary">Chat WhatsApp</a>
            <button type="button" class="btn btn-outline" onclick="tutupModal('modalLupaPassword')">Tutup</button>
        </div>
    </div>
</div>

<script src="assets/js/app.js"></script>
<script>
// Fungsi JavaScript untuk berpindah tab Login/Daftar sekaligus mengubah judul di atas form.
function gantiTabAuth(tab) {
    gantiTab(tab, 'authTabs');
    var judul = document.getElementById('judulAuth');
    if (tab === 'daftar') {
        judul.textContent = 'Daftar akun baru';
    } else {
        judul.textContent = 'Masuk ke akun';
    }
}
</script>
</body>
</html>
