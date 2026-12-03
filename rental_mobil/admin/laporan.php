<?php
// Memuat fungsi bantuan dan mewajibkan akses sebagai admin.
require_once '../includes/functions.php';
wajib_admin();

// Mengambil filter periode laporan (semua waktu atau bulan ini saja).
$periode = isset($_GET['periode']) ? $_GET['periode'] : 'semua';
$where_bayar = "status_pembayaran = 'berhasil'";

if ($periode == 'bulan_ini') {
    $where_bayar .= " AND MONTH(tanggal_bayar) = MONTH(CURDATE()) AND YEAR(tanggal_bayar) = YEAR(CURDATE())";
}

// Menghitung ringkasan angka laporan: total pendapatan, jumlah transaksi, jumlah pelanggan, dan persentase unit disewa.
$row_pend = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(jumlah_bayar),0) AS t FROM pembayaran WHERE $where_bayar"));
$total_pendapatan = (int)$row_pend['t'];

$row_trx = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM pembayaran WHERE $where_bayar"));
$total_transaksi = (int)$row_trx['c'];

$row_plg = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM users WHERE role = 'user'"));
$pelanggan_baru = (int)$row_plg['c'];

$row_mt = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM mobil"));
$mobil_total = max(1, (int)$row_mt['c']);

$row_md = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM mobil WHERE status = 'disewa'"));
$mobil_disewa = (int)$row_md['c'];
$okupansi = round(($mobil_disewa / $mobil_total) * 100);

