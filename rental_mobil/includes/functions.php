<?php
// Memulai session jika belum aktif agar data login user bisa disimpan antar halaman.
if (session_id() == '') {
    session_start();
}

// Menghubungkan file fungsi ini dengan koneksi database dan template layout admin.
require_once dirname(__FILE__) . '/../config/koneksi.php';
require_once dirname(__FILE__) . '/layout_admin.php';

// Fungsi untuk mengamankan teks sebelum ditampilkan ke HTML agar terhindar dari serangan XSS.
function e($teks) {
    if ($teks === null) {
        return '';
    }
    return htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
}

// Format angka ke mata uang Rupiah
function rupiah($angka) {
    return "Rp " . number_format((float)$angka, 0, ',', '.');
}

// Format ringkas untuk dashboard admin (contoh: Rp 15,2 jt)
function rupiah_singkat($angka) {
    $angka = (float)$angka;
    if ($angka >= 1000000) {
        return "Rp " . number_format($angka / 1000000, 1, ',', '.') . " jt";
    }
    if ($angka >= 1000) {
        return "Rp " . number_format($angka / 1000, 0, ',', '.') . " rb";
    }
    return rupiah($angka);
}

// Format tanggal ke format Indonesia singkat (contoh: 20 Nov 2026)
function tanggal_indo($tanggal) {
    if (empty($tanggal)) {
        return "-";
    }
    $bulan = array(
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
    );
    $ts = strtotime($tanggal);
    if (!$ts) {
        return $tanggal;
    }
    $hari = date('d', $ts);
    $bln  = $bulan[(int)date('n', $ts)];
    $thn  = date('Y', $ts);
    return $hari . " " . $bln . " " . $thn;
}

// Mengecek apakah pengguna sudah login berdasarkan adanya user_id di session.
function sudah_login() {
    if (isset($_SESSION['user_id']) && $_SESSION['user_id'] != '') {
        return true;
    }
    return false;
}

// Membatasi halaman tertentu agar hanya bisa diakses pengguna yang sudah login, jika belum akan diarahkan ke halaman login.
function wajib_login($redirect_ke = 'auth.php') {
    if (!sudah_login()) {
        set_flash('warning', 'Silakan login terlebih dahulu untuk melanjutkan.');
        header("Location: " . $redirect_ke);
        exit();
    }
}

// Membatasi halaman panel admin agar hanya bisa dibuka oleh akun dengan role 'admin'.
function wajib_admin() {
    $role = isset($_SESSION['role']) ? $_SESSION['role'] : '';
    if (!sudah_login() || $role != 'admin') {
        set_flash('danger', 'Akses ditolak. Halaman ini khusus untuk Administrator.');
        header("Location: ../auth.php");
        exit();
    }
}

// Menyimpan pesan notifikasi sementara di session untuk ditampilkan setelah pindah halaman (redirect).
function set_flash($tipe, $pesan) {
    $_SESSION['flash'] = array(
        'tipe'  => $tipe,
        'pesan' => $pesan
    );
}

// Mengambil pesan notifikasi dari session lalu langsung menghapusnya agar tidak muncul dua kali.
function get_flash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// Fungsi untuk memproses upload file gambar (foto mobil, KTP, SIM, foto profil, dan bukti bayar).
function upload_gambar($nama_field, $folder, $prefix = 'file_', $maks_size = 3145728) {
    // Cek apakah user memilih file atau mengosongkan input file.
    if (!isset($_FILES[$nama_field]) || $_FILES[$nama_field]['error'] == 4) {
        return array('ok' => false, 'kosong' => true, 'path' => null, 'error' => 'Tidak ada file yang dipilih.');
    }

    // Pastikan proses upload ke folder sementara PHP berjalan tanpa error.
    if ($_FILES[$nama_field]['error'] != 0) {
        return array('ok' => false, 'kosong' => false, 'path' => null, 'error' => 'Terjadi kesalahan saat mengunggah file.');
    }

    // Batasi ukuran file maksimal 3 MB agar server tidak penuh oleh file terlalu besar.
    if ($_FILES[$nama_field]['size'] > $maks_size) {
        return array('ok' => false, 'kosong' => false, 'path' => null, 'error' => 'Ukuran file terlalu besar (maksimal 3 MB).');
    }

    // Validasi ekstensi file agar hanya gambar (jpg, jpeg, png, webp) yang boleh diupload.
    $ext = strtolower(pathinfo($_FILES[$nama_field]['name'], PATHINFO_EXTENSION));
    $ekstensi_diizinkan = array('jpg', 'jpeg', 'png', 'webp');

    if (!in_array($ext, $ekstensi_diizinkan)) {
        return array('ok' => false, 'kosong' => false, 'path' => null, 'error' => 'Format file tidak didukung. Gunakan JPG, PNG, atau WEBP.');
    }

    // Buat nama file baru yang unik memakai waktu dan angka acak supaya tidak menimpa file lama.
    $nama_baru = $prefix . time() . '_' . rand(100, 999) . '.' . $ext;
    $folder_tujuan = dirname(__FILE__) . '/../uploads/' . $folder . '/';
    if (!is_dir($folder_tujuan)) {
        mkdir($folder_tujuan, 0777, true);
    }

    // Pindahkan file dari folder sementara PHP ke folder uploads tujuan.
    $path_penuh = $folder_tujuan . $nama_baru;
    if (move_uploaded_file($_FILES[$nama_field]['tmp_name'], $path_penuh)) {
        return array('ok' => true, 'kosong' => false, 'path' => 'uploads/' . $folder . '/' . $nama_baru, 'error' => '');
    }

    return array('ok' => false, 'kosong' => false, 'path' => null, 'error' => 'Gagal menyimpan file ke server.');
}

