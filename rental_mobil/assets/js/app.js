// Script JavaScript dasar untuk interaksi halaman RentCar

// Membuka jendela pop-up (modal) dengan menambahkan class 'open' agar tampil di layar.
function bukaModal(id) {
    var modal = document.getElementById(id);
    if (modal) {
        modal.classList.add('open');
    }
}

// Menutup jendela pop-up (modal) dengan menghapus class 'open'.
function tutupModal(id) {
    var modal = document.getElementById(id);
    if (modal) {
        modal.classList.remove('open');
    }
}

// Menutup modal jika klik area gelap di luar kotak modal
document.addEventListener('click', function (e) {
    if (e.target.className && e.target.className.indexOf('modal-backdrop') !== -1) {
        e.target.classList.remove('open');
    }
});

// Mengganti tab aktif dan menampilkan panel konten yang sesuai (dipakai di Login/Daftar dan Detail Pesanan Admin).
function gantiTab(tabAktif, grupId) {
    var container = document.getElementById(grupId);
    if (!container) {
        return;
    }

    var tombol = container.querySelectorAll('.tab-btn');
    for (var i = 0; i < tombol.length; i++) {
        if (tombol[i].getAttribute('data-tab') === tabAktif) {
            tombol[i].classList.add('active');
        } else {
            tombol[i].classList.remove('active');
        }
    }

    var konten = document.querySelectorAll('[data-tab-panel="' + grupId + '"]');
    for (var j = 0; j < konten.length; j++) {
        if (konten[j].getAttribute('data-panel') === tabAktif) {
            konten[j].style.display = 'block';
        } else {
            konten[j].style.display = 'none';
        }
    }
}

// Menampilkan preview gambar langsung di halaman sebelum form upload dikirim ke server.
function previewGambar(input, imgId) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function (e) {
            var img = document.getElementById(imgId);
            if (img) {
                img.src = e.target.result;
            }
        };
        reader.readAsDataURL(input.files[0]);
    }
}

// Mengganti foto utama pada galeri detail mobil
function gantiFotoGaleri(src, el) {
    var utama = document.getElementById('foto-utama-galeri');
    if (utama) {
        utama.src = src;
    }

    var thumbs = document.querySelectorAll('.gallery-thumb');
    for (var i = 0; i < thumbs.length; i++) {
        thumbs[i].classList.remove('active');
    }

    if (el) {
        el.classList.add('active');
    }
}

// Memberi warna sorotan pada kartu pilihan radio yang sedang dipilih (metode bayar dan status kendaraan).
function pilihKartuRadio(radioEl) {
    var nama = radioEl.name;
    var semuaRadio = document.querySelectorAll('input[name="' + nama + '"]');
    for (var i = 0; i < semuaRadio.length; i++) {
        var kartu = semuaRadio[i].parentElement;
        if (semuaRadio[i].checked) {
            kartu.classList.add('aktif');
        } else {
            kartu.classList.remove('aktif');
        }
    }
}

// Menghitung estimasi durasi hari, biaya sewa, biaya sopir, dan total biaya secara otomatis saat tanggal atau layanan diubah.
function hitungTotalSewa() {
    var tglMulai = document.getElementById('tanggal_mulai');
    var tglKembali = document.getElementById('tanggal_kembali');
    var sopir = document.getElementById('layanan_sopir');
    var hargaEl = document.getElementById('harga_per_hari');

    if (!tglMulai || !tglKembali || !hargaEl) {
        return;
    }

    var hargaPerHari = parseInt(hargaEl.value, 10) || 0;
    var d1 = new Date(tglMulai.value);
    var d2 = new Date(tglKembali.value);
    var durasi = 1;

    if (!isNaN(d1.getTime()) && !isNaN(d2.getTime()) && d2 > d1) {
        var selisih = d2 - d1;
        durasi = Math.ceil(selisih / (1000 * 60 * 60 * 24));
    }

    var biayaSewa = durasi * hargaPerHari;
    var biayaSopir = 0;
    if (sopir && sopir.value === 'dengan_sopir') {
        biayaSopir = durasi * 150000;
    }
    var total = biayaSewa + biayaSopir;

    var outDurasi = document.getElementById('teks_durasi');
    var outSewa = document.getElementById('teks_biaya_sewa');
    var outSopir = document.getElementById('teks_biaya_sopir');
    var outTotal = document.getElementById('teks_total');

    if (outDurasi) outDurasi.textContent = durasi + ' hari';
    if (outSewa) outSewa.textContent = 'Rp ' + biayaSewa.toLocaleString('id-ID');
    if (outSopir) outSopir.textContent = 'Rp ' + biayaSopir.toLocaleString('id-ID');
    if (outTotal) outTotal.textContent = 'Rp ' + total.toLocaleString('id-ID');
}

// Mengisi data mobil yang dipilih ke dalam modal Ubah Status Kendaraan dan mengunci tombol simpan jika masih ada pesanan aktif.
function bukaModalStatus(id, nama, plat, statusSekarang, catatan, pesananAktifId, kodePesanan) {
    document.getElementById('modal_mobil_id').value = id;
    document.getElementById('modal_nama_mobil').textContent = nama + ' (' + plat + ')';
    document.getElementById('modal_catatan_status').value = catatan || '';

    var warningBox = document.getElementById('modal_warning_disewa');
    var chkSelesai = document.getElementById('modal_selesaikan_pesanan');
    var linkPesanan = document.getElementById('modal_link_pesanan');
    var teksKode = document.getElementById('modal_kode_pesanan');
    var radioReady = document.getElementById('status_ready');
    var radioPerawatan = document.getElementById('status_perawatan');
    var btnSimpan = document.getElementById('btn_simpan_status');

    if (chkSelesai) {
        chkSelesai.checked = false;
    }

    if (pesananAktifId && pesananAktifId > 0) {
        warningBox.style.display = 'flex';
        if (teksKode) teksKode.textContent = '#' + kodePesanan;
        if (linkPesanan) linkPesanan.href = 'detail_pesanan.php?id=' + pesananAktifId;
        if (btnSimpan) btnSimpan.disabled = true;
    } else {
        warningBox.style.display = 'none';
        if (btnSimpan) btnSimpan.disabled = false;
    }

    if (statusSekarang === 'perawatan') {
        radioPerawatan.checked = true;
        pilihKartuRadio(radioPerawatan);
    } else {
        radioReady.checked = true;
        pilihKartuRadio(radioReady);
    }

    bukaModal('modalStatusKendaraan');
}

// Aktifkan tombol simpan hanya jika admin mencentang konfirmasi penyelesaian pesanan aktif
function cekKonfirmasiStatus() {
    var chkSelesai = document.getElementById('modal_selesaikan_pesanan');
    var btnSimpan = document.getElementById('btn_simpan_status');
    if (chkSelesai && btnSimpan) {
        btnSimpan.disabled = !chkSelesai.checked;
    }
}
