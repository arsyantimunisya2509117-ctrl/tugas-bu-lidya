
<?php
// =============================================
// PROSES LOGIN PENGGUNA
// PERPUSTAKAAN AL-KAUTSAR MAN 2 REMBANG
// =============================================

session_start();
require_once __DIR__ . "/koneksi.php";

// =============================================
// 1. MEMERIKSA PENGIRIMAN FORMULIR
// =============================================

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: loginpengguna.php");
    exit;
}

// =============================================
// 2. MENGAMBIL DATA LOGIN
// =============================================

$nomor_anggota = trim($_POST['nomor_anggota'] ?? '');
$password = $_POST['password'] ?? '';

// =============================================
// 3. VALIDASI DATA KOSONG
// =============================================

if ($nomor_anggota === '' || $password === '') {
    die("Nomor anggota dan kata sandi wajib diisi.");
}

// =============================================
// 4. MENCARI DATA ANGGOTA
// =============================================

$query = mysqli_prepare(
    $koneksi,
    "SELECT id_anggota, nama_anggota, password, status_anggota
     FROM data_anggota
     WHERE nomor_anggota = ?
     LIMIT 1"
);

if (!$query) {
    die("Gagal menyiapkan proses login: " .
        htmlspecialchars(mysqli_error($koneksi)));
}

mysqli_stmt_bind_param($query, "s", $nomor_anggota);
mysqli_stmt_execute($query);

$result = mysqli_stmt_get_result($query);
$anggota = mysqli_fetch_assoc($result);

// =============================================
// 5. MEMERIKSA PASSWORD DAN STATUS ANGGOTA
// =============================================

if (
    $anggota &&
    password_verify($password, $anggota['password'])
) {

    if ($anggota['status_anggota'] !== 'Aktif') {
        mysqli_stmt_close($query);
        mysqli_close($koneksi);
        die("Akun anggota tidak aktif. Silakan hubungi petugas perpustakaan.");
    }

    // Membuat session anggota
    session_regenerate_id(true);

    $_SESSION['id_anggota'] = $anggota['id_anggota'];
    $_SESSION['nama_anggota'] = $anggota['nama_anggota'];

    mysqli_stmt_close($query);
    mysqli_close($koneksi);

    // Mengarahkan ke dashboard pengguna
    header("Location: dashboardpengguna.php");
    exit;

} else {

    mysqli_stmt_close($query);
    mysqli_close($koneksi);

    echo "<script>
        alert('Nomor anggota atau kata sandi salah!');
        window.location='loginpengguna.php';
    </script>";
    exit;
}
?>