// Membuat badge warna untuk menampilkan status ketersediaan mobil di halaman web.
function badge_status_mobil($status) {
    if ($status == 'ready') {
        return '<span class="badge badge-success">Ready</span>';
    } elseif ($status == 'disewa') {
        return '<span class="badge badge-warning">Sedang Disewa</span>';
    } else {
        return '<span class="badge badge-danger">Dalam Perawatan</span>';
    }
}

// Membuat badge warna untuk menampilkan status pesanan penyewa dan admin.
function badge_status_pesanan($status) {
    if ($status == 'menunggu_verifikasi') {
        return '<span class="badge badge-warning">Menunggu Verifikasi</span>';
    } elseif ($status == 'menunggu_bayar') {
        return '<span class="badge badge-warning">Menunggu Bayar</span>';
    } elseif ($status == 'dibayar') {
        return '<span class="badge badge-info">Dibayar</span>';
    } elseif ($status == 'berjalan') {
        return '<span class="badge badge-success">Sedang Berjalan</span>';
    } elseif ($status == 'selesai') {
        return '<span class="badge badge-gray">Selesai</span>';
    } elseif ($status == 'dibatalkan') {
        return '<span class="badge badge-danger">Dibatalkan</span>';
    } else {
        return '<span class="badge badge-gray">' . e($status) . '</span>';
    }
}

// Membuat kode pesanan unik (contoh: RN-0127) dengan melihat ID pesanan terakhir di database.
function generate_kode_pesanan($conn) {
    $sql = "SELECT id FROM pesanan ORDER BY id DESC LIMIT 1";
    $res = mysqli_query($conn, $sql);
    $last_id = 125;
    if ($res && mysqli_num_rows($res) > 0) {
        $row = mysqli_fetch_assoc($res);
        $last_id = 125 + (int)$row['id'];
    }
    return "RN-" . str_pad((string)($last_id + 1), 4, "0", STR_PAD_LEFT);
}

// Menyimpan catatan aktivitas baru ke tabel riwayat_pesanan agar timeline pesanan bisa dilacak.
function tambah_riwayat($conn, $pesanan_id, $judul, $keterangan = '') {
    $pid = (int)$pesanan_id;
    $j   = mysqli_real_escape_string($conn, $judul);
    $ket = mysqli_real_escape_string($conn, $keterangan);
    $sql = "INSERT INTO riwayat_pesanan (pesanan_id, judul, keterangan) VALUES ($pid, '$j', '$ket')";
    mysqli_query($conn, $sql);
}

// Mengambil URL foto mobil dengan fallback placeholder jika file tidak ada
function url_foto_mobil($path, $prefix_root = '') {
    if (!empty($path) && file_exists(dirname(__FILE__) . '/../' . $path)) {
        return $prefix_root . $path;
    }
    return $prefix_root . 'assets/img/car-placeholder.svg';
}

// Mengambil URL foto dokumen/profil dengan fallback
function url_foto_dokumen($path, $fallback = 'assets/img/doc-placeholder.svg', $prefix_root = '') {
    if (!empty($path) && file_exists(dirname(__FILE__) . '/../' . $path)) {
        return $prefix_root . $path;
    }
    return $prefix_root . $fallback;
}
?>
