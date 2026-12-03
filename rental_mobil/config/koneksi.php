<?php

// Menyiapkan data koneksi ke server database MySQL lokal (Laragon).
$host     = "localhost";
$user     = "root";
$password = "";
$database = "rental_agent";

// Membuka koneksi ke database MySQL menggunakan fungsi mysqli_connect.
$conn = mysqli_connect($host, $user, $password, $database);

// Jika koneksi gagal, hentikan program dan tampilkan pesan error.
if (!$conn) {
    die("Koneksi ke database gagal: " . mysqli_connect_error());
}

// Mengatur format karakter ke utf8mb4 agar semua teks dan simbol tersimpan dengan benar.
mysqli_set_charset($conn, "utf8mb4");

?>