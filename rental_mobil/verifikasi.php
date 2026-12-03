<?php
// Memuat fungsi bantuan dan mewajibkan pengguna sudah login sebelum mengunggah dokumen.
require_once 'includes/functions.php';
wajib_login();

$halaman_aktif = 'pesanan';
$judul_halaman = 'Verifikasi Identitas - RentCar';

// Mengambil ID pesanan dari URL dan ID user dari session agar hanya pemilik pesanan yang bisa mengakses.
$pesanan_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user_id    = (int)$_SESSION['user_id'];

// Mengambil data pesanan beserta info mobil dari database menggunakan SELECT JOIN.
$sql_p = "SELECT p.*, m.nama_mobil, m.plat_nomor, m.harga_per_hari, m.foto_utama 
          FROM pesanan p 
          JOIN mobil m ON p.mobil_id = m.id 
          WHERE p.id = $pesanan_id AND p.user_id = $user_id LIMIT 1";
$res_p = mysqli_query($conn, $sql_p);
$pesanan = ($res_p) ? mysqli_fetch_assoc($res_p) : null;

// Jika pesanan tidak ditemukan atau bukan milik user ini, kembalikan ke halaman pesanan saya.
if (!$pesanan) {
    set_flash('danger', 'Pesanan tidak ditemukan.');
    header("Location: pesanan_saya.php");
    exit();
}

$error_upload = '';

// Proses upload foto penyewa (selfie), KTP, dan SIM A saat tombol simpan dokumen diklik.
if (isset($_POST['simpan_dokumen'])) {
    $foto_penyewa = $pesanan['foto_penyewa'];
    $foto_ktp     = $pesanan['foto_ktp'];
    $foto_sim     = $pesanan['foto_sim'];
    $ada_perubahan = false;

    // Upload file foto selfie penyewa ke folder uploads/dokumen.
    $cek_penyewa = upload_gambar('foto_penyewa', 'dokumen', 'selfie_');
    if ($cek_penyewa['ok']) {
        $foto_penyewa = $cek_penyewa['path'];
        $ada_perubahan = true;
    } elseif (!$cek_penyewa['kosong']) {
        $error_upload = "Foto Penyewa: " . $cek_penyewa['error'];
    }

    // Upload file foto KTP ke folder uploads/dokumen.
    $cek_ktp = upload_gambar('foto_ktp', 'dokumen', 'ktp_');
    if ($cek_ktp['ok']) {
        $foto_ktp = $cek_ktp['path'];
        $ada_perubahan = true;
    } elseif (!$cek_ktp['kosong']) {
        $error_upload = "Foto KTP: " . $cek_ktp['error'];
    }

    // Upload file foto SIM A ke folder uploads/dokumen.
    $cek_sim = upload_gambar('foto_sim', 'dokumen', 'sim_');
    if ($cek_sim['ok']) {
        $foto_sim = $cek_sim['path'];
        $ada_perubahan = true;
    } elseif (!$cek_sim['kosong']) {
        $error_upload = "Foto SIM A: " . $cek_sim['error'];
    }

    // Jika tidak ada error upload, perbarui path dokumen di tabel pesanan dan tabel users menggunakan UPDATE.
    if ($error_upload == '') {
        if (!empty($foto_penyewa) && !empty($foto_ktp) && !empty($foto_sim)) {
            $status_dok = 'menunggu_verifikasi';
        } else {
            $status_dok = 'belum_upload';
        }

        $fp_sql  = !empty($foto_penyewa) ? "'" . mysqli_real_escape_string($conn, $foto_penyewa) . "'" : "NULL";
        $ktp_sql = !empty($foto_ktp) ? "'" . mysqli_real_escape_string($conn, $foto_ktp) . "'" : "NULL";
        $sim_sql = !empty($foto_sim) ? "'" . mysqli_real_escape_string($conn, $foto_sim) . "'" : "NULL";

        $sql_up = "UPDATE pesanan SET foto_penyewa = $fp_sql, foto_ktp = $ktp_sql, foto_sim = $sim_sql, status_dokumen = '$status_dok', catatan_dokumen = NULL WHERE id = $pesanan_id AND user_id = $user_id";
        mysqli_query($conn, $sql_up);

        // Simpan juga salinan dokumen ke profil user agar bisa dipakai lagi pada pesanan berikutnya.
        if (!empty($foto_penyewa)) {
            mysqli_query($conn, "UPDATE users SET foto_profil = $fp_sql WHERE id = $user_id");
        }
        if (!empty($foto_ktp)) {
            mysqli_query($conn, "UPDATE users SET foto_ktp = $ktp_sql, status_ktp = IF(status_ktp='terverifikasi','terverifikasi','menunggu') WHERE id = $user_id");
        }
        if (!empty($foto_sim)) {
            mysqli_query($conn, "UPDATE users SET foto_sim = $sim_sql, status_sim = IF(status_sim='terverifikasi','terverifikasi','menunggu') WHERE id = $user_id");
        }

        // Catat aktivitas upload ke riwayat pesanan lalu muat ulang halaman.
        if ($ada_perubahan) {
            tambah_riwayat($conn, $pesanan_id, 'Dokumen Diunggah', 'Penyewa mengunggah berkas verifikasi identitas');
        }

        set_flash('success', 'Dokumen verifikasi berhasil disimpan.');
        header("Location: verifikasi.php?id=" . $pesanan_id);
        exit();
    }
}

