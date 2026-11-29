
<?php
// =============================================
// DETAIL KOLEKSI PENGGUNA
// PERPUSTAKAAN AL-KAUTSAR MAN 2 REMBANG
// =============================================

// Memulai session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Memastikan pengguna sudah login
if (!isset($_SESSION['id_anggota'])) {
    header("Location: loginpengguna.php");
    exit;
}

// Mengambil nama anggota
$nama_anggota = htmlspecialchars(
    $_SESSION['nama_anggota'] ?? 'Anggota',
    ENT_QUOTES,
    'UTF-8'
);

// Menghubungkan ke database
require_once __DIR__ . "/koneksi.php";

// =============================================
// 1. MENGAMBIL ID BUKU DARI URL
// =============================================

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// Mendukung parameter id_buku
if ($id <= 0 && isset($_GET['id_buku'])) {
    $id = (int) $_GET['id_buku'];
}

// Memastikan ID buku valid
if ($id <= 0) {
    header("Location: dashboardpengguna.php#katalog");
    exit;
}

// =============================================
// 2. MENGAMBIL DATA BUKU DARI DATABASE
// =============================================

$query = "SELECT * FROM data_buku WHERE id_buku = ?";

$stmt = mysqli_prepare($koneksi, $query);

if (!$stmt) {
    die("Terjadi kesalahan saat menyiapkan data buku.");
}

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$buku = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

// Jika buku tidak ditemukan
if (!$buku) {
    header("Location: dashboardpengguna.php#katalog");
    exit;
}

// =============================================
// 3. MENGAMBIL INFORMASI BUKU
// =============================================

$judul = $buku['judul_buku'] ?? '';
$penulis = $buku['penulis'] ?? '-';
$penerbit = $buku['penerbit'] ?? '-';
$tahun = $buku['tahun_terbit'] ?? '-';
$kategori = $buku['kategori'] ?? '-';
$stok = (int) ($buku['stok'] ?? 0);

// PENTING: Menggunakan kolom gambar_buku
$gambar = trim($buku['gambar_buku'] ?? '');

$deskripsi = $buku['deskripsi'] ?? 'Deskripsi buku belum tersedia.';

// Menentukan status ketersediaan
$status = $stok > 0 ? "Tersedia" : "Tidak Tersedia";

// Menyiapkan teks agar aman ditampilkan
$judul_tampil = htmlspecialchars($judul, ENT_QUOTES, 'UTF-8');
$penulis_tampil = htmlspecialchars($penulis, ENT_QUOTES, 'UTF-8');
$penerbit_tampil = htmlspecialchars($penerbit, ENT_QUOTES, 'UTF-8');
$tahun_tampil = htmlspecialchars((string) $tahun, ENT_QUOTES, 'UTF-8');
$kategori_tampil = htmlspecialchars($kategori, ENT_QUOTES, 'UTF-8');
$deskripsi_tampil = htmlspecialchars($deskripsi, ENT_QUOTES, 'UTF-8');

// =============================================
// 4. MEMERIKSA FILE SAMPUL BUKU
// =============================================

$gambar_tersedia = false;

