
<?php
// =====================================
// DASHBOARD PETUGAS PERPUSTAKAAN
// =====================================

// Memulai session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Memeriksa login petugas
if (empty($_SESSION['petugas'])) {
    header("Location: loginpetugas.php");
    exit;
}

// Menghubungkan database
require_once __DIR__ . "/koneksi.php";

// Data petugas
$nama_petugas = $_SESSION['petugas'];

// =====================================
// MENGAMBIL JUMLAH DATA DARI DATABASE
// =====================================

// Menghitung seluruh anggota
$queryAnggota = mysqli_query(
    $koneksi,
    "SELECT COUNT(*) AS total FROM data_anggota"
);

$dataAnggota = mysqli_fetch_assoc($queryAnggota);
$jumlah_anggota = (int) $dataAnggota['total'];

// Menghitung seluruh koleksi buku
$queryBuku = mysqli_query(
    $koneksi,
    "SELECT COUNT(*) AS total FROM data_buku"
);

$dataBuku = mysqli_fetch_assoc($queryBuku);
$jumlah_buku = (int) $dataBuku['total'];

// Menghitung peminjaman yang masih aktif
$queryPeminjaman = mysqli_query(
    $koneksi,
    "SELECT COUNT(*) AS total
     FROM data_peminjaman
     WHERE status_peminjaman = 'Sedang Dipinjam'"
);

$dataPeminjaman = mysqli_fetch_assoc($queryPeminjaman);
$jumlah_peminjaman = (int) $dataPeminjaman['total'];

// Menghitung seluruh pengembalian
$queryPengembalian = mysqli_query(
    $koneksi,
    "SELECT COUNT(*) AS total FROM data_pengembalian"
);

$dataPengembalian = mysqli_fetch_assoc($queryPengembalian);
$jumlah_pengembalian = (int) $dataPengembalian['total'];

// =====================================
// MENGAMBIL 5 ANGGOTA TERBARU
// =====================================

$queryDaftarAnggota = mysqli_query(
    $koneksi,
    "SELECT id_anggota, nama_anggota, status_anggota
     FROM data_anggota
     ORDER BY id_anggota DESC
     LIMIT 5"
);

// =====================================
// PENGATURAN HALAMAN
// =====================================

$judul_halaman = "Dashboard Petugas - Perpustakaan Al-Kautsar";
$css_halaman = "dashboard.css";

include "layout/header.php";
?>

<main class="dashboard-wrapper">

    <!-- SAMBUTAN PETUGAS -->
    <section class="dashboard-welcome">

        <div>
            <h1>Selamat Datang, Petugas!</h1>

            <p>
                Perpustakaan Al-Kautsar MAN 2 Rembang
            </p>

            <p>
                Petugas:
                <strong>
                    <?= htmlspecialchars($nama_petugas, ENT_QUOTES, 'UTF-8') ?>
                </strong>
            </p>
        </div>

        <a href="logout.php" class="btn-keluar">
            Keluar
        </a>

    </section>

    <div class="dashboard-body">

        <!-- SIDEBAR -->
        <aside class="dashboard-sidebar">

            <h3>MENU PETUGAS</h3>

            <a href="dashboard.php" class="menu-dashboard aktif">
                Dashboard
            </a>

            <a href="tambahbuku.php" class="menu-dashboard">
                Data Koleksi Buku
            </a>

            <a href="peminjaman.php" class="menu-dashboard">
                Pengelolaan Peminjaman
            </a>

            <a href="pengembalian.php" class="menu-dashboard">
                Pengelolaan Pengembalian
            </a>

            <a href="data-anggota.php" class="menu-dashboard">
                Data Anggota
            </a>

            <a href="logout.php" class="menu-dashboard">
                Logout
            </a>

        </aside>

        <!-- KONTEN UTAMA -->
        <section class="dashboard-content">

            <h2>Ringkasan Dashboard</h2>

            <p class="dashboard-intro">
                Pantau aktivitas anggota, koleksi buku, dan transaksi
                perpustakaan melalui halaman pengelolaan berikut.
            </p>

            <!-- KARTU MENU -->
            <div class="dashboard-cards">

                <!-- DATA KOLEKSI BUKU -->
                <a href="tambahbuku.php" class="dashboard-card">

                    <div class="card-icon">📖</div>

                    <h3>Data Koleksi Buku</h3>

                    <p>
                        <strong><?= $jumlah_buku ?></strong>
                        Koleksi buku
                    </p>

                    <p>
                        Tambahkan dan kelola koleksi buku perpustakaan.
                    </p>

                </a>

                <!-- PEMINJAMAN -->
                <a href="peminjaman.php" class="dashboard-card">

                    <div class="card-icon">📚</div>

                    <h3>Pengelolaan Peminjaman</h3>

                    <p>
                        <strong><?= $jumlah_peminjaman ?></strong>
                        Peminjaman aktif
                    </p>

                    <p>
                        Lihat dan kelola transaksi peminjaman buku anggota.
                    </p>

                </a>

                <!-- PENGEMBALIAN -->
                <a href="pengembalian.php" class="dashboard-card">

                    <div class="card-icon">↩</div>

                    <h3>Pengelolaan Pengembalian</h3>

                    <p>
                        <strong><?= $jumlah_pengembalian ?></strong>
                        Pengembalian tercatat
                    </p>

                    <p>
                        Lihat data buku yang sudah dikembalikan anggota.
                    </p>

                </a>

                <!-- DATA ANGGOTA -->
                <a href="data-anggota.php" class="dashboard-card">

                    <div class="card-icon">👥</div>

                    <h3>Data Anggota</h3>

                    <p>
                        <strong><?= $jumlah_anggota ?></strong>
                        Anggota terdaftar
                    </p>

                    <p>
                        Lihat data dan status keaktifan anggota perpustakaan.
                    </p>

                </a>

            </div>

            <!-- DATA ANGGOTA TERBARU -->
            <section class="dashboard-panel" id="anggota">

                <h2>Data Anggota Terbaru</h2>

                <p>
                    Berikut adalah lima anggota terakhir yang terdaftar
                    di Perpustakaan Al-Kautsar.
                </p>

                <div class="tabel-responsif">

                    <table class="tabel-dashboard">

                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Nama Anggota</th>
                                <th>Status Anggota</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (mysqli_num_rows($queryDaftarAnggota) > 0): ?>

                                <?php $no = 1; ?>

                                <?php while ($anggota = mysqli_fetch_assoc($queryDaftarAnggota)): ?>

                                    <tr>

                                        <td>
                                            <?= $no++ ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $anggota['nama_anggota'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $anggota['status_anggota'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>

                                    </tr>

                                <?php endwhile; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="3">
                                        Belum ada anggota yang terdaftar.
                                    </td>
                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </section>

        </section>

    </div>

</main>

<?php
include "layout/footer.php";
?>
