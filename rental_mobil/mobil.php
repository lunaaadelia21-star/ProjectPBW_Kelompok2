<?php
// Memuat fungsi bantuan dan koneksi database.
require_once 'includes/functions.php';

$halaman_aktif = 'mobil';
$judul_halaman = 'Daftar Mobil - RentCar';

// Mengambil parameter pencarian dan filter yang dikirim lewat URL (metode GET).
$kategori    = isset($_GET['kategori']) ? trim($_GET['kategori']) : 'Semua';
$cari        = isset($_GET['cari']) ? trim($_GET['cari']) : '';
$ready_only  = (isset($_GET['ready_only']) && $_GET['ready_only'] == '1');
$tgl_mulai   = isset($_GET['tanggal_mulai']) ? trim($_GET['tanggal_mulai']) : '';
$tgl_kembali = isset($_GET['tanggal_kembali']) ? trim($_GET['tanggal_kembali']) : '';
$lokasi      = isset($_GET['lokasi']) ? trim($_GET['lokasi']) : '';

// Menyusun query SELECT untuk mengambil data mobil sesuai filter kategori, kata kunci, dan status ready.
$sql = "SELECT * FROM mobil WHERE 1=1";

// Menambahkan syarat kategori jika user memilih kategori tertentu.
if ($kategori != '' && $kategori != 'Semua') {
    $kat_aman = mysqli_real_escape_string($conn, $kategori);
    $sql .= " AND kategori = '$kat_aman'";
}

// Menambahkan syarat pencarian berdasarkan nama mobil, merk, atau plat nomor.
if ($cari != '') {
    $cari_aman = mysqli_real_escape_string($conn, $cari);
    $sql .= " AND (nama_mobil LIKE '%$cari_aman%' OR merk LIKE '%$cari_aman%' OR plat_nomor LIKE '%$cari_aman%')";
}

// Menambahkan filter agar hanya menampilkan mobil yang berstatus 'ready' jika checkbox dicentang.
if ($ready_only) {
    $sql .= " AND status = 'ready'";
}

// Mengurutkan agar mobil yang 'ready' muncul paling atas, lalu menjalankan query ke database.
$sql .= " ORDER BY FIELD(status, 'ready', 'disewa', 'perawatan'), id ASC";
$res_mobil = mysqli_query($conn, $sql);

$daftar_kategori = array('Semua', 'MPV', 'SUV', 'Hatchback', 'City Car');

// Menyiapkan parameter tanggal dan lokasi agar otomatis terisi saat user klik tombol Sewa.
$qs_tgl = '';
if ($tgl_mulai != '' && $tgl_kembali != '') {
    $qs_tgl .= '&tanggal_mulai=' . urlencode($tgl_mulai) . '&tanggal_kembali=' . urlencode($tgl_kembali);
}
if ($lokasi != '') {
    $qs_tgl .= '&lokasi=' . urlencode($lokasi);
}

include 'includes/header_user.php';
?>

