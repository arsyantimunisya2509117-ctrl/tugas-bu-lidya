<?php
$judul_halaman = "Perpustakaan Al-Kautsar MAN 2 Rembang";
include "layout/header.php";
?>

<div class="layout">


    <aside class="sidebar">
        <h2>Filter Koleksi</h2>
        <div class="filter-group">
            <div class="filter-title">Kategori</div>
            <ul>
                <li><a href="katalog.php">Pelajaran</a></li>
                <li><a href="katalog.php">Agama</a></li>
                <li><a href="katalog.php">Sains</a></li>
                <li><a href="katalog.php">Referensi</a></li>
            </ul>
        </div>

        <div class="filter-group">
            <div class="filter-title">Era/Tahun</div>
            <ul>
                <li><a href="katalog.php">2020-2026</a></li>
                <li><a href="katalog.php">2010-2019</a></li>
                <li><a href="katalog.php">Sebelum 2010</a></li>
            </ul>
        </div>

        <div class="filter-group">
            <div class="filter-title">Jenis Media</div>
            <ul>
                <li><a href="katalog.php">Buku Cetak</a></li>
                <li><a href="katalog.php">Digital/E-book</a></li>
            </ul>
        </div>
    </aside>

    <main>
        <section class="welcome">
            <h2>Selamat Datang di Perpustakaan Al-Kautsar MAN 2 Rembang</h2>
            <p>
                Perpustakaan Al-Kautsar merupakan unit penunjang akademik Madrasah Aliyah Negeri 2 Rembang yang berfokus pada penyediaan layanan literasi bagi siswa, guru, dan tenaga kependidikan.
                <br>Perpustakaan ini menyediakan koleksi bahan bacaan cetak maupun digital guna mendukung proses belajar-mengajar, penulisan karya ilmiah siswa, serta pengembangan budaya literasi di lingkungan madrasah.
                <br><img src="gambar man 2/DEPAN-MAN.jpeg" alt="Foto bagian depan MAN 2 Rembang">
            </p>
        </section>
        <section class="section-block">
  <h2>Kategori Unggulan</h2>
  <div class="category-grid">
    <a href="katalog.php?kategori=Pelajaran">Pelajaran</a>
    <a href="katalog.php?kategori=Agama">Agama</a>
    <a href="katalog.php?kategori=Sains">Sains</a>
    <a href="katalog.php?kategori=Referensi">Referensi</a>
    <a href="katalog.php?kategori=Lainnya">Lainnya</a>
  </div>
    </section>

    <section class="section-block">
      <h2>Koleksi Terbaru</h2>
      <div class="collection-grid">
        <a href="detail.php" class="book-card">
         <img src="gambar koleksi/biologi radiasi.jpg" alt="Sampul Biologi Radiasi">
         <p>Judul Buku:Biologi Radiasi</p>
         <p>Nama Pengarang: Mukh Syaifudin</p>
         <p>Kategori: Sains</p>
         <p>Status Ketersediaan: Tersedia</p>
         <p>Lokasi Rak: Rak 1</p>
        </a>
        <a href="detail.php" class="book-card">
          <img src="gambar koleksi/Pendidikan Pancasila untuk SMAMASMKMAK Kelas XI (rev 2023).jpg" alt="Sampul Pendidikan Pancasila untuk SMA/MA/SMK/MAK Kelas XI ">
          <p>Judul Buku: Pendidikan Pancasila untuk SMA/MA/SMK/MAK Kelas XI</p>
          <p>Nama Pengarang:  Ali Usman, Siti Nurjanah, Sri Cahyati</p>
          <p>Kategori: Pendidikan</p>
          <p>Status Ketersediaan: Tersedia</p>
          <p>Lokasi Rak: Rak 2</p>
        </a>
        <a href="detail.php" class="book-card">
          <img src="gambar koleksi/Planktonologi.jpg" alt="Sampul Planktonologi">
          <p>Judul Buku: Planktonologi</p>
          <p>Nama Pengarang: Anita Padang</p>
          <p>Kategori: Sains</p>
          <p>Status Ketersediaan: Tersedia</p>
          <p>Lokasi Rak: Rak 3</p>
        </a>
      </div>
    </section>
</main>
</div>
<?php include "layout/footer.php"; ?>