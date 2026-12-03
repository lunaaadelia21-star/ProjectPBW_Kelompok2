<?php
// Menyiapkan nilai default judul halaman dan menu aktif jika belum diatur oleh halaman pemanggil.
if (!isset($halaman_aktif)) {
    $halaman_aktif = 'beranda';
}
if (!isset($judul_halaman)) {
    $judul_halaman = 'RentCar - Sewa Mobil Mudah & Terpercaya';
}
// Mengambil pesan notifikasi sementara dari session serta data nama dan role user yang sedang login.
$flash = get_flash();
$role_user = isset($_SESSION['role']) ? $_SESSION['role'] : '';
$nama_user = isset($_SESSION['nama']) ? $_SESSION['nama'] : 'Profil User';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($judul_halaman); ?></title>
    <!-- Menghubungkan file CSS utama untuk mengatur seluruh tampilan website. -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Bagian header dan menu navigasi utama untuk pengunjung/penyewa. -->
    <header class="navbar">
        <div class="container navbar-inner">
            <a href="index.php" class="brand">
                <span class="brand-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/><circle cx="7" cy="17" r="2"/><path d="M9 17h6"/><circle cx="17" cy="17" r="2"/></svg>
                </span>
                <span class="brand-text">RentCar</span>
            </a>

            <!-- Menu navigasi antar halaman utama penyewa. -->
            <nav class="nav-links">
                <a href="index.php" class="<?php echo ($halaman_aktif == 'beranda') ? 'active' : ''; ?>">Beranda</a>
                <a href="mobil.php" class="<?php echo ($halaman_aktif == 'mobil') ? 'active' : ''; ?>">Mobil</a>
                <a href="pesanan_saya.php" class="<?php echo ($halaman_aktif == 'pesanan') ? 'active' : ''; ?>">Pesanan Saya</a>
                <a href="index.php#tentang-kami">Tentang Kami</a>
                <a href="kontak.php" class="<?php echo ($halaman_aktif == 'kontak') ? 'active' : ''; ?>">Kontak</a>
            </nav>

            <!-- Menampilkan tombol profil/keluar jika sudah login, atau tombol Login/Daftar jika belum login. -->
            <div class="nav-actions">
                <?php if (sudah_login()): ?>
                    <?php if ($role_user == 'admin'): ?>
                        <a href="admin/dashboard.php" class="btn btn-outline-sm">Panel Admin</a>
                    <?php endif; ?>
                    <a href="profil.php" class="user-pill">
                        <span class="user-avatar-sm"><?php echo strtoupper(substr($nama_user, 0, 1)); ?></span>
                        <span class="user-name-sm"><?php echo e($nama_user); ?></span>
                    </a>
                    <a href="logout.php" class="btn btn-text-danger" title="Keluar">Keluar</a>
                <?php else: ?>
                    <a href="auth.php" class="btn btn-outline-sm">Login</a>
                    <a href="auth.php?tab=daftar" class="btn btn-primary-sm">Daftar</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- Menampilkan kotak pesan notifikasi (berhasil/peringatan/error) jika ada di session. -->
    <?php if ($flash): ?>
        <div class="container mt-16">
            <div class="alert alert-<?php echo e($flash['tipe']); ?>">
                <span><?php echo e($flash['pesan']); ?></span>
                <button type="button" class="alert-close" onclick="this.parentElement.remove()">&times;</button>
            </div>
        </div>
    <?php endif; ?>
