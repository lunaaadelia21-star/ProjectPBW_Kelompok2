<?php
// Memuat fungsi bantuan dan koneksi database.
require_once 'includes/functions.php';

$halaman_aktif = 'mobil';
// Mengambil ID mobil dari parameter URL (?id=...) dan mengubahnya ke angka bulat.
$id_mobil = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Mengambil detail data satu mobil dari database menggunakan SELECT.
$sql_mobil = "SELECT * FROM mobil WHERE id = $id_mobil LIMIT 1";
$res_mobil = mysqli_query($conn, $sql_mobil);
$mobil = ($res_mobil) ? mysqli_fetch_assoc($res_mobil) : null;

// Jika data mobil tidak ada di database, tampilkan pesan error dan arahkan kembali ke daftar mobil.
if (!$mobil) {
    set_flash('danger', 'Data mobil tidak ditemukan.');
    header("Location: mobil.php");
    exit();
}

$judul_halaman = $mobil['nama_mobil'] . ' - RentCar';

// Jika mobil sedang disewa, ambil estimasi tanggal kembali dari pesanan aktif
$info_disewa = null;
if ($mobil['status'] == 'disewa') {
    $sql_s = "SELECT tanggal_kembali FROM pesanan WHERE mobil_id = $id_mobil AND status_pesanan IN ('dibayar', 'berjalan') ORDER BY tanggal_kembali DESC LIMIT 1";
    $res_s = mysqli_query($conn, $sql_s);
    if ($res_s && mysqli_num_rows($res_s) > 0) {
        $info_disewa = mysqli_fetch_assoc($res_s);
    }
}

$tgl_mulai_default   = isset($_GET['tanggal_mulai']) ? $_GET['tanggal_mulai'] : date('Y-m-d');
$tgl_kembali_default = isset($_GET['tanggal_kembali']) ? $_GET['tanggal_kembali'] : date('Y-m-d', strtotime('+3 days'));
$lokasi_default      = isset($_GET['lokasi']) ? $_GET['lokasi'] : 'Kantor Pusat Bandar Lampung';

$error = '';

