
<?php
// =============================================
// KATALOG KOLEKSI
// PERPUSTAKAAN AL-KAUTSAR MAN 2 REMBANG
// TERHUBUNG DENGAN DATABASE
// =============================================

require_once __DIR__ . "/koneksi.php";

$judul_halaman = "Katalog Koleksi - Perpustakaan Al-Kautsar";

// =============================================
// 1. MENGAMBIL FILTER DARI URL
// =============================================

$kata_kunci = trim($_GET['kata_kunci'] ?? '');

$kategori_dipilih = $_GET['kategori'] ?? [];
$era_dipilih = $_GET['era'] ?? [];

if (!is_array($kategori_dipilih)) {
    $kategori_dipilih = [];
}

if (!is_array($era_dipilih)) {
    $era_dipilih = [];
}

$kategori_valid = ['Pelajaran', 'Agama', 'Sains', 'Referensi', 'Lainnya'];

$kategori_dipilih = array_values(array_intersect(
    $kategori_valid,
    $kategori_dipilih
));

$era_valid = ['2020', '2010', '0'];

$era_dipilih = array_values(array_intersect(
    $era_valid,
    $era_dipilih
));

$urutan = $_GET['urutan'] ?? 'judul';

if (!in_array($urutan, ['judul', 'tahun'], true)) {
    $urutan = 'judul';
}

// =============================================
// 2. MENYIAPKAN QUERY DATABASE
// =============================================

$sql = "SELECT
            id_buku,
            judul_buku,
            penulis,
            penerbit,
            tahun_terbit,
            kategori,
            gambar_buku,
            stok
        FROM data_buku
        WHERE 1=1";

$types = "";
$params = [];

// Pencarian judul, penulis, dan kategori
if ($kata_kunci !== '') {
    $sql .= " AND (
        judul_buku LIKE ?
        OR penulis LIKE ?
        OR kategori LIKE ?
    )";

    $pencarian = "%" . $kata_kunci . "%";

    $types .= "sss";
    $params[] = $pencarian;
    $params[] = $pencarian;
    $params[] = $pencarian;
}

// Filter kategori
if (!empty($kategori_dipilih)) {
    $tanda_tanya = implode(',', array_fill(0, count($kategori_dipilih), '?'));

    $sql .= " AND kategori IN ($tanda_tanya)";

    foreach ($kategori_dipilih as $item) {
        $types .= "s";
        $params[] = $item;
    }
}

// Filter era/tahun
if (!empty($era_dipilih)) {
    $kondisi_era = [];

    foreach ($era_dipilih as $era) {
        if ($era === '2020') {
            $kondisi_era[] = "tahun_terbit BETWEEN 2020 AND 2026";
        } elseif ($era === '2010') {
            $kondisi_era[] = "tahun_terbit BETWEEN 2010 AND 2019";
        } elseif ($era === '0') {
            $kondisi_era[] = "tahun_terbit < 2010";
        }
    }

    if (!empty($kondisi_era)) {
        $sql .= " AND (" . implode(" OR ", $kondisi_era) . ")";
    }
}

// Pengurutan
if ($urutan === 'tahun') {
    $sql .= " ORDER BY tahun_terbit DESC, judul_buku ASC";
} else {
    $sql .= " ORDER BY judul_buku ASC";
}

// =============================================
// 3. MENJALANKAN QUERY
// =============================================

$stmt = mysqli_prepare($koneksi, $sql);

if (!$stmt) {
    die("Query katalog gagal: " . htmlspecialchars(mysqli_error($koneksi)));
}

if (!empty($params)) {
    $bind = [$types];

    foreach ($params as $key => $value) {
        $bind[] = &$params[$key];
    }

    call_user_func_array([$stmt, 'bind_param'], $bind);
}

mysqli_stmt_execute($stmt);

$result_koleksi = mysqli_stmt_get_result($stmt);

if (!$result_koleksi) {
    die("Data katalog gagal ditampilkan.");
}

$jumlah_koleksi = mysqli_num_rows($result_koleksi);

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($judul_halaman, ENT_QUOTES, 'UTF-8'); ?></title>

    <link rel="stylesheet" href="style.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@400;700;900&family=Roboto+Condensed:wght@400;700&display=swap" rel="stylesheet">
</head>

<body class="katalog">

<!-- =========================================
     HEADER
========================================= -->

