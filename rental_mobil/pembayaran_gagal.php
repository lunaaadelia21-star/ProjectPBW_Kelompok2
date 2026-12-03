<?php
// Memuat fungsi bantuan dan memastikan penyewa sudah login.
require_once 'includes/functions.php';
wajib_login();

$halaman_aktif = 'pesanan';
$judul_halaman = 'Pembayaran Gagal - RentCar';
// Mengambil ID pesanan dari URL agar tombol Coba Lagi mengarah ke halaman pembayaran pesanan yang sama.
$pesanan_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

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
.result-icon.danger {
    background-color: #FEE2E2;
    color: #DC2626;
}
</style>

<section class="section">
    <div class="container">
        <!-- Kartu informasi bahwa pembayaran gagal beserta tombol untuk mencoba bayar ulang. -->
        <div class="card result-card">
            <div class="result-icon danger">&times;</div>
            <h1 style="font-size: 24px; font-weight: 800; margin-bottom: 6px;">Pembayaran Gagal</h1>
            <p class="text-muted">Transaksi tidak dapat diproses karena sistem pembayaran menolak permintaan.</p>

            <div class="alert alert-danger mt-24" style="flex-direction: column; align-items: flex-start; text-align: left;">
                <strong>Kemungkinan penyebab:</strong>
                <ul style="padding-left: 18px; font-size: 13px; margin-top: 6px;">
                    <li>Saldo atau limit kartu tidak mencukupi.</li>
                    <li>Waktu pembayaran telah habis.</li>
                    <li>Koneksi terputus saat proses otorisasi transaksi.</li>
                </ul>
            </div>

            <div class="alert alert-warning mt-16" style="justify-content: center; font-size: 13px;">
                Pesanan tetap tersedia selama batas waktu <strong>23:59:00</strong>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 22px;">
                <a href="pembayaran.php?id=<?php echo $pesanan_id; ?>" class="btn btn-accent btn-lg">Coba Lagi</a>
                <a href="pembayaran.php?id=<?php echo $pesanan_id; ?>" class="btn btn-outline btn-lg">Ganti Metode</a>
            </div>
            <p class="text-muted mt-16" style="font-size: 13px;">
                <a href="pesanan_saya.php">Kembali ke Daftar Pesanan Saya</a>
            </p>
        </div>
    </div>
</section>

<?php include 'includes/footer_user.php'; ?>
