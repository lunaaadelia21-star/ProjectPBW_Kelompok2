<?php
// Memuat fungsi bantuan dan membatasi akses hanya untuk admin.
require_once '../includes/functions.php';
wajib_admin();

$error = '';

// Proses menyimpan data mobil baru ketika tombol Simpan Kendaraan ditekan.
if (isset($_POST['simpan_kendaraan'])) {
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
    $status         = (isset($_POST['status']) && $_POST['status'] == 'perawatan') ? 'perawatan' : 'ready';

    // Validasi input wajib sebelum menyimpan ke database.
    if ($nama_mobil == '' || $plat_nomor == '' || $harga_per_hari <= 0) {
        $error = "Nama mobil, plat nomor, dan harga sewa wajib diisi dengan benar.";
    } else {
        // Mengecek apakah plat nomor sudah terdaftar di tabel mobil agar tidak duplikat.
        $plat_aman = mysqli_real_escape_string($conn, $plat_nomor);
        $cek_plat = mysqli_query($conn, "SELECT id FROM mobil WHERE plat_nomor = '$plat_aman'");

        if ($cek_plat && mysqli_num_rows($cek_plat) > 0) {
            $error = "Plat nomor sudah terdaftar di sistem.";
        } else {
            // Mengunggah hingga 4 foto mobil ke folder uploads/mobil.
            $up1 = upload_gambar('foto_utama', 'mobil', 'mobil1_');
            $up2 = upload_gambar('foto_2', 'mobil', 'mobil2_');
            $up3 = upload_gambar('foto_3', 'mobil', 'mobil3_');
            $up4 = upload_gambar('foto_4', 'mobil', 'mobil4_');

            $f1 = $up1['ok'] ? "'" . mysqli_real_escape_string($conn, $up1['path']) . "'" : "NULL";
            $f2 = $up2['ok'] ? "'" . mysqli_real_escape_string($conn, $up2['path']) . "'" : "NULL";
            $f3 = $up3['ok'] ? "'" . mysqli_real_escape_string($conn, $up3['path']) . "'" : "NULL";
            $f4 = $up4['ok'] ? "'" . mysqli_real_escape_string($conn, $up4['path']) . "'" : "NULL";

            $nama_aman   = mysqli_real_escape_string($conn, $nama_mobil);
            $merk_aman   = mysqli_real_escape_string($conn, $merk);
            $kat_aman    = mysqli_real_escape_string($conn, $kategori);
            $trans_aman  = mysqli_real_escape_string($conn, $transmisi);
            $bbm_aman    = mysqli_real_escape_string($conn, $bahan_bakar);
            $lokasi_aman = mysqli_real_escape_string($conn, $lokasi);
            $desk_aman   = mysqli_real_escape_string($conn, $deskripsi);

            // Menyimpan seluruh data kendaraan baru ke tabel mobil menggunakan INSERT.
            $sql = "INSERT INTO mobil (nama_mobil, merk, plat_nomor, kategori, tahun, kapasitas, transmisi, bahan_bakar, harga_per_hari, lokasi, deskripsi, status, foto_utama, foto_2, foto_3, foto_4)
                    VALUES ('$nama_aman', '$merk_aman', '$plat_aman', '$kat_aman', $tahun, $kapasitas, '$trans_aman', '$bbm_aman', $harga_per_hari, '$lokasi_aman', '$desk_aman', '$status', $f1, $f2, $f3, $f4)";

            // Jika berhasil disimpan, alihkan kembali ke halaman daftar kendaraan.
            if (mysqli_query($conn, $sql)) {
                set_flash('success', 'Kendaraan baru berhasil ditambahkan.');
                header("Location: kendaraan.php");
                exit();
            } else {
                $error = "Gagal menambahkan kendaraan: " . mysqli_error($conn);
            }
        }
    }
}

admin_header('Tambah Kendaraan', 'kendaraan');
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
    background-color: #F1F5F9;
    border: 1px dashed #CBD5E1;
    display: flex;
    align-items: center;
    justify-content: center;
}
.upload-preview img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
@media (max-width: 960px) {
    .detail-grid { grid-template-columns: 1fr; }
}
</style>

<?php if ($error != ''): ?>
    <div class="alert alert-danger mb-16"><?php echo e($error); ?></div>
<?php endif; ?>

