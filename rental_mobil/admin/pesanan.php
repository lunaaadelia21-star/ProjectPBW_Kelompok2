<?php
// Memuat fungsi bantuan dan mewajibkan login sebagai admin.
require_once '../includes/functions.php';
wajib_admin();

// Proses aksi cepat pada pesanan (serahkan mobil, selesaikan sewa, atau batalkan pesanan).
if (isset($_POST['aksi_pesanan'])) {
    $pid  = isset($_POST['pesanan_id']) ? (int)$_POST['pesanan_id'] : 0;
    $aksi = $_POST['aksi_pesanan'];

    $res_p = mysqli_query($conn, "SELECT id, mobil_id FROM pesanan WHERE id = $pid LIMIT 1");
    $p_row = ($res_p) ? mysqli_fetch_assoc($res_p) : null;

    if ($p_row) {
        $mid = (int)$p_row['mobil_id'];
        // Jika mobil diserahkan, ubah status pesanan menjadi 'berjalan' dan mobil menjadi 'disewa'.
        if ($aksi == 'mulai_sewa') {
            mysqli_query($conn, "UPDATE pesanan SET status_pesanan = 'berjalan' WHERE id = $pid");
            mysqli_query($conn, "UPDATE mobil SET status = 'disewa' WHERE id = $mid");
            tambah_riwayat($conn, $pid, 'Serah Terima Unit', 'Mobil diserahkan kepada penyewa (status berjalan)');
            set_flash('success', 'Pesanan dimulai. Status mobil sekarang Sedang Disewa.');
        // Jika sewa selesai, ubah status pesanan menjadi 'selesai' dan kembalikan status mobil ke 'ready'.
        } elseif ($aksi == 'selesaikan') {
            mysqli_query($conn, "UPDATE pesanan SET status_pesanan = 'selesai' WHERE id = $pid");
            mysqli_query($conn, "UPDATE mobil SET status = 'ready' WHERE id = $mid");
            tambah_riwayat($conn, $pid, 'Sewa Selesai', 'Unit dikembalikan oleh penyewa dalam kondisi baik');
            set_flash('success', 'Pesanan selesai. Status mobil kembali Ready.');
        // Jika dibatalkan admin, ubah status pesanan menjadi 'dibatalkan' dan mobil kembali 'ready'.
        } elseif ($aksi == 'batalkan') {
            mysqli_query($conn, "UPDATE pesanan SET status_pesanan = 'dibatalkan' WHERE id = $pid");
            mysqli_query($conn, "UPDATE mobil SET status = 'ready' WHERE id = $mid");
            tambah_riwayat($conn, $pid, 'Pesanan Dibatalkan', 'Dibatalkan oleh administrator');
            set_flash('warning', 'Pesanan dibatalkan.');
        }
    }
    header("Location: pesanan.php");
    exit();
}

// Mengambil filter status dan kata kunci pencarian dari URL untuk menyaring daftar pesanan.
$filter = isset($_GET['status']) ? $_GET['status'] : 'semua';
$cari   = isset($_GET['cari']) ? trim($_GET['cari']) : '';

// Mengambil daftar pesanan dari tabel pesanan yang digabung dengan nama pelanggan dan nama mobil (JOIN).
$sql = "SELECT p.*, u.nama AS nama_user, m.nama_mobil 
        FROM pesanan p 
        JOIN users u ON p.user_id = u.id 
        JOIN mobil m ON p.mobil_id = m.id 
        WHERE 1=1";

if ($filter == 'menunggu') {
    $sql .= " AND p.status_pesanan IN ('menunggu_verifikasi', 'menunggu_bayar')";
} elseif (in_array($filter, array('dibayar', 'berjalan', 'selesai', 'dibatalkan'))) {
    $filter_aman = mysqli_real_escape_string($conn, $filter);
    $sql .= " AND p.status_pesanan = '$filter_aman'";
}

if ($cari != '') {
    $cari_aman = mysqli_real_escape_string($conn, $cari);
    $sql .= " AND (p.kode_pesanan LIKE '%$cari_aman%' OR u.nama LIKE '%$cari_aman%' OR m.nama_mobil LIKE '%$cari_aman%')";
}

$sql .= " ORDER BY p.created_at DESC";
$res = mysqli_query($conn, $sql);

$tabs = array(
    'semua'      => 'Semua',
    'menunggu'   => 'Menunggu',
    'dibayar'    => 'Dibayar',
    'berjalan'   => 'Berjalan',
    'selesai'    => 'Selesai',
    'dibatalkan' => 'Dibatalkan'
);

admin_header('Kelola Pesanan', 'pesanan');
?>

<div class="filter-bar">
    <div class="pill-tabs">
        <?php foreach ($tabs as $k => $lbl): ?>
            <a href="pesanan.php?status=<?php echo e($k); ?>" class="pill-tab <?php echo ($filter == $k) ? 'active' : ''; ?>"><?php echo e($lbl); ?></a>
        <?php endforeach; ?>
    </div>
    <form method="GET" action="pesanan.php" style="display: flex; gap: 8px;">
        <input type="hidden" name="status" value="<?php echo e($filter); ?>">
        <input type="text" name="cari" class="form-control" style="width: 220px; padding: 7px 12px;" placeholder="Cari kode / pelanggan..." value="<?php echo e($cari); ?>">
        <button type="submit" class="btn btn-primary btn-sm">Cari</button>
    </form>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Pelanggan</th>
                    <th>Mobil</th>
                    <th>Tanggal</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($res && mysqli_num_rows($res) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($res)): ?>
                        <tr>
                            <td><strong>#<?php echo e($row['kode_pesanan']); ?></strong></td>
                            <td><?php echo e($row['nama_user']); ?></td>
                            <td><?php echo e($row['nama_mobil']); ?></td>
                            <td><?php echo tanggal_indo($row['tanggal_mulai']); ?> - <?php echo tanggal_indo($row['tanggal_kembali']); ?></td>
                            <td><strong><?php echo rupiah($row['total_biaya']); ?></strong></td>
                            <td>
                                <?php echo badge_status_pesanan($row['status_pesanan']); ?>
                                <?php if ($row['status_dokumen'] == 'menunggu_verifikasi'): ?>
                                    <div style="font-size: 11px; color: #D97706; font-weight: 600; margin-top: 3px;">Cek Dokumen!</div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                    <a href="detail_pesanan.php?id=<?php echo (int)$row['id']; ?>" class="btn btn-primary btn-sm">
                                        <?php echo ($row['status_dokumen'] == 'menunggu_verifikasi') ? 'Cek & Verifikasi' : 'Detail'; ?>
                                    </a>
                                    <?php if ($row['status_pesanan'] == 'dibayar' && $row['status_dokumen'] == 'terverifikasi'): ?>
                                        <form method="POST" action="" style="display: inline;">
                                            <input type="hidden" name="pesanan_id" value="<?php echo (int)$row['id']; ?>">
                                            <button type="submit" name="aksi_pesanan" value="mulai_sewa" class="btn btn-outline btn-sm">Serahkan Mobil</button>
                                        </form>
                                    <?php elseif ($row['status_pesanan'] == 'berjalan'): ?>
                                        <form method="POST" action="" style="display: inline;">
                                            <input type="hidden" name="pesanan_id" value="<?php echo (int)$row['id']; ?>">
                                            <button type="submit" name="aksi_pesanan" value="selesaikan" class="btn btn-outline btn-sm">Selesaikan</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="7" class="text-center text-muted" style="padding: 32px;">Belum ada data pesanan pada kategori ini.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php admin_footer(); ?>
