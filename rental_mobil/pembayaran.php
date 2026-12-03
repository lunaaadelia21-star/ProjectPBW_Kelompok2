<?php
// Memuat fungsi bantuan dan mewajibkan penyewa sudah login sebelum membayar.
require_once 'includes/functions.php';
wajib_login();

$halaman_aktif = 'pesanan';
$judul_halaman = 'Pembayaran - RentCar';

$pesanan_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user_id    = (int)$_SESSION['user_id'];

// Mengambil data pesanan milik user yang sedang login untuk ditampilkan di rincian pembayaran.
$sql_p = "SELECT p.*, m.nama_mobil, m.plat_nomor, m.foto_utama 
          FROM pesanan p 
          JOIN mobil m ON p.mobil_id = m.id 
          WHERE p.id = $pesanan_id AND p.user_id = $user_id LIMIT 1";
$res_p = mysqli_query($conn, $sql_p);
$pesanan = ($res_p) ? mysqli_fetch_assoc($res_p) : null;

if (!$pesanan) {
    set_flash('danger', 'Pesanan tidak ditemukan.');
    header("Location: pesanan_saya.php");
    exit();
}

// Mengecek kelengkapan dokumen; jika belum lengkap, kembalikan ke halaman verifikasi.
if (empty($pesanan['foto_penyewa']) || empty($pesanan['foto_ktp']) || empty($pesanan['foto_sim'])) {
    set_flash('warning', 'Lengkapi verifikasi identitas terlebih dahulu sebelum melakukan pembayaran.');
    header("Location: verifikasi.php?id=" . $pesanan_id);
    exit();
}

// Proses ketika tombol Bayar Sekarang ditekan.
if (isset($_POST['bayar_sekarang'])) {
    $metode   = isset($_POST['metode_pembayaran']) ? $_POST['metode_pembayaran'] : 'Transfer Bank / Virtual Account';
    $simulasi = isset($_POST['simulasi_hasil']) ? $_POST['simulasi_hasil'] : 'berhasil';
    $bukti_sql = "NULL";

    // Jika penyewa mengunggah bukti bayar, simpan file gambarnya ke folder uploads/bukti_bayar.
    if (isset($_FILES['bukti_bayar']) && $_FILES['bukti_bayar']['error'] != 4) {
        $up = upload_gambar('bukti_bayar', 'bukti_bayar', 'bayar_');
        if ($up['ok']) {
            $bukti_sql = "'" . mysqli_real_escape_string($conn, $up['path']) . "'";
        }
    }

    $metode_aman = mysqli_real_escape_string($conn, $metode);
    $kode_trx    = 'TRX-' . date('YmdHis') . rand(10, 99);
    $jumlah      = (int)$pesanan['total_biaya'];

    // Jika hasil pembayaran gagal, catat ke tabel pembayaran dengan status gagal dan arahkan ke halaman gagal.
    if ($simulasi == 'gagal') {
        $alasan = 'Saldo tidak mencukupi atau batas waktu otorisasi transaksi berakhir.';
        $sql_bayar = "INSERT INTO pembayaran (pesanan_id, metode_pembayaran, jumlah_bayar, kode_transaksi, bukti_bayar, status_pembayaran, alasan_gagal)
                      VALUES ($pesanan_id, '$metode_aman', $jumlah, '$kode_trx', $bukti_sql, 'gagal', '$alasan')";
        mysqli_query($conn, $sql_bayar);

        mysqli_query($conn, "UPDATE pesanan SET status_pesanan = 'menunggu_bayar' WHERE id = $pesanan_id");
        tambah_riwayat($conn, $pesanan_id, 'Pembayaran Gagal', 'Percobaan pembayaran via ' . $metode . ' gagal');

        header("Location: pembayaran_gagal.php?id=" . $pesanan_id);
        exit();
    } else {
        // Jika pembayaran berhasil, simpan transaksi ke tabel pembayaran dengan INSERT.
        $sql_bayar = "INSERT INTO pembayaran (pesanan_id, metode_pembayaran, jumlah_bayar, kode_transaksi, bukti_bayar, status_pembayaran)
                      VALUES ($pesanan_id, '$metode_aman', $jumlah, '$kode_trx', $bukti_sql, 'berhasil')";
        mysqli_query($conn, $sql_bayar);

        // Ubah status pesanan menjadi 'dibayar' dan ubah status mobil menjadi 'disewa' dengan UPDATE.
        mysqli_query($conn, "UPDATE pesanan SET status_pesanan = 'dibayar' WHERE id = $pesanan_id");
        $mobil_id = (int)$pesanan['mobil_id'];
        mysqli_query($conn, "UPDATE mobil SET status = 'disewa' WHERE id = $mobil_id");

        // Catat riwayat pembayaran berhasil lalu pindah ke halaman struk pembayaran berhasil.
        tambah_riwayat($conn, $pesanan_id, 'Pembayaran Berhasil', 'Pembayaran via ' . $metode . ' sebesar ' . rupiah($jumlah) . ' dikonfirmasi');

        header("Location: pembayaran_berhasil.php?id=" . $pesanan_id);
        exit();
    }
}

