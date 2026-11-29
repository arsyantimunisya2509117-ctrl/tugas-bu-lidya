
<?php
// =============================================
// HALAMAN PENGELOLAAN PENGEMBALIAN BUKU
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

// Mengamankan output
function e($data) {
    return htmlspecialchars((string)($data ?? ''), ENT_QUOTES, 'UTF-8');
}

// =============================================
// PESAN PEMBERITAHUAN
// =============================================

$pesan = "";
$jenis_pesan = "";

// Mengambil pesan setelah redirect
if (isset($_SESSION['flash_pengembalian'])) {
    $pesan = $_SESSION['flash_pengembalian']['pesan'];
    $jenis_pesan = $_SESSION['flash_pengembalian']['jenis'];

    unset($_SESSION['flash_pengembalian']);
}

// =============================================
// PROSES PENGEMBALIAN BUKU OLEH PETUGAS
// =============================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $id_peminjaman = (int)($_POST['id_peminjaman'] ?? 0);

    if ($id_peminjaman <= 0) {

        $_SESSION['flash_pengembalian'] = [
            'pesan' => 'ID peminjaman tidak valid.',
            'jenis' => 'gagal'
        ];

    } else {

        try {

            mysqli_begin_transaction($koneksi);

            // Mengunci transaksi agar tidak diproses dua kali
            $query_cek = "
                SELECT id_peminjaman, id_buku, status_peminjaman
                FROM data_peminjaman
                WHERE id_peminjaman = ?
                FOR UPDATE
            ";

            $stmt_cek = mysqli_prepare($koneksi, $query_cek);
            mysqli_stmt_bind_param($stmt_cek, "i", $id_peminjaman);
            mysqli_stmt_execute($stmt_cek);

            $result_cek = mysqli_stmt_get_result($stmt_cek);
            $pinjam = mysqli_fetch_assoc($result_cek);

            mysqli_stmt_close($stmt_cek);

            if (!$pinjam) {
                throw new Exception("Data peminjaman tidak ditemukan.");
            }

            if ($pinjam['status_peminjaman'] !== 'Sedang Dipinjam') {
                throw new Exception("Buku sudah dikembalikan atau tidak sedang dipinjam.");
            }

            $id_buku = (int)$pinjam['id_buku'];

            // Mengubah status peminjaman
            $query_update = "
                UPDATE data_peminjaman
                SET status_peminjaman = 'Dikembalikan'
                WHERE id_peminjaman = ?
                AND status_peminjaman = 'Sedang Dipinjam'
            ";

            $stmt_update = mysqli_prepare($koneksi, $query_update);
            mysqli_stmt_bind_param($stmt_update, "i", $id_peminjaman);
            mysqli_stmt_execute($stmt_update);

            if (mysqli_stmt_affected_rows($stmt_update) !== 1) {
                throw new Exception("Status peminjaman gagal diperbarui.");
            }

            mysqli_stmt_close($stmt_update);

            // Mencatat pengembalian ke database
            $query_insert = "
                INSERT INTO data_pengembalian
                (id_peminjaman, tanggal_kembali, denda)
                VALUES (?, CURDATE(), 0)
            ";

            $stmt_insert = mysqli_prepare($koneksi, $query_insert);
            mysqli_stmt_bind_param($stmt_insert, "i", $id_peminjaman);
            mysqli_stmt_execute($stmt_insert);
            mysqli_stmt_close($stmt_insert);

            // Menambahkan kembali stok buku
            $query_stok = "
                UPDATE data_buku
                SET stok = stok + 1
                WHERE id_buku = ?
            ";

            $stmt_stok = mysqli_prepare($koneksi, $query_stok);
            mysqli_stmt_bind_param($stmt_stok, "i", $id_buku);
            mysqli_stmt_execute($stmt_stok);

            if (mysqli_stmt_affected_rows($stmt_stok) !== 1) {
                throw new Exception("Stok buku gagal diperbarui.");
            }

            mysqli_stmt_close($stmt_stok);

            // Menyimpan seluruh perubahan
            mysqli_commit($koneksi);

            $_SESSION['flash_pengembalian'] = [
                'pesan' => 'Pengembalian berhasil diproses. Status dan stok buku telah diperbarui.',
                'jenis' => 'berhasil'
            ];

        } catch (Throwable $error) {

            mysqli_rollback($koneksi);

            $_SESSION['flash_pengembalian'] = [
                'pesan' => 'Pengembalian gagal: ' . $error->getMessage(),
                'jenis' => 'gagal'
            ];
        }
    }

    // Mencegah pengiriman formulir berulang saat halaman dimuat ulang
    header("Location: pengembalian.php");
    exit;
}

// =============================================
// MENGAMBIL DAFTAR BUKU YANG SEDANG DIPINJAM
// =============================================

$query_aktif = "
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
    WHERE p.status_peminjaman = 'Sedang Dipinjam'
    ORDER BY p.id_peminjaman DESC
";

