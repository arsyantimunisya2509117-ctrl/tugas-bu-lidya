
<?php
// =============================================
// KONEKSI DATABASE
// PERPUSTAKAAN AL-KAUTSAR MAN 2 REMBANG
// =============================================

// Konfigurasi database
$host = "localhost";
$user = "root";
$password = "";
$database = "db_glam_alkautsar";

// Membuat koneksi ke database
$koneksi = mysqli_connect(
    $host,
    $user,
    $password,
    $database
);

// Memeriksa koneksi database
if (!$koneksi) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// Mengatur karakter agar mendukung UTF-8
mysqli_set_charset($koneksi, "utf8mb4");

?>