// Proses pemesanan mobil ketika penyewa menekan tombol Pesan Sekarang.
if (isset($_POST['pesan_sekarang'])) {
    // Jika belum login, simpan halaman ini di session lalu arahkan user ke halaman login terlebih dahulu.
    if (!sudah_login()) {
        $_SESSION['redirect_setelah_login'] = 'detail_mobil.php?id=' . $id_mobil;
        set_flash('warning', 'Silakan login atau daftar terlebih dahulu untuk membuat pesanan.');
        header("Location: auth.php");
        exit();
    }

    // Validasi agar mobil yang statusnya bukan 'ready' tidak bisa dipesan.
    if ($mobil['status'] != 'ready') {
        $error = "Maaf, mobil ini sedang tidak tersedia untuk disewa saat ini.";
    } else {
        $tgl_mulai     = isset($_POST['tanggal_mulai']) ? trim($_POST['tanggal_mulai']) : '';
        $tgl_kembali   = isset($_POST['tanggal_kembali']) ? trim($_POST['tanggal_kembali']) : '';
        $lokasi_ambil  = isset($_POST['lokasi_ambil']) ? trim($_POST['lokasi_ambil']) : 'Kantor Pusat Bandar Lampung';
        $layanan_sopir = (isset($_POST['layanan_sopir']) && $_POST['layanan_sopir'] == 'dengan_sopir') ? 'dengan_sopir' : 'lepas_kunci';
        $catatan       = isset($_POST['catatan_penyewa']) ? trim($_POST['catatan_penyewa']) : '';

        // Validasi agar tanggal kembali harus sesudah tanggal ambil.
        if ($tgl_mulai == '' || $tgl_kembali == '' || strtotime($tgl_kembali) <= strtotime($tgl_mulai)) {
            $error = "Tanggal kembali harus lebih besar daripada tanggal ambil.";
        } else {
            $tgl_mulai_aman   = mysqli_real_escape_string($conn, $tgl_mulai);
            $tgl_kembali_aman = mysqli_real_escape_string($conn, $tgl_kembali);
            $lokasi_aman      = mysqli_real_escape_string($conn, $lokasi_ambil);
            $catatan_aman     = mysqli_real_escape_string($conn, $catatan);
            $harga_hari       = (int)$mobil['harga_per_hari'];

            // Memanggil Stored Function MySQL hitung_durasi_hari() dan hitung_total_sewa() untuk menghitung durasi dan total harga sewa.
            $res_fn1 = mysqli_query($conn, "SELECT hitung_durasi_hari('$tgl_mulai_aman', '$tgl_kembali_aman') AS durasi");
            $row_fn1 = mysqli_fetch_assoc($res_fn1);
            $durasi  = (int)$row_fn1['durasi'];

            $res_fn2     = mysqli_query($conn, "SELECT hitung_total_sewa($harga_hari, $durasi, '$layanan_sopir') AS total_biaya");
            $row_fn2     = mysqli_fetch_assoc($res_fn2);
            $total_biaya = (int)$row_fn2['total_biaya'];

            // Menghitung rincian biaya sewa mobil dan biaya tambahan sopir.
            $biaya_sewa    = $durasi * $harga_hari;
            $biaya_sopir   = $total_biaya - $biaya_sewa;
            $biaya_layanan = 0;
            $kode_pesanan  = generate_kode_pesanan($conn);
            $user_id       = (int)$_SESSION['user_id'];

            // Mengambil foto profil, KTP, dan SIM dari tabel users jika penyewa sudah pernah mengunggah sebelumnya.
            $res_u  = mysqli_query($conn, "SELECT foto_profil, foto_ktp, foto_sim FROM users WHERE id = $user_id LIMIT 1");
            $u_data = mysqli_fetch_assoc($res_u);

            $f_penyewa = (!empty($u_data['foto_profil'])) ? "'" . mysqli_real_escape_string($conn, $u_data['foto_profil']) . "'" : "NULL";
            $f_ktp     = (!empty($u_data['foto_ktp'])) ? "'" . mysqli_real_escape_string($conn, $u_data['foto_ktp']) . "'" : "NULL";
            $f_sim     = (!empty($u_data['foto_sim'])) ? "'" . mysqli_real_escape_string($conn, $u_data['foto_sim']) . "'" : "NULL";

            if (!empty($u_data['foto_profil']) && !empty($u_data['foto_ktp']) && !empty($u_data['foto_sim'])) {
                $status_dok = 'menunggu_verifikasi';
            } else {
                $status_dok = 'belum_upload';
            }

            // Menyimpan data pesanan baru ke tabel pesanan menggunakan INSERT.
            $sql_ins = "INSERT INTO pesanan (
                kode_pesanan, user_id, mobil_id, tanggal_mulai, tanggal_kembali, durasi_hari,
                lokasi_ambil, layanan_sopir, biaya_sewa, biaya_sopir, biaya_layanan, total_biaya,
                foto_penyewa, foto_ktp, foto_sim, status_dokumen, status_pesanan, catatan_penyewa
            ) VALUES (
                '$kode_pesanan', $user_id, $id_mobil, '$tgl_mulai_aman', '$tgl_kembali_aman', $durasi,
                '$lokasi_aman', '$layanan_sopir', $biaya_sewa, $biaya_sopir, $biaya_layanan, $total_biaya,
                $f_penyewa, $f_ktp, $f_sim, '$status_dok', 'menunggu_verifikasi', '$catatan_aman'
            )";

            // Jika penyimpanan berhasil, catat riwayat lalu arahkan penyewa ke tahap verifikasi dokumen.
            if (mysqli_query($conn, $sql_ins)) {
                $pesanan_id = mysqli_insert_id($conn);
                tambah_riwayat($conn, $pesanan_id, 'Pesanan Dibuat', 'Penyewa membuat pesanan ' . $mobil['nama_mobil'] . ' (' . $durasi . ' hari)');
                header("Location: verifikasi.php?id=" . $pesanan_id);
                exit();
            } else {
                $error = "Terjadi kesalahan saat membuat pesanan: " . mysqli_error($conn);
            }
        }
    }
}

// Kumpulkan foto galeri yang tersedia
$galeri = array(url_foto_mobil($mobil['foto_utama']));
if (!empty($mobil['foto_2'])) {
    $galeri[] = url_foto_mobil($mobil['foto_2']);
}
if (!empty($mobil['foto_3'])) {
    $galeri[] = url_foto_mobil($mobil['foto_3']);
}
if (!empty($mobil['foto_4'])) {
    $galeri[] = url_foto_mobil($mobil['foto_4']);
}

