-- ============================================================================
-- DATABASE SISTEM RENTAL MOBIL (RentCar)
-- Proyek Terintegrasi: Pemrograman Web Dasar & Praktikum Basis Data (Pertemuan 15 & 16)
-- DBMS: MySQL 8.0 | Engine: InnoDB
-- ============================================================================

-- ============================================================================
-- 1. DDL - CREATE TABLE (Primary Key & Foreign Key Options)
-- ============================================================================

-- Tabel 1: users (Menyimpan data akun penyewa, admin, dan status verifikasi KTP/SIM)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    no_hp VARCHAR(20) NOT NULL,
    nik VARCHAR(20) DEFAULT NULL,
    tanggal_lahir DATE DEFAULT NULL,
    alamat TEXT DEFAULT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    foto_profil VARCHAR(255) DEFAULT NULL,
    foto_ktp VARCHAR(255) DEFAULT NULL,
    foto_sim VARCHAR(255) DEFAULT NULL,
    status_ktp ENUM('belum', 'menunggu', 'terverifikasi', 'ditolak') NOT NULL DEFAULT 'belum',
    status_sim ENUM('belum', 'menunggu', 'terverifikasi', 'ditolak') NOT NULL DEFAULT 'belum',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel 2: mobil (Menyimpan data armada kendaraan, tarif per hari, status, dan path foto)