include 'includes/header_user.php';
?>
<style>
.checkout-grid {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 24px;
    align-items: start;
}
@media (max-width: 960px) {
    .checkout-grid { grid-template-columns: 1fr; }
}
</style>

<section class="section" style="padding-top: 28px;">
    <div class="container">
        <div class="mb-16">
            <h1 class="section-title">Pembayaran</h1>
            <p class="section-sub">Selesaikan pembayaran sebelum batas waktu berakhir untuk pesanan <strong>#<?php echo e($pesanan['kode_pesanan']); ?></strong>.</p>
        </div>

        <div class="stepper">
            <div class="step-item done"><span class="step-num">&#10003;</span> Pilih Mobil</div>
            <div class="step-line"></div>
            <div class="step-item done"><span class="step-num">&#10003;</span> Verifikasi</div>
            <div class="step-line"></div>
            <div class="step-item active"><span class="step-num">3</span> Pembayaran</div>
            <div class="step-line"></div>
            <div class="step-item"><span class="step-num">4</span> Selesai</div>
        </div>

        <form method="POST" action="" enctype="multipart/form-data">
            <div class="checkout-grid">
                <div>
                    <div class="card mb-16" style="display: flex; align-items: center; justify-content: space-between; gap: 16px;">
                        <div style="display: flex; align-items: center; gap: 14px;">
                            <img src="<?php echo e(url_foto_mobil($pesanan['foto_utama'])); ?>" alt="" style="width: 96px; height: 64px; border-radius: 8px; object-fit: contain; background-color: #000000;">
                            <div>
                                <div class="fw-bold" style="font-size: 16px;"><?php echo e($pesanan['nama_mobil']); ?></div>
                                <div class="text-muted" style="font-size: 13px;"><?php echo tanggal_indo($pesanan['tanggal_mulai']); ?> - <?php echo tanggal_indo($pesanan['tanggal_kembali']); ?> (<?php echo (int)$pesanan['durasi_hari']; ?> Hari)</div>
                                <div class="text-muted" style="font-size: 12px;">Lokasi: <?php echo e($pesanan['lokasi_ambil']); ?></div>
                            </div>
                        </div>
                        <span class="badge badge-info">#<?php echo e($pesanan['kode_pesanan']); ?></span>
                    </div>

                    <div class="card">
                        <h3 style="font-size: 16px; font-weight: 700; margin-bottom: 14px;">Pilih Metode Pembayaran</h3>

                        <label class="pay-method aktif">
                            <div>
                                <div class="fw-bold">Transfer Bank / Virtual Account</div>
                                <div class="text-muted" style="font-size: 12px;">BCA, Mandiri, BRI, BNI (Verifikasi otomatis)</div>
                            </div>
                            <input type="radio" name="metode_pembayaran" value="Transfer Bank / Virtual Account" onclick="pilihKartuRadio(this)" checked>
                        </label>

                        <label class="pay-method">
                            <div>
                                <div class="fw-bold">QRIS</div>
                                <div class="text-muted" style="font-size: 12px;">Scan QR melalui aplikasi bank atau dompet digital</div>
                            </div>
                            <input type="radio" name="metode_pembayaran" value="QRIS" onclick="pilihKartuRadio(this)">
                        </label>

                        <label class="pay-method">
                            <div>
                                <div class="fw-bold">E-Wallet</div>
                                <div class="text-muted" style="font-size: 12px;">GoPay, OVO, DANA, ShopeePay</div>
                            </div>
                            <input type="radio" name="metode_pembayaran" value="E-Wallet" onclick="pilihKartuRadio(this)">
                        </label>

                        <label class="pay-method">
                            <div>
                                <div class="fw-bold">Kartu Kredit / Debit</div>
                                <div class="text-muted" style="font-size: 12px;">Visa, Mastercard</div>
                            </div>
                            <input type="radio" name="metode_pembayaran" value="Kartu Kredit / Debit" onclick="pilihKartuRadio(this)">
                        </label>

                        <div class="form-row-2 mt-16">
                            <div class="form-group">
                                <label class="form-label">Unggah Bukti Bayar (Opsional)</label>
                                <input type="file" name="bukti_bayar" class="form-control" accept="image/*">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Simulasi Status Transaksi (Demo)</label>
                                <select name="simulasi_hasil" class="form-control">
                                    <option value="berhasil">Berhasil (Konfirmasi Normal)</option>
                                    <option value="gagal">Simulasi Gagal (Saldo Tidak Cukup)</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <h3 style="font-size: 16px; font-weight: 700; margin-bottom: 12px;">Rincian Pembayaran</h3>
                    <div class="receipt-box" style="margin: 12px 0;">
                        <div class="receipt-row">
                            <span class="text-muted">Biaya Sewa (<?php echo (int)$pesanan['durasi_hari']; ?> hari)</span>
                            <span><?php echo rupiah($pesanan['biaya_sewa']); ?></span>
                        </div>
                        <div class="receipt-row">
                            <span class="text-muted">Biaya Sopir</span>
                            <span><?php echo rupiah($pesanan['biaya_sopir']); ?></span>
                        </div>
                        <div class="receipt-row" style="border-top: 1px solid #E2E8F0; padding-top: 10px; margin-top: 6px; font-size: 17px;">
                            <strong>Total Bayar</strong>
                            <strong style="color: #1D4ED8;"><?php echo rupiah($pesanan['total_biaya']); ?></strong>
                        </div>
                    </div>

                    <div class="alert alert-warning mb-16" style="justify-content: center; font-size: 13px;">
                        Bayar dalam <strong id="countdown_bayar">23:59:00</strong>
                    </div>

                    <button type="submit" name="bayar_sekarang" class="btn btn-accent btn-block btn-lg">Bayar Sekarang</button>
                    <a href="verifikasi.php?id=<?php echo $pesanan_id; ?>" class="btn btn-outline btn-block mt-12">Kembali ke Verifikasi</a>
                </div>
            </div>
        </form>
    </div>
</section>

<script>
// Menjalankan timer hitung mundur setiap 1 detik untuk menampilkan sisa waktu pembayaran.
// Hitung mundur batas waktu pembayaran
var sisaDetik = 24 * 3600 - 60;
function jalankanCountdown() {
    var el = document.getElementById('countdown_bayar');
    if (!el || sisaDetik <= 0) {
        return;
    }
    sisaDetik = sisaDetik - 1;
    var jam = Math.floor(sisaDetik / 3600);
    var menit = Math.floor((sisaDetik % 3600) / 60);
    var detik = sisaDetik % 60;

    if (jam < 10) jam = '0' + jam;
    if (menit < 10) menit = '0' + menit;
    if (detik < 10) detik = '0' + detik;

    el.textContent = jam + ':' + menit + ':' + detik;
}
setInterval(jalankanCountdown, 1000);
</script>
<?php include 'includes/footer_user.php'; ?>