include 'includes/header_user.php';
?>
<style>
/* Style khusus halaman Detail Mobil */
.detail-grid {
    display: grid;
    grid-template-columns: 1.4fr 1fr;
    gap: 28px;
    align-items: start;
}
.gallery-main {
    height: 350px;
    border-radius: 12px;
    overflow: hidden;
    background-color: #000000;
    border: 1px solid #E2E8F0;
    position: relative;
}
.gallery-main img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}
.gallery-thumbs {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 10px;
    margin-top: 12px;
}
.gallery-thumb {
    height: 74px;
    border-radius: 8px;
    overflow: hidden;
    border: 2px solid transparent;
    cursor: pointer;
    background-color: #000000;
}
.gallery-thumb.active,
.gallery-thumb:hover {
    border-color: #1D4ED8;
}
.gallery-thumb img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}
.spec-boxes {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 12px;
    margin: 18px 0;
}
.spec-box {
    background-color: #F8FAFC;
    border: 1px solid #E2E8F0;
    border-radius: 10px;
    padding: 12px;
    text-align: center;
}
.spec-box strong {
    display: block;
    font-size: 14px;
    margin-top: 4px;
}
@media (max-width: 960px) {
    .detail-grid { grid-template-columns: 1fr; }
    .spec-boxes { grid-template-columns: repeat(2, 1fr); }
}
</style>

