
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>
        <?= !empty($judul_halaman)
            ? htmlspecialchars($judul_halaman, ENT_QUOTES, 'UTF-8')
            : 'Perpustakaan Al-Kautsar MAN 2 Rembang'; ?>
    </title>

    <!-- CSS UTAMA -->
    <link rel="stylesheet" href="style.css">

    <!-- CSS KHUSUS HALAMAN -->
    <?php
    if (!empty($css_halaman)) {
    echo '<link rel="stylesheet" href="' .
        htmlspecialchars($css_halaman, ENT_QUOTES, 'UTF-8') .
        '?v=2">';
}
    ?>

    <!-- GOOGLE FONTS -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Lato:ital,wght@0,100;0,300;0,400;0,700;0,900;1,100;1,300;1,400;1,700;1,900&family=Roboto+Condensed:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
</head>

<body>

<!-- HEADER -->
<header class="top">

    <!-- IDENTITAS PERPUSTAKAAN -->
    <div class="brand">

        <div class="logo-box">
            <img src="gambar koleksi/logo-man-2-rembang.png"
                 alt="Logo MAN 2 Rembang">
        </div>

        <div>
            <h1>Perpustakaan Al-Kautsar</h1>
            <p>MAN 2 Rembang</p>
        </div>

    </div>

    <!-- BAGIAN KANAN HEADER -->
    <div class="header-right">

        <!-- MASUK DAN DAFTAR -->
        <a href="loginpengguna.php" class="auth-link">
            MASUK/Daftar
        </a>

        <!-- FORM PENCARIAN -->
        <form
            class="search-box"
            action="katalog.php"
            method="GET"
            role="search"
            style="
                background-color: #FFFDF5;
                width: 360px;
                height: 54px;
                padding: 8px 12px;
                border-radius: 8px;
                display: flex;
                align-items: center;
                gap: 8px;
                box-sizing: border-box;
            "
        >

            <input
                type="search"
                name="kata_kunci"
                placeholder="Ketik judul, pengarang, atau kategori..."
                aria-label="Cari koleksi buku"
                required
                style="
                    flex: 1;
                    min-width: 0;
                    width: 100%;
                    height: 100%;
                    padding: 0 4px;
                    border: none;
                    outline: none;
                    box-shadow: none;
                    background: transparent;
                    font-family: Lato, sans-serif;
                    font-size: 14px;
                    color: #1A1A1A;
                    box-sizing: border-box;
                "
            >

            <button
                type="submit"
                aria-label="Cari buku"
                style="
                    width: 32px;
                    height: 32px;
                    flex-shrink: 0;
                    border: none;
                    outline: none;
                    background: transparent;
                    box-shadow: none;
                    cursor: pointer;
                    font-size: 20px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                "
            >
                &#128269;
            </button>

        </form>

    </div>

</header>

<!-- NAVIGASI -->
<nav class="topbar">

    <a href="index.php">BERANDA</a>
    <a href="katalog.php">Katalog</a>
    <a href="layanan.php">Layanan</a>
    <a href="tentang-kami.php">Tentang Kami</a>

</nav>
