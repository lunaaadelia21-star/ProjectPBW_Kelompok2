<?php
// Memuat fungsi bantuan dan membatasi akses export laporan hanya untuk admin.
require_once '../includes/functions.php';
wajib_admin();

// Mengambil filter periode dari URL untuk menentukan rentang data laporan yang diekspor.
$periode = isset($_GET['periode']) ? $_GET['periode'] : 'semua';
$where = "1=1";
if ($periode == 'bulan_ini') {
    $where .= " AND MONTH(p.created_at) = MONTH(CURDATE()) AND YEAR(p.created_at) = YEAR(CURDATE())";
}

// Mengambil seluruh data transaksi pesanan beserta info pelanggan, mobil, dan pembayarannya untuk dimasukkan ke file CSV.
$sql = "SELECT p.kode_pesanan, u.nama AS pelanggan, m.nama_mobil, m.plat_nomor, m.kategori, 
        p.tanggal_mulai, p.tanggal_kembali, p.durasi_hari, p.total_biaya, p.status_pesanan, 
        COALESCE(pb.metode_pembayaran, '-') AS metode, COALESCE(pb.status_pembayaran, '-') AS status_bayar
        FROM pesanan p 
        JOIN users u ON p.user_id = u.id 
        JOIN mobil m ON p.mobil_id = m.id 
        LEFT JOIN pembayaran pb ON pb.pesanan_id = p.id 
        WHERE $where 
        ORDER BY p.created_at DESC";
$res = mysqli_query($conn, $sql);

// Mengatur header HTTP agar browser mengunduh output sebagai file CSV (bisa dibuka langsung di Excel).
$filename = "laporan_rental_rentcar_" . date('Ymd_His') . ".csv";
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');
// BOM UTF-8 agar tulisan terbaca rapi di Microsoft Excel
fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

// Menulis baris judul kolom lalu menuliskan setiap baris data pesanan ke dalam file CSV.
fputcsv($output, array('Kode Pesanan', 'Pelanggan', 'Mobil', 'Plat Nomor', 'Kategori', 'Tanggal Mulai', 'Tanggal Kembali', 'Durasi (Hari)', 'Total Biaya (Rp)', 'Status Pesanan', 'Metode Pembayaran', 'Status Pembayaran'));

while ($row = mysqli_fetch_assoc($res)) {
    fputcsv($output, array(
        $row['kode_pesanan'],
        $row['pelanggan'],
        $row['nama_mobil'],
        $row['plat_nomor'],
        $row['kategori'],
        $row['tanggal_mulai'],
        $row['tanggal_kembali'],
        $row['durasi_hari'],
        $row['total_biaya'],
        $row['status_pesanan'],
        $row['metode'],
        $row['status_bayar']
    ));
}
fclose($output);
exit();
?>
