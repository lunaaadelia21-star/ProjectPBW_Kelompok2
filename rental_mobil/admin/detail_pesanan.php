<?php
// Memuat fungsi bantuan dan mewajibkan akses sebagai admin.
require_once '../includes/functions.php';
wajib_admin();

// Mengambil ID pesanan dari URL (?id=...).
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Proses verifikasi dokumen, penolakan dokumen, atau penyelesaian pesanan oleh admin.
if (isset($_POST['aksi_dokumen'])) {
    $aksi    = $_POST['aksi_dokumen'];
    $catatan = isset($_POST['catatan_dokumen']) ? trim($_POST['catatan_dokumen']) : '';

    $res_cur = mysqli_query($conn, "SELECT * FROM pesanan WHERE id = $id LIMIT 1");
    $p_cur   = ($res_cur) ? mysqli_fetch_assoc($res_cur) : null;

    if ($p_cur) {
        $uid = (int)$p_cur['user_id'];
        $mid = (int)$p_cur['mobil_id'];

        // Jika dokumen disetujui (verifikasi), perbarui status dokumen & pesanan, status KTP/SIM user, dan status mobil jika sudah dibayar.
        if ($aksi == 'verifikasi') {
            $status_baru = $p_cur['status_pesanan'];
            if ($status_baru == 'menunggu_verifikasi') {
                $status_baru = 'menunggu_bayar';
            } elseif ($status_baru == 'dibayar') {
                $status_baru = 'berjalan';
                mysqli_query($conn, "UPDATE mobil SET status = 'disewa' WHERE id = $mid");
            }

            mysqli_query($conn, "UPDATE pesanan SET status_dokumen = 'terverifikasi', catatan_dokumen = NULL, status_pesanan = '$status_baru' WHERE id = $id");
            mysqli_query($conn, "UPDATE users SET status_ktp = 'terverifikasi', status_sim = 'terverifikasi' WHERE id = $uid");
            tambah_riwayat($conn, $id, 'Dokumen Diverifikasi', 'Admin memverifikasi KTP, SIM A, dan Foto Penyewa');
            set_flash('success', 'Dokumen penyewa berhasil diverifikasi dan pesanan dikonfirmasi.');
        // Jika dokumen ditolak, simpan alasan penolakan agar penyewa mengunggah ulang dokumennya.
        } elseif ($aksi == 'tolak') {
            $alasan = ($catatan != '') ? $catatan : 'Foto dokumen buram atau tidak sesuai dengan data akun.';
            $alasan_aman = mysqli_real_escape_string($conn, $alasan);

            mysqli_query($conn, "UPDATE pesanan SET status_dokumen = 'ditolak', catatan_dokumen = '$alasan_aman' WHERE id = $id");
            mysqli_query($conn, "UPDATE users SET status_ktp = 'ditolak', status_sim = 'ditolak' WHERE id = $uid");
            tambah_riwayat($conn, $id, 'Dokumen Ditolak', $alasan);
            set_flash('warning', 'Dokumen ditolak. Penyewa diminta mengunggah ulang dokumen.');
        // Jika pesanan ditandai selesai, kembalikan status mobil menjadi 'ready'.
        } elseif ($aksi == 'selesaikan') {
            mysqli_query($conn, "UPDATE pesanan SET status_pesanan = 'selesai' WHERE id = $id");
            mysqli_query($conn, "UPDATE mobil SET status = 'ready' WHERE id = $mid");
            tambah_riwayat($conn, $id, 'Pesanan Selesai', 'Kendaraan telah dikembalikan oleh penyewa');
            set_flash('success', 'Pesanan ditandai selesai dan mobil kembali Ready.');
        }
    }
    header("Location: detail_pesanan.php?id=" . $id);
    exit();
}

// Mengambil data lengkap pesanan, data penyewa, dan data mobil menggunakan SELECT dan JOIN.
$sql = "SELECT p.*, u.nama AS nama_user, u.email, u.no_hp, u.nik, u.alamat, 
               m.nama_mobil, m.plat_nomor, m.foto_utama 
        FROM pesanan p 
        JOIN users u ON p.user_id = u.id 
        JOIN mobil m ON p.mobil_id = m.id 
        WHERE p.id = $id LIMIT 1";
$res  = mysqli_query($conn, $sql);
$data = ($res) ? mysqli_fetch_assoc($res) : null;

if (!$data) {
    set_flash('danger', 'Data pesanan tidak ditemukan.');
    header("Location: pesanan.php");
    exit();
}

