<?php
// Memuat fungsi bantuan dan mewajibkan login sebagai admin.
require_once '../includes/functions.php';
wajib_admin();

// Proses verifikasi atau penolakan status KTP & SIM pelanggan secara langsung di tabel users.
if (isset($_POST['verifikasi_user_id'])) {
    $uid  = (int)$_POST['verifikasi_user_id'];
    $aksi = isset($_POST['aksi_verif']) ? $_POST['aksi_verif'] : 'terverifikasi';
    $st   = ($aksi == 'ditolak') ? 'ditolak' : 'terverifikasi';
    mysqli_query($conn, "UPDATE users SET status_ktp = '$st', status_sim = '$st' WHERE id = $uid");
    set_flash('success', 'Status dokumen pelanggan diperbarui.');
    header("Location: pelanggan.php");
    exit();
}

// Mengambil daftar akun penyewa (role 'user') beserta jumlah total sewa masing-masing, dengan filter pencarian jika ada.
$cari = isset($_GET['cari']) ? trim($_GET['cari']) : '';
$sql  = "SELECT u.*, (SELECT COUNT(*) FROM pesanan p WHERE p.user_id = u.id) AS total_sewa 
         FROM users u WHERE u.role = 'user'";
if ($cari != '') {
    $cari_aman = mysqli_real_escape_string($conn, $cari);
    $sql .= " AND (u.nama LIKE '%$cari_aman%' OR u.email LIKE '%$cari_aman%' OR u.no_hp LIKE '%$cari_aman%')";
}
$sql .= " ORDER BY u.id DESC";
$res = mysqli_query($conn, $sql);

admin_header('Data Pelanggan', 'pelanggan');
?>

<div class="filter-bar">
    <div><strong>Daftar Akun Penyewa Terdaftar</strong></div>
    <form method="GET" action="pelanggan.php" style="display: flex; gap: 8px;">
        <input type="text" name="cari" class="form-control" style="width: 240px; padding: 7px 12px;" placeholder="Cari nama / email / HP..." value="<?php echo e($cari); ?>">
        <button type="submit" class="btn btn-primary btn-sm">Cari</button>
    </form>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Pelanggan</th>
                    <th>Kontak</th>
                    <th>NIK</th>
                    <th>Status KTP &amp; SIM</th>
                    <th>Total Sewa</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($u = mysqli_fetch_assoc($res)): ?>
                    <?php
                    $badge_ktp = 'badge-warning';
                    if ($u['status_ktp'] == 'terverifikasi') {
                        $badge_ktp = 'badge-success';
                    } elseif ($u['status_ktp'] == 'ditolak') {
                        $badge_ktp = 'badge-danger';
                    }

                    $badge_sim = 'badge-warning';
                    if ($u['status_sim'] == 'terverifikasi') {
                        $badge_sim = 'badge-success';
                    } elseif ($u['status_sim'] == 'ditolak') {
                        $badge_sim = 'badge-danger';
                    }
                    ?>
                    <tr>
                        <td>
                            <strong><?php echo e($u['nama']); ?></strong>
                            <div class="text-muted" style="font-size: 12px;">Terdaftar <?php echo tanggal_indo($u['created_at']); ?></div>
                        </td>
                        <td>
                            <div><?php echo e($u['email']); ?></div>
                            <div class="text-muted" style="font-size: 12px;"><?php echo e($u['no_hp']); ?></div>
                        </td>
                        <td><?php echo !empty($u['nik']) ? e($u['nik']) : '-'; ?></td>
                        <td>
                            <span class="badge <?php echo $badge_ktp; ?>">
                                KTP: <?php echo e(ucfirst($u['status_ktp'])); ?>
                            </span>
                            <span class="badge <?php echo $badge_sim; ?>">
                                SIM: <?php echo e(ucfirst($u['status_sim'])); ?>
                            </span>
                        </td>
                        <td><strong><?php echo (int)$u['total_sewa']; ?>x</strong></td>
                        <td>
                            <form method="POST" action="" style="display: inline-flex; gap: 6px;">
                                <input type="hidden" name="verifikasi_user_id" value="<?php echo (int)$u['id']; ?>">
                                <?php if ($u['status_ktp'] != 'terverifikasi'): ?>
                                    <button type="submit" name="aksi_verif" value="terverifikasi" class="btn btn-primary btn-sm">Verifikasi</button>
                                <?php endif; ?>
                                <?php if ($u['status_ktp'] != 'ditolak'): ?>
                                    <button type="submit" name="aksi_verif" value="ditolak" class="btn btn-danger-outline btn-sm">Tolak</button>
                                <?php endif; ?>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php admin_footer(); ?>