<section class="section" style="padding-top: 32px;">
    <div class="container">
        <div class="mb-24">
            <h1 class="section-title">Daftar Mobil</h1>
            <p class="section-sub">Pilih kendaraan terbaik yang sesuai dengan rencana perjalanan Anda.</p>
        </div>

        <!-- Baris filter kategori mobil, checkbox ready, dan kolom pencarian nama/merk. -->
        <form method="GET" action="mobil.php" class="filter-bar">
            <div class="pill-tabs">
                <?php foreach ($daftar_kategori as $kat): ?>
                    <?php
                    $link_kat = "mobil.php?kategori=" . urlencode($kat) . "&cari=" . urlencode($cari);
                    if ($ready_only) {
                        $link_kat .= "&ready_only=1";
                    }
                    $link_kat .= $qs_tgl;
                    ?>
                    <a href="<?php echo $link_kat; ?>" class="pill-tab <?php echo ($kategori == $kat) ? 'active' : ''; ?>">
                        <?php echo e($kat); ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                <label style="display: inline-flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 600; cursor: pointer;">
                    <input type="checkbox" name="ready_only" value="1" <?php echo $ready_only ? 'checked' : ''; ?> onchange="this.form.submit()">
                    Hanya yang Ready
                </label>
                <input type="hidden" name="kategori" value="<?php echo e($kategori); ?>">
                <input type="text" name="cari" class="form-control" style="width: 220px; padding: 7px 12px;" placeholder="Cari nama mobil / merk..." value="<?php echo e($cari); ?>">
                <button type="submit" class="btn btn-primary btn-sm">Cari</button>
            </div>
        </form>

        <!-- Grid daftar kartu mobil hasil filter database. -->
        <div class="car-grid">
            <?php if ($res_mobil && mysqli_num_rows($res_mobil) > 0): ?>
                <?php while ($m = mysqli_fetch_assoc($res_mobil)): ?>
                    <div class="car-card">
                        <div class="car-thumb">
                            <img src="<?php echo e(url_foto_mobil($m['foto_utama'])); ?>" alt="<?php echo e($m['nama_mobil']); ?>">
                            <div class="car-badge-tl"><?php echo badge_status_mobil($m['status']); ?></div>
                            <div class="car-rating-tr">&#9733; <?php echo e($m['rating']); ?></div>
                        </div>
                        <div class="car-body">
                            <div class="car-title"><?php echo e($m['nama_mobil']); ?></div>
                            <div class="car-cat"><?php echo e($m['kategori']); ?> &bull; <?php echo e($m['tahun']); ?> &bull; <?php echo e($m['plat_nomor']); ?></div>
                            <div class="car-specs">
                                <span>&#128101; <?php echo e($m['kapasitas']); ?> Kursi</span>
                                <span>&#9881; <?php echo e($m['transmisi']); ?></span>
                                <span>&#9981; <?php echo e($m['bahan_bakar']); ?></span>
                            </div>
                            <div class="car-footer">
                                <div class="car-price"><?php echo rupiah($m['harga_per_hari']); ?> <span>/ hari</span></div>
                                <?php if ($m['status'] == 'ready'): ?>
                                    <a href="detail_mobil.php?id=<?php echo (int)$m['id'] . $qs_tgl; ?>" class="btn btn-primary btn-sm">Sewa</a>
                                <?php else: ?>
                                    <a href="detail_mobil.php?id=<?php echo (int)$m['id']; ?>" class="btn btn-outline btn-sm" style="color: #64748B;">Lihat Detail</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="card text-center" style="grid-column: 1 / -1; padding: 40px;">
                    <h3 style="margin-bottom: 8px;">Mobil tidak ditemukan</h3>
                    <p class="text-muted mb-16">Coba ubah kata kunci pencarian atau filter kategori.</p>
                    <a href="mobil.php" class="btn btn-primary btn-sm">Reset Filter</a>
                </div>
            <?php endif; ?>

            <!-- Kartu Bantuan CS WhatsApp -->
            <div class="car-card" style="background: linear-gradient(135deg, #F59E0B, #D97706); color: #FFFFFF; border: none; justify-content: center; align-items: center; text-align: center; padding: 24px;">
                <h3 style="font-size: 18px; margin-bottom: 8px;">Butuh Bantuan Memilih Mobil?</h3>
                <p style="font-size: 13px; color: #FEF3C7; margin-bottom: 18px;">Hubungi layanan pelanggan kami 24/7 via WhatsApp untuk rekomendasi armada terbaik.</p>
                <a href="https://wa.me/62822806418393?text=<?php echo urlencode('Halo CS RentCar, saya butuh bantuan memilih mobil sewa.'); ?>" target="_blank" class="btn" style="background-color: #FFFFFF; color: #B45309;">Hubungi CS (WhatsApp)</a>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer_user.php'; ?>
