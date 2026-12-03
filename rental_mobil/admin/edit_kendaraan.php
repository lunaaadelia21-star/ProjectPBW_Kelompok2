<?php
// Memuat fungsi bantuan dan memastikan halaman ini hanya dibuka oleh admin.
require_once '../includes/functions.php';
wajib_admin();

// Mengambil data mobil yang akan diedit berdasarkan ID dari parameter URL (?id=...).
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$res = mysqli_query($conn, "SELECT * FROM mobil WHERE id = $id LIMIT 1");
$mobil = ($res) ? mysqli_fetch_assoc($res) : null;

if (!$mobil) {
    set_flash('danger', 'Kendaraan tidak ditemukan.');
    header("Location: kendaraan.php");
    exit();
}

$error = '';

// Proses menyimpan perubahan data mobil ketika tombol Simpan Perubahan ditekan.
if (isset($_POST['update_kendaraan'])) {
    $nama_mobil     = isset($_POST['nama_mobil']) ? trim($_POST['nama_mobil']) : '';
    $merk           = isset($_POST['merk']) ? trim($_POST['merk']) : '';
    $plat_nomor     = isset($_POST['plat_nomor']) ? strtoupper(trim($_POST['plat_nomor'])) : '';
    $kategori       = isset($_POST['kategori']) ? $_POST['kategori'] : 'MPV';
    $tahun          = isset($_POST['tahun']) ? (int)$_POST['tahun'] : (int)date('Y');
    $transmisi      = isset($_POST['transmisi']) ? $_POST['transmisi'] : 'Manual';
    $bahan_bakar    = isset($_POST['bahan_bakar']) ? $_POST['bahan_bakar'] : 'Bensin';
    $kapasitas      = isset($_POST['kapasitas']) ? (int)$_POST['kapasitas'] : 7;
    $harga_per_hari = isset($_POST['harga_per_hari']) ? (int)$_POST['harga_per_hari'] : 0;
    $lokasi         = isset($_POST['lokasi']) ? trim($_POST['lokasi']) : 'Bandar Lampung';
    $deskripsi      = isset($_POST['deskripsi']) ? trim($_POST['deskripsi']) : '';

    // Mempertahankan foto lama jika admin tidak mengunggah foto pengganti.
    $f1 = $mobil['foto_utama'];
    $f2 = $mobil['foto_2'];
    $f3 = $mobil['foto_3'];
    $f4 = $mobil['foto_4'];

    $up1 = upload_gambar('foto_utama', 'mobil', 'mobil1_'); if ($up1['ok']) $f1 = $up1['path'];
    $up2 = upload_gambar('foto_2', 'mobil', 'mobil2_');     if ($up2['ok']) $f2 = $up2['path'];
    $up3 = upload_gambar('foto_3', 'mobil', 'mobil3_');     if ($up3['ok']) $f3 = $up3['path'];
    $up4 = upload_gambar('foto_4', 'mobil', 'mobil4_');     if ($up4['ok']) $f4 = $up4['path'];

    $nama_aman   = mysqli_real_escape_string($conn, $nama_mobil);
    $merk_aman   = mysqli_real_escape_string($conn, $merk);
    $plat_aman   = mysqli_real_escape_string($conn, $plat_nomor);
    $kat_aman    = mysqli_real_escape_string($conn, $kategori);
    $trans_aman  = mysqli_real_escape_string($conn, $transmisi);
    $bbm_aman    = mysqli_real_escape_string($conn, $bahan_bakar);
    $lokasi_aman = mysqli_real_escape_string($conn, $lokasi);
    $desk_aman   = mysqli_real_escape_string($conn, $deskripsi);

    $f1_sql = !empty($f1) ? "'" . mysqli_real_escape_string($conn, $f1) . "'" : "NULL";
    $f2_sql = !empty($f2) ? "'" . mysqli_real_escape_string($conn, $f2) . "'" : "NULL";
    $f3_sql = !empty($f3) ? "'" . mysqli_real_escape_string($conn, $f3) . "'" : "NULL";
    $f4_sql = !empty($f4) ? "'" . mysqli_real_escape_string($conn, $f4) . "'" : "NULL";

    // Memperbarui data kendaraan di tabel mobil menggunakan query UPDATE.
    $sql_up = "UPDATE mobil SET 
               nama_mobil = '$nama_aman', merk = '$merk_aman', plat_nomor = '$plat_aman',
               kategori = '$kat_aman', tahun = $tahun, kapasitas = $kapasitas,
               transmisi = '$trans_aman', bahan_bakar = '$bbm_aman', harga_per_hari = $harga_per_hari,
               lokasi = '$lokasi_aman', deskripsi = '$desk_aman',
               foto_utama = $f1_sql, foto_2 = $f2_sql, foto_3 = $f3_sql, foto_4 = $f4_sql
               WHERE id = $id";

    if (mysqli_query($conn, $sql_up)) {
        set_flash('success', 'Data kendaraan berhasil diperbarui.');
        header("Location: kendaraan.php");
        exit();
    } else {
        $error = "Gagal memperbarui data: " . mysqli_error($conn);
    }
}

