
<?php
// =============================================
// AJUKAN PEMINJAMAN BUKU
// PERPUSTAKAAN AL-KAUTSAR MAN 2 REMBANG
// =============================================

// 1. MEMULAI SESSION
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. KONEKSI DATABASE
require_once __DIR__ . "/koneksi.php";

// 3. MEMASTIKAN ANGGOTA SUDAH LOGIN
if (!isset($_SESSION['id_anggota'])) {
    header("Location: loginpengguna.php");
    exit;
}

$id_anggota = (int) $_SESSION['id_anggota'];
$id_buku = (int) ($_POST['id_buku'] ?? $_GET['id_buku'] ?? 0);

$pesan = "";
$jenis_pesan = "";

// 4. VALIDASI ID BUKU
if ($id_buku <= 0) {
    die("ID buku tidak valid.");
}

// 5. MENGAMBIL DATA ANGGOTA
$stmt = $koneksi->prepare("
    SELECT status_anggota
    FROM data_anggota
    WHERE id_anggota = ?
");

$stmt->bind_param("i", $id_anggota);
$stmt->execute();

$anggota = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$anggota) {
    die("Data anggota tidak ditemukan.");
}

if ($anggota['status_anggota'] !== 'Aktif') {
    die("Keanggotaan kamu tidak aktif. Silakan hubungi petugas.");
}

// 6. MENGAMBIL DATA BUKU
$stmt = $koneksi->prepare("
    SELECT
        id_buku,
        judul_buku,
        penulis,
        penerbit,
        tahun_terbit,
        kategori,
        gambar_buku,
        stok
    FROM data_buku
    WHERE id_buku = ?
");

$stmt->bind_param("i", $id_buku);
$stmt->execute();

$buku = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$buku) {
    die("Data buku tidak ditemukan.");
}