$punya_penyewa = !empty($pesanan['foto_penyewa']);
$punya_ktp     = !empty($pesanan['foto_ktp']);
$punya_sim     = !empty($pesanan['foto_sim']);
$semua_lengkap = ($punya_penyewa && $punya_ktp && $punya_sim);
$ditolak       = ($pesanan['status_dokumen'] == 'ditolak');

include 'includes/header_user.php';
?>
<style>
.checkout-grid {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 24px;
    align-items: start;
}
.upload-cards-3 {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 16px;
}
.upload-card {
    background-color: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 12px;
    padding: 16px;
    text-align: center;
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.upload-card.error {
    border-color: #FCA5A5;
    background-color: #FEF2F2;
}
.upload-card.ok {
    border-color: #86EFAC;
    background-color: #F0FDF4;
}
.upload-preview {
    height: 150px;
    border-radius: 8px;
    overflow: hidden;
    background-color: #F1F5F9;
    border: 1px dashed #CBD5E1;
    display: flex;
    align-items: center;
    justify-content: center;
}
.upload-preview img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
@media (max-width: 960px) {
    .checkout-grid, .upload-cards-3 { grid-template-columns: 1fr; }
}
</style>

<section class="section" style="padding-top: 28px;">
    <div class="container">
        <div class="mb-16">
            <h1 class="section-title">Verifikasi Identitas</h1>
            <p class="section-sub">Unggah foto penyewa dan dokumen asli sebagai bukti sewa untuk pesanan <strong>#<?php echo e($pesanan['kode_pesanan']); ?></strong>.</p>
        </div>

        <!-- Indikator tahapan checkout agar penyewa tahu berada di langkah ke-2 (Verifikasi). -->
        <div class="stepper">
            <div class="step-item done"><span class="step-num">&#10003;</span> Pilih Mobil</div>
            <div class="step-line"></div>
            <div class="step-item active"><span class="step-num">2</span> Verifikasi</div>
            <div class="step-line"></div>
            <div class="step-item"><span class="step-num">3</span> Pembayaran</div>
            <div class="step-line"></div>
            <div class="step-item"><span class="step-num">4</span> Selesai</div>
        </div>

        <?php if ($error_upload != ''): ?>
            <div class="alert alert-danger mb-16"><?php echo e($error_upload); ?></div>
        <?php elseif ($ditolak): ?>
            <div class="alert alert-danger mb-16">
                <?php $cat_tolak = !empty($pesanan['catatan_dokumen']) ? $pesanan['catatan_dokumen'] : 'Foto dokumen tidak jelas atau belum sesuai. Silakan unggah ulang dokumen yang valid.'; ?>
                <span><strong>Verifikasi Ditolak:</strong> <?php echo e($cat_tolak); ?></span>
            </div>
        <?php elseif ($semua_lengkap): ?>
            <div class="alert alert-success mb-16">
                <span><strong>Semua dokumen sudah terunggah!</strong> Anda dapat melanjutkan ke tahap pembayaran sekarang.</span>
            </div>
        <?php else: ?>
            <div class="alert alert-info mb-16">
                <span>Lengkapi seluruh dokumen di bawah ini (Foto Penyewa, KTP, dan SIM A) untuk melanjutkan ke pembayaran.</span>
            </div>
        <?php endif; ?>

        <div class="checkout-grid">
            <div>
                <!-- Form upload 3 dokumen wajib menggunakan enctype multipart/form-data agar file gambar bisa terkirim. -->
                <form method="POST" action="" enctype="multipart/form-data">
                    <div class="upload-cards-3">
                        <?php
                        $kelas_penyewa = '';
                        if ($punya_penyewa) {
                            $kelas_penyewa = $ditolak ? 'error' : 'ok';
                        }
                        ?>
                        <div class="upload-card <?php echo $kelas_penyewa; ?>">
                            <div style="font-weight: 700;">Foto Penyewa</div>
                            <div class="text-muted" style="font-size: 12px;">Foto wajah / selfie terbaru</div>
                            <div class="upload-preview">
                                <img id="prev_penyewa" src="<?php echo e(url_foto_dokumen($pesanan['foto_penyewa'], 'assets/img/avatar-placeholder.svg')); ?>" alt="Foto Penyewa">
                            </div>
                            <div>
                                <?php if ($punya_penyewa): ?>
                                    <span class="badge badge-success">Terunggah</span>
                                <?php else: ?>
                                    <span class="badge badge-warning">Belum Diunggah</span>
                                <?php endif; ?>
                            </div>
                            <input type="file" name="foto_penyewa" id="inp_penyewa" accept="image/*" style="display: none;" onchange="previewGambar(this, 'prev_penyewa')">
                            <label for="inp_penyewa" class="btn btn-outline btn-sm btn-block" style="cursor: pointer;">
                                <?php echo $punya_penyewa ? 'Ganti Foto' : 'Unggah Foto'; ?>
                            </label>
                        </div>

                        <?php
                        $kelas_ktp = '';
                        if ($punya_ktp) {
                            $kelas_ktp = $ditolak ? 'error' : 'ok';
                        }
                        ?>
                        <div class="upload-card <?php echo $kelas_ktp; ?>">
                            <div style="font-weight: 700;">Foto KTP</div>
                            <div class="text-muted" style="font-size: 12px;">KTP asli masih berlaku</div>
                            <div class="upload-preview">
                                <img id="prev_ktp" src="<?php echo e(url_foto_dokumen($pesanan['foto_ktp'])); ?>" alt="Foto KTP">
                            </div>
                            <div>
                                <?php if ($punya_ktp): ?>
                                    <span class="badge badge-success">Terunggah</span>
                                <?php else: ?>
                                    <span class="badge badge-warning">Belum Diunggah</span>
                                <?php endif; ?>
                            </div>
                            <input type="file" name="foto_ktp" id="inp_ktp" accept="image/*" style="display: none;" onchange="previewGambar(this, 'prev_ktp')">
                            <label for="inp_ktp" class="btn btn-outline btn-sm btn-block" style="cursor: pointer;">
                                <?php echo $punya_ktp ? 'Ganti KTP' : 'Unggah KTP'; ?>
                            </label>
                        </div>

                        <?php
                        $kelas_sim = '';
                        if ($ditolak) {
                            $kelas_sim = 'error';
                        } elseif ($punya_sim) {
                            $kelas_sim = 'ok';
                        }
                        ?>
                        <div class="upload-card <?php echo $kelas_sim; ?>">
                            <div style="font-weight: 700;">Foto SIM A</div>
                            <div class="text-muted" style="font-size: 12px;">SIM A aktif yang masih berlaku</div>
                            <div class="upload-preview">
                                <img id="prev_sim" src="<?php echo e(url_foto_dokumen($pesanan['foto_sim'])); ?>" alt="Foto SIM A">
                            </div>
                            <div>
                                <?php if ($ditolak): ?>
                                    <span class="badge badge-danger">Perlu Upload Ulang</span>
                                <?php elseif ($punya_sim): ?>
                                    <span class="badge badge-success">Terunggah</span>
                                <?php else: ?>
                                    <span class="badge badge-warning">Belum Diunggah</span>
                                <?php endif; ?>
                            </div>
                            <input type="file" name="foto_sim" id="inp_sim" accept="image/*" style="display: none;" onchange="previewGambar(this, 'prev_sim')">
                            <label for="inp_sim" class="btn <?php echo $ditolak ? 'btn-accent' : 'btn-outline'; ?> btn-sm btn-block" style="cursor: pointer;">
                                <?php
                                if ($ditolak) {
                                    echo 'Upload Ulang';
                                } elseif ($punya_sim) {
                                    echo 'Ganti SIM A';
                                } else {
                                    echo 'Unggah SIM A';
                                }
                                ?>
                            </label>
                        </div>
                    </div>

                    <div class="mt-16" style="display: flex; justify-content: flex-end;">
                        <button type="submit" name="simpan_dokumen" class="btn btn-primary">Simpan Dokumen yang Dipilih</button>
                    </div>
                </form>

                <div class="card mt-16">
                    <h4 style="font-size: 14px; margin-bottom: 8px;">Tips foto yang diterima:</h4>
                    <ul style="padding-left: 18px; color: #64748B; font-size: 13px; display: flex; flex-direction: column; gap: 4px;">
                        <li>Pastikan wajah terlihat jelas pada foto penyewa (tidak memakai masker atau kacamata hitam).</li>
                        <li>Dokumen KTP &amp; SIM A tidak buram, tidak terpotong, dan tulisan terbaca jelas.</li>
                        <li>Format file JPG, JPEG, PNG, atau WEBP dengan ukuran maksimal 3 MB.</li>
                    </ul>
                </div>
            </div>

            <div class="card">
                <h3 style="font-size: 16px; font-weight: 700; margin-bottom: 14px;">Ringkasan Pesanan</h3>
                <div style="display: flex; gap: 12px; align-items: center; padding-bottom: 14px; border-bottom: 1px solid #E2E8F0;">
                    <img src="<?php echo e(url_foto_mobil($pesanan['foto_utama'])); ?>" alt="" style="width: 78px; height: 54px; border-radius: 8px; object-fit: contain; background-color: #000000;">
                    <div>
                        <div class="fw-bold"><?php echo e($pesanan['nama_mobil']); ?></div>
                        <div class="text-muted" style="font-size: 12px;"><?php echo tanggal_indo($pesanan['tanggal_mulai']); ?> - <?php echo tanggal_indo($pesanan['tanggal_kembali']); ?></div>
                    </div>
                </div>

                <div class="receipt-box" style="margin: 14px 0;">
                    <div class="receipt-row">
                        <span class="text-muted">Durasi</span>
                        <strong><?php echo (int)$pesanan['durasi_hari']; ?> Hari</strong>
                    </div>
                    <div class="receipt-row">
                        <span class="text-muted">Layanan</span>
                        <span><?php echo ($pesanan['layanan_sopir'] == 'dengan_sopir') ? 'Dengan Sopir' : 'Lepas Kunci'; ?></span>
                    </div>
                    <div class="receipt-row" style="border-top: 1px solid #E2E8F0; padding-top: 8px; margin-top: 6px;">
                        <strong>Total Biaya</strong>
                        <strong style="color: #1D4ED8;"><?php echo rupiah($pesanan['total_biaya']); ?></strong>
                    </div>
                </div>

                <h4 style="font-size: 13px; margin-bottom: 8px;">Kelengkapan Dokumen</h4>
                <div class="receipt-row"><span>Foto Penyewa</span> <?php echo $punya_penyewa ? '<span class="badge badge-success">Lengkap</span>' : '<span class="badge badge-danger">Kosong</span>'; ?></div>
                <div class="receipt-row"><span>Foto KTP</span> <?php echo $punya_ktp ? '<span class="badge badge-success">Lengkap</span>' : '<span class="badge badge-danger">Kosong</span>'; ?></div>
                <div class="receipt-row mb-16"><span>Foto SIM A</span> <?php echo $punya_sim ? '<span class="badge badge-success">Lengkap</span>' : '<span class="badge badge-danger">Kosong</span>'; ?></div>

                <?php if ($semua_lengkap && !$ditolak): ?>
                    <a href="pembayaran.php?id=<?php echo $pesanan_id; ?>" class="btn btn-primary btn-block btn-lg">Lanjut ke Pembayaran &rarr;</a>
                <?php else: ?>
                    <button type="button" class="btn btn-disabled btn-block btn-lg" disabled>Lanjut ke Pembayaran &rarr;</button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer_user.php'; ?>
