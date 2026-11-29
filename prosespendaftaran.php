
<?php
// =============================================
// PROSES PENDAFTARAN ANGGOTA
// PERPUSTAKAAN AL-KAUTSAR MAN 2 REMBANG
// =============================================

// Memulai session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Memanggil koneksi database
require_once __DIR__ . "/koneksi.php";

// Memastikan halaman menerima data dari formulir
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    die("Akses tidak diizinkan.");
}

// =============================================
// 1. MENGAMBIL DATA DARI FORMULIR
// =============================================

$nama = trim($_POST['nama'] ?? '');
$nomor_induk = trim($_POST['nomor_induk'] ?? '');
$email = trim($_POST['email'] ?? '');
$telepon = trim($_POST['telepon'] ?? '');
$tanggal_lahir = trim($_POST['tgl_lahir'] ?? '');
$jenis_kelamin = $_POST['jenis_kelamin'] ?? '';
$alamat = trim($_POST['alamat'] ?? '');
$kelas = $_POST['Kelas_unit'] ?? '';
$minat = $_POST['minat'] ?? [];

$password = $_POST['password'] ?? '';
$konfirmasi_password = $_POST['konfirmasi_password'] ?? '';

// =============================================
// 2. VALIDASI PERSETUJUAN
// =============================================

if (($_POST['setuju'] ?? '') !== 'ya') {
    die("Silakan menyetujui ketentuan pendaftaran.");
}

// =============================================
// 3. VALIDASI DATA WAJIB
// =============================================

if (
    $nama === '' ||
    $nomor_induk === '' ||
    $email === '' ||
    $tanggal_lahir === '' ||
    $jenis_kelamin === '' ||
    $kelas === '' ||
    $password === ''
) {
    die("Mohon lengkapi semua data yang wajib diisi.");
}

// =============================================
// 4. VALIDASI NOMOR ANGGOTA
// =============================================

if (!preg_match('/^[0-9]{8,18}$/', $nomor_induk)) {
    die("Nomor anggota harus terdiri dari 8 sampai 18 digit angka.");
}

// =============================================
// 5. VALIDASI EMAIL
// =============================================

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    die("Format email tidak valid.");
}

// =============================================
// 6. VALIDASI JENIS KELAMIN
// =============================================

if ($jenis_kelamin === 'L') {
    $jenis_kelamin = 'Laki-laki';
} elseif ($jenis_kelamin === 'P') {
    $jenis_kelamin = 'Perempuan';
} else {
    die("Pilihan jenis kelamin tidak valid.");
}

// =============================================
// 7. VALIDASI KELAS ATAU UNIT
// =============================================

$daftar_kelas = [
    'X-MIPA',
    'X-IPS',
    'X-Keagamaan',
    'X-Bahasa',
    'XI-MIPA',
    'XI-IPS',
    'XI-Keagamaan',
    'XI-Bahasa',
    'XII-MIPA',
    'XII-IPS',
    'XII-Keagamaan',
    'XII-Bahasa',
    'guru',
    'tendik'
];

if (!in_array($kelas, $daftar_kelas, true)) {
    die("Pilihan kelas atau unit tidak valid.");
}

// =============================================
// 8. VALIDASI PASSWORD
// =============================================

if (strlen($password) < 8) {
    die("Kata sandi minimal harus 8 karakter.");
}

if ($password !== $konfirmasi_password) {
    die("Konfirmasi kata sandi tidak sesuai.");
}

// =============================================
// 9. VALIDASI MINAT KOLEKSI
// =============================================

if (!is_array($minat)) {
    die("Pilihan minat koleksi tidak valid.");
}

$daftar_minat = [
    'Pelajaran',
    'Agama',
    'Sains',
    'Referensi',
    'Lainnya'
];

foreach ($minat as $pilihan) {
    if (!in_array($pilihan, $daftar_minat, true)) {
        die("Pilihan minat koleksi tidak valid.");
    }
}

$minat_koleksi = implode(", ", $minat);

// =============================================
// 10. MENG-HASH PASSWORD
// =============================================

$password_hash = password_hash($password, PASSWORD_DEFAULT);

// =============================================
// 11. MENENTUKAN STATUS ANGGOTA
// =============================================

$status_anggota = 'Aktif';

// =============================================
// 12. MEMERIKSA NOMOR DAN EMAIL DUPLIKAT
// =============================================

$cek = mysqli_prepare(
    $koneksi,
    "SELECT id_anggota
     FROM data_anggota
     WHERE nomor_anggota = ? OR email = ?
     LIMIT 1"
);

if (!$cek) {
    die("Gagal memeriksa data anggota: " .
        htmlspecialchars(mysqli_error($koneksi)));
}

mysqli_stmt_bind_param(
    $cek,
    "ss",
    $nomor_induk,
    $email
);

mysqli_stmt_execute($cek);
mysqli_stmt_store_result($cek);

if (mysqli_stmt_num_rows($cek) > 0) {
    mysqli_stmt_close($cek);
    mysqli_close($koneksi);
    die("Nomor anggota atau email sudah terdaftar. Silakan gunakan data lain.");
}

mysqli_stmt_close($cek);

// =============================================
// 13. MENYIMPAN DATA KE DATABASE
// =============================================

$query = "INSERT INTO data_anggota
(
    nama_anggota,
    nomor_anggota,
    kelas,
    alamat,
    email,
    tanggal_lahir,
    jenis_kelamin,
    telepon,
    minat_koleksi,
    password,
    status_anggota
)
VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

$stmt = mysqli_prepare($koneksi, $query);

if (!$stmt) {
    die("Gagal menyiapkan penyimpanan data: " .
        htmlspecialchars(mysqli_error($koneksi)));
}

mysqli_stmt_bind_param(
    $stmt,
    "sssssssssss",
    $nama,
    $nomor_induk,
    $kelas,
    $alamat,
    $email,
    $tanggal_lahir,
    $jenis_kelamin,
    $telepon,
    $minat_koleksi,
    $password_hash,
    $status_anggota
);

// =============================================
// 14. MENYIMPAN DAN MEMBUAT SESSION
// =============================================

if (mysqli_stmt_execute($stmt)) {

    $id_anggota = mysqli_insert_id($koneksi);

    $_SESSION['id_anggota'] = $id_anggota;
    $_SESSION['nama_anggota'] = $nama;

    mysqli_stmt_close($stmt);
    mysqli_close($koneksi);

    header("Location: dashboardpengguna.php");
    exit;

} else {

    echo "Pendaftaran gagal: " .
        htmlspecialchars(mysqli_stmt_error($stmt));

    mysqli_stmt_close($stmt);
    mysqli_close($koneksi);
}

?>
