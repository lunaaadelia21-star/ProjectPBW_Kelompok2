<?php
// Fungsi untuk menampilkan bagian pembuka halaman admin (sidebar, topbar, dan notifikasi flash).
function admin_header($judul = 'Dashboard', $menu_aktif = 'dashboard') {
    $flash = get_flash();
    $nama_admin = isset($_SESSION['nama']) ? $_SESSION['nama'] : 'Admin Utama';
    $cari_global = isset($_GET['cari']) ? $_GET['cari'] : '';
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($judul); ?> - Admin RentCar</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="admin-wrapper">
        <!-- Sidebar kiri berisi menu navigasi pengelolaan data untuk admin. -->
        <aside class="admin-sidebar">
            <div class="sidebar-top">
                <a href="dashboard.php" class="brand white">
                    <span class="brand-icon white">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/><circle cx="7" cy="17" r="2"/><path d="M9 17h6"/><circle cx="17" cy="17" r="2"/></svg>
                    </span>
                    <span class="brand-text">RentCar</span>
                </a>
                <nav class="sidebar-nav">
                    <a href="dashboard.php" class="<?php echo ($menu_aktif == 'dashboard') ? 'active' : ''; ?>">
                        <span>&#9635;</span> Dashboard
                    </a>
                    <a href="kendaraan.php" class="<?php echo ($menu_aktif == 'kendaraan') ? 'active' : ''; ?>">
                        <span>&#128663;</span> Kendaraan
                    </a>
                    <a href="pesanan.php" class="<?php echo ($menu_aktif == 'pesanan') ? 'active' : ''; ?>">
                        <span>&#128203;</span> Pesanan
                    </a>
                    <a href="pelanggan.php" class="<?php echo ($menu_aktif == 'pelanggan') ? 'active' : ''; ?>">
                        <span>&#128101;</span> Pelanggan
                    </a>
                    <a href="pembayaran.php" class="<?php echo ($menu_aktif == 'pembayaran') ? 'active' : ''; ?>">
                        <span>&#128179;</span> Pembayaran
                    </a>
                    <a href="laporan.php" class="<?php echo ($menu_aktif == 'laporan') ? 'active' : ''; ?>">
                        <span>&#128202;</span> Laporan
                    </a>
                </nav>
            </div>
            <div class="sidebar-bottom">
                <a href="../index.php" class="sidebar-view-site">&#8599; Lihat Web Penyewa</a>
                <div class="sidebar-admin-info">
                    <div class="admin-avatar"><?php echo strtoupper(substr($nama_admin, 0, 1)); ?></div>
                    <div>
                        <div class="admin-name"><?php echo e($nama_admin); ?></div>
                        <div class="admin-role">Administrator</div>
                    </div>
                </div>
                <a href="../logout.php" class="btn-sidebar-logout">Keluar</a>
            </div>
        </aside>

        <div class="admin-main">
            <!-- Topbar atas admin yang menampilkan judul halaman dan kolom pencarian pesanan cepat. -->
            <header class="admin-topbar">
                <h1 class="admin-page-title"><?php echo e($judul); ?></h1>
                <div class="admin-topbar-right">
                    <form action="pesanan.php" method="GET" class="admin-search-form">
                        <input type="text" name="cari" placeholder="Cari kode pesanan / pelanggan..." value="<?php echo e($cari_global); ?>">
                    </form>
                    <div class="admin-badge-user">
                        <span class="admin-avatar-sm"><?php echo strtoupper(substr($nama_admin, 0, 1)); ?></span>
                        <span><?php echo e($nama_admin); ?></span>
                    </div>
                </div>
            </header>

            <div class="admin-content">
                <!-- Menampilkan notifikasi flash jika ada pesan dari aksi sebelumnya. -->
                <?php if ($flash): ?>
                    <div class="alert alert-<?php echo e($flash['tipe']); ?> mb-16">
                        <span><?php echo e($flash['pesan']); ?></span>
                        <button type="button" class="alert-close" onclick="this.parentElement.remove()">&times;</button>
                    </div>
                <?php endif; ?>
    <?php
}

// Fungsi untuk menutup tag HTML halaman admin dan memuat file JavaScript interaksi.
function admin_footer() {
    ?>
            </div>
        </div>
    </div>
    <script src="../assets/js/app.js"></script>
</body>
</html>
    <?php
}
?>