if ($gambar !== '') {
    $lokasi_gambar = __DIR__ . "/" . $gambar;

    if (is_file($lokasi_gambar)) {
        $gambar_tersedia = true;
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Detail Koleksi | Perpustakaan Al-Kautsar</title>

    <!-- CSS -->
    <link rel="stylesheet" href="dashboardpengguna.css">
    <link rel="stylesheet" href="detailkoleksipengguna.css">

    <!-- FONT -->
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@400;500;600;700&family=Roboto+Condensed:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>

<body>

<!-- =============================================
     HEADER
============================================= -->

<header class="header">

    <div class="identitas">

        <img src="gambar koleksi/logo-man-2-rembang.png" alt="Logo MAN 2 Rembang">

        <div>
            <h2>Perpustakaan Al-Kautsar</h2>
            <p>MAN 2 Rembang</p>
        </div>

    </div>

    <div class="akun">

        <span>
            Selamat datang,
            <strong><?php echo $nama_anggota; ?></strong>
        </span>

        <a href="logoutpengguna.php" class="tombol-logout">
            Logout
        </a>

    </div>

</header>

<!-- =============================================
     NAVIGASI
============================================= -->

<nav class="navbar">

    <a href="dashboardpengguna.php#katalog" class="aktif">
        Katalog
    </a>

    <a href="dashboardpengguna.php#layanan">
        Layanan
    </a>

    <a href="dashboardpengguna.php#tentang">
        Tentang Kami
    </a>

</nav>

<!-- =============================================
     JUDUL DETAIL KOLEKSI
============================================= -->

<div class="judul-detail">
    <h1>Detail Koleksi</h1>
</div>

<!-- =============================================
     KONTEN UTAMA
============================================= -->

<main class="detail-pengguna">

    <!-- BREADCRUMB -->

    <div class="detail-breadcrumb">

        <a href="dashboardpengguna.php">
            Dashboard Pengguna
        </a>

        /

        <a href="dashboardpengguna.php#katalog">
            Katalog Buku
        </a>

        /

        Detail Koleksi

    </div>

    <!-- =============================================
         INFORMASI BUKU
    ============================================= -->

    <section class="detail-konten">

        <!-- SAMPUL BUKU -->

        <div class="detail-sampul">

            <?php if ($gambar_tersedia): ?>

                <img
                    src="<?php echo htmlspecialchars($gambar, ENT_QUOTES, 'UTF-8'); ?>"
                    alt="Sampul <?php echo $judul_tampil; ?>"
                >

            <?php else: ?>

                <div class="sampul-kosong">
                    Sampul buku belum tersedia
                </div>

            <?php endif; ?>

        </div>

        <!-- METADATA KOLEKSI -->

        <div class="detail-metadata">

            <h2>Metadata Koleksi</h2>

            <table class="detail-tabel">

                <tr>
                    <th>Judul</th>
                    <td><?php echo $judul_tampil; ?></td>
                </tr>

                <tr>
                    <th>Pengarang</th>
                    <td><?php echo htmlspecialchars($penulis, ENT_QUOTES, 'UTF-8'); ?></td>
                </tr>

                <tr>
                    <th>Kategori</th>
                    <td><?php echo $kategori_tampil; ?></td>
                </tr>

                <tr>
                    <th>Tahun Terbit</th>
                    <td><?php echo $tahun_tampil; ?></td>
                </tr>

                <tr>
                    <th>Penerbit</th>

                    <td>
                        <?php
                        echo ($penerbit === "-" || $penerbit === "")
                            ? "Tidak dicantumkan"
                            : $penerbit_tampil;
                        ?>
                    </td>

                </tr>

                <tr>
                    <th>Media</th>
                    <td>Buku Cetak</td>
                </tr>

                <tr>
                    <th>Stok Buku</th>
                    <td><?php echo $stok; ?> buku</td>
                </tr>

                <tr>
                    <th>Status Ketersediaan</th>
                    <td><?php echo $status; ?></td>
                </tr>

            </table>

            <!-- TOMBOL PINJAM -->

            <div class="detail-tombol">

                <?php if ($stok > 0): ?>

                    <a href="ajukanpeminjaman.php?id_buku=<?php echo $id; ?>">
                        Pinjam
                    </a>

                <?php else: ?>

                    <span class="tidak-tersedia">
                        Buku Tidak Tersedia
                    </span>

                <?php endif; ?>

            </div>

        </div>

    </section>

    <!-- =============================================
         DESKRIPSI KOLEKSI
    ============================================= -->

    <section class="detail-deskripsi">

        <h2>Deskripsi Koleksi</h2>

        <p>
            <?php echo $deskripsi_tampil; ?>
        </p>

    </section>

    <!-- =============================================
         TOMBOL KEMBALI
    ============================================= -->

    <div class="detail-kembali">

        <a href="dashboardpengguna.php#katalog">
            Kembali ke Katalog
        </a>

    </div>

</main>

<!-- =============================================
     FOOTER
============================================= -->

<footer class="footer">

    <h3>Perpustakaan Al-Kautsar MAN 2 Rembang</h3>

    <p>
        JL. Sunan Bonang KM 01, Lasem,
        Kabupaten Rembang, Jawa Tengah
    </p>

    <p>perpustakaan@man2rembang.sch.id</p>

    <p class="copyright">
        © 2026 Perpustakaan Al-Kautsar MAN 2 Rembang |
        Melayani dengan Ilmu, Membangun Generasi
    </p>

</footer>

</body>
</html>
