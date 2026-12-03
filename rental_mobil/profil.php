<?php
// Memuat fungsi bantuan dan mewajibkan pengguna sudah login untuk membuka halaman profil.
require_once 'includes/functions.php';
wajib_login();

$halaman_aktif = 'profil';
$judul_halaman = 'Profil User - RentCar';
$user_id = (int)$_SESSION['user_id'];

// Proses menyimpan perubahan data pribadi dan upload foto profil/KTP/SIM.
if (isset($_POST['simpan_profil'])) {
    $nama   = isset($_POST['nama']) ? trim($_POST['nama']) : '';
    $no_hp  = isset($_POST['no_hp']) ? trim($_POST['no_hp']) : '';
    $nik    = isset($_POST['nik']) ? trim($_POST['nik']) : '';
    $tgl_lh = isset($_POST['tanggal_lahir']) ? trim($_POST['tanggal_lahir']) : '';
    $alamat = isset($_POST['alamat']) ? trim($_POST['alamat']) : '';

    // Validasi bahwa nama dan nomor HP tidak boleh kosong.
    if ($nama == '' || $no_hp == '') {
        set_flash('danger', 'Nama lengkap dan No. HP wajib diisi.');
    } else {
        // Memperbarui data biodata user di tabel users menggunakan query UPDATE.
        $nama_aman   = mysqli_real_escape_string($conn, $nama);
        $hp_aman     = mysqli_real_escape_string($conn, $no_hp);
        $nik_aman    = mysqli_real_escape_string($conn, $nik);
        $alamat_aman = mysqli_real_escape_string($conn, $alamat);
        $tgl_sql     = ($tgl_lh != '') ? "'" . mysqli_real_escape_string($conn, $tgl_lh) . "'" : "NULL";

        $sql_up = "UPDATE users SET nama = '$nama_aman', no_hp = '$hp_aman', nik = '$nik_aman', tanggal_lahir = $tgl_sql, alamat = '$alamat_aman' WHERE id = $user_id";
        mysqli_query($conn, $sql_up);

        // Memperbarui nama di session agar tampilan nama di navbar langsung ikut berubah.
        $_SESSION['nama'] = $nama;

        // Jika ada foto profil baru yang diunggah, simpan ke folder uploads/profil dan perbarui kolom foto_profil.
        $up_profil = upload_gambar('foto_profil', 'profil', 'avatar_');
        if ($up_profil['ok']) {
            $p_path = mysqli_real_escape_string($conn, $up_profil['path']);
            mysqli_query($conn, "UPDATE users SET foto_profil = '$p_path' WHERE id = $user_id");
        }

        // Jika ada foto KTP baru, simpan dan ubah status_ktp menjadi 'menunggu' verifikasi admin.
        $up_ktp = upload_gambar('foto_ktp', 'dokumen', 'ktp_');
        if ($up_ktp['ok']) {
            $k_path = mysqli_real_escape_string($conn, $up_ktp['path']);
            mysqli_query($conn, "UPDATE users SET foto_ktp = '$k_path', status_ktp = 'menunggu' WHERE id = $user_id");
        }

        // Jika ada foto SIM A baru, simpan dan ubah status_sim menjadi 'menunggu' verifikasi admin.
        $up_sim = upload_gambar('foto_sim', 'dokumen', 'sim_');
        if ($up_sim['ok']) {
            $s_path = mysqli_real_escape_string($conn, $up_sim['path']);
            mysqli_query($conn, "UPDATE users SET foto_sim = '$s_path', status_sim = 'menunggu' WHERE id = $user_id");
        }

        set_flash('success', 'Data profil berhasil diperbarui.');
        header("Location: profil.php");
        exit();
    }
}

// Proses menghapus foto profil dengan mengosongkan kolom foto_profil di database.
if (isset($_POST['hapus_foto'])) {
    mysqli_query($conn, "UPDATE users SET foto_profil = NULL WHERE id = $user_id");
    set_flash('success', 'Foto profil telah dihapus.');
    header("Location: profil.php");
    exit();
}

