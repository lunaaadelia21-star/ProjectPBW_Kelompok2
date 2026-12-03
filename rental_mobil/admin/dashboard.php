<?php
// Memuat fungsi bantuan dan mengecek apakah user yang login benar-benar admin.
require_once '../includes/functions.php';
wajib_admin();

// Menghitung total pendapatan dari semua pembayaran yang berstatus berhasil menggunakan SELECT SUM.
$res_pend = mysqli_query($conn, "SELECT COALESCE(SUM(jumlah_bayar), 0) AS total FROM pembayaran WHERE status_pembayaran = 'berhasil'");
$row_pend = mysqli_fetch_assoc($res_pend);
$total_pendapatan = (int)$row_pend['total'];

// Menghitung jumlah seluruh pesanan yang pernah masuk.
$res_ord = mysqli_query($conn, "SELECT COUNT(*) AS total FROM pesanan");
$row_ord = mysqli_fetch_assoc($res_ord);
$total_pesanan = (int)$row_ord['total'];

// Menghitung jumlah mobil berdasarkan masing-masing status (ready, disewa, perawatan).
$res_arm = mysqli_query($conn, "SELECT 
    COUNT(*) AS total,
    SUM(status = 'ready') AS ready_cnt,
    SUM(status = 'disewa') AS disewa_cnt,
    SUM(status = 'perawatan') AS perawatan_cnt
    FROM mobil");
$armada = mysqli_fetch_assoc($res_arm);
$total_mobil = max(1, (int)$armada['total']);

// Menghitung jumlah pesanan yang dokumennya masih menunggu pemeriksaan admin.
$res_ver = mysqli_query($conn, "SELECT COUNT(*) AS total FROM pesanan WHERE status_dokumen = 'menunggu_verifikasi' AND status_pesanan != 'dibatalkan'");
$row_ver = mysqli_fetch_assoc($res_ver);
$perlu_verifikasi = (int)$row_ver['total'];

// Menyiapkan wadah array pendapatan untuk 6 bulan terakhir lalu mengisinya dari tabel pembayaran.
$bulan_data = array();
$nama_bulan_id = array(
    '01' => 'Jan', '02' => 'Feb', '03' => 'Mar', '04' => 'Apr',
    '05' => 'Mei', '06' => 'Jun', '07' => 'Jul', '08' => 'Agu',
    '09' => 'Sep', '10' => 'Okt', '11' => 'Nov', '12' => 'Des'
);
for ($i = 5; $i >= 0; $i--) {
    $ym = date('Y-m', strtotime("-$i months"));
    $m_num = date('m', strtotime("-$i months"));
    $bulan_data[$ym] = array('label' => $nama_bulan_id[$m_num], 'total' => 0);
}

$res_chart = mysqli_query($conn, "SELECT DATE_FORMAT(tanggal_bayar, '%Y-%m') AS ym, SUM(jumlah_bayar) AS total 
                                  FROM pembayaran 
                                  WHERE status_pembayaran = 'berhasil' 
                                  AND tanggal_bayar >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) 
                                  GROUP BY ym");
while ($row = mysqli_fetch_assoc($res_chart)) {
    if (isset($bulan_data[$row['ym']])) {
        $bulan_data[$row['ym']]['total'] = (int)$row['total'];
    }
}

$max_chart = 1;
foreach ($bulan_data as $b) {
    if ($b['total'] > $max_chart) {
        $max_chart = $b['total'];
    }
}

// Mengambil 5 pesanan terbaru dengan menggabungkan tabel pesanan, users, dan mobil menggunakan JOIN.
$res_recent = mysqli_query($conn, "SELECT p.*, u.nama AS nama_user, m.nama_mobil 
                                   FROM pesanan p 
                                   JOIN users u ON p.user_id = u.id 
                                   JOIN mobil m ON p.mobil_id = m.id 
                                   ORDER BY p.created_at DESC LIMIT 5");

admin_header('Dashboard', 'dashboard');
?>

<!-- Kartu ringkasan angka utama (KPI) di bagian atas dashboard admin. -->
<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-label">Total Pendapatan</div>
        <div class="kpi-val"><?php echo rupiah_singkat($total_pendapatan); ?></div>
        <div class="kpi-sub"><?php echo rupiah($total_pendapatan); ?></div>
    </div>
    <div class="kpi-card amber">
        <div class="kpi-label">Total Pesanan</div>
        <div class="kpi-val"><?php echo $total_pesanan; ?></div>
        <div class="kpi-sub">Semua transaksi masuk</div>
    </div>
    <div class="kpi-card green">
        <div class="kpi-label">Kendaraan Ready</div>
        <div class="kpi-val"><?php echo (int)$armada['ready_cnt']; ?> / <?php echo (int)$armada['total']; ?></div>
        <div class="kpi-sub">Siap disewakan hari ini</div>
    </div>
    <div class="kpi-card red">
        <div class="kpi-label">Perlu Verifikasi</div>
        <div class="kpi-val"><?php echo $perlu_verifikasi; ?></div>
        <div class="kpi-sub">Menunggu cek KTP &amp; SIM</div>
    </div>
</div>

<!-- Grafik batang pendapatan 6 bulan terakhir dan ringkasan persentase status armada. -->
<div class="dashboard-mid">
    <div class="card">
        <h3 style="font-size: 16px; font-weight: 700; margin-bottom: 4px;">Pendapatan 6 Bulan Terakhir</h3>
        <p class="text-muted" style="font-size: 12px;">Berdasarkan pembayaran yang telah berhasil dikonfirmasi</p>

        <div class="bar-chart">
            <?php foreach ($bulan_data as $b): ?>
                <?php
                if ($b['total'] > 0) {
                    $tinggi = max(10, round(($b['total'] / $max_chart) * 130));
                    $label_angka = rupiah_singkat($b['total']);
                } else {
                    $tinggi = 6;
                    $label_angka = '0';
                }
                ?>
                <div class="bar-col">
                    <div class="bar-val"><?php echo $label_angka; ?></div>
                    <div class="bar-fill" style="height: <?php echo $tinggi; ?>px;"></div>
                    <div class="bar-lbl"><?php echo e($b['label']); ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="card">
        <h3 style="font-size: 16px; font-weight: 700; margin-bottom: 16px;">Status Armada</h3>

        <div class="progress-item">
            <div class="progress-head">
                <span>Ready (Tersedia)</span>
                <span><?php echo (int)$armada['ready_cnt']; ?> unit</span>
            </div>
            <div class="progress-track">
                <div class="progress-bar" style="width: <?php echo round(($armada['ready_cnt'] / $total_mobil) * 100); ?>%; background-color: #16A34A;"></div>
            </div>
        </div>

        <div class="progress-item">
            <div class="progress-head">
                <span>Sedang Disewa</span>
                <span><?php echo (int)$armada['disewa_cnt']; ?> unit</span>
            </div>
            <div class="progress-track">
                <div class="progress-bar" style="width: <?php echo round(($armada['disewa_cnt'] / $total_mobil) * 100); ?>%; background-color: #F59E0B;"></div>
            </div>
        </div>

        <div class="progress-item">
            <div class="progress-head">
                <span>Dalam Perawatan</span>
                <span><?php echo (int)$armada['perawatan_cnt']; ?> unit</span>
            </div>
            <div class="progress-track">
                <div class="progress-bar" style="width: <?php echo round(($armada['perawatan_cnt'] / $total_mobil) * 100); ?>%; background-color: #DC2626;"></div>
            </div>
        </div>

        <a href="kendaraan.php" class="btn btn-outline btn-sm btn-block mt-16">Kelola Kendaraan &rarr;</a>
    </div>
</div>

<!-- Tabel 5 transaksi pesanan terbaru beserta tombol menuju detail pesanan. -->
<div class="card">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
        <h3 style="font-size: 16px; font-weight: 700;">Pesanan Terbaru</h3>
        <a href="pesanan.php" style="font-size: 13px; font-weight: 600;">Lihat semua &rarr;</a>
    </div>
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
                <?php while ($row = mysqli_fetch_assoc($res_recent)): ?>
                    <tr>
                        <td><strong>#<?php echo e($row['kode_pesanan']); ?></strong></td>
                        <td><?php echo e($row['nama_user']); ?></td>
                        <td><?php echo e($row['nama_mobil']); ?></td>
                        <td><?php echo tanggal_indo($row['tanggal_mulai']); ?> - <?php echo tanggal_indo($row['tanggal_kembali']); ?></td>
                        <td><strong><?php echo rupiah($row['total_biaya']); ?></strong></td>
                        <td><?php echo badge_status_pesanan($row['status_pesanan']); ?></td>
                        <td><a href="detail_pesanan.php?id=<?php echo (int)$row['id']; ?>" class="btn btn-outline btn-sm">Detail</a></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php admin_footer(); ?>
