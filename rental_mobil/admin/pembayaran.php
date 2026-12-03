<?php
// Memuat fungsi bantuan dan membatasi akses hanya untuk admin.
require_once '../includes/functions.php';
wajib_admin();

// Proses konfirmasi atau penolakan pembayaran yang masih berstatus pending oleh admin.
if (isset($_POST['aksi_bayar'])) {
    $id_bayar = (int)$_POST['pembayaran_id'];
    $aksi     = $_POST['aksi_bayar'];
    $admin_id = (int)$_SESSION['user_id'];

    $res_b = mysqli_query($conn, "SELECT * FROM pembayaran WHERE id = $id_bayar LIMIT 1");
    if ($b = mysqli_fetch_assoc($res_b)) {
        $pid = (int)$b['pesanan_id'];
        // Jika pembayaran diterima, ubah status pembayaran menjadi 'berhasil' dan pesanan menjadi 'dibayar'.
        if ($aksi == 'terima') {
            mysqli_query($conn, "UPDATE pembayaran SET status_pembayaran = 'berhasil', diverifikasi_oleh = $admin_id WHERE id = $id_bayar");
            mysqli_query($conn, "UPDATE pesanan SET status_pesanan = 'dibayar' WHERE id = $pid");
            tambah_riwayat($conn, $pid, 'Pembayaran Diverifikasi Admin', 'Transaksi ' . $b['kode_transaksi'] . ' dinyatakan valid');
            set_flash('success', 'Pembayaran berhasil dikonfirmasi.');
        // Jika pembayaran ditolak, ubah status menjadi 'gagal' agar penyewa membayar ulang.
        } elseif ($aksi == 'tolak') {
            mysqli_query($conn, "UPDATE pembayaran SET status_pembayaran = 'gagal', diverifikasi_oleh = $admin_id, alasan_gagal = 'Ditolak oleh admin saat pengecekan mutasi' WHERE id = $id_bayar");
            mysqli_query($conn, "UPDATE pesanan SET status_pesanan = 'menunggu_bayar' WHERE id = $pid");
            tambah_riwayat($conn, $pid, 'Pembayaran Ditolak', 'Bukti pembayaran tidak valid');
            set_flash('warning', 'Pembayaran ditolak.');
        }
    }
    header("Location: pembayaran.php");
    exit();
}

// Mengambil seluruh riwayat transaksi pembayaran dengan menggabungkan tabel pembayaran, pesanan, users, dan mobil.
$res = mysqli_query($conn, "SELECT pb.*, p.kode_pesanan, p.id AS pid, u.nama AS nama_user, m.nama_mobil 
                            FROM pembayaran pb 
                            JOIN pesanan p ON pb.pesanan_id = p.id 
                            JOIN users u ON p.user_id = u.id 
                            JOIN mobil m ON p.mobil_id = m.id 
                            ORDER BY pb.tanggal_bayar DESC");

admin_header('Riwayat Pembayaran', 'pembayaran');
?>
<style>
.trx-code {
    font-family: Consolas, monospace;
    font-size: 13px;
    color: #0F3D9E;
    font-weight: 700;
}
</style>

<div class="card">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Kode Transaksi</th>
                    <th>Pesanan</th>
                    <th>Pelanggan</th>
                    <th>Metode</th>
                    <th>Jumlah</th>
                    <th>Tanggal</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = mysqli_fetch_assoc($res)): ?>
                    <tr>
                        <td><span class="trx-code"><?php echo e($row['kode_transaksi']); ?></span></td>
                        <td><a href="detail_pesanan.php?id=<?php echo (int)$row['pid']; ?>">#<?php echo e($row['kode_pesanan']); ?></a></td>
                        <td>
                            <div><?php echo e($row['nama_user']); ?></div>
                            <div class="text-muted" style="font-size: 12px;"><?php echo e($row['nama_mobil']); ?></div>
                        </td>
                        <td><?php echo e($row['metode_pembayaran']); ?></td>
                        <td><strong><?php echo rupiah($row['jumlah_bayar']); ?></strong></td>
                        <td><?php echo date('d M Y, H:i', strtotime($row['tanggal_bayar'])); ?></td>
                        <td>
                            <?php if ($row['status_pembayaran'] == 'berhasil'): ?>
                                <span class="badge badge-success">Berhasil</span>
                            <?php elseif ($row['status_pembayaran'] == 'gagal'): ?>
                                <span class="badge badge-danger">Gagal</span>
                            <?php else: ?>
                                <span class="badge badge-warning">Pending</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="display: flex; gap: 6px;">
                                <?php if (!empty($row['bukti_bayar'])): ?>
                                    <a href="../<?php echo e($row['bukti_bayar']); ?>" target="_blank" class="btn btn-outline btn-sm">Bukti</a>
                                <?php endif; ?>
                                <?php if ($row['status_pembayaran'] == 'pending'): ?>
                                    <form method="POST" action="" style="display: inline-flex; gap: 6px;">
                                        <input type="hidden" name="pembayaran_id" value="<?php echo (int)$row['id']; ?>">
                                        <button type="submit" name="aksi_bayar" value="terima" class="btn btn-primary btn-sm">Terima</button>
                                        <button type="submit" name="aksi_bayar" value="tolak" class="btn btn-danger-outline btn-sm">Tolak</button>
                                    </form>
                                <?php else: ?>
                                    <a href="detail_pesanan.php?id=<?php echo (int)$row['pid']; ?>" class="btn btn-outline btn-sm">Detail</a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php admin_footer(); ?>