// Mengambil catatan timeline riwayat aktivitas pesanan dari tabel riwayat_pesanan.
$res_riwayat = mysqli_query($conn, "SELECT * FROM riwayat_pesanan WHERE pesanan_id = $id ORDER BY created_at DESC");

// Tentukan warna badge status dokumen
$kelas_dok = 'badge-warning';
if ($data['status_dokumen'] == 'terverifikasi') {
    $kelas_dok = 'badge-success';
} elseif ($data['status_dokumen'] == 'ditolak') {
    $kelas_dok = 'badge-danger';
}

admin_header('Detail Pesanan #' . $data['kode_pesanan'], 'pesanan');
?>
<style>
.detail-grid {
    display: grid;
    grid-template-columns: 1.3fr 1fr;
    gap: 24px;
    align-items: start;
}
.upload-preview {
    height: 220px;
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
    object-fit: contain;
}
@media (max-width: 960px) {
    .detail-grid { grid-template-columns: 1fr; }
}
</style>

<div class="mb-16">
    <a href="pesanan.php" class="btn btn-outline btn-sm">&larr; Kembali ke Daftar Pesanan</a>
</div>

<div class="detail-grid">
    <div>
        <div class="card mb-16">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
                <h3 style="font-size: 16px; font-weight: 700;">Informasi Pesanan</h3>
                <?php echo badge_status_pesanan($data['status_pesanan']); ?>
            </div>
            <div class="receipt-box" style="margin: 0;">
                <div class="receipt-row"><span class="text-muted">Kode Pesanan</span><strong>#<?php echo e($data['kode_pesanan']); ?></strong></div>
                <div class="receipt-row"><span class="text-muted">Mobil</span><strong><?php echo e($data['nama_mobil']); ?> (<?php echo e($data['plat_nomor']); ?>)</strong></div>
                <div class="receipt-row"><span class="text-muted">Tanggal Sewa</span><span><?php echo tanggal_indo($data['tanggal_mulai']); ?> - <?php echo tanggal_indo($data['tanggal_kembali']); ?></span></div>
                <div class="receipt-row"><span class="text-muted">Durasi &amp; Layanan</span><span><?php echo (int)$data['durasi_hari']; ?> Hari &bull; <?php echo ($data['layanan_sopir'] == 'dengan_sopir') ? 'Dengan Sopir' : 'Lepas Kunci'; ?></span></div>
                <div class="receipt-row"><span class="text-muted">Lokasi Ambil</span><span><?php echo e($data['lokasi_ambil']); ?></span></div>
                <div class="receipt-row" style="border-top: 1px solid #E2E8F0; padding-top: 8px; margin-top: 6px;">
                    <strong>Total Biaya</strong>
                    <strong style="color: #1D4ED8; font-size: 16px;"><?php echo rupiah($data['total_biaya']); ?></strong>
                </div>
            </div>
        </div>

        <div class="card mb-16">
            <h3 style="font-size: 16px; font-weight: 700; margin-bottom: 12px;">Data Penyewa</h3>
            <div class="receipt-row"><span class="text-muted">Nama Lengkap</span><strong><?php echo e($data['nama_user']); ?></strong></div>
            <div class="receipt-row"><span class="text-muted">Email</span><span><?php echo e($data['email']); ?></span></div>
            <div class="receipt-row"><span class="text-muted">No. HP</span><span><?php echo e($data['no_hp']); ?></span></div>
            <div class="receipt-row"><span class="text-muted">NIK</span><span><?php echo !empty($data['nik']) ? e($data['nik']) : '-'; ?></span></div>
            <div class="receipt-row"><span class="text-muted">Alamat</span><span style="text-align: right; max-width: 60%;"><?php echo !empty($data['alamat']) ? e($data['alamat']) : '-'; ?></span></div>
        </div>

        <div class="card">
            <h3 style="font-size: 16px; font-weight: 700; margin-bottom: 12px;">Riwayat Pesanan</h3>
            <?php if ($res_riwayat && mysqli_num_rows($res_riwayat) > 0): ?>
                <div style="display: flex; flex-direction: column; gap: 12px;">
                    <?php while ($rw = mysqli_fetch_assoc($res_riwayat)): ?>
                        <div style="border-left: 3px solid #1D4ED8; padding-left: 12px;">
                            <div class="fw-bold" style="font-size: 13.5px;"><?php echo e($rw['judul']); ?></div>
                            <div class="text-muted" style="font-size: 12.5px;"><?php echo e($rw['keterangan']); ?></div>
                            <div class="text-muted" style="font-size: 11px; margin-top: 2px;"><?php echo date('d M Y, H:i', strtotime($rw['created_at'])); ?></div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <p class="text-muted">Belum ada catatan aktivitas.</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
            <h3 style="font-size: 16px; font-weight: 700;">Bukti Identitas Penyewa</h3>
            <span class="badge <?php echo $kelas_dok; ?>">
                <?php echo e(ucwords(str_replace('_', ' ', $data['status_dokumen']))); ?>
            </span>
        </div>

        <!-- Tab untuk melihat 3 bukti foto dokumen penyewa (Selfie, KTP, dan SIM A). -->
        <div class="tab-switch tab-3" id="dokTabs">
            <button type="button" class="tab-btn active" data-tab="selfie" onclick="gantiTab('selfie', 'dokTabs')">Foto Penyewa</button>
            <button type="button" class="tab-btn" data-tab="ktp" onclick="gantiTab('ktp', 'dokTabs')">Foto KTP</button>
            <button type="button" class="tab-btn" data-tab="sim" onclick="gantiTab('sim', 'dokTabs')">Foto SIM A</button>
        </div>

        <div data-tab-panel="dokTabs" data-panel="selfie" style="display: block;">
            <div class="upload-preview">
                <img src="<?php echo e(url_foto_dokumen($data['foto_penyewa'], 'assets/img/avatar-placeholder.svg', '../')); ?>" alt="Foto Penyewa">
            </div>
        </div>
        <div data-tab-panel="dokTabs" data-panel="ktp" style="display: none;">
            <div class="upload-preview">
                <img src="<?php echo e(url_foto_dokumen($data['foto_ktp'], 'assets/img/doc-placeholder.svg', '../')); ?>" alt="Foto KTP">
            </div>
        </div>
        <div data-tab-panel="dokTabs" data-panel="sim" style="display: none;">
            <div class="upload-preview">
                <img src="<?php echo e(url_foto_dokumen($data['foto_sim'], 'assets/img/doc-placeholder.svg', '../')); ?>" alt="Foto SIM A">
            </div>
        </div>

        <div class="receipt-box" style="margin: 16px 0;">
            <div style="font-weight: 700; font-size: 13px; margin-bottom: 8px;">Data Terbaca dari Profil &amp; Dokumen</div>
            <div class="receipt-row"><span class="text-muted">NIK</span><strong><?php echo !empty($data['nik']) ? e($data['nik']) : 'Belum diisi'; ?></strong></div>
            <div class="receipt-row"><span class="text-muted">Nama</span><strong><?php echo e($data['nama_user']); ?></strong></div>
            <div class="receipt-row"><span class="text-muted">No. HP</span><span><?php echo e($data['no_hp']); ?></span></div>
        </div>

        <form method="POST" action="">
            <h4 style="font-size: 14px; margin-bottom: 10px;">Pemeriksaan Admin</h4>
            <div style="display: flex; flex-direction: column; gap: 8px; margin-bottom: 14px; font-size: 13px;">
                <label style="display: flex; align-items: center; gap: 8px;">
                    <input type="checkbox" checked> Foto wajah penyewa sesuai dengan KTP
                </label>
                <label style="display: flex; align-items: center; gap: 8px;">
                    <input type="checkbox" checked> Nama pada SIM A sama dengan KTP
                </label>
                <label style="display: flex; align-items: center; gap: 8px;">
                    <input type="checkbox" checked> KTP &amp; SIM A jelas dan masih berlaku
                </label>
            </div>

            <div class="form-group">
                <label class="form-label">Catatan / Alasan Penolakan (Jika ditolak)</label>
                <input type="text" name="catatan_dokumen" class="form-control" value="<?php echo e($data['catatan_dokumen']); ?>" placeholder="Misal: Foto SIM A buram, mohon foto ulang">
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 16px;">
                <button type="submit" name="aksi_dokumen" value="tolak" class="btn btn-danger-outline" onclick="return confirm('Tolak dokumen penyewa ini?')">Tolak Dokumen</button>
                <button type="submit" name="aksi_dokumen" value="verifikasi" class="btn btn-primary">Verifikasi &amp; Konfirmasi</button>
            </div>

            <?php if ($data['status_pesanan'] == 'berjalan'): ?>
                <button type="submit" name="aksi_dokumen" value="selesaikan" class="btn btn-accent btn-block mt-12">Tandai Sewa Selesai</button>
            <?php endif; ?>
        </form>
    </div>
</div>

<?php admin_footer(); ?>