<header class="top">

    <div class="brand">

        <div class="logo-box">
            <img
                src="gambar koleksi/logo-man-2-rembang.png"
                alt="Logo MAN 2 Rembang"
            >
        </div>

        <div>
            <h1>Perpustakaan Al-Kautsar</h1>
            <p>MAN 2 Rembang</p>
        </div>

    </div>

    <div class="header-right">

        <a href="loginpengguna.php" class="auth-link">
            MASUK/Daftar
        </a>

        <!-- PENCARIAN HEADER -->
        <form
            class="search-box"
            action="katalog.php"
            method="GET"
            role="search"
        >

            <input
                type="search"
                id="kata-kunci"
                name="kata_kunci"
                value="<?= htmlspecialchars($kata_kunci, ENT_QUOTES, 'UTF-8'); ?>"
                placeholder="Ketik judul, pengarang, atau kategori..."
                aria-label="Cari koleksi buku"
                style="
                    all: unset;
                    flex: 1;
                    min-width: 0;
                    width: 100%;
                    box-sizing: border-box;
                    font-family: Lato, sans-serif;
                    font-size: 14px;
                    color: #1A1A1A;
                "
            >

            <button type="submit" aria-label="Cari buku">
                &#128269;
            </button>

        </form>

    </div>

</header>

<!-- =========================================
     NAVIGASI
========================================= -->

<nav class="topbar">
    <a href="index.php">BERANDA</a>
    <a href="katalog.php">Katalog</a>
    <a href="layanan.php">Layanan</a>
    <a href="tentang-kami.php">Tentang Kami</a>
</nav>

<!-- =========================================
     BREADCRUMB
========================================= -->

<div class="kat-breadcrumb">

    <a href="index.php" class="btn-kembali">
        &larr; Kembali ke Beranda
    </a>

    <span>Beranda &gt; Katalog Koleksi</span>

</div>

<!-- =========================================
     LAYOUT KATALOG
========================================= -->