// Proses mengganti password akun dari modal Ganti Password.
if (isset($_POST['ganti_password'])) {
    $pw_lama = isset($_POST['password_lama']) ? $_POST['password_lama'] : '';
    $pw_baru = isset($_POST['password_baru']) ? $_POST['password_baru'] : '';
    $pw_konf = isset($_POST['konfirmasi_password']) ? $_POST['konfirmasi_password'] : '';

    // Mengambil hash password saat ini lalu mencocokkan password lama dengan password_verify().
    $res_pw = mysqli_query($conn, "SELECT password FROM users WHERE id = $user_id");
    $row_pw = mysqli_fetch_assoc($res_pw);

    if (!password_verify($pw_lama, $row_pw['password'])) {
        set_flash('danger', 'Password lama tidak sesuai.');
    } elseif (strlen($pw_baru) < 6) {
        set_flash('danger', 'Password baru minimal 6 karakter.');
    } elseif ($pw_baru != $pw_konf) {
        set_flash('danger', 'Konfirmasi password baru tidak cocok.');
    } else {
        // Mengacak password baru dengan password_hash() lalu menyimpannya ke database.
        $hash_baru = mysqli_real_escape_string($conn, password_hash($pw_baru, PASSWORD_BCRYPT));
        mysqli_query($conn, "UPDATE users SET password = '$hash_baru' WHERE id = $user_id");
        set_flash('success', 'Password berhasil diubah.');
    }
    header("Location: profil.php");
    exit();
}

// Mengambil seluruh data user yang sedang login untuk mengisi nilai awal form profil.
$res_user = mysqli_query($conn, "SELECT * FROM users WHERE id = $user_id LIMIT 1");
$user = mysqli_fetch_assoc($res_user);

include 'includes/header_user.php';
?>
<style>
.profil-grid {
    display: grid;
    grid-template-columns: 300px 1fr;
    gap: 24px;
    align-items: start;
}
.avatar-lg {
    width: 100px;
    height: 100px;
    border-radius: 50%;
    object-fit: cover;
    margin: 0 auto 12px;
    border: 3px solid #EFF6FF;
}
@media (max-width: 960px) {
    .profil-grid { grid-template-columns: 1fr; }
}
</style>

