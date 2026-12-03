<?php
// Memuat fungsi bantuan dan koneksi database.
require_once 'includes/functions.php';

// Menandai menu yang sedang aktif di navbar dan mengatur judul halaman.
$halaman_aktif = 'beranda';
$judul_halaman = 'RentCar - Sewa Mobil Mudah & Terpercaya';

// Mengambil maksimal 4 data mobil yang berstatus 'ready' dari database untuk ditampilkan di beranda.
$sql_mobil = "SELECT * FROM mobil WHERE status = 'ready' ORDER BY id ASC LIMIT 4";
$res_mobil = mysqli_query($conn, $sql_mobil);

// Memanggil header dan navbar pengguna.
include 'includes/header_user.php';
?>
<style>
/* Mengatur tampilan khusus halaman beranda seperti banner hero, kotak pencarian, dan banner ajakan bawah. */
/* Style khusus Halaman Beranda */
.hero {
    background: linear-gradient(135deg, #0B2C73 0%, #0F3D9E 55%, #1D4ED8 100%);
    color: #FFFFFF;
    padding: 56px 0 96px;
}
.hero-grid {
    display: grid;
    grid-template-columns: 1.2fr 1fr;
    gap: 36px;
    align-items: center;
}
.hero-pill {
    display: inline-block;
    padding: 6px 14px;
    border-radius: 999px;
    background-color: rgba(255, 255, 255, 0.14);
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 16px;
}
.hero h1 {
    font-size: 40px;
    line-height: 1.18;
    font-weight: 800;
    margin-bottom: 14px;
}
.hero h1 span {
    color: #FBBF24;
}
.hero p {
    color: #DBEAFE;
    font-size: 16px;
    margin-bottom: 24px;
    max-width: 520px;
}
.hero-cta {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 20px;
}
.hero-card {
    background-color: rgba(255, 255, 255, 0.12);
    border: 1px solid rgba(255, 255, 255, 0.25);
    border-radius: 18px;
    padding: 20px;
    text-align: center;
}
.hero-card img {
    width: 100%;
    height: 220px;
    object-fit: cover;
    border-radius: 12px;
}
.hero-rating-box {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    background-color: #FFFFFF;
    color: #0F172A;
    padding: 10px 18px;
    border-radius: 12px;
    font-weight: 700;
    margin-top: 14px;
}
.search-floating {
    background-color: #FFFFFF;
    border-radius: 16px;
    padding: 20px 24px;
    box-shadow: 0 12px 30px rgba(15, 23, 42, 0.12);
    margin-top: -48px;
    position: relative;
    z-index: 10;
    border: 1px solid #E2E8F0;
}
.search-floating-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr) auto;
    gap: 14px;
    align-items: end;
}
.features-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
}
.feature-card {
    background-color: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 12px;
    padding: 22px 18px;
    text-align: center;
    box-shadow: 0 4px 16px rgba(15, 23, 42, 0.06);
}
.feature-icon {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    background-color: #EFF6FF;
    color: #1D4ED8;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
    margin-bottom: 12px;
}
.cta-banner {
    background: linear-gradient(135deg, #0F3D9E, #1D4ED8);
    color: #FFFFFF;
    border-radius: 16px;
    padding: 32px 36px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
}
@media (max-width: 960px) {
    .hero-grid { grid-template-columns: 1fr; }
    .search-floating-grid, .features-grid { grid-template-columns: 1fr 1fr; }
}
@media (max-width: 600px) {
    .search-floating-grid, .features-grid { grid-template-columns: 1fr; }
    .cta-banner { flex-direction: column; align-items: flex-start; }
}
</style>

<!-- Bagian Hero / Banner Utama -->
<section class="hero">
    <div class="container hero-grid">
        <div>
            <span class="hero-pill">&#9733; Dipercaya 5.000+ Pelanggan di Lampung</span>
            <h1>Sewa Mobil <span>Mudah</span> &amp; Terpercaya</h1>
            <p>Perjalanan lebih nyaman dengan pilihan mobil terbaik, terawat, harga transparan, dan layanan profesional 24 jam.</p>
            <div class="hero-cta">
                <a href="mobil.php" class="btn btn-accent btn-lg">Mulai Sekarang &rarr;</a>
                <a href="mobil.php" class="btn btn-outline-white btn-lg">Lihat Daftar Mobil</a>
            </div>
        </div>
        <div class="hero-card">
            <img src="assets/img/armada-login.jpg" alt="Armada RentCar">
            <div class="hero-rating-box">
                <span style="color: #F59E0B; font-size: 18px;">&#9733;</span>
                <span>4.9 / 5</span>
                <span class="text-muted" style="font-weight: 400; font-size: 13px;">(1.240+ ulasan puas)</span>
            </div>
        </div>
    </div>
</section>

<!-- Form Pencarian Cepat: mengirim pilihan tanggal, lokasi, dan jenis mobil ke halaman mobil.php. -->
<!-- Form Pencarian Cepat -->
<div class="container">
    <form action="mobil.php" method="GET" class="search-floating">
        <div class="search-floating-grid">
            <div>
                <label class="form-label">Tanggal Mulai</label>
                <input type="date" name="tanggal_mulai" class="form-control" value="<?php echo date('Y-m-d'); ?>" min="<?php echo date('Y-m-d'); ?>">
            </div>
            <div>
                <label class="form-label">Tanggal Kembali</label>
                <input type="date" name="tanggal_kembali" class="form-control" value="<?php echo date('Y-m-d', strtotime('+3 days')); ?>" min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>">
            </div>
            <div>
                <label class="form-label">Lokasi Ambil</label>
                <select name="lokasi" class="form-control">
                    <option value="Kantor Pusat Bandar Lampung">Kantor Pusat Bandar Lampung</option>
                    <option value="Bandara Radin Inten II">Bandara Radin Inten II</option>
                    <option value="Stasiun Tanjung Karang">Stasiun Tanjung Karang</option>
                </select>
            </div>
            <div>
                <label class="form-label">Jenis Mobil</label>
                <select name="kategori" class="form-control">
                    <option value="Semua">Semua Jenis</option>
                    <option value="MPV">MPV</option>
                    <option value="SUV">SUV</option>
                    <option value="Hatchback">Hatchback</option>
                    <option value="City Car">City Car</option>
                </select>
            </div>
            <div>
                <button type="submit" class="btn btn-primary" style="height: 42px; padding: 0 24px;">Cari Mobil</button>
            </div>
        </div>
    </form>
</div>

<!-- Keunggulan RentCar -->
<section class="section" id="tentang-kami">
    <div class="container">
        <div class="text-center mb-24">
            <h2 class="section-title">Kenapa Memilih RentCar?</h2>
            <p class="section-sub">Layanan sewa mobil yang cepat, aman, dan transparan untuk setiap kebutuhan perjalanan Anda.</p>
        </div>
        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon">&#128737;</div>
                <h3 style="font-size: 16px; margin-bottom: 6px;">Aman &amp; Terpercaya</h3>
                <p class="text-muted" style="font-size: 13px;">Seluruh unit terasuransi dan melalui pengecekan rutin sebelum disewakan.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">&#128337;</div>
                <h3 style="font-size: 16px; margin-bottom: 6px;">Layanan 24/7</h3>
                <p class="text-muted" style="font-size: 13px;">Tim support siap membantu kapan saja selama masa penyewaan berlangsung.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">&#128663;</div>
                <h3 style="font-size: 16px; margin-bottom: 6px;">Pilihan Mobil Lengkap</h3>
                <p class="text-muted" style="font-size: 13px;">Tersedia city car, MPV keluarga, hingga SUV premium tahun terbaru.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">&#128176;</div>
                <h3 style="font-size: 16px; margin-bottom: 6px;">Harga Kompetitif</h3>
                <p class="text-muted" style="font-size: 13px;">Tarif sewa jelas di awal tanpa biaya tersembunyi saat pengembalian.</p>
            </div>
        </div>
    </div>
</section>

<!-- Daftar Mobil Pilihan: menampilkan 4 mobil ready hasil query SELECT dari database. -->
<!-- Daftar Mobil Pilihan -->
<section class="section" style="padding-top: 10px;">
    <div class="container">
        <div class="section-header">
            <div>
                <h2 class="section-title">Mobil Pilihan Kami</h2>
                <p class="section-sub">Unit siap jalan dengan kondisi prima dan bersih.</p>
            </div>
            <a href="mobil.php" class="btn btn-outline-sm">Lihat Semua &rarr;</a>
        </div>

        <div class="car-grid">
            <?php while ($m = mysqli_fetch_assoc($res_mobil)): ?>
                <div class="car-card">
                    <div class="car-thumb">
                        <img src="<?php echo e(url_foto_mobil($m['foto_utama'])); ?>" alt="<?php echo e($m['nama_mobil']); ?>">
                        <div class="car-badge-tl"><?php echo badge_status_mobil($m['status']); ?></div>
                        <div class="car-rating-tr">&#9733; <?php echo e($m['rating']); ?></div>
                    </div>
                    <div class="car-body">
                        <div class="car-title"><?php echo e($m['nama_mobil']); ?></div>
                        <div class="car-cat"><?php echo e($m['kategori']); ?> &bull; Tahun <?php echo e($m['tahun']); ?></div>
                        <div class="car-specs">
                            <span>&#128101; <?php echo e($m['kapasitas']); ?> Kursi</span>
                            <span>&#9881; <?php echo e($m['transmisi']); ?></span>
                            <span>&#9981; <?php echo e($m['bahan_bakar']); ?></span>
                        </div>
                        <div class="car-footer">
                            <div class="car-price"><?php echo rupiah($m['harga_per_hari']); ?> <span>/ hari</span></div>
                            <a href="detail_mobil.php?id=<?php echo (int)$m['id']; ?>" class="btn btn-primary btn-sm">Sewa</a>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    </div>
</section>

<!-- Banner Ajakan Bawah -->
<section class="section" style="padding-top: 10px;">
    <div class="container">
        <div class="cta-banner">
            <div>
                <h2 style="font-size: 24px; font-weight: 800; margin-bottom: 6px;">Siap memulai perjalanan Anda?</h2>
                <p style="color: #DBEAFE;">Pesan mobil impian Anda sekarang hanya dalam hitungan menit dengan verifikasi mudah.</p>
            </div>
            <a href="mobil.php" class="btn btn-accent btn-lg">Pesan Sekarang</a>
        </div>
    </div>
</section>

<?php include 'includes/footer_user.php'; ?>