// Data grafik pendapatan bulanan
$res_grafik = mysqli_query($conn, "SELECT DATE_FORMAT(tanggal_bayar, '%b %Y') AS bln, SUM(jumlah_bayar) AS total 
                                   FROM pembayaran WHERE status_pembayaran = 'berhasil' 
                                   GROUP BY DATE_FORMAT(tanggal_bayar, '%Y-%m'), bln 
                                   ORDER BY DATE_FORMAT(tanggal_bayar, '%Y-%m') ASC LIMIT 8");
$grafik = array();
$max_g = 1;
while ($r = mysqli_fetch_assoc($res_grafik)) {
    $grafik[] = $r;
    if ((int)$r['total'] > $max_g) {
        $max_g = (int)$r['total'];
    }
}

// Memanggil Stored Function MySQL total_pendapatan_mobil(m.id) untuk menghitung omzet per kendaraan.
// Utilisasi per Kendaraan menggunakan Stored Function MySQL: total_pendapatan_mobil(m.id)
$res_util = mysqli_query($conn, "SELECT m.nama_mobil, COUNT(p.id) AS jml_sewa, total_pendapatan_mobil(m.id) AS omzet 
                                 FROM mobil m 
                                 LEFT JOIN pesanan p ON p.mobil_id = m.id AND p.status_pesanan != 'dibatalkan' 
                                 GROUP BY m.id 
                                 ORDER BY omzet DESC");
$util_list = array();
$max_u = 1;
while ($r = mysqli_fetch_assoc($res_util)) {
    $util_list[] = $r;
    if ((int)$r['omzet'] > $max_u) {
        $max_u = (int)$r['omzet'];
    }
}

// Pendapatan per kategori kendaraan
$res_kat = mysqli_query($conn, "SELECT m.kategori, COALESCE(SUM(p.total_biaya),0) AS omzet 
                                FROM mobil m 
                                LEFT JOIN pesanan p ON p.mobil_id = m.id AND p.status_pesanan != 'dibatalkan' 
                                GROUP BY m.kategori 
                                ORDER BY omzet DESC");
$kat_list = array();
$max_k = 1;
while ($r = mysqli_fetch_assoc($res_kat)) {
    $kat_list[] = $r;
    if ((int)$r['omzet'] > $max_k) {
        $max_k = (int)$r['omzet'];
    }
}

admin_header('Laporan & Analitik', 'laporan');
?>

<!-- Baris filter periode beserta tombol cetak PDF dan export Excel (CSV). -->
<div class="filter-bar no-print">
    <form method="GET" action="laporan.php" style="display: flex; gap: 10px; align-items: center;">
        <label class="fw-bold" style="font-size: 13px;">Periode:</label>
        <select name="periode" class="form-control" style="width: 180px; padding: 7px 12px;" onchange="this.form.submit()">
            <option value="semua" <?php echo ($periode == 'semua') ? 'selected' : ''; ?>>Semua Periode</option>
            <option value="bulan_ini" <?php echo ($periode == 'bulan_ini') ? 'selected' : ''; ?>>Bulan Ini (<?php echo date('M Y'); ?>)</option>
        </select>
    </form>

    <div style="display: flex; gap: 10px;">
        <button type="button" onclick="window.print()" class="btn btn-outline btn-sm">Export PDF / Cetak</button>
        <a href="export_laporan.php?periode=<?php echo e($periode); ?>" class="btn btn-primary btn-sm">Export Excel (CSV)</a>
    </div>
</div>

<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-label">Total Pendapatan</div>
        <div class="kpi-val"><?php echo rupiah_singkat($total_pendapatan); ?></div>
        <div class="kpi-sub"><?php echo rupiah($total_pendapatan); ?></div>
    </div>
    <div class="kpi-card amber">
        <div class="kpi-label">Total Transaksi</div>
        <div class="kpi-val"><?php echo $total_transaksi; ?></div>
        <div class="kpi-sub">Pembayaran berhasil</div>
    </div>
    <div class="kpi-card green">
        <div class="kpi-label">Tingkat Okupansi</div>
        <div class="kpi-val"><?php echo $okupansi; ?>%</div>
        <div class="kpi-sub"><?php echo $mobil_disewa; ?> dari <?php echo $mobil_total; ?> unit sedang disewa</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Pelanggan Terdaftar</div>
        <div class="kpi-val"><?php echo $pelanggan_baru; ?></div>
        <div class="kpi-sub">Akun penyewa aktif</div>
    </div>
</div>

<div class="dashboard-mid">
    <div class="card">
        <h3 style="font-size: 16px; font-weight: 700; margin-bottom: 6px;">Tren Pendapatan Bulanan</h3>
        <p class="text-muted" style="font-size: 12px;">Akumulasi transaksi sukses per bulan</p>
        <div class="bar-chart">
            <?php foreach ($grafik as $g): ?>
                <?php $h = max(10, round(((int)$g['total'] / $max_g) * 130)); ?>
                <div class="bar-col">
                    <div class="bar-val"><?php echo rupiah_singkat($g['total']); ?></div>
                    <div class="bar-fill" style="height: <?php echo $h; ?>px;"></div>
                    <div class="bar-lbl"><?php echo e($g['bln']); ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="card">
        <h3 style="font-size: 16px; font-weight: 700; margin-bottom: 16px;">Utilisasi per Kendaraan</h3>
        <?php foreach ($util_list as $u): ?>
            <?php $pct = round(((int)$u['omzet'] / $max_u) * 100); ?>
            <div class="progress-item">
                <div class="progress-head">
                    <span><?php echo e($u['nama_mobil']); ?> (<?php echo (int)$u['jml_sewa']; ?>x)</span>
                    <span><?php echo rupiah_singkat($u['omzet']); ?></span>
                </div>
                <div class="progress-track">
                    <div class="progress-bar" style="width: <?php echo $pct; ?>%;"></div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="card">
    <h3 style="font-size: 16px; font-weight: 700; margin-bottom: 16px;">Pendapatan per Kategori Kendaraan</h3>
    <?php foreach ($kat_list as $k): ?>
        <?php $pct = round(((int)$k['omzet'] / $max_k) * 100); ?>
        <div class="progress-item">
            <div class="progress-head">
                <span><?php echo e($k['kategori']); ?></span>
                <span><?php echo rupiah($k['omzet']); ?></span>
            </div>
            <div class="progress-track">
                <div class="progress-bar" style="width: <?php echo $pct; ?>%; background-color: #0F3D9E;"></div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php admin_footer(); ?>
