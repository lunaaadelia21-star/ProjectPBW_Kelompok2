<?php
// Memuat fungsi bantuan dan koneksi database (halaman kontak bisa dibuka tanpa login).
require_once 'includes/functions.php';

$halaman_aktif = 'kontak';
$judul_halaman = 'Kontak & Layanan Pelanggan - RentCar';

// Menyimpan nomor Customer Service untuk tampilan dan link WhatsApp wa.me.
$nomor_cs_tampil = '0822-8064-1893';
$nomor_cs_wa     = '6282280641893';

$pesan_terkirim = '';
$link_wa_pesan  = '';
$nama_pengirim  = '';
$hp_pengirim    = '';
$isi_pesan      = '';

// Proses form kirim pesan: menyusun isi pesan lalu membuat tautan langsung ke WhatsApp CS.
if (isset($_POST['kirim_pesan'])) {
    $nama_pengirim = isset($_POST['nama']) ? trim($_POST['nama']) : '';
    $hp_pengirim   = isset($_POST['no_hp']) ? trim($_POST['no_hp']) : '';
    $topik         = isset($_POST['topik']) ? trim($_POST['topik']) : 'Konsultasi Sewa Mobil';
    $isi_pesan     = isset($_POST['pesan']) ? trim($_POST['pesan']) : '';

    // Validasi agar nama dan isi pesan tidak dikosongkan.
    if ($nama_pengirim == '' || $isi_pesan == '') {
        set_flash('danger', 'Nama dan isi pesan wajib diisi.');
    } else {
        // Merangkai format teks pesan dan mengkodekannya dengan urlencode() agar aman di URL WhatsApp.
        $teks_wa = "Halo CS RentCar, saya " . $nama_pengirim;
        if ($hp_pengirim != '') {
            $teks_wa .= " (No. HP: " . $hp_pengirim . ")";
        }
        $teks_wa .= ".\nTopik: " . $topik . "\nPesan: " . $isi_pesan;

        $link_wa_pesan = "https://wa.me/" . $nomor_cs_wa . "?text=" . urlencode($teks_wa);
        $pesan_terkirim = "Pesan Anda siap dikirim ke Customer Service kami. Klik tombol di bawah untuk langsung terhubung ke WhatsApp CS.";
    }
}

include 'includes/header_user.php';
?>
<style>
/* Mengatur tata letak 2 kolom halaman kontak (info kantor di kiri, form pesan di kanan). */
.kontak-grid {
    display: grid;
    grid-template-columns: 1fr 1.2fr;
    gap: 24px;
    align-items: start;
}
.info-item {
    display: flex;
    align-items: flex-start;
    gap: 14px;
    padding: 14px;
    background-color: #F8FAFC;
    border: 1px solid #E2E8F0;
    border-radius: 10px;
    margin-bottom: 12px;
}
.info-icon {
    width: 40px;
    height: 40px;
    border-radius: 10px;
    background-color: #EFF6FF;
    color: #1D4ED8;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    flex-shrink: 0;
}
.btn-wa {
    background-color: #16A34A;
    color: #FFFFFF;
}
.btn-wa:hover {
    background-color: #15803D;
    color: #FFFFFF;
}
@media (max-width: 960px) {
    .kontak-grid { grid-template-columns: 1fr; }
}
</style>