<!-- Form input data kendaraan baru beserta upload foto kendaraan. -->
<form method="POST" action="" enctype="multipart/form-data">
    <div class="detail-grid">
        <div class="card">
            <h3 style="font-size: 16px; font-weight: 700; margin-bottom: 16px;">Informasi Kendaraan</h3>

            <div class="form-row-2">
                <div class="form-group">
                    <label class="form-label">Nama Mobil</label>
                    <input type="text" name="nama_mobil" class="form-control" placeholder="Contoh: Toyota Avanza Veloz" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Merk</label>
                    <input type="text" name="merk" class="form-control" placeholder="Contoh: Toyota" required>
                </div>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label class="form-label">Plat Nomor</label>
                    <input type="text" name="plat_nomor" class="form-control" placeholder="BE 1234 XX" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Kategori</label>
                    <select name="kategori" class="form-control">
                        <option value="MPV">MPV</option>
                        <option value="SUV">SUV</option>
                        <option value="Hatchback">Hatchback</option>
                        <option value="Sedan">Sedan</option>
                        <option value="City Car">City Car</option>
                    </select>
                </div>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label class="form-label">Tahun</label>
                    <input type="number" name="tahun" class="form-control" value="2024" min="2010" max="2030" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Transmisi</label>
                    <select name="transmisi" class="form-control">
                        <option value="Manual">Manual</option>
                        <option value="Automatic">Automatic</option>
                    </select>
                </div>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label class="form-label">Bahan Bakar</label>
                    <select name="bahan_bakar" class="form-control">
                        <option value="Bensin">Bensin</option>
                        <option value="Diesel">Diesel</option>
                        <option value="Hybrid">Hybrid</option>
                        <option value="Listrik">Listrik</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Kapasitas (Kursi)</label>
                    <input type="number" name="kapasitas" class="form-control" value="7" min="2" max="15" required>
                </div>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label class="form-label">Harga Sewa per Hari (Rp)</label>
                    <input type="number" name="harga_per_hari" class="form-control" placeholder="350000" min="50000" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Lokasi Pool</label>
                    <input type="text" name="lokasi" class="form-control" value="Bandar Lampung">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Deskripsi &amp; Fasilitas</label>
                <textarea name="deskripsi" class="form-control" rows="3" placeholder="Tulis spesifikasi tambahan atau kondisi kendaraan..."></textarea>
            </div>

            <div class="form-group">
                <label class="form-label">Status Awal</label>
                <div style="display: flex; gap: 12px;">
                    <label class="pay-method aktif" style="flex: 1; padding: 10px 14px; margin-bottom: 0;">
                        <span>Tersedia (Ready)</span>
                        <input type="radio" name="status" value="ready" onclick="pilihKartuRadio(this)" checked>
                    </label>
                    <label class="pay-method" style="flex: 1; padding: 10px 14px; margin-bottom: 0;">
                        <span>Dalam Perawatan</span>
                        <input type="radio" name="status" value="perawatan" onclick="pilihKartuRadio(this)">
                    </label>
                </div>
            </div>

            <div class="mt-24" style="display: flex; justify-content: flex-end; gap: 10px;">
                <a href="kendaraan.php" class="btn btn-outline">Batal</a>
                <button type="submit" name="simpan_kendaraan" class="btn btn-primary">Simpan Kendaraan</button>
            </div>
        </div>

        <div class="card">
            <h3 style="font-size: 16px; font-weight: 700; margin-bottom: 14px;">Foto Kendaraan</h3>

            <div class="upload-card mb-16">
                <div class="upload-preview" style="height: 180px;">
                    <img id="prev_m1" src="../assets/img/car-placeholder.svg" alt="Foto Utama">
                </div>
                <input type="file" name="foto_utama" id="inp_m1" accept="image/*" style="display: none;" onchange="previewGambar(this, 'prev_m1')">
                <label for="inp_m1" class="btn btn-primary btn-sm" style="cursor: pointer;">Unggah Foto Utama</label>
            </div>

            <div class="form-row-2">
                <div class="upload-card">
                    <div class="upload-preview" style="height: 90px;">
                        <img id="prev_m2" src="../assets/img/car-placeholder.svg" alt="Foto 2">
                    </div>
                    <input type="file" name="foto_2" id="inp_m2" accept="image/*" style="display: none;" onchange="previewGambar(this, 'prev_m2')">
                    <label for="inp_m2" class="btn btn-outline btn-sm" style="cursor: pointer;">Foto 2</label>
                </div>
                <div class="upload-card">
                    <div class="upload-preview" style="height: 90px;">
                        <img id="prev_m3" src="../assets/img/car-placeholder.svg" alt="Foto 3">
                    </div>
                    <input type="file" name="foto_3" id="inp_m3" accept="image/*" style="display: none;" onchange="previewGambar(this, 'prev_m3')">
                    <label for="inp_m3" class="btn btn-outline btn-sm" style="cursor: pointer;">Foto 3</label>
                </div>
            </div>
            <div class="upload-card mt-12">
                <div class="upload-preview" style="height: 90px;">
                    <img id="prev_m4" src="../assets/img/car-placeholder.svg" alt="Foto 4">
                </div>
                <input type="file" name="foto_4" id="inp_m4" accept="image/*" style="display: none;" onchange="previewGambar(this, 'prev_m4')">
                <label for="inp_m4" class="btn btn-outline btn-sm" style="cursor: pointer;">Foto 4 (Interior)</label>
            </div>
        </div>
    </div>
</form>

<?php admin_footer(); ?>
