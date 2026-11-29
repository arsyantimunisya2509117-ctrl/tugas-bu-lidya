
<?php
$judul_halaman = "Detail Koleksi";

// Data seluruh koleksi buku
$koleksi = [
    1 => [
        "judul" => "Biologi Radiasi",
        "pengarang" => "Mukh Syaifudin",
        "kategori" => "Sains",
        "tahun" => "2023",
        "penerbit" => "Jakarta: Penerbit BRIN, 2023",
        "gambar" => "gambar koleksi/biologi radiasi.jpg",
        "status" => "Tersedia (1 eksemplar)",
        "deskripsi" => "Buku ini membahas pengertian radiasi, interaksi radiasi dengan materi, dosis radiasi, pengukuran dan perhitungan dosis, serta pengaruh radiasi terhadap manusia. Buku ini juga membahas penerapan biologi radiasi, khususnya dalam bidang medis."
    ],

    2 => [
        "judul" => "Pendidikan Pancasila untuk SMA/MA/SMK/MAK Kelas XI",
        "pengarang" => "Ali Usman, Siti Nurjanah, Sri Cahyati",
        "kategori" => "Pelajaran",
        "tahun" => "2023",
        "penerbit" => "Tidak dicantumkan",
        "gambar" => "gambar koleksi/Pendidikan Pancasila untuk SMAMASMKMAK Kelas XI (rev 2023).jpg",
        "status" => "Tersedia",
        "deskripsi" => "Buku ini merupakan bahan pembelajaran Pendidikan Pancasila untuk peserta didik kelas XI. Materinya membantu siswa memahami nilai-nilai Pancasila, kehidupan berbangsa dan bernegara, serta penerapan nilai Pancasila dalam kehidupan sehari-hari."
    ],

    3 => [
        "judul" => "Planktonologi",
        "pengarang" => "Anita Padang",
        "kategori" => "Sains",
        "tahun" => "2023",
        "penerbit" => "Tidak dicantumkan",
        "gambar" => "gambar koleksi/Planktonologi.jpg",
        "status" => "Tersedia",
        "deskripsi" => "Buku ini membahas plankton sebagai organisme yang hidup melayang di perairan. Pembahasan mengenai jenis, karakteristik, dan peranan plankton dapat membantu pembaca mengenal kehidupan organisme perairan serta hubungannya dengan ekosistem."
    ],

    4 => [
        "judul" => "Pendidikan Toleransi Agama",
        "pengarang" => "Kevin Nobel Kurniawan",
        "kategori" => "Agama",
        "tahun" => "2021",
        "penerbit" => "Tidak dicantumkan",
        "gambar" => "gambar koleksi/Pendidikan Toleransi Agama .jpg",
        "status" => "Tersedia",
        "deskripsi" => "Buku ini membahas pentingnya sikap toleransi dalam kehidupan beragama. Pembahasannya berkaitan dengan sikap saling menghormati, menghargai perbedaan, dan membangun kehidupan masyarakat yang damai."
    ],

    5 => [
        "judul" => "Pendidikan Agama Islam dan Budi Pekerti",
        "pengarang" => "Abd. Rahman, Hery Nugroho",
        "kategori" => "Agama",
        "tahun" => "2021",
        "penerbit" => "Tidak dicantumkan",
        "gambar" => "gambar koleksi/Pendidikan Agama Islam dan Budi Pekerti.jpg",
        "status" => "Tersedia",
        "deskripsi" => "Buku ini merupakan bahan pembelajaran Pendidikan Agama Islam dan Budi Pekerti. Materinya mendukung pemahaman peserta didik mengenai ajaran Islam serta penerapan nilai-nilai keagamaan dan akhlak dalam kehidupan sehari-hari."
    ],

    6 => [
        "judul" => "Produk Pangan Berbasis Tempe dan Aplikasinya",
        "pengarang" => "Dini Ariani, Mukhammad Angwar",
        "kategori" => "Referensi",
        "tahun" => "2018",
        "penerbit" => "Tidak dicantumkan",
        "gambar" => "gambar koleksi/Produk pangan berbasis tempe dan aplikasinya.jpg",
        "status" => "Tersedia",
        "deskripsi" => "Buku ini membahas tempe sebagai bahan pangan serta berbagai produk pangan yang dapat diolah dari tempe. Buku ini dapat menjadi sumber informasi mengenai pemanfaatan tempe dan penerapannya dalam pengembangan produk pangan."
    ],

    7 => [
        "judul" => "Sekolahku Rumah Sehatku",
        "pengarang" => "Juandanilsyah, Suhartono Arham",
        "kategori" => "Sains",
        "tahun" => "2022",
        "penerbit" => "Tidak dicantumkan",
        "gambar" => "gambar koleksi/Sekolahku Rumah Sehatku.jpg",
        "status" => "Tersedia",
        "deskripsi" => "Buku ini membahas pentingnya menciptakan lingkungan sekolah yang sehat. Pembahasannya berkaitan dengan kebersihan, kesehatan lingkungan, dan kebiasaan hidup sehat di lingkungan sekolah."
    ],

    8 => [
        "judul" => "Penanggalan Radioaktif: Mengungkap Sejarah dan Peradaban Bumi dengan Teknik Nuklir",
        "pengarang" => "Mukhlis Akhadi",
        "kategori" => "Sains",
        "tahun" => "2023",
        "penerbit" => "Tidak dicantumkan",
        "gambar" => "gambar koleksi/Penanggalan radioaktif mengungkap sejarah dan peradaban bumi dengan teknik nuklir.jpg",
        "status" => "Tersedia",
        "deskripsi" => "Buku ini membahas penggunaan teknik nuklir dan penanggalan radioaktif untuk memperkirakan usia berbagai benda dan peristiwa. Materinya berkaitan dengan pemanfaatan ilmu pengetahuan untuk memahami sejarah dan perkembangan bumi."
    ],

    9 => [
        "judul" => "Pembelajaran Literasi dan Numerasi Berbasis Proyek di Masa Pandemi Covid-19",
        "pengarang" => "Foy Ario, Keke Taruli Aritonang, Vudu Abdul Rahman",
        "kategori" => "Referensi",
        "tahun" => "2021",
        "penerbit" => "Tidak dicantumkan",
        "gambar" => "gambar koleksi/Pembelajaran literasi dan numerasi berbasis proyek di masa pandemi covid-19.jpg",
        "status" => "Tersedia",
        "deskripsi" => "Buku ini membahas pembelajaran literasi dan numerasi dengan pendekatan berbasis proyek pada masa pandemi Covid-19. Buku ini dapat menjadi referensi mengenai pelaksanaan pembelajaran dan pengembangan kemampuan peserta didik."
    ]
];