$result_aktif = mysqli_query($koneksi, $query_aktif);

if (!$result_aktif) {
    die("Gagal mengambil data peminjaman: " . e(mysqli_error($koneksi)));
}

// =============================================
// MENGAMBIL RIWAYAT PENGEMBALIAN
// =============================================

$query_riwayat = "
    SELECT
        r.id_pengembalian,
        r.tanggal_kembali,
        r.denda,
        p.kode_peminjaman,
        p.tanggal_pinjam,
        a.nama_anggota,
        a.nomor_anggota,
        b.judul_buku
    FROM data_pengembalian r
    INNER JOIN data_peminjaman p
        ON r.id_peminjaman = p.id_peminjaman
    INNER JOIN data_anggota a
        ON p.id_anggota = a.id_anggota
    INNER JOIN data_buku b
        ON p.id_buku = b.id_buku
    ORDER BY r.id_pengembalian DESC
";

$result_riwayat = mysqli_query($koneksi, $query_riwayat);

if (!$result_riwayat) {
    die("Gagal mengambil riwayat pengembalian: " . e(mysqli_error($koneksi)));
}

// =============================================
// PENGATURAN HALAMAN
// =============================================

$judul_halaman = "Pengembalian Buku - Perpustakaan Al-Kautsar";
$css_halaman = "pengembalian.css";

include "layout/header.php";
?>

<main class="transaksi-wrapper">

    <!-- JUDUL HALAMAN -->
    <section class="transaksi-header">

        <div>
            <h2>Pengelolaan Pengembalian Buku</h2>

            <p>
                Pantau dan kelola pengembalian buku anggota
                Perpustakaan Al-Kautsar.
            </p>
        </div>

        <a href="dashboard.php" class="btn-kembali">
            Kembali ke Dashboard
        </a>

    </section>

    <!-- PESAN PEMBERITAHUAN -->
    <?php if (!empty($pesan)) : ?>

        <div class="pesan-transaksi <?= e($jenis_pesan) ?>">
            <?= e($pesan) ?>
        </div>

    <?php endif; ?>

    <!-- DAFTAR PEMINJAMAN AKTIF -->
    <section class="transaksi-panel">

        <h3>Daftar Buku yang Sedang Dipinjam</h3>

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
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (mysqli_num_rows($result_aktif) > 0) : ?>

                        <?php $nomor = 1; ?>

                        <?php while ($pinjam = mysqli_fetch_assoc($result_aktif)) : ?>

                            <tr>

                                <td><?= $nomor++ ?></td>

                                <td><?= e($pinjam['kode_peminjaman']) ?></td>

                                <td><?= e($pinjam['nama_anggota']) ?></td>

                                <td><?= e($pinjam['nomor_anggota']) ?></td>

                                <td><?= e($pinjam['judul_buku']) ?></td>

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

                                <td>

                                    <form method="POST"
                                        onsubmit="return confirm('Apakah buku benar-benar sudah dikembalikan?');">

                                        <input type="hidden"
                                            name="id_peminjaman"
                                            value="<?= (int)$pinjam['id_peminjaman'] ?>">

                                        <button type="submit" class="btn-setujui">
                                            Proses Pengembalian
                                        </button>

                                    </form>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else : ?>

                        <tr>
                            <td colspan="9" class="data-kosong">
                                Tidak ada buku yang sedang dipinjam.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

    <!-- RIWAYAT PENGEMBALIAN -->
    <section class="transaksi-panel">

        <h3>Riwayat Pengembalian Buku</h3>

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
                        <th>Tanggal Kembali</th>
                        <th>Denda</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (mysqli_num_rows($result_riwayat) > 0) : ?>

                        <?php $nomor_riwayat = 1; ?>

                        <?php while ($riwayat = mysqli_fetch_assoc($result_riwayat)) : ?>

                            <tr>

                                <td><?= $nomor_riwayat++ ?></td>

                                <td><?= e($riwayat['kode_peminjaman']) ?></td>

                                <td><?= e($riwayat['nama_anggota']) ?></td>

                                <td><?= e($riwayat['nomor_anggota']) ?></td>

                                <td><?= e($riwayat['judul_buku']) ?></td>

                                <td>
                                    <?= !empty($riwayat['tanggal_pinjam'])
                                        ? date('d-m-Y', strtotime($riwayat['tanggal_pinjam']))
                                        : '-' ?>
                                </td>

                                <td>
                                    <?= !empty($riwayat['tanggal_kembali'])
                                        ? date('d-m-Y', strtotime($riwayat['tanggal_kembali']))
                                        : '-' ?>
                                </td>

                                <td>
                                    Rp <?= number_format((float)$riwayat['denda'], 0, ',', '.') ?>
                                </td>

                                <td>
                                    <span class="status-transaksi">
                                        Dikembalikan
                                    </span>
                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else : ?>

                        <tr>
                            <td colspan="9" class="data-kosong">
                                Belum ada riwayat pengembalian buku.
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
