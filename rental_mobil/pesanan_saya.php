<?php
// Memuat fungsi bantuan dan memastikan penyewa sudah login sebelum melihat daftar pesanannya.
require_once 'includes/functions.php';
wajib_login();

$halaman_aktif = 'pesanan';
$judul_halaman = 'Pesanan Saya - RentCar';
$user_id = (int)$_SESSION['user_id'];

// Proses pembatalan pesanan ketika penyewa menekan tombol Batalkan.
if (isset($_POST['batalkan_id'])) {
    $id_batal = (int)$_POST['batalkan_id'];
    // Mengecek dulu apakah pesanan benar milik user ini dan statusnya masih boleh dibatalkan.
    $res_cek = mysqli_query($conn, "SELECT id, mobil_id, status_pesanan FROM pesanan WHERE id = $id_batal AND user_id = $user_id LIMIT 1");
    $row_batal = ($res_cek) ? mysqli_fetch_assoc($res_cek) : null;

    if ($row_batal && in_array($row_batal['status_pesanan'], array('menunggu_verifikasi', 'menunggu_bayar', 'dibayar'))) {
        // Mengubah status pesanan menjadi dibatalkan dan mengembalikan status mobil menjadi ready menggunakan UPDATE.
        mysqli_query($conn, "UPDATE pesanan SET status_pesanan = 'dibatalkan' WHERE id = $id_batal");
        $mid = (int)$row_batal['mobil_id'];
        mysqli_query($conn, "UPDATE mobil SET status = 'ready' WHERE id = $mid");
        tambah_riwayat($conn, $id_batal, 'Pesanan Dibatalkan', 'Pesanan dibatalkan oleh penyewa');
        set_flash('success', 'Pesanan berhasil dibatalkan.');
    }
    // Redirect ulang agar form tidak terkirim dua kali saat halaman di-refresh.
    header("Location: pesanan_saya.php");
    exit();
}

// Mengambil filter tab status dari URL dan menyusun syarat query WHERE sesuai status yang dipilih.
$filter = isset($_GET['status']) ? $_GET['status'] : 'semua';
$where_status = "";
if ($filter == 'menunggu') {
    $where_status = " AND p.status_pesanan IN ('menunggu_verifikasi', 'menunggu_bayar')";
} elseif ($filter == 'dibayar') {
    $where_status = " AND p.status_pesanan = 'dibayar'";
} elseif ($filter == 'aktif') {
    $where_status = " AND p.status_pesanan = 'berjalan'";
} elseif ($filter == 'selesai') {
    $where_status = " AND p.status_pesanan = 'selesai'";
} elseif ($filter == 'dibatalkan') {
    $where_status = " AND p.status_pesanan = 'dibatalkan'";
}

// Mengambil seluruh daftar pesanan milik penyewa yang sedang login dari tabel pesanan dan mobil.
$sql = "SELECT p.*, m.nama_mobil, m.foto_utama, m.plat_nomor 
        FROM pesanan p 
        JOIN mobil m ON p.mobil_id = m.id 
        WHERE p.user_id = $user_id $where_status 
        ORDER BY p.created_at DESC";
$res = mysqli_query($conn, $sql);

$tabs = array(
    'semua'      => 'Semua',
    'menunggu'   => 'Menunggu',
    'dibayar'    => 'Dibayar',
    'aktif'      => 'Aktif',
    'selesai'    => 'Selesai',
    'dibatalkan' => 'Dibatalkan'
);

include 'includes/header_user.php';
?>
<style>
.order-list-card {
    background-color: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 12px;
    padding: 16px 20px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 18px;
    margin-bottom: 14px;
    box-shadow: 0 4px 16px rgba(15, 23, 42, 0.06);
}
.order-list-left {
    display: flex;
    align-items: center;
    gap: 16px;
}
.order-list-thumb {
    width: 110px;
    height: 74px;
    border-radius: 8px;
    object-fit: contain;
    background-color: #000000;
}
.order-list-right {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}
@media (max-width: 600px) {
    .order-list-card {
        flex-direction: column;
        align-items: flex-start;
    }
}
</style>