// Mengambil ID buku dari URL
$id = isset($_GET['id']) ? (int) $_GET['id'] : 1;

// Memeriksa apakah ID buku tersedia
if (!isset($koleksi[$id])) {
    http_response_code(404);
    echo "Koleksi tidak ditemukan.";
    exit;
}

$buku = $koleksi[$id];

// Memilih tiga koleksi terkait selain buku yang sedang dibuka
$koleksi_terkait = [];

foreach ($koleksi as $nomor => $item) {
    if ($nomor != $id && $item['kategori'] == $buku['kategori']) {
        $koleksi_terkait[$nomor] = $item;
    }
}

// Jika koleksi dengan kategori sama kurang dari tiga,
// tambahkan buku dari kategori lain
if (count($koleksi_terkait) < 3) {
    foreach ($koleksi as $nomor => $item) {
        if ($nomor != $id && !isset($koleksi_terkait[$nomor])) {
            $koleksi_terkait[$nomor] = $item;
        }

        if (count($koleksi_terkait) >= 3) {
            break;
        }
    }
}

include __DIR__ . "/layout/header.php";
?>

<div class="kat-breadcrumb">
    <a href="katalog.php" class="btn-kembali">
        &larr; Kembali ke Katalog
    </a>

    <span>
        Beranda &gt; Katalog &gt;
        <?php echo htmlspecialchars($buku['kategori']); ?> &gt;
        <?php echo htmlspecialchars($buku['judul']); ?>
    </span>
