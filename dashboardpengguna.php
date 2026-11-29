
<?php
session_start();

// =================================
// PEMERIKSAAN LOGIN ANGGOTA
// =================================

if (!isset($_SESSION['id_anggota'])) {
    header("Location: loginpengguna.php");
    exit;
}

require_once __DIR__ . "/koneksi.php";

$nama = $_SESSION['nama_anggota'] ?? 'Anggota';
$id_anggota = (int) $_SESSION['id_anggota'];


// =================================
// PESAN PENGEMBALIAN
// =================================

$pesan_pengembalian = "";
$jenis_pesan_pengembalian = "";


// =================================
// PROSES PENGEMBALIAN BUKU
// =================================

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['kembalikan_buku'])
) {

    $id_peminjaman = (int) ($_POST['id_peminjaman'] ?? 0);

    try {

        mysqli_begin_transaction($koneksi);

        // Memastikan transaksi milik anggota yang login
        // dan buku masih berstatus Sedang Dipinjam
        $query_cek = mysqli_prepare($koneksi, "
            SELECT id_buku
            FROM data_peminjaman
            WHERE id_peminjaman = ?
              AND id_anggota = ?
              AND status_peminjaman = 'Sedang Dipinjam'
            FOR UPDATE
        ");

        if (!$query_cek) {
            throw new Exception("Gagal memeriksa data peminjaman.");
        }

        mysqli_stmt_bind_param(
            $query_cek,
            "ii",
            $id_peminjaman,
            $id_anggota
        );

        mysqli_stmt_execute($query_cek);

        $hasil_cek = mysqli_stmt_get_result($query_cek);
        $data_pinjam = mysqli_fetch_assoc($hasil_cek);

        mysqli_stmt_close($query_cek);

        if (!$data_pinjam) {
            throw new Exception(
                "Peminjaman tidak ditemukan atau buku sudah dikembalikan."
            );
        }

        $id_buku = (int) $data_pinjam['id_buku'];


        // Menyimpan data pengembalian
        $query_simpan = mysqli_prepare($koneksi, "
            INSERT INTO data_pengembalian
                (
                    id_peminjaman,
                    tanggal_kembali,
                    denda,
                    status_pengembalian
                )
            VALUES (?, CURDATE(), 0, 'Selesai')
        ");

        if (!$query_simpan) {
            throw new Exception("Gagal menyiapkan data pengembalian.");
        }

        mysqli_stmt_bind_param(
            $query_simpan,
            "i",
            $id_peminjaman
        );

        if (!mysqli_stmt_execute($query_simpan)) {
            throw new Exception(
                "Data pengembalian gagal disimpan: " .
                mysqli_stmt_error($query_simpan)
            );
        }

        mysqli_stmt_close($query_simpan);


        // Mengubah status peminjaman menjadi Selesai
        $query_status = mysqli_prepare($koneksi, "
            UPDATE data_peminjaman
            SET status_peminjaman = 'Selesai'
            WHERE id_peminjaman = ?
              AND id_anggota = ?
              AND status_peminjaman = 'Sedang Dipinjam'
        ");

        if (!$query_status) {
            throw new Exception("Gagal menyiapkan perubahan status.");
        }

        mysqli_stmt_bind_param(
            $query_status,
            "ii",
            $id_peminjaman,
            $id_anggota
        );

        mysqli_stmt_execute($query_status);

        if (mysqli_stmt_affected_rows($query_status) !== 1) {
            throw new Exception("Status peminjaman gagal diperbarui.");
        }

        mysqli_stmt_close($query_status);


        // Menambahkan stok buku sebanyak 1
        $query_stok = mysqli_prepare($koneksi, "
            UPDATE data_buku
            SET stok = stok + 1
            WHERE id_buku = ?
        ");

        if (!$query_stok) {
            throw new Exception("Gagal menyiapkan pembaruan stok.");
        }

        mysqli_stmt_bind_param(
            $query_stok,
            "i",
            $id_buku
        );

        mysqli_stmt_execute($query_stok);

        if (mysqli_stmt_affected_rows($query_stok) !== 1) {
            throw new Exception("Stok buku gagal diperbarui.");
        }

        mysqli_stmt_close($query_stok);


        // Menyelesaikan transaksi database
        mysqli_commit($koneksi);

        $pesan_pengembalian =
            "Buku berhasil dikembalikan. Stok buku telah diperbarui.";

        $jenis_pesan_pengembalian = "berhasil";

    } catch (Throwable $e) {

        mysqli_rollback($koneksi);

        $pesan_pengembalian =
            "Pengembalian gagal: " . $e->getMessage();

        $jenis_pesan_pengembalian = "gagal";
    }
}


// =================================
// MENGAMBIL DATA PEMINJAMAN AKTIF
// =================================

$query_peminjaman = "
    SELECT
        p.id_peminjaman,
        p.kode_peminjaman,
        p.tanggal_pinjam,
        p.tanggal_jatuh_tempo,
        p.status_peminjaman,
        b.judul_buku,
        b.penulis,
        b.gambar_buku AS gambar
    FROM data_peminjaman p
    INNER JOIN data_buku b
        ON p.id_buku = b.id_buku
    WHERE p.id_anggota = ?
      AND p.status_peminjaman = 'Sedang Dipinjam'
    ORDER BY p.id_peminjaman DESC
";

$stmt_peminjaman = mysqli_prepare($koneksi, $query_peminjaman);

if (!$stmt_peminjaman) {
    die("Query peminjaman gagal: " . mysqli_error($koneksi));
}

mysqli_stmt_bind_param(
    $stmt_peminjaman,
    "i",
    $id_anggota
);

mysqli_stmt_execute($stmt_peminjaman);

$result_peminjaman = mysqli_stmt_get_result($stmt_peminjaman);


// =================================
// MENGAMBIL RIWAYAT PENGEMBALIAN
// =================================

$query_riwayat = "
    SELECT
        p.id_peminjaman,
        p.kode_peminjaman,
        p.tanggal_pinjam,
        b.judul_buku,
        b.penulis,
        b.gambar_buku AS gambar,
        pg.tanggal_kembali,
        pg.denda
    FROM data_pengembalian pg
    INNER JOIN data_peminjaman p
        ON pg.id_peminjaman = p.id_peminjaman
    INNER JOIN data_buku b
        ON p.id_buku = b.id_buku
    WHERE p.id_anggota = ?
    ORDER BY pg.tanggal_kembali DESC, pg.id_pengembalian DESC
";

$stmt_riwayat = mysqli_prepare($koneksi, $query_riwayat);

if (!$stmt_riwayat) {
    die("Query riwayat pengembalian gagal: " . mysqli_error($koneksi));
}

mysqli_stmt_bind_param(
    $stmt_riwayat,
    "i",
    $id_anggota
);

mysqli_stmt_execute($stmt_riwayat);

$result_riwayat = mysqli_stmt_get_result($stmt_riwayat);


// =================================
// DATA KOLEKSI BUKU DARI DATABASE
// =================================

$query_koleksi = "
    SELECT
        id_buku AS id,
        judul_buku AS judul,
        penulis,
        kategori,
        tahun_terbit AS tahun,
        gambar_buku AS gambar
    FROM data_buku
    ORDER BY id_buku ASC
";

$result_koleksi = mysqli_query($koneksi, $query_koleksi);

if (!$result_koleksi) {
    die("Data katalog gagal diambil: " . mysqli_error($koneksi));
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard Pengguna | Perpustakaan Al-Kautsar</title>

    <link rel="stylesheet" href="dashboardpengguna.css?v=6">

    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@400;500;700&family=Roboto+Condensed:wght@400;500;600;700&display=swap" rel="stylesheet">

</head>

<body>


<!-- =================================
     HEADER
================================== -->

<header class="header">

    <div class="logo-area">

        <img
            src="gambar koleksi/logo-man-2-rembang.png"
            alt="Logo MAN 2 Rembang"
        >

        <div>
            <h1>Perpustakaan Al-Kautsar</h1>
            <p>MAN 2 Rembang</p>
        </div>

    </div>

    <div class="user-area">

        <span>
            Selamat datang,
            <strong><?= htmlspecialchars($nama); ?></strong>
        </span>

        <a href="logoutpengguna.php" class="btn-logout">
            Keluar
        </a>

    </div>

</header>


<!-- =================================
     NAVIGASI
================================== -->

<nav class="navbar">

    <a
        href="#katalog"
        class="menu-link aktif"
        data-menu="katalog"
        aria-current="page"
    >
        Katalog
    </a>

    <a
        href="#layanan"
        class="menu-link"
        data-menu="layanan"
    >
        Layanan
    </a>

    <a
        href="#tentang"
        class="menu-link"
        data-menu="tentang"
    >
        Tentang Kami
    </a>

</nav>


<main class="container">


<!-- =================================
     PANEL KATALOG
================================== -->

<section id="panel-katalog" class="panel-menu">

    <h2 class="judul-bagian">
        Katalog Koleksi Buku
    </h2>

    <p class="deskripsi-bagian">
        Jelajahi berbagai koleksi buku yang tersedia
        di Perpustakaan Al-Kautsar.
    </p>


    <!-- PENCARIAN DAN KATEGORI -->

    <div class="filter-katalog">

        <input
            type="text"
            id="cariBuku"
            placeholder="Cari judul atau penulis buku..."
            autocomplete="off"
        >

        <select id="filterKategori">

            <option value="">Semua Kategori</option>
            <option value="Pelajaran">Pelajaran</option>
            <option value="Agama">Agama</option>
            <option value="Sains">Sains</option>
            <option value="Referensi">Referensi</option>
            <option value="Lainnya">Lainnya</option>

        </select>

    </div>


    <!-- DAFTAR BUKU DARI DATABASE -->

    <div class="daftar-buku" id="daftarBuku">

        <?php if (mysqli_num_rows($result_koleksi) > 0): ?>

            <?php while ($buku = mysqli_fetch_assoc($result_koleksi)): ?>

                <div
                    class="kartu-buku"
                    data-judul="<?= htmlspecialchars(strtolower((string) $buku['judul'])); ?>"
                    data-penulis="<?= htmlspecialchars(strtolower((string) $buku['penulis'])); ?>"
                    data-kategori="<?= htmlspecialchars((string) $buku['kategori']); ?>"
                >

                    <?php if (!empty($buku['gambar'])): ?>

                        <img
                            src="<?= htmlspecialchars($buku['gambar']); ?>"
                            alt="<?= htmlspecialchars($buku['judul']); ?>"
                        >

                    <?php else: ?>

                        <div class="gambar-kosong">
                            Sampul buku belum tersedia
                        </div>

                    <?php endif; ?>


                    <div class="info-buku">

                        <h3>
                            <?= htmlspecialchars($buku['judul']); ?>
                        </h3>

                        <p>
                            <strong>Penulis:</strong>
                            <?= htmlspecialchars($buku['penulis'] ?? '-'); ?>
                        </p>

                        <p>
                            <strong>Kategori:</strong>
                            <?= htmlspecialchars($buku['kategori'] ?? '-'); ?>
                        </p>

                        <p>
                            <strong>Tahun:</strong>
                            <?= htmlspecialchars((string) ($buku['tahun'] ?? '-')); ?>
                        </p>

                        <a
                            href="detailkoleksipengguna.php?id=<?= (int) $buku['id']; ?>"
                            class="btn-detail"
                        >
                            Lihat Detail
                        </a>

                    </div>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <p class="data-kosong">
                Belum ada koleksi buku yang tersedia.
            </p>

        <?php endif; ?>

    </div>


    <p id="pesanKosong" hidden>
        Buku yang Anda cari tidak ditemukan.
        Silakan coba kata kunci atau kategori lainnya.
    </p>

</section>



<!-- =================================
     PANEL LAYANAN
================================== -->

<section id="panel-layanan" class="panel-menu" hidden>

    <h2 class="judul-bagian">
        Layanan Perpustakaan
    </h2>

    <p class="deskripsi-bagian">
        Pantau informasi peminjaman dan pengembalian
        buku yang Anda lakukan di Perpustakaan Al-Kautsar.
    </p>


    <!-- PESAN HASIL PENGEMBALIAN -->

    <?php if (!empty($pesan_pengembalian)): ?>

        <div class="pesan-transaksi <?= htmlspecialchars($jenis_pesan_pengembalian); ?>">
            <?= htmlspecialchars($pesan_pengembalian); ?>
        </div>

    <?php endif; ?>


    <!-- =================================
         PEMINJAMAN AKTIF
    ================================== -->

    <div class="bagian-peminjaman">

        <h3 class="judul-layanan">
            Peminjaman Aktif
        </h3>

        <p class="deskripsi-layanan">
            Berikut adalah daftar buku yang masih Anda pinjam.
            Tekan tombol Kembalikan Buku jika ingin mengembalikannya.
        </p>


        <?php if (mysqli_num_rows($result_peminjaman) > 0): ?>

            <div class="daftar-peminjaman">

                <?php while ($peminjaman = mysqli_fetch_assoc($result_peminjaman)): ?>

                    <div class="kartu-peminjaman">

                        <?php if (!empty($peminjaman['gambar'])): ?>

                            <img
                                src="<?= htmlspecialchars($peminjaman['gambar']); ?>"
                                alt="<?= htmlspecialchars($peminjaman['judul_buku']); ?>"
                                class="gambar-peminjaman"
                            >

                        <?php else: ?>

                            <div class="gambar-peminjaman gambar-kosong">
                                Tidak ada gambar
                            </div>

                        <?php endif; ?>


                        <div class="detail-peminjaman">

                            <h4>
                                <?= htmlspecialchars($peminjaman['judul_buku']); ?>
                            </h4>

                            <p>
                                <strong>Penulis:</strong>
                                <?= htmlspecialchars($peminjaman['penulis'] ?? '-'); ?>
                            </p>

                            <p>
                                <strong>Kode Peminjaman:</strong>
                                <?= htmlspecialchars($peminjaman['kode_peminjaman']); ?>
                            </p>

                            <p>
                                <strong>Tanggal Pinjam:</strong>
                                <?= date('d-m-Y', strtotime($peminjaman['tanggal_pinjam'])); ?>
                            </p>

                            <p>
                                <strong>Tanggal Jatuh Tempo:</strong>
                                <?= date('d-m-Y', strtotime($peminjaman['tanggal_jatuh_tempo'])); ?>
                            </p>

                            <span class="status-peminjaman">
                                <?= htmlspecialchars($peminjaman['status_peminjaman']); ?>
                            </span>


                            <!-- TOMBOL KEMBALIKAN BUKU -->

                            <form
                                method="POST"
                                class="form-pengembalian"
                                onsubmit="return confirm('Apakah Anda yakin ingin mengembalikan buku ini?');"
                            >

                                <input
                                    type="hidden"
                                    name="id_peminjaman"
                                    value="<?= (int) $peminjaman['id_peminjaman']; ?>"
                                >

                                <button
                                    type="submit"
                                    name="kembalikan_buku"
                                    value="1"
                                    class="btn-layanan"
                                >
                                    Kembalikan Buku
                                </button>

                            </form>

                        </div>

                    </div>

                <?php endwhile; ?>

            </div>


        <?php else: ?>

            <div class="peminjaman-kosong">

                <h4>Belum Ada Peminjaman Aktif</h4>

                <p>
                    Saat ini Anda belum memiliki buku yang sedang dipinjam.
                    Silakan kunjungi katalog untuk memilih buku yang ingin dipinjam.
                </p>

                <a
                    href="#katalog"
                    class="btn-layanan"
                    id="btnLihatKatalog"
                >
                    Lihat Katalog Buku
                </a>

            </div>

        <?php endif; ?>

    </div>



    <!-- =================================
         RIWAYAT PENGEMBALIAN
    ================================== -->

    <div class="bagian-riwayat">

        <h3 class="judul-layanan">
            Riwayat Pengembalian
        </h3>

        <p class="deskripsi-layanan">
            Berikut adalah daftar buku yang sudah berhasil Anda kembalikan.
        </p>


        <?php if (mysqli_num_rows($result_riwayat) > 0): ?>

            <div class="daftar-peminjaman">

                <?php while ($riwayat = mysqli_fetch_assoc($result_riwayat)): ?>

                    <div class="kartu-peminjaman kartu-riwayat">

                        <?php if (!empty($riwayat['gambar'])): ?>

                            <img
                                src="<?= htmlspecialchars($riwayat['gambar']); ?>"
                                alt="<?= htmlspecialchars($riwayat['judul_buku']); ?>"
                                class="gambar-peminjaman"
                            >

                        <?php else: ?>

                            <div class="gambar-peminjaman gambar-kosong">
                                Tidak ada gambar
                            </div>

                        <?php endif; ?>


                        <div class="detail-peminjaman">

                            <h4>
                                <?= htmlspecialchars($riwayat['judul_buku']); ?>
                            </h4>

                            <p>
                                <strong>Penulis:</strong>
                                <?= htmlspecialchars($riwayat['penulis'] ?? '-'); ?>
                            </p>

                            <p>
                                <strong>Kode Peminjaman:</strong>
                                <?= htmlspecialchars($riwayat['kode_peminjaman']); ?>
                            </p>

                            <p>
                                <strong>Tanggal Pinjam:</strong>
                                <?= date('d-m-Y', strtotime($riwayat['tanggal_pinjam'])); ?>
                            </p>

                            <p>
                                <strong>Tanggal Pengembalian:</strong>
                                <?= date('d-m-Y', strtotime($riwayat['tanggal_kembali'])); ?>
                            </p>

                            <p>
                                <strong>Denda:</strong>
                                Rp <?= number_format((float) $riwayat['denda'], 0, ',', '.'); ?>
                            </p>

                            <span class="status-peminjaman status-dikembalikan">
                                Dikembalikan
                            </span>

                        </div>

                    </div>

                <?php endwhile; ?>

            </div>


        <?php else: ?>

            <div class="peminjaman-kosong">

                <h4>Belum Ada Riwayat Pengembalian</h4>

                <p>
                    Buku yang sudah Anda kembalikan akan ditampilkan
                    di bagian ini.
                </p>

            </div>

        <?php endif; ?>

    </div>

</section>



<!-- =================================
     PANEL TENTANG KAMI
================================== -->

<section id="panel-tentang" class="panel-menu" hidden>


    <!-- PEMBUKA TENTANG KAMI -->

    <div class="tentang-hero">

        <span class="tentang-label">
            PROFIL PERPUSTAKAAN
        </span>

        <h2>
            Tentang Kami
        </h2>

        <p>
            Mengenal lebih dekat Perpustakaan Al-Kautsar,
            ruang untuk membaca, belajar, dan menemukan
            berbagai pengetahuan.
        </p>

    </div>


    <!-- PROFIL PERPUSTAKAAN -->

    <div class="tentang-pembuka">

        <div class="tentang-judul">

            <span class="garis-hijau"></span>

            <h3>
                Perpustakaan Al-Kautsar
            </h3>

        </div>

        <p>
            Perpustakaan Al-Kautsar merupakan perpustakaan
            yang berada di lingkungan MAN 2 Rembang.
            Perpustakaan hadir sebagai pusat informasi
            dan sumber belajar untuk mendukung kegiatan
            pendidikan bagi seluruh warga madrasah.
        </p>

        <p>
            Berbagai koleksi bacaan tersedia, mulai dari
            buku pelajaran, buku pengetahuan, buku referensi,
            hingga bacaan umum. Melalui koleksi tersebut,
            perpustakaan berupaya menumbuhkan minat baca
            dan memperluas wawasan para anggotanya.
        </p>

    </div>


    <!-- LAYANAN DIGITAL -->

    <div class="tentang-digital">

        <div class="tentang-judul">

            <span class="garis-hijau"></span>

            <h3>
                Perpustakaan di Era Digital
            </h3>

        </div>

        <p>
            Seiring perkembangan teknologi, Perpustakaan
            Al-Kautsar turut menghadirkan layanan berbasis
            digital untuk mempermudah akses informasi.
            Melalui website ini, anggota dapat menelusuri
            katalog buku serta mengakses informasi layanan
            peminjaman dan pengembalian.
        </p>

        <p>
            Kehadiran layanan digital diharapkan dapat
            memberikan pengalaman yang lebih praktis,
            efektif, dan mudah dijangkau oleh seluruh
            anggota perpustakaan.
        </p>

    </div>


    <!-- INFORMASI PERPUSTAKAAN -->

    <div class="tentang-informasi">

        <div class="tentang-judul">

            <span class="garis-hijau"></span>

            <h3>
                Informasi Perpustakaan
            </h3>

        </div>


        <div class="info-perpustakaan">


            <div class="item-informasi">

                <span class="ikon-info">▣</span>

                <p>Nama Perpustakaan</p>

                <strong>
                    Perpustakaan Al-Kautsar
                </strong>

            </div>


            <div class="item-informasi">

                <span class="ikon-info">▤</span>

                <p>Instansi</p>

                <strong>
                    MAN 2 Rembang
                </strong>

            </div>


            <div class="item-informasi">

                <span class="ikon-info">⌖</span>

                <p>Alamat</p>

                <strong>
                    JL. Sunan Bonang KM 01, Lasem,
                    Kabupaten Rembang, Jawa Tengah
                </strong>

            </div>


        </div>

    </div>


    <!-- KOMITMEN PERPUSTAKAAN -->

    <div class="tentang-komitmen">

        <span class="komitmen-label">
            KOMITMEN KAMI
        </span>

        <h3>
            Membangun Generasi Melalui Literasi
        </h3>

        <p>
            Kami berkomitmen untuk menjadi ruang belajar
            yang nyaman, menyediakan sumber informasi
            yang bermanfaat, serta mendukung tumbuhnya
            budaya literasi di lingkungan MAN 2 Rembang.
        </p>

        <div class="kutipan-komitmen">
            "Melayani dengan Ilmu, Membangun Generasi."
        </div>

    </div>


</section>

</main>



<!-- =================================
     FOOTER
================================== -->

<footer class="footer">

    <p>
        © 2026 Perpustakaan Al-Kautsar MAN 2 Rembang |
        Melayani dengan Ilmu, Membangun Generasi
    </p>

</footer>



<!-- =================================
     JAVASCRIPT
================================== -->

<script>

// =================================
// NAVIGASI MENU
// =================================

const menuLinks = document.querySelectorAll('.menu-link');

const panelKatalog = document.getElementById('panel-katalog');
const panelLayanan = document.getElementById('panel-layanan');
const panelTentang = document.getElementById('panel-tentang');

const semuaPanel = [
    panelKatalog,
    panelLayanan,
    panelTentang
];


function tampilkanMenu(menuDipilih) {

    // Sembunyikan semua panel
    semuaPanel.forEach(function(panel) {
        panel.hidden = true;
    });


    // Tampilkan panel yang dipilih
    if (menuDipilih === 'katalog') {

        panelKatalog.hidden = false;

    } else if (menuDipilih === 'layanan') {

        panelLayanan.hidden = false;

    } else if (menuDipilih === 'tentang') {

        panelTentang.hidden = false;

    }


    // Atur menu aktif
    menuLinks.forEach(function(link) {

        link.classList.remove('aktif');
        link.removeAttribute('aria-current');

    });


    const menuAktif = document.querySelector(
        '.menu-link[data-menu="' + menuDipilih + '"]'
    );


    if (menuAktif) {

        menuAktif.classList.add('aktif');
        menuAktif.setAttribute('aria-current', 'page');

    }


    // Memperbarui alamat halaman
    if (window.location.hash !== '#' + menuDipilih) {
        window.location.hash = menuDipilih;
    }


    window.scrollTo({
        top: 0,
        behavior: 'smooth'
    });

}


// Event klik navigasi
menuLinks.forEach(function(link) {

    link.addEventListener('click', function(event) {

        event.preventDefault();

        tampilkanMenu(this.dataset.menu);

    });

});


// Tombol kembali ke katalog
const btnLihatKatalog = document.getElementById('btnLihatKatalog');

if (btnLihatKatalog) {

    btnLihatKatalog.addEventListener('click', function(event) {

        event.preventDefault();

        tampilkanMenu('katalog');

    });

}


// =================================
// MENENTUKAN PANEL SAAT HALAMAN DIBUKA
// =================================

const hashHalaman = window.location.hash.replace('#', '');

const menuDariURL = ['katalog', 'layanan', 'tentang'].includes(hashHalaman)
    ? hashHalaman
    : 'katalog';


// Jika baru selesai mengembalikan buku,
// tampilkan panel Layanan
<?php if (!empty($pesan_pengembalian)): ?>

    tampilkanMenu('layanan');

<?php else: ?>

    tampilkanMenu(menuDariURL);

<?php endif; ?>



// =================================
// PENCARIAN DAN FILTER KATEGORI
// =================================

const cariBuku = document.getElementById('cariBuku');
const filterKategori = document.getElementById('filterKategori');
const kartuBuku = document.querySelectorAll('.kartu-buku');
const pesanKosong = document.getElementById('pesanKosong');


function filterBuku() {

    const kataKunci = cariBuku.value.toLowerCase().trim();
    const kategoriDipilih = filterKategori.value;

    let jumlahTampil = 0;


    kartuBuku.forEach(function(kartu) {

        const judul = kartu.dataset.judul;
        const penulis = kartu.dataset.penulis;
        const kategori = kartu.dataset.kategori;


        const cocokKataKunci =
            judul.includes(kataKunci) ||
            penulis.includes(kataKunci);


        const cocokKategori =
            kategoriDipilih === '' ||
            kategori === kategoriDipilih;


        if (cocokKataKunci && cocokKategori) {

            kartu.style.display = '';
            jumlahTampil++;

        } else {

            kartu.style.display = 'none';

        }

    });


    pesanKosong.hidden = jumlahTampil !== 0;

}


// Pencarian saat pengguna mengetik
if (cariBuku) {
    cariBuku.addEventListener('input', filterBuku);
}


// Filter saat kategori dipilih
if (filterKategori) {
    filterKategori.addEventListener('change', filterBuku);
}

</script>

</body>
</html>