<section class="section" style="padding-top: 32px;">
    <div class="container">
        <div class="mb-24">
            <h1 class="section-title">Profil User</h1>
            <p class="section-sub">Kelola data pribadi, dokumen identitas, dan keamanan akun Anda.</p>
        </div>

        <form method="POST" action="" enctype="multipart/form-data">
            <div class="profil-grid">
                <div class="card text-center">
                    <img id="prev_avatar" src="<?php echo e(url_foto_dokumen($user['foto_profil'], 'assets/img/avatar-placeholder.svg')); ?>" alt="Avatar" class="avatar-lg">
                    <h3 style="font-size: 18px;"><?php echo e($user['nama']); ?></h3>
                    <p class="text-muted" style="font-size: 13px; margin-bottom: 10px;"><?php echo e($user['email']); ?></p>

                    <?php if ($user['status_ktp'] == 'terverifikasi' && $user['status_sim'] == 'terverifikasi'): ?>
                        <span class="badge badge-success mb-16">Terverifikasi</span>
                    <?php else: ?>
                        <span class="badge badge-warning mb-16">Menunggu Verifikasi Dokumen</span>
                    <?php endif; ?>

                    <input type="file" name="foto_profil" id="inp_avatar" accept="image/*" style="display: none;" onchange="previewGambar(this, 'prev_avatar')">
                    <label for="inp_avatar" class="btn btn-outline btn-sm btn-block mb-12" style="cursor: pointer;">Ubah Foto</label>

                    <button type="submit" name="hapus_foto" class="btn btn-danger-outline btn-sm btn-block mb-16" onclick="return confirm('Hapus foto profil?')">Hapus Foto</button>

                    <hr style="border: none; border-top: 1px solid #E2E8F0; margin: 12px 0;">
                    <button type="button" class="btn btn-outline btn-sm btn-block" onclick="bukaModal('modalPassword')">Ganti Password</button>
                </div>

                <div class="card">
                    <h3 style="font-size: 16px; font-weight: 700; margin-bottom: 14px;">Data Pribadi</h3>
                    <div class="form-row-2">
                        <div class="form-group">
                            <label class="form-label">Nama Lengkap</label>
                            <input type="text" name="nama" class="form-control" value="<?php echo e($user['nama']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">No. HP</label>
                            <input type="text" name="no_hp" class="form-control" value="<?php echo e($user['no_hp']); ?>" required>
                        </div>
                    </div>

                    <div class="form-row-2">
                        <div class="form-group">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" value="<?php echo e($user['email']); ?>" disabled style="background-color: #F1F5F9;">
                        </div>
                        <div class="form-group">
                            <label class="form-label">NIK (16 Digit)</label>
                            <input type="text" name="nik" class="form-control" value="<?php echo e($user['nik']); ?>" placeholder="Masukkan 16 digit NIK">
                        </div>
                    </div>

                    <div class="form-row-2">
                        <div class="form-group">
                            <label class="form-label">Tanggal Lahir</label>
                            <input type="date" name="tanggal_lahir" class="form-control" value="<?php echo e($user['tanggal_lahir']); ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Alamat Lengkap</label>
                            <input type="text" name="alamat" class="form-control" value="<?php echo e($user['alamat']); ?>" placeholder="Masukkan alamat lengkap">
                        </div>
                    </div>

                    <h3 style="font-size: 16px; font-weight: 700; margin: 18px 0 12px;">Dokumen Identitas</h3>
                    <div class="form-row-2">
                        <div class="card" style="padding: 14px; background-color: #F8FAFC;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                                <strong>KTP</strong>
                                <span class="badge <?php echo ($user['status_ktp'] == 'terverifikasi') ? 'badge-success' : 'badge-warning'; ?>"><?php echo e(ucfirst($user['status_ktp'])); ?></span>
                            </div>
                            <input type="file" name="foto_ktp" class="form-control" accept="image/*" style="padding: 6px; font-size: 12px;">
                            <?php if (!empty($user['foto_ktp'])): ?>
                                <a href="<?php echo e($user['foto_ktp']); ?>" target="_blank" style="display: inline-block; margin-top: 8px; font-size: 12px;">Lihat Dokumen &rarr;</a>
                            <?php endif; ?>
                        </div>

                        <div class="card" style="padding: 14px; background-color: #F8FAFC;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                                <strong>SIM A</strong>
                                <span class="badge <?php echo ($user['status_sim'] == 'terverifikasi') ? 'badge-success' : 'badge-warning'; ?>"><?php echo e(ucfirst($user['status_sim'])); ?></span>
                            </div>
                            <input type="file" name="foto_sim" class="form-control" accept="image/*" style="padding: 6px; font-size: 12px;">
                            <?php if (!empty($user['foto_sim'])): ?>
                                <a href="<?php echo e($user['foto_sim']); ?>" target="_blank" style="display: inline-block; margin-top: 8px; font-size: 12px;">Lihat Dokumen &rarr;</a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="mt-24" style="display: flex; justify-content: flex-end; gap: 10px;">
                        <a href="profil.php" class="btn btn-outline">Batal</a>
                        <button type="submit" name="simpan_profil" class="btn btn-primary">Simpan</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</section>

<!-- Modal pop-up untuk mengubah password akun pengguna. -->
<div class="modal-backdrop" id="modalPassword">
    <div class="modal-box">
        <div class="modal-header">
            <h3>Ganti Password</h3>
            <button type="button" class="modal-close" onclick="tutupModal('modalPassword')">&times;</button>
        </div>
        <form method="POST" action="">
            <div class="form-group">
                <label class="form-label">Password Lama</label>
                <input type="password" name="password_lama" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">Password Baru</label>
                <input type="password" name="password_baru" class="form-control" placeholder="Minimal 6 karakter" required>
            </div>
            <div class="form-group">
                <label class="form-label">Konfirmasi Password Baru</label>
                <input type="password" name="konfirmasi_password" class="form-control" required>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 16px;">
                <button type="button" class="btn btn-outline" onclick="tutupModal('modalPassword')">Batal</button>
                <button type="submit" name="ganti_password" class="btn btn-primary">Simpan Password</button>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer_user.php'; ?>