</div>

<div class="det-judul-bar">
    <h2>Detail Koleksi</h2>
</div>

<div class="det-wrap">

    <section class="det-isi">

        <div class="det-sampul ada-gambar">
            <img
                src="<?php echo htmlspecialchars($buku['gambar']); ?>"
                alt="Sampul <?php echo htmlspecialchars($buku['judul']); ?>"
            >
        </div>

        <div class="det-metadata">
            <h3>Metadata Koleksi</h3>

            <table class="det-tabel">
                <tbody>
                    <tr>
                        <th scope="row">Judul</th>
                        <td><?php echo htmlspecialchars($buku['judul']); ?></td>
                    </tr>

                    <tr>
                        <th scope="row">Pengarang</th>
                        <td><?php echo htmlspecialchars($buku['pengarang']); ?></td>
                    </tr>

                    <tr>
                        <th scope="row">Kategori</th>
                        <td><?php echo htmlspecialchars($buku['kategori']); ?></td>
                    </tr>

                    <tr>
                        <th scope="row">Tahun Terbit</th>
                        <td><?php echo htmlspecialchars($buku['tahun']); ?></td>
                    </tr>

                    <tr>
                        <th scope="row">Penerbit</th>
                        <td><?php echo htmlspecialchars($buku['penerbit']); ?></td>
                    </tr>

                    <tr>
                        <th scope="row">Status Ketersediaan</th>
                        <td><?php echo htmlspecialchars($buku['status']); ?></td>
                    </tr>
                </tbody>
                       </table>

            <div class="det-tombol">
                <a href="loginpengguna.php" class="btn-hijau">
                    Pinjam
                </a>
            </div>

        </div>

    </section>

    <section class="det-deskripsi">
        <h3>Deskripsi Koleksi</h3>

        <p>
            <?php echo htmlspecialchars($buku['deskripsi']); ?>
        </p>
    </section>

    <section class="det-terkait">
        <h3>Koleksi Terkait</h3>

        <div class="collection-grid">

            <?php foreach ($koleksi_terkait as $nomor => $item): ?>

                <a href="detailkoleksi.php?id=<?php echo $nomor; ?>"
                   class="book-card">

                    <img
                        src="<?php echo htmlspecialchars($item['gambar']); ?>"
                        alt="Sampul <?php echo htmlspecialchars($item['judul']); ?>"
                    >

                    <p>
                        <strong>
                            <?php echo htmlspecialchars($item['judul']); ?>
                        </strong>
                    </p>

                    <p>
                        Pengarang:
                        <?php echo htmlspecialchars($item['pengarang']); ?>
                    </p>

                    <p>
                        Kategori:
                        <?php echo htmlspecialchars($item['kategori']); ?>
                    </p>

                    <p>
                        Status:
                        <?php echo htmlspecialchars($item['status']); ?>
                    </p>

                    <span class="btn-hijau">Lihat Detail</span>

                </a>

            <?php endforeach; ?>

        </div>
    </section>

</div>

<script>
function bagikanKoleksi() {
    const dataBagikan = {
        title: document.title,
        text: "Lihat koleksi perpustakaan ini.",
        url: window.location.href
    };

    if (navigator.share) {
        navigator.share(dataBagikan);
    } else if (navigator.clipboard) {
        navigator.clipboard.writeText(window.location.href)
            .then(() => alert("Link detail koleksi berhasil disalin."));
    } else {
        alert("Silakan salin alamat halaman ini untuk membagikannya.");
    }
}
</script>

<?php include __DIR__ . "/layout/footer.php"; ?>
