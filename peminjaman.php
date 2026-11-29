
<?php
// =============================================
// HALAMAN PENGELOLAAN PEMINJAMAN BUKU
// PERPUSTAKAAN AL-KAUTSAR MAN 2 REMBANG
// =============================================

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

// Fungsi untuk mengamankan output
function e($data) {
    return htmlspecialchars((string)($data ?? ''), ENT_QUOTES, 'UTF-8');
}

// =============================================
// MENGAMBIL DATA KETERSEDIAAN BUKU
// =============================================

$query_buku = "
    SELECT id_buku, judul_buku, stok
    FROM data_buku
    ORDER BY judul_buku ASC
";

$result_buku = mysqli_query($koneksi, $query_buku);

if (!$result_buku) {
    die("Gagal mengambil data buku: " . e(mysqli_error($koneksi)));
}

// =============================================
// MENGAMBIL DATA PEMINJAMAN DARI DATABASE
// =============================================

$query_peminjaman = "
    SELECT
        p.id_peminjaman,
        p.kode_peminjaman,
        p.tanggal_pinjam,
        p.tanggal_jatuh_tempo,
        p.status_peminjaman,
        a.nama_anggota,
        a.nomor_anggota,
        b.judul_buku
    FROM data_peminjaman p
    INNER JOIN data_anggota a
        ON p.id_anggota = a.id_anggota
    INNER JOIN data_buku b
        ON p.id_buku = b.id_buku
    ORDER BY p.id_peminjaman DESC
";

$result_peminjaman = mysqli_query($koneksi, $query_peminjaman);

if (!$result_peminjaman) {
    die("Gagal mengambil data peminjaman: " . e(mysqli_error($koneksi)));
}

// Menghitung jumlah peminjaman aktif
$query_aktif = "
    SELECT COUNT(*) AS total
    FROM data_peminjaman
    WHERE status_peminjaman = 'Sedang Dipinjam'
";

$result_aktif = mysqli_query($koneksi, $query_aktif);
$data_aktif = mysqli_fetch_assoc($result_aktif);
$total_aktif = $data_aktif['total'] ?? 0;

// Menghitung seluruh transaksi peminjaman
$query_total = "
    SELECT COUNT(*) AS total
    FROM data_peminjaman
";

$result_total = mysqli_query($koneksi, $query_total);
$data_total = mysqli_fetch_assoc($result_total);
$total_peminjaman = $data_total['total'] ?? 0;

// =============================================
// PENGATURAN HALAMAN
// =============================================

$judul_halaman = "Peminjaman Buku - Perpustakaan Al-Kautsar";
$css_halaman = "peminjaman.css";

include "layout/header.php";
?>

<main class="transaksi-wrapper">

    <!-- JUDUL HALAMAN -->
    <section class="transaksi-header">

        <div>
            <h2>Pengelolaan Peminjaman Buku</h2>

            <p>
                Pantau seluruh transaksi peminjaman buku anggota
                Perpustakaan Al-Kautsar.
            </p>
        </div>

        <a href="dashboard.php" class="btn-kembali">
            Kembali ke Dashboard
        </a>

    </section>

    <!-- RINGKASAN PEMINJAMAN -->
    <section class="transaksi-panel">

        <h3>Ringkasan Peminjaman</h3>

        <div class="stok-container">

            <div class="stok-card">
                <h4>Total Transaksi</h4>
                <p>
                    <strong><?= (int)$total_peminjaman ?></strong>
                    transaksi
                </p>
            </div>

            <div class="stok-card">
                <h4>Sedang Dipinjam</h4>
                <p>
                    <strong><?= (int)$total_aktif ?></strong>
                    buku
                </p>
            </div>

        </div>

    </section>

    <!-- INFORMASI KETERSEDIAAN BUKU -->
    <section class="transaksi-panel">

        <h3>Informasi Ketersediaan Buku</h3>

        <div class="stok-container">

            <?php if (mysqli_num_rows($result_buku) > 0) : ?>

                <?php while ($buku = mysqli_fetch_assoc($result_buku)) : ?>

                    <div class="stok-card">

                        <h4><?= e($buku['judul_buku']) ?></h4>

                        <p>
                            Stok tersedia:
                            <strong><?= (int)$buku['stok'] ?></strong>
                        </p>

                    </div>

                <?php endwhile; ?>

            <?php else : ?>

                <p>Belum ada data buku.</p>

            <?php endif; ?>

        </div>

    </section>

    <!-- DAFTAR PEMINJAMAN -->
    <section class="transaksi-panel">

        <h3>Daftar Transaksi Peminjaman</h3>

        <div class="tabel-responsif">

            <table class="tabel-transaksi">

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Kode Peminjaman</th>
                        <th>Nama Anggota</th>
                        <th>Nomor Anggota</th>
                        <th>Judul Buku</th>
                        <th>Tanggal Pinjam</th>
                        <th>Jatuh Tempo</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (mysqli_num_rows($result_peminjaman) > 0) : ?>

                        <?php $nomor = 1; ?>

                        <?php while ($pinjam = mysqli_fetch_assoc($result_peminjaman)) : ?>

                            <tr>

                                <td><?= $nomor++ ?></td>

                                <td>
                                    <?= e($pinjam['kode_peminjaman']) ?>
                                </td>

                                <td>
                                    <?= e($pinjam['nama_anggota']) ?>
                                </td>

                                <td>
                                    <?= e($pinjam['nomor_anggota']) ?>
                                </td>

                                <td>
                                    <?= e($pinjam['judul_buku']) ?>
                                </td>

                                <td>
                                    <?= !empty($pinjam['tanggal_pinjam'])
                                        ? date('d-m-Y', strtotime($pinjam['tanggal_pinjam']))
                                        : '-' ?>
                                </td>

                                <td>
                                    <?= !empty($pinjam['tanggal_jatuh_tempo'])
                                        ? date('d-m-Y', strtotime($pinjam['tanggal_jatuh_tempo']))
                                        : '-' ?>
                                </td>

                                <td>
                                    <span class="status-transaksi">
                                        <?= e($pinjam['status_peminjaman']) ?>
                                    </span>
                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else : ?>

                        <tr>
                            <td colspan="8" class="data-kosong">
                                Belum ada transaksi peminjaman buku.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

<?php
include "layout/footer.php";
?>