// 7. PROSES PEMINJAMAN
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        $koneksi->begin_transaction();

        // Mengunci stok buku
        $stmt = $koneksi->prepare("
            SELECT stok
            FROM data_buku
            WHERE id_buku = ?
            FOR UPDATE
        ");

        $stmt->bind_param("i", $id_buku);
        $stmt->execute();

        $stok_buku = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$stok_buku || (int)$stok_buku['stok'] <= 0) {
            throw new Exception("Maaf, stok buku sedang habis.");
        }

        // Memeriksa peminjaman sebelumnya
        $stmt = $koneksi->prepare("
            SELECT id_peminjaman, status_peminjaman
            FROM data_peminjaman
            WHERE id_anggota = ?
              AND id_buku = ?
              AND status_peminjaman IN (
                  'Menunggu',
                  'Disetujui',
                  'Sedang Dipinjam'
              )
            ORDER BY id_peminjaman DESC
            LIMIT 1
            FOR UPDATE
        ");

        $stmt->bind_param("ii", $id_anggota, $id_buku);
        $stmt->execute();

        $peminjaman_lama = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($peminjaman_lama) {

            // Jika sudah aktif, tidak boleh meminjam lagi
            if ($peminjaman_lama['status_peminjaman'] === 'Sedang Dipinjam') {
                throw new Exception(
                    "Kamu masih meminjam buku ini. Silakan kembalikan terlebih dahulu."
                );
            }

            // Memperbarui peminjaman lama
            $id_peminjaman = (int)$peminjaman_lama['id_peminjaman'];

            $stmt = $koneksi->prepare("
                UPDATE data_peminjaman
                SET tanggal_pinjam = CURDATE(),
                    tanggal_jatuh_tempo = DATE_ADD(CURDATE(), INTERVAL 7 DAY),
                    status_peminjaman = 'Sedang Dipinjam'
                WHERE id_peminjaman = ?
            ");

            $stmt->bind_param("i", $id_peminjaman);

            if (!$stmt->execute()) {
                throw new Exception("Status peminjaman gagal diperbarui.");
            }

            $stmt->close();

        } else {

            // Membuat kode peminjaman baru
            $kode_peminjaman = "PJM"
                . date("YmdHis")
                . random_int(100, 999);

            // Menyimpan peminjaman langsung sebagai aktif
            $stmt = $koneksi->prepare("
                INSERT INTO data_peminjaman (
                    kode_peminjaman,
                    id_anggota,
                    id_buku,
                    tanggal_pengajuan,
                    tanggal_pinjam,
                    tanggal_jatuh_tempo,
                    status_peminjaman
                )
                VALUES (
                    ?, ?, ?, CURDATE(), CURDATE(),
                    DATE_ADD(CURDATE(), INTERVAL 7 DAY),
                    'Sedang Dipinjam'
                )
            ");

            $stmt->bind_param(
                "sii",
                $kode_peminjaman,
                $id_anggota,
                $id_buku
            );

            if (!$stmt->execute()) {
                throw new Exception("Data peminjaman gagal disimpan.");
            }

            $stmt->close();
        }

        // Mengurangi stok buku satu buah
        $stmt = $koneksi->prepare("
            UPDATE data_buku
            SET stok = stok - 1
            WHERE id_buku = ?
              AND stok > 0
        ");

        $stmt->bind_param("i", $id_buku);

        if (!$stmt->execute() || $stmt->affected_rows !== 1) {
            throw new Exception("Stok buku gagal diperbarui.");
        }

        $stmt->close();

        // Menyimpan transaksi
        $koneksi->commit();

        // Mengarahkan ke layanan peminjaman aktif
        header("Location: dashboardpengguna.php#layanan");
        exit;

    } catch (Exception $e) {

        $koneksi->rollback();

        $pesan = $e->getMessage();
        $jenis_pesan = "error";
    }
}

// 8. MENYIAPKAN GAMBAR SAMPUL
$gambar = trim($buku['gambar_buku'] ?? '');

if ($gambar === '') {
    $gambar = "gambar koleksi/default-book.png";
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Konfirmasi Peminjaman | Perpustakaan Al-Kautsar</title>

    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="ajukanpeminjaman.css">

    <link href="https://fonts.googleapis.com/css2?family=Roboto+Condensed:wght@400;600;700&family=Lato:wght@400;700&display=swap" rel="stylesheet">
</head>

<body>

<main class="halaman-pengajuan">

    <section class="kotak-pengajuan">

        <h1>Konfirmasi Peminjaman</h1>

        <p class="keterangan-pengajuan">
            Perpustakaan Al-Kautsar MAN 2 Rembang
        </p>

        <?php if ($pesan !== ""): ?>
            <div class="pesan-pengajuan error">
                <?php echo htmlspecialchars($pesan); ?>
            </div>
        <?php endif; ?>

        <!-- INFORMASI BUKU -->
        <div class="buku-pengajuan">

            <div class="sampul-buku">
                <img
                    src="<?php echo htmlspecialchars($gambar); ?>"
                    alt="Sampul <?php echo htmlspecialchars($buku['judul_buku']); ?>"
                    onerror="this.onerror=null;this.src='gambar koleksi/default-book.png';"
                >
            </div>

            <div class="detail-buku-pengajuan">

                <span class="label-kategori">
                    <?php echo htmlspecialchars($buku['kategori'] ?? 'Koleksi Buku'); ?>
                </span>

                <h3>
                    <?php echo htmlspecialchars($buku['judul_buku']); ?>
                </h3>

                <p>
                    <strong>Penulis:</strong>
                    <?php echo htmlspecialchars($buku['penulis'] ?? '-'); ?>
                </p>

                <p>
                    <strong>Penerbit:</strong>
                    <?php echo htmlspecialchars($buku['penerbit'] ?? '-'); ?>
                </p>

                <p>
                    <strong>Tahun terbit:</strong>
                    <?php echo htmlspecialchars((string)($buku['tahun_terbit'] ?? '-')); ?>
                </p>

                <p class="stok-buku">
                    Stok tersedia: <?php echo (int)$buku['stok']; ?>
                </p>

            </div>

        </div>

        <!-- INFORMASI PEMINJAMAN -->
        <div class="informasi-pengajuan">

            <h3>Informasi Peminjaman</h3>

            <p>
                <strong>Status:</strong> Langsung Dipinjam
            </p>

            <p>
                <strong>Lama peminjaman:</strong> 7 hari
            </p>

            <p>
                <strong>Tanggal peminjaman:</strong>
                <?php echo date('d-m-Y'); ?>
            </p>

            <p>
                <strong>Jatuh tempo:</strong>
                <?php echo date('d-m-Y', strtotime('+7 days')); ?>
            </p>

            <p>
                Setelah menekan tombol Pinjam Sekarang, peminjaman
                akan langsung tercatat sebagai Sedang Dipinjam.
            </p>

        </div>

        <!-- TOMBOL -->
        <div class="tombol-pengajuan">

            <?php if ((int)$buku['stok'] > 0): ?>

                <form method="POST" action="ajukanpeminjaman.php">

                    <input
                        type="hidden"
                        name="id_buku"
                        value="<?php echo $id_buku; ?>"
                    >

                    <button type="submit" class="btn-konfirmasi">
                        Pinjam Sekarang
                    </button>

                </form>

            <?php else: ?>

                <p class="pesan-pengajuan error">
                    Maaf, stok buku sedang habis.
                </p>

            <?php endif; ?>

            <a
                href="detailkoleksipengguna.php?id=<?php echo $id_buku; ?>"
                class="btn-kembali"
            >
                Kembali
            </a>

        </div>

    </section>

</main>

</body>
</html>