CREATE TABLE mobil (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_mobil VARCHAR(100) NOT NULL,
    merk VARCHAR(50) NOT NULL,
    plat_nomor VARCHAR(20) NOT NULL UNIQUE,
    kategori ENUM('MPV', 'SUV', 'Hatchback', 'Sedan', 'City Car') NOT NULL DEFAULT 'MPV',
    tahun INT NOT NULL,
    kapasitas INT NOT NULL DEFAULT 7,
    transmisi ENUM('Manual', 'Automatic') NOT NULL DEFAULT 'Manual',
    bahan_bakar ENUM('Bensin', 'Diesel', 'Hybrid', 'Listrik') NOT NULL DEFAULT 'Bensin',
    harga_per_hari INT NOT NULL,
    lokasi VARCHAR(100) NOT NULL DEFAULT 'Bandar Lampung',
    rating DECIMAL(2,1) NOT NULL DEFAULT 4.8,
    deskripsi TEXT DEFAULT NULL,
    status ENUM('ready', 'disewa', 'perawatan') NOT NULL DEFAULT 'ready',
    catatan_status TEXT DEFAULT NULL,
    foto_utama VARCHAR(255) DEFAULT NULL,
    foto_2 VARCHAR(255) DEFAULT NULL,
    foto_3 VARCHAR(255) DEFAULT NULL,
    foto_4 VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel 3: pesanan (Menyimpan transaksi sewa, terhubung ke tabel users dan mobil melalui Foreign Key)
CREATE TABLE pesanan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_pesanan VARCHAR(20) NOT NULL UNIQUE,
    user_id INT NOT NULL,
    mobil_id INT NOT NULL,
    tanggal_mulai DATE NOT NULL,
    tanggal_kembali DATE NOT NULL,
    durasi_hari INT NOT NULL,
    lokasi_ambil VARCHAR(150) NOT NULL,
    layanan_sopir ENUM('lepas_kunci', 'dengan_sopir') NOT NULL DEFAULT 'lepas_kunci',
    biaya_sewa INT NOT NULL,
    biaya_sopir INT NOT NULL DEFAULT 0,
    biaya_layanan INT NOT NULL DEFAULT 0,
    total_biaya INT NOT NULL,
    foto_penyewa VARCHAR(255) DEFAULT NULL,
    foto_ktp VARCHAR(255) DEFAULT NULL,
    foto_sim VARCHAR(255) DEFAULT NULL,
    status_dokumen ENUM('belum_upload', 'menunggu_verifikasi', 'terverifikasi', 'ditolak') NOT NULL DEFAULT 'belum_upload',
    catatan_dokumen TEXT DEFAULT NULL,
    status_pesanan ENUM('menunggu_verifikasi', 'menunggu_bayar', 'dibayar', 'berjalan', 'selesai', 'dibatalkan') NOT NULL DEFAULT 'menunggu_verifikasi',
    catatan_penyewa TEXT DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_pesanan_user FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_pesanan_mobil FOREIGN KEY (mobil_id) REFERENCES mobil(id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel 4: pembayaran (Menyimpan catatan pembayaran tiap pesanan serta admin yang memverifikasi)
CREATE TABLE pembayaran (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pesanan_id INT NOT NULL,
    metode_pembayaran ENUM('Transfer Bank / Virtual Account', 'QRIS', 'E-Wallet', 'Kartu Kredit / Debit', 'Tunai') NOT NULL,
    jumlah_bayar INT NOT NULL,
    kode_transaksi VARCHAR(50) NOT NULL,
    bukti_bayar VARCHAR(255) DEFAULT NULL,
    status_pembayaran ENUM('pending', 'berhasil', 'gagal') NOT NULL DEFAULT 'pending',
    alasan_gagal VARCHAR(255) DEFAULT NULL,
    batas_bayar DATETIME DEFAULT NULL,
    tanggal_bayar DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    diverifikasi_oleh INT DEFAULT NULL,
    CONSTRAINT fk_pembayaran_pesanan FOREIGN KEY (pesanan_id) REFERENCES pesanan(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_pembayaran_admin FOREIGN KEY (diverifikasi_oleh) REFERENCES users(id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel 5: riwayat_pesanan (Menyimpan jejak aktivitas dari pesanan dibuat sampai selesai/dibatalkan)
CREATE TABLE riwayat_pesanan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pesanan_id INT NOT NULL,
    judul VARCHAR(100) NOT NULL,
    keterangan VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_riwayat_pesanan FOREIGN KEY (pesanan_id) REFERENCES pesanan(id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================================
-- 2. DDL - ALTER TABLE (Penambahan Kolom & Index untuk Optimasi Query)
-- ============================================================================

-- Menambahkan kolom catatan verifikasi pada tabel users serta index untuk mempercepat pencarian status.
ALTER TABLE users
    ADD COLUMN catatan_verifikasi VARCHAR(255) DEFAULT NULL AFTER status_sim;

ALTER TABLE mobil
    ADD INDEX idx_mobil_status_kategori (status, kategori);

ALTER TABLE pesanan
    ADD INDEX idx_pesanan_status (status_pesanan, status_dokumen);

-- ============================================================================
-- 3. STORED FUNCTION (Sesuai Ketentuan UAP Praktikum Basis Data)
-- ============================================================================

DELIMITER //

-- Function 1: Menghitung selisih hari antara tanggal mulai dan tanggal kembali (minimal dihitung 1 hari).
CREATE FUNCTION hitung_durasi_hari(p_tgl_mulai DATE, p_tgl_kembali DATE)
RETURNS INT
DETERMINISTIC
NO SQL
BEGIN
    DECLARE v_selisih INT;
    SET v_selisih = DATEDIFF(p_tgl_kembali, p_tgl_mulai);
    IF v_selisih IS NULL OR v_selisih < 1 THEN
        RETURN 1;
    END IF;
    RETURN v_selisih;
END //

-- Function 2: Menghitung total biaya sewa dari harga harian dikali durasi, ditambah Rp150.000/hari jika memakai sopir.
CREATE FUNCTION hitung_total_sewa(p_harga_per_hari INT, p_durasi INT, p_layanan VARCHAR(20))
RETURNS INT
DETERMINISTIC
NO SQL
BEGIN
    DECLARE v_biaya_sewa INT;
    DECLARE v_biaya_sopir INT DEFAULT 0;

    SET v_biaya_sewa = p_harga_per_hari * p_durasi;
    IF p_layanan = 'dengan_sopir' THEN
        SET v_biaya_sopir = p_durasi * 150000;
    END IF;

    RETURN v_biaya_sewa + v_biaya_sopir;
END //

-- Function 3: Menghitung total pendapatan (omzet) sebuah mobil dari tabel pesanan yang tidak dibatalkan.
CREATE FUNCTION total_pendapatan_mobil(p_mobil_id INT)
RETURNS INT
DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_total INT DEFAULT 0;
    SELECT COALESCE(SUM(total_biaya), 0) INTO v_total
    FROM pesanan
    WHERE mobil_id = p_mobil_id AND status_pesanan <> 'dibatalkan';
    RETURN v_total;
END //

DELIMITER ;

-- ============================================================================
-- 4. DML - INSERT (Data Awal / Seed Data)
-- Password demo: admin123 (admin@rentcar.id) & user123 (andi@rentcar.id)
-- ============================================================================

-- Memasukkan data akun awal untuk uji coba login admin dan penyewa.
INSERT INTO users (id, nama, email, no_hp, nik, tanggal_lahir, alamat, password, role, status_ktp, status_sim) VALUES
(1, 'Admin Utama', 'admin@rentcar.id', '081100001111', '1871010101900001', '1992-05-12', 'Kantor Pusat RentCar, Jl. ZA Pagar Alam No. 12, Bandar Lampung', '$2y$10$LAvT4stH6kgK/ETTNwPfgeMMg1T60XwHOtXh2rdLaHQ0eadB2M9hS', 'admin', 'terverifikasi', 'terverifikasi'),
(2, 'Andi Saputra', 'andi@rentcar.id', '081234567890', '1871021508990003', '1999-08-15', 'Jl. Teuku Umar No. 45, Kedaton, Bandar Lampung', '$2y$10$YNXfiSSpTQ2RGa/G7DYD1ubJCQ4Q9zqF5m9fCS4.FKgOaQw48uu.W', 'user', 'menunggu', 'menunggu'),
(3, 'Lutfi Hakim', 'lutfi@rentcar.id', '081298765432', '1871032004980002', '1998-04-20', 'Jl. Antasari No. 18, Sukabumi, Bandar Lampung', '$2y$10$YNXfiSSpTQ2RGa/G7DYD1ubJCQ4Q9zqF5m9fCS4.FKgOaQw48uu.W', 'user', 'terverifikasi', 'terverifikasi'),
(4, 'Diah Ningsih', 'diah@rentcar.id', '085277889900', '1871041111000004', '2000-11-11', 'Jl. Way Halim Permai Blok B2, Bandar Lampung', '$2y$10$YNXfiSSpTQ2RGa/G7DYD1ubJCQ4Q9zqF5m9fCS4.FKgOaQw48uu.W', 'user', 'terverifikasi', 'terverifikasi'),
(5, 'Arief Perdana', 'arief@rentcar.id', '082144556677', '1871050507970005', '1997-07-05', 'Jl. Raden Intan No. 88, Tanjung Karang, Bandar Lampung', '$2y$10$YNXfiSSpTQ2RGa/G7DYD1ubJCQ4Q9zqF5m9fCS4.FKgOaQw48uu.W', 'user', 'terverifikasi', 'terverifikasi');

-- Memasukkan 8 data mobil awal beserta status dan foto masing-masing unit.
INSERT INTO mobil (id, nama_mobil, merk, plat_nomor, kategori, tahun, kapasitas, transmisi, bahan_bakar, harga_per_hari, lokasi, rating, deskripsi, status, foto_utama) VALUES
(1, 'Toyota Avanza', 'Toyota', 'BE 1234 AB', 'MPV', 2023, 7, 'Manual', 'Bensin', 350000, 'Bandar Lampung', 4.9, 'MPV keluarga paling populer, irit bahan bakar, kabin luas dengan AC double blower dan bagasi lega untuk perjalanan dalam maupun luar kota.', 'ready', 'uploads/mobil/avanza.jpg'),
(2, 'Toyota Innova Reborn', 'Toyota', 'BE 2345 CD', 'MPV', 2023, 7, 'Automatic', 'Diesel', 500000, 'Bandar Lampung', 4.9, 'Kenyamanan kelas premium untuk perjalanan bisnis dan keluarga. Suspensi empuk, mesin diesel bertenaga, dan interior mewah.', 'disewa', 'uploads/mobil/innova.jpg'),
(3, 'Toyota Fortuner', 'Toyota', 'BE 3456 EF', 'SUV', 2023, 7, 'Automatic', 'Diesel', 850000, 'Bandar Lampung', 4.9, 'SUV gagah dan tangguh di segala medan, cocok untuk perjalanan jarak jauh maupun tamu VIP.', 'disewa', 'uploads/mobil/fortuner.jpg'),
(4, 'Mitsubishi Pajero Sport', 'Mitsubishi', 'BE 4567 GH', 'SUV', 2024, 7, 'Automatic', 'Diesel', 900000, 'Bandar Lampung', 4.8, 'SUV modern dengan fitur keselamatan lengkap, sunroof, dan kenyamanan berkendara maksimal.', 'ready', 'uploads/mobil/pajero.jpg'),
(5, 'Honda Brio RS', 'Honda', 'BE 5678 IJ', 'Hatchback', 2023, 5, 'Automatic', 'Bensin', 300000, 'Bandar Lampung', 4.8, 'City car lincah dan sangat hemat bahan bakar, sangat pas untuk mobilitas harian di dalam kota.', 'ready', 'uploads/mobil/brio.jpg'),
(6, 'Mitsubishi Xpander', 'Mitsubishi', 'BE 6789 KL', 'MPV', 2023, 7, 'Automatic', 'Bensin', 400000, 'Bandar Lampung', 4.8, 'Desain stylish dengan peredaman kabin terbaik di kelasnya, nyaman untuk perjalanan keluarga.', 'ready', 'uploads/mobil/xpander.jpg'),
(7, 'Daihatsu Ayla', 'Daihatsu', 'BE 7890 MN', 'City Car', 2022, 5, 'Manual', 'Bensin', 250000, 'Bandar Lampung', 4.7, 'Mobil kompak ekonomis dengan biaya sewa paling terjangkau untuk kebutuhan harian.', 'perawatan', 'uploads/mobil/ayla.jpg'),
(8, 'Daihatsu Xenia', 'Daihatsu', 'BE 8901 OP', 'MPV', 2023, 7, 'Manual', 'Bensin', 330000, 'Bandar Lampung', 4.8, 'MPV keluarga tangguh dan ekonomis dengan kabin luas, nyaman untuk perjalanan jarak jauh bersama keluarga.', 'ready', 'uploads/mobil/xenia.jpg');

-- Memasukkan contoh data pesanan untuk keperluan riwayat dan grafik laporan.
INSERT INTO pesanan (id, kode_pesanan, user_id, mobil_id, tanggal_mulai, tanggal_kembali, durasi_hari, lokasi_ambil, layanan_sopir, biaya_sewa, biaya_sopir, biaya_layanan, total_biaya, status_dokumen, status_pesanan, created_at) VALUES
(1, 'RN-0121', 5, 1, DATE_SUB(CURDATE(), INTERVAL 140 DAY), DATE_SUB(CURDATE(), INTERVAL 135 DAY), 5, 'Kantor Pusat Bandar Lampung', 'lepas_kunci', 1750000, 0, 0, 1750000, 'terverifikasi', 'selesai', DATE_SUB(NOW(), INTERVAL 142 DAY)),
(2, 'RN-0122', 4, 6, DATE_SUB(CURDATE(), INTERVAL 110 DAY), DATE_SUB(CURDATE(), INTERVAL 104 DAY), 6, 'Bandara Radin Inten II', 'dengan_sopir', 2400000, 900000, 0, 3300000, 'terverifikasi', 'selesai', DATE_SUB(NOW(), INTERVAL 112 DAY)),
(3, 'RN-0123', 3, 4, DATE_SUB(CURDATE(), INTERVAL 78 DAY), DATE_SUB(CURDATE(), INTERVAL 73 DAY), 5, 'Kantor Pusat Bandar Lampung', 'lepas_kunci', 4500000, 0, 0, 4500000, 'terverifikasi', 'selesai', DATE_SUB(NOW(), INTERVAL 80 DAY)),
(4, 'RN-0124', 5, 5, DATE_SUB(CURDATE(), INTERVAL 45 DAY), DATE_SUB(CURDATE(), INTERVAL 40 DAY), 5, 'Stasiun Tanjung Karang', 'lepas_kunci', 1500000, 0, 0, 1500000, 'terverifikasi', 'selesai', DATE_SUB(NOW(), INTERVAL 46 DAY)),
(5, 'RN-0125', 3, 3, DATE_SUB(CURDATE(), INTERVAL 1 DAY), DATE_ADD(CURDATE(), INTERVAL 2 DAY), 3, 'Kantor Pusat Bandar Lampung', 'lepas_kunci', 2550000, 0, 0, 2550000, 'terverifikasi', 'berjalan', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(6, 'RN-0126', 2, 2, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 3 DAY), 3, 'Kantor Pusat Bandar Lampung', 'lepas_kunci', 1500000, 0, 0, 1500000, 'menunggu_verifikasi', 'dibayar', NOW());

-- Memasukkan contoh data pembayaran yang terhubung ke data pesanan awal.
INSERT INTO pembayaran (pesanan_id, metode_pembayaran, jumlah_bayar, kode_transaksi, status_pembayaran, tanggal_bayar, diverifikasi_oleh) VALUES
(1, 'Transfer Bank / Virtual Account', 1750000, 'TRX-20260701', 'berhasil', DATE_SUB(NOW(), INTERVAL 142 DAY), 1),
(2, 'QRIS', 3300000, 'TRX-20260805', 'berhasil', DATE_SUB(NOW(), INTERVAL 112 DAY), 1),
(3, 'Transfer Bank / Virtual Account', 4500000, 'TRX-20260908', 'berhasil', DATE_SUB(NOW(), INTERVAL 80 DAY), 1),
(4, 'E-Wallet', 1500000, 'TRX-20261010', 'berhasil', DATE_SUB(NOW(), INTERVAL 46 DAY), 1),
(5, 'Transfer Bank / Virtual Account', 2550000, 'TRX-20261123', 'berhasil', DATE_SUB(NOW(), INTERVAL 2 DAY), 1),
(6, 'Transfer Bank / Virtual Account', 1500000, 'TRX-20261125', 'berhasil', NOW(), NULL);

-- Memasukkan contoh catatan timeline aktivitas untuk pesanan yang sedang berjalan.
INSERT INTO riwayat_pesanan (pesanan_id, judul, keterangan, created_at) VALUES
(6, 'Pesanan Dibuat', 'Penyewa membuat pesanan untuk Toyota Innova Reborn (3 hari)', DATE_SUB(NOW(), INTERVAL 1 HOUR)),
(6, 'Dokumen Diunggah', 'Foto Penyewa, KTP, dan SIM A telah diunggah oleh penyewa', DATE_SUB(NOW(), INTERVAL 45 MINUTE)),
(6, 'Pembayaran Diterima', 'Pembayaran via Transfer Bank / Virtual Account sebesar Rp 1.500.000 berhasil', DATE_SUB(NOW(), INTERVAL 30 MINUTE));

-- ============================================================================
-- 5. CONTOH QUERY SQL UNTUK LAPORAN UAP BASIS DATA (SELECT, WHERE, ORDER BY, JOIN, FUNCTION)
-- ============================================================================
/*
-- A. SELECT + WHERE + ORDER BY:
SELECT nama_mobil, plat_nomor, kategori, harga_per_hari, status
FROM mobil
WHERE status = 'ready'
ORDER BY harga_per_hari ASC;

-- B. JOIN Multi-Tabel:
SELECT p.kode_pesanan, u.nama AS nama_penyewa, m.nama_mobil, pb.metode_pembayaran, p.total_biaya, p.status_pesanan
FROM pesanan p
JOIN users u ON p.user_id = u.id
JOIN mobil m ON p.mobil_id = m.id
LEFT JOIN pembayaran pb ON pb.pesanan_id = p.id
ORDER BY p.created_at DESC;

-- C. Eksekusi STORED FUNCTION:
SELECT hitung_durasi_hari('2026-11-27', '2026-11-30') AS durasi_hari;
SELECT hitung_total_sewa(350000, 3, 'dengan_sopir') AS total_sewa_dengan_sopir;
SELECT nama_mobil, total_pendapatan_mobil(id) AS total_omzet FROM mobil ORDER BY total_omzet DESC;

-- D. DML UPDATE & DELETE:
UPDATE mobil SET status = 'ready', catatan_status = 'Selesai servis rutin' WHERE id = 7;
DELETE FROM riwayat_pesanan WHERE id = 999;
*/
