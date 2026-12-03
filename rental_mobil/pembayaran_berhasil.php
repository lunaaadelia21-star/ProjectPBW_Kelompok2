<?php
// Memuat fungsi bantuan dan memastikan penyewa sudah login sebelum melihat struk pembayaran.
require_once 'includes/functions.php';
wajib_login();

$halaman_aktif = 'pesanan';
$judul_halaman = 'Pembayaran Berhasil - RentCar';

$pesanan_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user_id    = (int)$_SESSION['user_id'];

// Mengambil data pesanan, nama mobil, dan metode pembayaran terakhir menggunakan SELECT dan JOIN.
$sql = "SELECT p.*, m.nama_mobil, pb.metode_pembayaran, pb.kode_transaksi 
        FROM pesanan p 
        JOIN mobil m ON p.mobil_id = m.id 
        LEFT JOIN pembayaran pb ON pb.pesanan_id = p.id 
        WHERE p.id = $pesanan_id AND p.user_id = $user_id 
        ORDER BY pb.id DESC LIMIT 1";
$res  = mysqli_query($conn, $sql);
$data = ($res) ? mysqli_fetch_assoc($res) : null;

// Jika data tidak ditemukan, arahkan pengguna ke daftar pesanan.
if (!$data) {
    header("Location: pesanan_saya.php");
    exit();
}

$metode_bayar = !empty($data['metode_pembayaran']) ? $data['metode_pembayaran'] : 'Transfer Bank';

include 'includes/header_user.php';
?>
<style>
.result-card {
    max-width: 560px;
    margin: 36px auto;
    text-align: center;
    padding: 36px 32px;
}
.result-icon {
    width: 68px;
    height: 68px;
    border-radius: 50%;
    margin: 0 auto 18px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 32px;
    font-weight: 800;
}
.result-icon.success {
    background-color: #DCFCE7;
    color: #16A34A;
}
</style>

<section class="section">
    <div class="container">
        <!-- Kartu struk ringkasan bukti pembayaran yang berhasil diproses. -->
        <div class="card result-card">
            <div class="result-icon success">&#10003;</div>
            <h1 style="font-size: 24px; font-weight: 800; margin-bottom: 6px;">Pembayaran Berhasil!</h1>
            <p class="text-muted">Terima kasih, pembayaran Anda telah diterima dan pesanan sedang dikonfirmasi.</p>

            <div class="receipt-box">
                <div class="receipt-row">
                    <span class="text-muted">Kode Pesanan</span>
                    <strong>#<?php echo e($data['kode_pesanan']); ?></strong>
                </div>
                <div class="receipt-row">
                    <span class="text-muted">Mobil</span>
                    <strong><?php echo e($data['nama_mobil']); ?></strong>
                </div>
                <div class="receipt-row">
                    <span class="text-muted">Tanggal Sewa</span>
                    <span><?php echo tanggal_indo($data['tanggal_mulai']); ?> - <?php echo tanggal_indo($data['tanggal_kembali']); ?></span>
                </div>
                <div class="receipt-row">
                    <span class="text-muted">Metode Bayar</span>
                    <span><?php echo e($metode_bayar); ?></span>
                </div>
                <div class="receipt-row" style="border-top: 1px solid #E2E8F0; padding-top: 10px; margin-top: 6px; font-size: 16px;">
                    <strong>Total Dibayar</strong>
                    <strong style="color: #1D4ED8;"><?php echo rupiah($data['total_biaya']); ?></strong>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                <a href="pesanan_saya.php" class="btn btn-primary btn-lg">Lihat Pesanan</a>
                <a href="index.php" class="btn btn-outline btn-lg">Kembali ke Beranda</a>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer_user.php'; ?>
