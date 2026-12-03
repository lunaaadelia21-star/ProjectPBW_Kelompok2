<?php
// Memuat fungsi bantuan dan memastikan halaman ini hanya bisa diakses oleh admin.
require_once '../includes/functions.php';
wajib_admin();

// Proses mengubah status kendaraan (Ready / Perawatan) dari modal Ubah Status.
if (isset($_POST['simpan_status'])) {
    $id_mobil           = isset($_POST['mobil_id']) ? (int)$_POST['mobil_id'] : 0;
    $status_post        = isset($_POST['status_baru']) ? $_POST['status_baru'] : 'ready';
    $status_baru        = ($status_post == 'perawatan') ? 'perawatan' : 'ready';
    $catatan            = isset($_POST['catatan_status']) ? trim($_POST['catatan_status']) : '';
    $catatan_aman       = mysqli_real_escape_string($conn, $catatan);
    $selesaikan_pesanan = (isset($_POST['selesaikan_pesanan']) && $_POST['selesaikan_pesanan'] == '1');

    // Mengecek apakah mobil masih terikat pesanan aktif (dibayar/berjalan) agar data mobil dan pesanan tetap sinkron.
    $res_aktif = mysqli_query($conn, "SELECT id, kode_pesanan FROM pesanan WHERE mobil_id = $id_mobil AND status_pesanan IN ('dibayar', 'berjalan')");
    $jumlah_aktif = ($res_aktif) ? mysqli_num_rows($res_aktif) : 0;

    // Jika masih ada pesanan aktif tapi checkbox konfirmasi manual belum dicentang, tolak perubahan status.
    if ($jumlah_aktif > 0 && !$selesaikan_pesanan) {
        set_flash('danger', 'Status mobil tidak bisa diubah karena masih memiliki pesanan aktif! Silakan selesaikan pesanan di menu Pesanan atau centang konfirmasi penyelesaian manual.');
        header("Location: kendaraan.php");
        exit();
    }

    // Jika admin mencentang konfirmasi manual, selesaikan pesanan aktif dan catat ke riwayat pesanan.
    if ($jumlah_aktif > 0 && $selesaikan_pesanan) {
        while ($row_aktif = mysqli_fetch_assoc($res_aktif)) {
            $pid_aktif = (int)$row_aktif['id'];
            mysqli_query($conn, "UPDATE pesanan SET status_pesanan = 'selesai' WHERE id = $pid_aktif");
            tambah_riwayat($conn, $pid_aktif, 'Pesanan Selesai (Manual)', 'Diselesaikan manual oleh admin saat mengubah status kendaraan menjadi ' . strtoupper($status_baru));
        }
    }

    // Memperbarui status dan catatan mobil di tabel mobil menggunakan UPDATE.
    mysqli_query($conn, "UPDATE mobil SET status = '$status_baru', catatan_status = '$catatan_aman' WHERE id = $id_mobil");

    if ($jumlah_aktif > 0) {
        set_flash('success', 'Status kendaraan diubah menjadi ' . strtoupper($status_baru) . ' dan pesanan aktif telah ditandai Selesai.');
    } else {
        set_flash('success', 'Status kendaraan berhasil diubah menjadi ' . strtoupper($status_baru) . '.');
    }
    header("Location: kendaraan.php");
    exit();
}

// Proses menghapus data kendaraan menggunakan DELETE (dicegah jika mobil sedang ada pesanan aktif).
if (isset($_GET['hapus'])) {
    $id_hapus = (int)$_GET['hapus'];
    $cek = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM pesanan WHERE mobil_id = $id_hapus AND status_pesanan IN ('dibayar', 'berjalan')");
    $row_cek = mysqli_fetch_assoc($cek);

    if ((int)$row_cek['cnt'] > 0) {
        set_flash('danger', 'Kendaraan tidak dapat dihapus karena sedang memiliki pesanan aktif.');
    } else {
        mysqli_query($conn, "DELETE FROM mobil WHERE id = $id_hapus");
        set_flash('success', 'Kendaraan berhasil dihapus dari daftar armada.');
    }
    header("Location: kendaraan.php");
    exit();
}