<section class="section" style="padding-top: 28px;">
    <div class="container">
        <div class="text-muted mb-16" style="font-size: 13px;">
            <a href="index.php">Beranda</a> &rsaquo; <a href="mobil.php">Mobil</a> &rsaquo; <span><?php echo e($mobil['nama_mobil']); ?></span>
        </div>

        <?php if ($error != ''): ?>
            <div class="alert alert-danger mb-16"><?php echo e($error); ?></div>
        <?php endif; ?>

        <div class="detail-grid">
            <!-- Kiri: Foto & Spesifikasi Mobil -->
            <div class="card">
                <div class="gallery-main">
                    <img id="foto-utama-galeri" src="<?php echo e($galeri[0]); ?>" alt="<?php echo e($mobil['nama_mobil']); ?>">
                    <div class="car-badge-tl"><?php echo badge_status_mobil($mobil['status']); ?></div>
                </div>

                <?php if (count($galeri) > 1): ?>
                    <div class="gallery-thumbs">
                        <?php foreach ($galeri as $idx => $foto): ?>
                            <div class="gallery-thumb <?php echo ($idx == 0) ? 'active' : ''; ?>" onclick="gantiFotoGaleri('<?php echo e($foto); ?>', this)">
                                <img src="<?php echo e($foto); ?>" alt="Foto <?php echo $idx + 1; ?>">
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="mt-24" style="display: flex; justify-content: space-between; align-items: flex-start;">
                    <div>
                        <h1 style="font-size: 26px; font-weight: 800;"><?php echo e($mobil['nama_mobil']); ?></h1>
                        <p class="text-muted"><?php echo e($mobil['lokasi']); ?> &bull; Plat <?php echo e($mobil['plat_nomor']); ?></p>
                    </div>
                    <div class="badge badge-info" style="font-size: 14px;">&#9733; <?php echo e($mobil['rating']); ?></div>
                </div>

                <div class="spec-boxes">
                    <div class="spec-box">
                        <span class="text-muted" style="font-size: 12px;">Kapasitas</span>
                        <strong><?php echo e($mobil['kapasitas']); ?> Kursi</strong>
                    </div>
                    <div class="spec-box">
                        <span class="text-muted" style="font-size: 12px;">Transmisi</span>
                        <strong><?php echo e($mobil['transmisi']); ?></strong>
                    </div>
                    <div class="spec-box">
                        <span class="text-muted" style="font-size: 12px;">Bahan Bakar</span>
                        <strong><?php echo e($mobil['bahan_bakar']); ?></strong>
                    </div>
                    <div class="spec-box">
                        <span class="text-muted" style="font-size: 12px;">Tahun</span>
                        <strong><?php echo e($mobil['tahun']); ?></strong>
                    </div>
                </div>

                <h3 style="font-size: 16px; margin-bottom: 8px;">Deskripsi &amp; Fasilitas</h3>
                <p class="text-muted"><?php echo nl2br(e($mobil['deskripsi'])); ?></p>
            </div>

            <!-- Kanan: Form Pemesanan -->
            <div class="card" style="position: sticky; top: 88px;">
                <div style="display: flex; align-items: baseline; gap: 6px; padding-bottom: 14px; border-bottom: 1px solid #E2E8F0; margin-bottom: 16px;">
                    <span style="font-size: 24px; font-weight: 800; color: #1D4ED8;"><?php echo rupiah($mobil['harga_per_hari']); ?></span>
                    <span class="text-muted">/ hari</span>
                </div>

                <?php if ($mobil['status'] != 'ready'): ?>
                    <div class="alert alert-warning mb-16" style="flex-direction: column; align-items: flex-start;">
                        <strong><?php echo ($mobil['status'] == 'disewa') ? 'Mobil sedang disewa' : 'Mobil dalam perawatan'; ?></strong>
                        <span style="font-size: 13px;">
                            <?php if ($mobil['status'] == 'disewa' && $info_disewa): ?>
                                Perkiraan tersedia kembali setelah tanggal <strong><?php echo tanggal_indo($info_disewa['tanggal_kembali']); ?></strong>.
                            <?php elseif (!empty($mobil['catatan_status'])): ?>
                                <?php echo e($mobil['catatan_status']); ?>
                            <?php else: ?>
                                Unit ini belum dapat dipesan untuk sementara waktu.
                            <?php endif; ?>
                        </span>
                    </div>

                    <button type="button" class="btn btn-disabled btn-block btn-lg mb-12" disabled>Tidak Tersedia</button>
                    <a href="mobil.php" class="btn btn-outline btn-block">Lihat Mobil Lain</a>
                <?php else: ?>
                    <form method="POST" action="">
                        <input type="hidden" id="harga_per_hari" value="<?php echo (int)$mobil['harga_per_hari']; ?>">
                        <div class="form-row-2">
                            <div class="form-group">
                                <label class="form-label">Tanggal Ambil</label>
                                <input type="date" name="tanggal_mulai" id="tanggal_mulai" class="form-control"
                                       value="<?php echo e($tgl_mulai_default); ?>" min="<?php echo date('Y-m-d'); ?>" onchange="hitungTotalSewa()" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Tanggal Kembali</label>
                                <input type="date" name="tanggal_kembali" id="tanggal_kembali" class="form-control"
                                       value="<?php echo e($tgl_kembali_default); ?>" min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" onchange="hitungTotalSewa()" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Lokasi Ambil</label>
                            <select name="lokasi_ambil" class="form-control">
                                <option value="Kantor Pusat Bandar Lampung" <?php echo ($lokasi_default == 'Kantor Pusat Bandar Lampung') ? 'selected' : ''; ?>>Kantor Pusat Bandar Lampung</option>
                                <option value="Bandara Radin Inten II" <?php echo ($lokasi_default == 'Bandara Radin Inten II') ? 'selected' : ''; ?>>Bandara Radin Inten II</option>
                                <option value="Stasiun Tanjung Karang" <?php echo ($lokasi_default == 'Stasiun Tanjung Karang') ? 'selected' : ''; ?>>Stasiun Tanjung Karang</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Layanan Sopir</label>
                            <select name="layanan_sopir" id="layanan_sopir" class="form-control" onchange="hitungTotalSewa()">
                                <option value="lepas_kunci">Lepas Kunci (Gratis)</option>
                                <option value="dengan_sopir">Dengan Sopir (+Rp 150.000 / hari)</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Catatan (Opsional)</label>
                            <input type="text" name="catatan_penyewa" class="form-control" placeholder="Misal: Ambil jam 08.00 WIB">
                        </div>

                        <div class="receipt-box" style="margin: 14px 0;">
                            <div class="receipt-row">
                                <span class="text-muted">Durasi Sewa</span>
                                <strong id="teks_durasi">3 hari</strong>
                            </div>
                            <div class="receipt-row">
                                <span class="text-muted">Biaya Sewa Mobil</span>
                                <span id="teks_biaya_sewa"><?php echo rupiah($mobil['harga_per_hari'] * 3); ?></span>
                            </div>
                            <div class="receipt-row">
                                <span class="text-muted">Biaya Sopir</span>
                                <span id="teks_biaya_sopir">Rp 0</span>
                            </div>
                            <div class="receipt-row" style="border-top: 1px solid #E2E8F0; padding-top: 10px; margin-top: 6px; font-size: 16px;">
                                <strong>Total Estimasi</strong>
                                <strong style="color: #1D4ED8;" id="teks_total"><?php echo rupiah($mobil['harga_per_hari'] * 3); ?></strong>
                            </div>
                        </div>

                        <button type="submit" name="pesan_sekarang" class="btn btn-primary btn-block btn-lg">Pesan Sekarang &rarr;</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<script>
// Menjalankan perhitungan estimasi total sewa langsung saat halaman detail mobil selesai dimuat.
document.addEventListener('DOMContentLoaded', function() {
    hitungTotalSewa();
});
</script>
<?php include 'includes/footer_user.php'; ?>