<section class="section" style="padding-top: 32px;">
    <div class="container">
        <div class="mb-24">
            <h1 class="section-title">Pesanan Saya</h1>
            <p class="section-sub">Pantau status verifikasi, pembayaran, dan riwayat penyewaan kendaraan Anda.</p>
        </div>

        <!-- Tab filter status pesanan (Semua, Menunggu, Dibayar, Aktif, Selesai, Dibatalkan). -->
        <div class="pill-tabs mb-24">
            <?php foreach ($tabs as $k => $lbl): ?>
                <a href="pesanan_saya.php?status=<?php echo e($k); ?>" class="pill-tab <?php echo ($filter == $k) ? 'active' : ''; ?>"><?php echo e($lbl); ?></a>
            <?php endforeach; ?>
        </div>

        <?php if ($res && mysqli_num_rows($res) > 0): ?>
            <?php while ($p = mysqli_fetch_assoc($res)): ?>
                <div class="order-list-card">
                    <div class="order-list-left">
                        <img src="<?php echo e(url_foto_mobil($p['foto_utama'])); ?>" alt="" class="order-list-thumb">
                        <div>
                            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 4px;">
                                <strong style="font-size: 16px;"><?php echo e($p['nama_mobil']); ?></strong>
                                <span class="text-muted" style="font-size: 12px;">#<?php echo e($p['kode_pesanan']); ?></span>
                            </div>
                            <div class="text-muted" style="font-size: 13px;">
                                <?php echo tanggal_indo($p['tanggal_mulai']); ?> - <?php echo tanggal_indo($p['tanggal_kembali']); ?> (<?php echo (int)$p['durasi_hari']; ?> hari)
                            </div>
                            <div class="fw-bold" style="color: #1D4ED8; margin-top: 4px;"><?php echo rupiah($p['total_biaya']); ?></div>
                        </div>
                    </div>

                    <div class="order-list-right">
                        <?php echo badge_status_pesanan($p['status_pesanan']); ?>

                        <?php if ($p['status_pesanan'] == 'menunggu_verifikasi' || $p['status_pesanan'] == 'menunggu_bayar'): ?>
                            <?php if (empty($p['foto_penyewa']) || empty($p['foto_ktp']) || empty($p['foto_sim']) || $p['status_dokumen'] == 'ditolak'): ?>
                                <a href="verifikasi.php?id=<?php echo (int)$p['id']; ?>" class="btn btn-accent btn-sm">Lengkapi Verifikasi</a>
                            <?php else: ?>
                                <a href="pembayaran.php?id=<?php echo (int)$p['id']; ?>" class="btn btn-primary btn-sm">Bayar Sekarang</a>
                            <?php endif; ?>

                            <form method="POST" action="" onsubmit="return confirm('Yakin ingin membatalkan pesanan ini?');" style="display: inline;">
                                <input type="hidden" name="batalkan_id" value="<?php echo (int)$p['id']; ?>">
                                <button type="submit" class="btn btn-danger-outline btn-sm">Batalkan</button>
                            </form>
                        <?php elseif ($p['status_pesanan'] == 'dibayar'): ?>
                            <a href="pembayaran_berhasil.php?id=<?php echo (int)$p['id']; ?>" class="btn btn-outline btn-sm">Lihat Struk</a>
                        <?php elseif ($p['status_pesanan'] == 'selesai' || $p['status_pesanan'] == 'dibatalkan'): ?>
                            <a href="detail_mobil.php?id=<?php echo (int)$p['mobil_id']; ?>" class="btn btn-primary btn-sm">Sewa Lagi</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="card text-center" style="padding: 48px 24px;">
                <h3 style="margin-bottom: 8px;">Belum ada pesanan</h3>
                <p class="text-muted mb-16">Anda belum memiliki transaksi pada kategori ini.</p>
                <a href="mobil.php" class="btn btn-primary">Jelajahi Daftar Mobil</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include 'includes/footer_user.php'; ?>