$res_cnt = mysqli_query($conn, "SELECT 
    COUNT(*) AS semua,
    SUM(status = 'ready') AS ready,
    SUM(status = 'disewa') AS disewa,
    SUM(status = 'perawatan') AS perawatan
    FROM mobil");
$counts = mysqli_fetch_assoc($res_cnt);

$filter_status = isset($_GET['status']) ? $_GET['status'] : 'semua';
$cari = isset($_GET['cari']) ? trim($_GET['cari']) : '';

// Mengambil daftar mobil beserta informasi penyewa dan kode pesanan aktif jika mobil sedang disewa.
$sql = "SELECT m.*, 
        (SELECT p.id FROM pesanan p WHERE p.mobil_id = m.id AND p.status_pesanan IN ('dibayar', 'berjalan') ORDER BY p.id DESC LIMIT 1) AS pesanan_aktif_id,
        (SELECT p.kode_pesanan FROM pesanan p WHERE p.mobil_id = m.id AND p.status_pesanan IN ('dibayar', 'berjalan') ORDER BY p.id DESC LIMIT 1) AS kode_pesanan_aktif,
        (SELECT CONCAT(u.nama, ' (s.d ', DATE_FORMAT(p.tanggal_kembali, '%d %b %Y'), ')') 
         FROM pesanan p JOIN users u ON p.user_id = u.id 
         WHERE p.mobil_id = m.id AND p.status_pesanan IN ('dibayar', 'berjalan') 
         ORDER BY p.id DESC LIMIT 1) AS info_penyewa
        FROM mobil m WHERE 1=1";

if (in_array($filter_status, array('ready', 'disewa', 'perawatan'))) {
    $status_aman = mysqli_real_escape_string($conn, $filter_status);
    $sql .= " AND m.status = '$status_aman'";
}

if ($cari != '') {
    $cari_aman = mysqli_real_escape_string($conn, $cari);
    $sql .= " AND (m.nama_mobil LIKE '%$cari_aman%' OR m.plat_nomor LIKE '%$cari_aman%')";
}

$sql .= " ORDER BY m.id ASC";
$res_mobil = mysqli_query($conn, $sql);

admin_header('Kelola Kendaraan', 'kendaraan');
?>

<div class="filter-bar">
    <div class="pill-tabs">
        <a href="kendaraan.php?status=semua" class="pill-tab <?php echo ($filter_status == 'semua') ? 'active' : ''; ?>">Semua (<?php echo (int)$counts['semua']; ?>)</a>
        <a href="kendaraan.php?status=ready" class="pill-tab <?php echo ($filter_status == 'ready') ? 'active' : ''; ?>">Ready (<?php echo (int)$counts['ready']; ?>)</a>
        <a href="kendaraan.php?status=disewa" class="pill-tab <?php echo ($filter_status == 'disewa') ? 'active' : ''; ?>">Disewa (<?php echo (int)$counts['disewa']; ?>)</a>
        <a href="kendaraan.php?status=perawatan" class="pill-tab <?php echo ($filter_status == 'perawatan') ? 'active' : ''; ?>">Perawatan (<?php echo (int)$counts['perawatan']; ?>)</a>
    </div>

    <div style="display: flex; gap: 10px; align-items: center;">
        <form method="GET" action="kendaraan.php" style="display: flex; gap: 8px;">
            <input type="hidden" name="status" value="<?php echo e($filter_status); ?>">
            <input type="text" name="cari" class="form-control" style="width: 200px; padding: 7px 12px;" placeholder="Cari mobil / plat..." value="<?php echo e($cari); ?>">
        </form>
        <a href="tambah_kendaraan.php" class="btn btn-primary btn-sm">+ Tambah Kendaraan</a>
    </div>
</div>

<div class="alert alert-info mb-16" style="font-size: 13px;">
    <span>Mobil berstatus <strong>Ready</strong> bisa langsung disewakan oleh pelanggan. Mobil yang masih memiliki pesanan aktif perlu konfirmasi penyelesaian pesanan terlebih dahulu.</span>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Mobil</th>
                    <th>Harga / Hari</th>
                    <th>Status</th>
                    <th>Disewa Oleh / Keterangan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($m = mysqli_fetch_assoc($res_mobil)): ?>
                    <?php
                    $pid_aktif  = !empty($m['pesanan_aktif_id']) ? (int)$m['pesanan_aktif_id'] : 0;
                    $kode_aktif = !empty($m['kode_pesanan_aktif']) ? $m['kode_pesanan_aktif'] : '';
                    $catatan_m  = isset($m['catatan_status']) ? $m['catatan_status'] : '';
                    ?>
                    <tr>
                        <td>
                            <div style="display: flex; align-items: center; gap: 12px;">
                                <img src="<?php echo e(url_foto_mobil($m['foto_utama'], '../')); ?>" alt="" style="width: 62px; height: 42px; border-radius: 6px; object-fit: contain; background-color: #000000;">
                                <div>
                                    <strong><?php echo e($m['nama_mobil']); ?></strong>
                                    <div class="text-muted" style="font-size: 12px;"><?php echo e($m['plat_nomor']); ?> &bull; <?php echo e($m['kategori']); ?></div>
                                </div>
                            </div>
                        </td>
                        <td><strong><?php echo rupiah($m['harga_per_hari']); ?></strong></td>
                        <td><?php echo badge_status_mobil($m['status']); ?></td>
                        <td class="text-muted">
                            <?php if ($pid_aktif > 0 && !empty($m['info_penyewa'])): ?>
                                <div><?php echo e($m['info_penyewa']); ?></div>
                                <a href="detail_pesanan.php?id=<?php echo $pid_aktif; ?>" style="font-size: 12px; font-weight: 600;">Pesanan #<?php echo e($kode_aktif); ?> &rarr;</a>
                            <?php elseif (!empty($m['catatan_status'])): ?>
                                <?php echo e($m['catatan_status']); ?>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                <button type="button" class="btn btn-primary btn-sm"
                                    onclick="bukaModalStatus(<?php echo (int)$m['id']; ?>, '<?php echo e(addslashes($m['nama_mobil'])); ?>', '<?php echo e(addslashes($m['plat_nomor'])); ?>', '<?php echo e($m['status']); ?>', '<?php echo e(addslashes($catatan_m)); ?>', <?php echo $pid_aktif; ?>, '<?php echo e(addslashes($kode_aktif)); ?>')">
                                    Ubah Status
                                </button>
                                <a href="edit_kendaraan.php?id=<?php echo (int)$m['id']; ?>" class="btn btn-outline btn-sm">Edit</a>
                                <a href="kendaraan.php?hapus=<?php echo (int)$m['id']; ?>" class="btn btn-danger-outline btn-sm" onclick="return confirm('Hapus kendaraan ini?')">Hapus</a>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal pop-up untuk mengubah status kendaraan (Ready / Perawatan) secara manual. -->
<!-- Modal Ubah Status Kendaraan -->
<div class="modal-backdrop" id="modalStatusKendaraan">
    <div class="modal-box">
        <div class="modal-header">
            <h3>Ubah Status Kendaraan</h3>
            <button type="button" class="modal-close" onclick="tutupModal('modalStatusKendaraan')">&times;</button>
        </div>

        <form method="POST" action="">
            <input type="hidden" name="mobil_id" id="modal_mobil_id">
            <div class="mb-12" style="padding: 10px 12px; background-color: #F8FAFC; border-radius: 8px;">
                <strong id="modal_nama_mobil">-</strong>
            </div>

            <div id="modal_warning_disewa" class="alert alert-warning mb-12" style="display: none; flex-direction: column; align-items: flex-start; font-size: 12.5px;">
                <span><strong>Perhatian:</strong> Mobil ini masih memiliki pesanan aktif (<strong id="modal_kode_pesanan">-</strong>). Status tidak bisa diubah sebelum pesanan aktif diselesaikan.</span>
                <label style="display: flex; align-items: center; gap: 8px; margin-top: 8px; font-weight: 700; cursor: pointer; color: #0F172A;">
                    <input type="checkbox" name="selesaikan_pesanan" id="modal_selesaikan_pesanan" value="1" onchange="cekKonfirmasiStatus()">
                    Konfirmasi manual: Tandai pesanan aktif sebagai Selesai
                </label>
                <a id="modal_link_pesanan" href="pesanan.php" style="margin-top: 6px; font-size: 12px; font-weight: 700;">Atau kelola lewat menu Pesanan &rarr;</a>
            </div>

            <div class="form-group">
                <label class="form-label">Pilih Status Baru</label>
                <div class="form-row-2">
                    <label class="pay-method" style="padding: 10px 12px; margin-bottom: 0;">
                        <span><strong>Ready</strong><br><small class="text-muted">Bisa langsung disewa</small></span>
                        <input type="radio" name="status_baru" id="status_ready" value="ready" onclick="pilihKartuRadio(this)">
                    </label>
                    <label class="pay-method" style="padding: 10px 12px; margin-bottom: 0;">
                        <span><strong>Perawatan</strong><br><small class="text-muted">Servis / perbaikan</small></span>
                        <input type="radio" name="status_baru" id="status_perawatan" value="perawatan" onclick="pilihKartuRadio(this)">
                    </label>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Catatan (Opsional)</label>
                <textarea name="catatan_status" id="modal_catatan_status" class="form-control" rows="2" placeholder="Contoh: Servis berkala 10.000 km"></textarea>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 16px;">
                <button type="button" class="btn btn-outline" onclick="tutupModal('modalStatusKendaraan')">Batal</button>
                <button type="submit" name="simpan_status" id="btn_simpan_status" class="btn btn-primary">Simpan Status</button>
            </div>
        </form>
    </div>
</div>

<?php admin_footer(); ?>