<div class="layout">

    <!-- SIDEBAR FILTER -->
    <aside class="sidebar">

        <div class="sidebar-judul">

            <h3>Filter Koleksi</h3>

            <a href="katalog.php" class="btn-reset">
                Reset
            </a>

        </div>

        <form action="katalog.php" method="GET">

            <!-- Mempertahankan pencarian -->
            <input
                type="hidden"
                name="kata_kunci"
                value="<?= htmlspecialchars($kata_kunci, ENT_QUOTES, 'UTF-8'); ?>"
            >

            <input
                type="hidden"
                name="urutan"
                value="<?= htmlspecialchars($urutan, ENT_QUOTES, 'UTF-8'); ?>"
            >

            <!-- FILTER KATEGORI -->
            <details class="filter-group" open>

                <summary class="filter-title">Kategori</summary>

                <ul>

                    <?php foreach ($kategori_valid as $item): ?>

                        <li>
                            <label class="opsi">

                                <input
                                    type="checkbox"
                                    name="kategori[]"
                                    value="<?= htmlspecialchars($item); ?>"
                                    <?= in_array($item, $kategori_dipilih, true) ? 'checked' : ''; ?>
                                >

                                <span><?= htmlspecialchars($item); ?></span>

                            </label>
                        </li>

                    <?php endforeach; ?>

                </ul>

            </details>

            <!-- FILTER ERA -->
            <details class="filter-group" open>

                <summary class="filter-title">Era/Tahun</summary>

                <ul>

                    <li>
                        <label class="opsi">
                            <input
                                type="checkbox"
                                name="era[]"
                                value="2020"
                                <?= in_array('2020', $era_dipilih, true) ? 'checked' : ''; ?>
                            >
                            <span>2020-2026</span>
                        </label>
                    </li>

                    <li>
                        <label class="opsi">
                            <input
                                type="checkbox"
                                name="era[]"
                                value="2010"
                                <?= in_array('2010', $era_dipilih, true) ? 'checked' : ''; ?>
                            >
                            <span>2010-2019</span>
                        </label>
                    </li>

                    <li>
                        <label class="opsi">
                            <input
                                type="checkbox"
                                name="era[]"
                                value="0"
                                <?= in_array('0', $era_dipilih, true) ? 'checked' : ''; ?>
                            >
                            <span>Sebelum 2010</span>
                        </label>
                    </li>

                </ul>

            </details>

            <button type="submit" class="btn-hijau">
                Terapkan Filter
            </button>

        </form>

    </aside>

    <!-- =====================================
         DAFTAR KOLEKSI
    ====================================== -->

    <main>

        <div class="kat-bar">

            <p id="jumlah-hasil">
                Menampilkan <?= $jumlah_koleksi; ?> koleksi
            </p>

            <form action="katalog.php" method="GET">

                <input
                    type="hidden"
                    name="kata_kunci"
                    value="<?= htmlspecialchars($kata_kunci, ENT_QUOTES, 'UTF-8'); ?>"
                >

                <?php foreach ($kategori_dipilih as $item): ?>
                    <input
                        type="hidden"
                        name="kategori[]"
                        value="<?= htmlspecialchars($item, ENT_QUOTES, 'UTF-8'); ?>"
                    >
                <?php endforeach; ?>

                <?php foreach ($era_dipilih as $item): ?>
                    <input
                        type="hidden"
                        name="era[]"
                        value="<?= htmlspecialchars($item, ENT_QUOTES, 'UTF-8'); ?>"
                    >
                <?php endforeach; ?>

                <label>
                    Urutan:

                    <select
                        name="urutan"
                        onchange="this.form.submit()"
                    >

                        <option value="judul" <?= $urutan === 'judul' ? 'selected' : ''; ?>>
                            Judul (A-Z)
                        </option>

                        <option value="tahun" <?= $urutan === 'tahun' ? 'selected' : ''; ?>>
                            Tahun terbaru
                        </option>

                    </select>

                </label>

            </form>

        </div>

        <div id="daftar-koleksi" class="kat-daftar">

            <?php if ($jumlah_koleksi > 0): ?>

                <?php while ($buku = mysqli_fetch_assoc($result_koleksi)): ?>

                    <article class="kat-item">

                        <!-- GAMBAR SAMPUL -->
                        <?php
                        $gambar = $buku['gambar_buku'] ?? '';
                        $lokasi_gambar = __DIR__ . "/" . $gambar;
                        ?>

                        <?php if (!empty($gambar) && file_exists($lokasi_gambar)): ?>

                            <img
                                src="<?= htmlspecialchars($gambar, ENT_QUOTES, 'UTF-8'); ?>"
                                alt="Sampul <?= htmlspecialchars($buku['judul_buku'], ENT_QUOTES, 'UTF-8'); ?>"
                            >

                        <?php else: ?>

                            <div class="sampul-kosong">
                                Sampul tidak tersedia
                            </div>

                        <?php endif; ?>

                        <div class="kat-info">

                            <h3>
                                <a href="detailkoleksi.php?id=<?= (int)$buku['id_buku']; ?>">
                                    <?= htmlspecialchars($buku['judul_buku'], ENT_QUOTES, 'UTF-8'); ?>
                                </a>
                            </h3>

                            <p>
                                Pengarang:
                                <?= htmlspecialchars($buku['penulis'], ENT_QUOTES, 'UTF-8'); ?>
                            </p>

                            <p>
                                Kategori:
                                <?= htmlspecialchars($buku['kategori'], ENT_QUOTES, 'UTF-8'); ?>
                                |
                                Tahun:
                                <?= htmlspecialchars($buku['tahun_terbit'], ENT_QUOTES, 'UTF-8'); ?>
                            </p>

                            <p>
                                Penerbit:
                                <?= !empty($buku['penerbit'])
                                    ? htmlspecialchars($buku['penerbit'], ENT_QUOTES, 'UTF-8')
                                    : '-'; ?>
                            </p>

                            <p>
                                Stok:
                                <?= (int)$buku['stok']; ?>
                            </p>

                            <?php if ((int)$buku['stok'] > 0): ?>
                                <span class="lencana">Tersedia</span>
                            <?php else: ?>
                                <span class="lencana">Stok Habis</span>
                            <?php endif; ?>

                        </div>

                        <div class="kat-aksi">

                            <a
                                href="detailkoleksi.php?id=<?= (int)$buku['id_buku']; ?>"
                                class="btn-hijau"
                            >
                                Lihat Detail
                            </a>

                        </div>

                    </article>

                <?php endwhile; ?>

            <?php else: ?>

                <div class="katalog-kosong">

                    <h3>Koleksi Tidak Ditemukan</h3>

                    <p>
                        Maaf, buku yang kamu cari belum tersedia.
                        Silakan coba kata kunci atau filter lainnya.
                    </p>

                    <a href="katalog.php" class="btn-hijau">
                        Lihat Semua Koleksi
                    </a>

                </div>

            <?php endif; ?>

        </div>

    </main>

</div>

<!-- =========================================
     FOOTER
========================================= -->

<footer>

    <hr>

    <div class="col">
        <p>Kontak Lembaga: perpustakaan@man2rembang.sch.id</p>
        <p>&copy; 2026 Perpustakaan Al-Kautsar MAN 2 Rembang</p>
    </div>

    <div class="col">
        <p>Alamat: Jl. Sunan Bonang KM 01, Lasem, Kabupaten Rembang, Jawa Tengah</p>
    </div>

    <div class="col">
        <p>Jam Layanan: Senin&ndash;Jumat, 07.00&ndash;15.00 WIB</p>
        <p><a href="loginpetugas.php">Masuk sebagai petugas</a></p>
    </div>

    <p>
        &copy; Perpustakaan Al-Kautsar MAN 2 Rembang.
        Dibuat Oleh: Arsyanti Munisya Putri NIM:250911725851
    </p>

</footer>

</body>
</html>

<?php
mysqli_stmt_close($stmt);
?>