<section class="section" style="padding-top: 32px;">
    <div class="container">
        <div class="mb-24">
            <h1 class="section-title">Kontak &amp; Layanan Pelanggan</h1>
            <p class="section-sub">Hubungi tim Customer Service RentCar untuk konsultasi unit, ketersediaan tanggal, atau bantuan pemesanan.</p>
        </div>

        <div class="kontak-grid">
            <!-- Kiri: Informasi Kontak -->
            <div class="card">
                <h2 style="font-size: 18px; font-weight: 700; margin-bottom: 16px;">Informasi Kantor &amp; CS</h2>

                <div class="info-item">
                    <div class="info-icon">&#128222;</div>
                    <div>
                        <div class="fw-bold">WhatsApp Customer Service (24 Jam)</div>
                        <div class="text-muted" style="font-size: 13px; margin: 2px 0 8px;"><?php echo $nomor_cs_tampil; ?> (Fast Response)</div>
                        <a href="https://wa.me/<?php echo $nomor_cs_wa; ?>?text=<?php echo urlencode('Halo CS RentCar, saya ingin bertanya tentang sewa mobil.'); ?>"
                           target="_blank" class="btn btn-wa btn-sm">
                            Chat via WhatsApp &rarr;
                        </a>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-icon">&#128205;</div>
                    <div>
                        <div class="fw-bold">Kantor Pusat Bandar Lampung</div>
                        <div class="text-muted" style="font-size: 13px;">Jl. ZA. Pagar Alam No. 12, Kedaton, Bandar Lampung</div>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-icon">&#128337;</div>
                    <div>
                        <div class="fw-bold">Jam Operasional Garasi</div>
                        <div class="text-muted" style="font-size: 13px;">Setiap Hari: 07.00 - 22.00 WIB<br>Layanan Darurat &amp; CS WhatsApp: 24 Jam</div>
                    </div>
                </div>

                <div class="info-item" style="margin-bottom: 0;">
                    <div class="info-icon">&#9993;</div>
                    <div>
                        <div class="fw-bold">Email Resmi</div>
                        <div class="text-muted" style="font-size: 13px;">cs@rentcar.id</div>
                    </div>
                </div>
            </div>

            <!-- Kanan: Form Kirim Pesan ke WhatsApp CS -->
            <div class="card">
                <h2 style="font-size: 18px; font-weight: 700; margin-bottom: 6px;">Kirim Pesan ke CS</h2>
                <p class="text-muted mb-16" style="font-size: 13px;">Tulis pertanyaan Anda, lalu langsung kirim ke WhatsApp Customer Service kami.</p>

                <?php if ($pesan_terkirim != ''): ?>
                    <div class="alert alert-success mb-16" style="flex-direction: column; align-items: flex-start;">
                        <span><?php echo e($pesan_terkirim); ?></span>
                        <a href="<?php echo e($link_wa_pesan); ?>" target="_blank" class="btn btn-wa btn-sm mt-12">
                            Buka WhatsApp CS Sekarang &rarr;
                        </a>
                    </div>
                <?php endif; ?>

                <form method="POST" action="kontak.php">
                    <div class="form-row-2">
                        <div class="form-group">
                            <label class="form-label">Nama Lengkap</label>
                            <input type="text" name="nama" class="form-control" placeholder="Masukkan nama Anda" value="<?php echo e($nama_pengirim); ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">No. WhatsApp Anda</label>
                            <input type="text" name="no_hp" class="form-control" placeholder="08xxxxxxxxxx" value="<?php echo e($hp_pengirim); ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Keperluan / Topik</label>
                        <select name="topik" class="form-control">
                            <option value="Konsultasi Pilihan Mobil">Konsultasi Pilihan Mobil</option>
                            <option value="Cek Ketersediaan Tanggal">Cek Ketersediaan Tanggal</option>
                            <option value="Sewa Dengan Sopir / Lepas Kunci">Sewa Dengan Sopir / Lepas Kunci</option>
                            <option value="Bantuan Pesanan / Pembayaran">Bantuan Pesanan / Pembayaran</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Pesan / Pertanyaan</label>
                        <textarea name="pesan" class="form-control" rows="4" placeholder="Contoh: Halo CS, apakah Toyota Avanza tersedia untuk tanggal 5-7 Desember?" required><?php echo e($isi_pesan); ?></textarea>
                    </div>

                    <button type="submit" name="kirim_pesan" class="btn btn-primary btn-block">Lanjutkan ke WhatsApp CS &rarr;</button>
                </form>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer_user.php'; ?>