admin_header('Edit Kendaraan', 'kendaraan');
?>
<style>
.detail-grid {
    display: grid;
    grid-template-columns: 1.4fr 1fr;
    gap: 24px;
    align-items: start;
}
.upload-card {
    background-color: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 12px;
    padding: 14px;
    text-align: center;
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.upload-preview {
    border-radius: 8px;
    overflow: hidden;
    background-color: #000000;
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

<?php if ($error != ''): ?>
    <div class="alert alert-danger mb-16"><?php echo e($error); ?></div>
<?php endif; ?>

<form method="POST" action="" enctype="multipart/form-data">
    <div class="detail-grid">
        <div class="card">
            <h3 style="font-size: 16px; font-weight: 700; margin-bottom: 16px;">Edit Informasi Kendaraan</h3>

            <div class="form-row-2">
                <div class="form-group">
                    <label class="form-label">Nama Mobil</label>
                    <input type="text" name="nama_mobil" class="form-control" value="<?php echo e($mobil['nama_mobil']); ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Merk</label>
                    <input type="text" name="merk" class="form-control" value="<?php echo e($mobil['merk']); ?>" required>
                </div>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label class="form-label">Plat Nomor</label>
                    <input type="text" name="plat_nomor" class="form-control" value="<?php echo e($mobil['plat_nomor']); ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Kategori</label>
                    <select name="kategori" class="form-control">
                        <?php foreach (array('MPV', 'SUV', 'Hatchback', 'Sedan', 'City Car') as $k): ?>
                            <option value="<?php echo e($k); ?>" <?php echo ($mobil['kategori'] == $k) ? 'selected' : ''; ?>><?php echo e($k); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label class="form-label">Tahun</label>
                    <input type="number" name="tahun" class="form-control" value="<?php echo (int)$mobil['tahun']; ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Transmisi</label>
                    <select name="transmisi" class="form-control">
                        <option value="Manual" <?php echo ($mobil['transmisi'] == 'Manual') ? 'selected' : ''; ?>>Manual</option>
                        <option value="Automatic" <?php echo ($mobil['transmisi'] == 'Automatic') ? 'selected' : ''; ?>>Automatic</option>
                    </select>
                </div>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label class="form-label">Bahan Bakar</label>
                    <select name="bahan_bakar" class="form-control">
                        <?php foreach (array('Bensin', 'Diesel', 'Hybrid', 'Listrik') as $b): ?>
                            <option value="<?php echo e($b); ?>" <?php echo ($mobil['bahan_bakar'] == $b) ? 'selected' : ''; ?>><?php echo e($b); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Kapasitas (Kursi)</label>
                    <input type="number" name="kapasitas" class="form-control" value="<?php echo (int)$mobil['kapasitas']; ?>" required>
                </div>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label class="form-label">Harga Sewa per Hari (Rp)</label>
                    <input type="number" name="harga_per_hari" class="form-control" value="<?php echo (int)$mobil['harga_per_hari']; ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Lokasi Pool</label>
                    <input type="text" name="lokasi" class="form-control" value="<?php echo e($mobil['lokasi']); ?>">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Deskripsi &amp; Fasilitas</label>
                <textarea name="deskripsi" class="form-control" rows="3"><?php echo e($mobil['deskripsi']); ?></textarea>
            </div>

            <div class="mt-24" style="display: flex; justify-content: flex-end; gap: 10px;">
                <a href="kendaraan.php" class="btn btn-outline">Batal</a>
                <button type="submit" name="update_kendaraan" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </div>

        <div class="card">
            <h3 style="font-size: 16px; font-weight: 700; margin-bottom: 14px;">Foto Kendaraan</h3>
            <div class="upload-card mb-16">
                <div class="upload-preview" style="height: 180px;">
                    <img id="prev_e1" src="<?php echo e(url_foto_mobil($mobil['foto_utama'], '../')); ?>" alt="">
                </div>
                <input type="file" name="foto_utama" id="inp_e1" accept="image/*" style="display: none;" onchange="previewGambar(this, 'prev_e1')">
                <label for="inp_e1" class="btn btn-primary btn-sm" style="cursor: pointer;">Ganti Foto Utama</label>
            </div>
            <div class="form-row-2">
                <div class="upload-card">
                    <div class="upload-preview" style="height: 90px;">
                        <img id="prev_e2" src="<?php echo e(url_foto_mobil($mobil['foto_2'], '../')); ?>" alt="">
                    </div>
                    <input type="file" name="foto_2" id="inp_e2" accept="image/*" style="display: none;" onchange="previewGambar(this, 'prev_e2')">
                    <label for="inp_e2" class="btn btn-outline btn-sm" style="cursor: pointer;">Ganti Foto 2</label>
                </div>
                <div class="upload-card">
                    <div class="upload-preview" style="height: 90px;">
                        <img id="prev_e3" src="<?php echo e(url_foto_mobil($mobil['foto_3'], '../')); ?>" alt="">
                    </div>
                    <input type="file" name="foto_3" id="inp_e3" accept="image/*" style="display: none;" onchange="previewGambar(this, 'prev_e3')">
                    <label for="inp_e3" class="btn btn-outline btn-sm" style="cursor: pointer;">Ganti Foto 3</label>
                </div>
            </div>
        </div>
    </div>
</form>

<?php admin_footer(); ?>
