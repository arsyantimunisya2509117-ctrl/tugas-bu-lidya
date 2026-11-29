
<?php
// =============================================
// PENGELOLAAN KOLEKSI BUKU
// PERPUSTAKAAN AL-KAUTSAR MAN 2 REMBANG
// TAMBAH, CARI, DAN HAPUS BUKU
// =============================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Memeriksa login petugas
if (empty($_SESSION['petugas'])) {
    header("Location: loginpetugas.php");
    exit;
}

require_once __DIR__ . "/koneksi.php";

$judul_halaman = "Pengelolaan Koleksi Buku";
$css_halaman = "tambahbuku.css";

// Token keamanan
if (empty($_SESSION['token_koleksi'])) {
    $_SESSION['token_koleksi'] = bin2hex(random_bytes(32));
}

$token = $_SESSION['token_koleksi'];

// Pesan sementara
$pesan = $_SESSION['pesan_koleksi'] ?? "";
$jenis_pesan = $_SESSION['jenis_pesan_koleksi'] ?? "";

unset($_SESSION['pesan_koleksi'], $_SESSION['jenis_pesan_koleksi']);

// =============================================
// PROSES FORM TAMBAH DAN HAPUS
// =============================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token_form = $_POST['token'] ?? '';

    if (
        !is_string($token_form) ||
        !hash_equals($token, $token_form)
    ) {
        $_SESSION['pesan_koleksi'] = "Permintaan tidak valid. Muat ulang halaman.";
        $_SESSION['jenis_pesan_koleksi'] = "error";

        header("Location: tambahbuku.php");
        exit;
    }

    $aksi = $_POST['aksi'] ?? '';

    // =========================================
    // A. HAPUS BUKU
    // =========================================

    if ($aksi === 'hapus') {

        $id_buku = filter_var(
            $_POST['id_buku'] ?? '',
            FILTER_VALIDATE_INT
        );

        if ($id_buku === false || $id_buku <= 0) {

            $_SESSION['pesan_koleksi'] = "ID buku tidak valid.";
            $_SESSION['jenis_pesan_koleksi'] = "error";

        } else {

            // Ambil gambar buku sebelum menghapus data
            $stmt = mysqli_prepare(
                $koneksi,
                "SELECT gambar_buku FROM data_buku WHERE id_buku = ?"
            );

            mysqli_stmt_bind_param($stmt, "i", $id_buku);
            mysqli_stmt_execute($stmt);

            $hasil = mysqli_stmt_get_result($stmt);
            $buku = mysqli_fetch_assoc($hasil);

            mysqli_stmt_close($stmt);

            if (!$buku) {

                $_SESSION['pesan_koleksi'] = "Buku tidak ditemukan.";
                $_SESSION['jenis_pesan_koleksi'] = "error";

            } else {

                $stmt_hapus = mysqli_prepare(
                    $koneksi,
                    "DELETE FROM data_buku WHERE id_buku = ?"
                );

                mysqli_stmt_bind_param($stmt_hapus, "i", $id_buku);

                if (mysqli_stmt_execute($stmt_hapus)) {

                    // Hapus file sampul jika data berhasil dihapus
                    $gambar = $buku['gambar_buku'] ?? '';

                    if (
                        $gambar !== '' &&
                        strpos($gambar, 'gambar koleksi/') === 0
                    ) {
                        $folder = realpath(__DIR__ . "/gambar koleksi");
                        $file = realpath(__DIR__ . "/" . $gambar);

                        if (
                            $folder !== false &&
                            $file !== false &&
                            strpos(
                                $file,
                                $folder . DIRECTORY_SEPARATOR
                            ) === 0 &&
                            is_file($file)
                        ) {
                            unlink($file);
                        }
                    }

                    $_SESSION['pesan_koleksi'] = "Koleksi buku berhasil dihapus.";
                    $_SESSION['jenis_pesan_koleksi'] = "sukses";

                } else {

                    $_SESSION['pesan_koleksi'] =
                        "Buku tidak dapat dihapus. Buku mungkin masih terhubung dengan riwayat peminjaman.";

                    $_SESSION['jenis_pesan_koleksi'] = "error";
                }

                mysqli_stmt_close($stmt_hapus);
            }
        }

        header("Location: tambahbuku.php");
        exit;
    }

    // =========================================
    // B. TAMBAH BUKU
    // =========================================

    if ($aksi === 'tambah') {

        $judul_buku = trim($_POST['judul_buku'] ?? '');
        $penulis = trim($_POST['penulis'] ?? '');
        $penerbit = trim($_POST['penerbit'] ?? '');
        $tahun_terbit = trim($_POST['tahun_terbit'] ?? '');
        $kategori = trim($_POST['kategori'] ?? '');
        $stok = filter_var($_POST['stok'] ?? '', FILTER_VALIDATE_INT);

        $gambar_buku = "";
        $path_gambar = "";
        $file_terunggah = false;

        $kategori_valid = [
            'Pelajaran',
            'Agama',
            'Sains',
            'Referensi',
            'Lainnya'
        ];

        // Validasi data
        if (
            $judul_buku === '' ||
            $penulis === '' ||
            $penerbit === '' ||
            !ctype_digit($tahun_terbit) ||
            (int)$tahun_terbit < 1900 ||
            (int)$tahun_terbit > 2100 ||
            !in_array($kategori, $kategori_valid, true) ||
            $stok === false ||
            $stok < 0
        ) {

            $_SESSION['pesan_koleksi'] = "Silakan lengkapi seluruh data dengan benar.";
            $_SESSION['jenis_pesan_koleksi'] = "error";

        } else {

            $boleh_simpan = true;

            // =================================
            // UPLOAD GAMBAR SAMPUL
            // =================================

            if (
                isset($_FILES['gambar_buku']) &&
                $_FILES['gambar_buku']['error'] !== UPLOAD_ERR_NO_FILE
            ) {

                if ($_FILES['gambar_buku']['error'] !== UPLOAD_ERR_OK) {

                    $_SESSION['pesan_koleksi'] = "Gambar gagal diunggah.";
                    $_SESSION['jenis_pesan_koleksi'] = "error";
                    $boleh_simpan = false;

                } elseif ($_FILES['gambar_buku']['size'] > 3 * 1024 * 1024) {

                    $_SESSION['pesan_koleksi'] = "Ukuran gambar maksimal 3 MB.";
                    $_SESSION['jenis_pesan_koleksi'] = "error";
                    $boleh_simpan = false;

                } else {

                    $info_gambar = getimagesize(
                        $_FILES['gambar_buku']['tmp_name']
                    );

                    $tipe_diizinkan = [
                        'image/jpeg' => 'jpg',
                        'image/png'  => 'png',
                        'image/webp' => 'webp'
                    ];

                    $mime = ($info_gambar !== false)
                        ? $info_gambar['mime']
                        : '';

                    if (
                        $info_gambar === false ||
                        !isset($tipe_diizinkan[$mime])
                    ) {

                        $_SESSION['pesan_koleksi'] =
                            "Format gambar harus JPG, PNG, atau WEBP.";

                        $_SESSION['jenis_pesan_koleksi'] = "error";
                        $boleh_simpan = false;

                    } else {

                        $folder_gambar = __DIR__ . "/gambar koleksi/";

                        if (
                            !is_dir($folder_gambar) &&
                            !mkdir($folder_gambar, 0755, true)
                        ) {
                            $_SESSION['pesan_koleksi'] =
                                "Folder gambar gagal dibuat.";

                            $_SESSION['jenis_pesan_koleksi'] = "error";
                            $boleh_simpan = false;

                        } else {

                            $nama_file = bin2hex(random_bytes(12))
                                . "."
                                . $tipe_diizinkan[$mime];

                            $path_gambar = $folder_gambar . $nama_file;

                            if (
                                move_uploaded_file(
                                    $_FILES['gambar_buku']['tmp_name'],
                                    $path_gambar
                                )
                            ) {
                                $gambar_buku = "gambar koleksi/" . $nama_file;
                                $file_terunggah = true;

                            } else {
                                $_SESSION['pesan_koleksi'] =
                                    "Gambar gagal disimpan.";

                                $_SESSION['jenis_pesan_koleksi'] = "error";
                                $boleh_simpan = false;
                            }
                        }
                    }
                }
            }

            // =================================
            // SIMPAN KE DATABASE
            // =================================

            if ($boleh_simpan) {

                $query = "INSERT INTO data_buku
                    (
                        judul_buku,
                        penulis,
                        penerbit,
                        tahun_terbit,
                        kategori,
                        gambar_buku,
                        stok
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?)";

                $stmt = mysqli_prepare($koneksi, $query);

                if ($stmt) {

                    mysqli_stmt_bind_param(
                        $stmt,
                        "sssissi",
                        $judul_buku,
                        $penulis,
                        $penerbit,
                        $tahun_terbit,
                        $kategori,
                        $gambar_buku,
                        $stok
                    );

                    if (mysqli_stmt_execute($stmt)) {

                        $_SESSION['pesan_koleksi'] =
                            "Koleksi buku berhasil ditambahkan.";

                        $_SESSION['jenis_pesan_koleksi'] = "sukses";

                    } else {

                        $_SESSION['pesan_koleksi'] =
                            "Gagal menyimpan buku ke database.";

                        $_SESSION['jenis_pesan_koleksi'] = "error";

                        if ($file_terunggah && file_exists($path_gambar)) {
                            unlink($path_gambar);
                        }
                    }

                    mysqli_stmt_close($stmt);

                } else {

                    $_SESSION['pesan_koleksi'] =
                        "Query penyimpanan buku gagal disiapkan.";

                    $_SESSION['jenis_pesan_koleksi'] = "error";

                    if ($file_terunggah && file_exists($path_gambar)) {
                        unlink($path_gambar);
                    }
                }
            }
        }

        header("Location: tambahbuku.php");
        exit;
    }
}

// =============================================
// PENCARIAN DAN PAGINATION
// =============================================

$cari = trim($_GET['cari'] ?? '');

$per_halaman = 3;
$halaman = max(1, (int)($_GET['halaman'] ?? 1));

// Hitung jumlah buku
if ($cari !== '') {

    $kata_cari = "%" . $cari . "%";

    $stmt_jumlah = mysqli_prepare(
        $koneksi,
        "SELECT COUNT(*) AS total
         FROM data_buku
         WHERE judul_buku LIKE ?
            OR penulis LIKE ?
            OR kategori LIKE ?"
    );

    mysqli_stmt_bind_param(
        $stmt_jumlah,
        "sss",
        $kata_cari,
        $kata_cari,
        $kata_cari
    );

} else {

    $stmt_jumlah = mysqli_prepare(
        $koneksi,
        "SELECT COUNT(*) AS total FROM data_buku"
    );
}

mysqli_stmt_execute($stmt_jumlah);
$hasil_jumlah = mysqli_stmt_get_result($stmt_jumlah);
$data_jumlah = mysqli_fetch_assoc($hasil_jumlah);

$total_buku = (int)$data_jumlah['total'];

mysqli_stmt_close($stmt_jumlah);

$total_halaman = max(1, (int)ceil($total_buku / $per_halaman));

if ($halaman > $total_halaman) {
    $halaman = $total_halaman;
}

$offset = ($halaman - 1) * $per_halaman;

// Ambil data buku sesuai halaman
if ($cari !== '') {

    $kata_cari = "%" . $cari . "%";

    $stmt_buku = mysqli_prepare(
        $koneksi,
        "SELECT id_buku, judul_buku, penulis, kategori,
                tahun_terbit, gambar_buku, stok
         FROM data_buku
         WHERE judul_buku LIKE ?
            OR penulis LIKE ?
            OR kategori LIKE ?
         ORDER BY id_buku DESC
         LIMIT ? OFFSET ?"
    );

    mysqli_stmt_bind_param(
        $stmt_buku,
        "sssii",
        $kata_cari,
        $kata_cari,
        $kata_cari,
        $per_halaman,
        $offset
    );

} else {

    $stmt_buku = mysqli_prepare(
        $koneksi,
        "SELECT id_buku, judul_buku, penulis, kategori,
                tahun_terbit, gambar_buku, stok
         FROM data_buku
         ORDER BY id_buku DESC
         LIMIT ? OFFSET ?"
    );

    mysqli_stmt_bind_param(
        $stmt_buku,
        "ii",
        $per_halaman,
        $offset
    );
}

mysqli_stmt_execute($stmt_buku);
$result_koleksi = mysqli_stmt_get_result($stmt_buku);

include "layout/header.php";
?>

<main class="pengelolaan-buku">

    <!-- =================================
         FORM TAMBAH BUKU
    ================================== -->

    <section class="panel-tambah-buku">

        <div class="judul-panel">

            <div class="ikon-buku">
                <span>▤</span>
            </div>

            <div>
                <h1>Tambah Koleksi Buku</h1>

                <p>
                    Masukkan informasi buku untuk menambahkan koleksi
                    Perpustakaan Al-Kautsar MAN 2 Rembang.
                </p>
            </div>

        </div>

        <?php if ($pesan !== ''): ?>

            <div class="pesan-koleksi <?= htmlspecialchars($jenis_pesan); ?>">
                <?= htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8'); ?>
            </div>

        <?php endif; ?>

        <form
            action="tambahbuku.php"
            method="POST"
            enctype="multipart/form-data"
        >

            <input type="hidden" name="aksi" value="tambah">

            <input
                type="hidden"
                name="token"
                value="<?= htmlspecialchars($token); ?>"
            >

            <div class="form-grid-buku">

                <div class="form-buku-group">
                    <label for="judul_buku">Judul Buku</label>

                    <input
                        type="text"
                        id="judul_buku"
                        name="judul_buku"
                        placeholder="Masukkan judul buku"
                        required
                    >
                </div>

                <div class="form-buku-group">
                    <label for="penulis">Penulis</label>

                    <input
                        type="text"
                        id="penulis"
                        name="penulis"
                        placeholder="Masukkan nama penulis"
                        required
                    >
                </div>

                <div class="form-buku-group">
                    <label for="penerbit">Penerbit</label>

                    <input
                        type="text"
                        id="penerbit"
                        name="penerbit"
                        placeholder="Masukkan nama penerbit"
                        required
                    >
                </div>

                <div class="form-buku-group">
                    <label for="tahun_terbit">Tahun Terbit</label>

                    <input
                        type="number"
                        id="tahun_terbit"
                        name="tahun_terbit"
                        min="1900"
                        max="2100"
                        placeholder="Contoh: 2024"
                        required
                    >
                </div>

                <div class="form-buku-group">
                    <label for="kategori">Kategori</label>

                    <select id="kategori" name="kategori" required>
                        <option value="">Pilih Kategori</option>
                        <option value="Pelajaran">Pelajaran</option>
                        <option value="Agama">Agama</option>
                        <option value="Sains">Sains</option>
                        <option value="Referensi">Referensi</option>
                        <option value="Lainnya">Lainnya</option>
                    </select>
                </div>

                <div class="form-buku-group">
                    <label for="stok">Stok Buku</label>

                    <input
                        type="number"
                        id="stok"
                        name="stok"
                        min="0"
                        value="1"
                        required
                    >
                </div>

                <div class="form-buku-group full">
                    <label for="gambar_buku">Gambar Sampul Buku</label>

                    <input
                        type="file"
                        id="gambar_buku"
                        name="gambar_buku"
                        accept=".jpg,.jpeg,.png,.webp"
                    >

                    <small>
                        Format JPG, PNG, atau WEBP. Maksimal 3 MB.
                    </small>
                </div>

            </div>

            <div class="aksi-form-buku">

                <button type="submit" class="btn-simpan-buku">
                    <span>＋</span> Simpan Koleksi Buku
                </button>

                <a href="dashboard.php" class="btn-kembali-dashboard">
                    Kembali ke Dashboard
                </a>

            </div>

        </form>

    </section>

    <!-- =================================
         DAFTAR KOLEKSI BUKU
    ================================== -->

    <section class="panel-daftar-buku">

        <div class="judul-daftar">

            <div class="judul-daftar-kiri">
                <div class="ikon-daftar">▰</div>

                <div>
                    <h2>Daftar Koleksi Buku</h2>

                    <p>
                        Berikut adalah seluruh buku yang tersimpan
                        di database perpustakaan.
                    </p>
                </div>
            </div>

            <form action="tambahbuku.php" method="GET" class="form-cari-buku">

                <span>⌕</span>

                <input
                    type="search"
                    name="cari"
                    placeholder="Cari buku..."
                    value="<?= htmlspecialchars($cari, ENT_QUOTES, 'UTF-8'); ?>"
                >

                <button type="submit">Cari</button>

            </form>

        </div>

        <div class="tabel-buku-wrapper">

            <table class="tabel-buku-admin">

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Sampul</th>
                        <th>Judul Buku</th>
                        <th>Penulis</th>
                        <th>Kategori</th>
                        <th>Tahun</th>
                        <th>Stok</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (mysqli_num_rows($result_koleksi) > 0): ?>

                        <?php $no = $offset + 1; ?>

                        <?php while ($buku = mysqli_fetch_assoc($result_koleksi)): ?>

                            <tr>

                                <td><?= $no++; ?></td>

                                <td>
                                    <?php
                                    $gambar = $buku['gambar_buku'] ?? '';
                                    $lokasi = __DIR__ . "/" . $gambar;
                                    ?>

                                    <?php if ($gambar !== '' && is_file($lokasi)): ?>

                                        <img
                                            src="<?= htmlspecialchars($gambar, ENT_QUOTES, 'UTF-8'); ?>"
                                            alt="Sampul buku"
                                            class="sampul-tabel-buku"
                                        >

                                    <?php else: ?>

                                        <div class="sampul-tidak-ada">Tidak ada sampul</div>

                                    <?php endif; ?>
                                </td>

                                <td class="judul-tabel-buku">
                                    <?= htmlspecialchars($buku['judul_buku'], ENT_QUOTES, 'UTF-8'); ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($buku['penulis'], ENT_QUOTES, 'UTF-8'); ?>
                                </td>

                                <td>
                                    <span class="label-kategori">
                                        <?= htmlspecialchars($buku['kategori'], ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                </td>

                                <td><?= htmlspecialchars($buku['tahun_terbit'], ENT_QUOTES, 'UTF-8'); ?></td>

                                <td><?= (int)$buku['stok']; ?></td>

                                <td>

                                    <form
                                        action="tambahbuku.php"
                                        method="POST"
                                        onsubmit="return confirm('Apakah kamu yakin ingin menghapus buku ini?');"
                                    >

                                        <input type="hidden" name="aksi" value="hapus">

                                        <input
                                            type="hidden"
                                            name="id_buku"
                                            value="<?= (int)$buku['id_buku']; ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="token"
                                            value="<?= htmlspecialchars($token); ?>"
                                        >

                                        <button type="submit" class="btn-hapus-buku">
                                            <span>▤</span> Hapus
                                        </button>

                                    </form>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="8" class="data-kosong">
                                <?= $cari !== ''
                                    ? 'Buku yang dicari tidak ditemukan.'
                                    : 'Belum ada koleksi buku.'; ?>
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

        <div class="bagian-pagination">

            <p>
                Menampilkan
                <?= $total_buku > 0 ? $offset + 1 : 0; ?>
                sampai
                <?= min($offset + $per_halaman, $total_buku); ?>
                dari total <?= $total_buku; ?> buku
            </p>

            <?php if ($total_halaman > 1): ?>

                <div class="pagination">

                    <?php if ($halaman > 1): ?>
                        <a href="?<?= http_build_query([
                            'cari' => $cari,
                            'halaman' => $halaman - 1
                        ]); ?>">‹</a>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $total_halaman; $i++): ?>

                        <a
                            href="?<?= http_build_query([
                                'cari' => $cari,
                                'halaman' => $i
                            ]); ?>"
                            class="<?= $i === $halaman ? 'aktif' : ''; ?>"
                        >
                            <?= $i; ?>
                        </a>

                    <?php endfor; ?>

                    <?php if ($halaman < $total_halaman): ?>
                        <a href="?<?= http_build_query([
                            'cari' => $cari,
                            'halaman' => $halaman + 1
                        ]); ?>">›</a>
                    <?php endif; ?>

                </div>

            <?php endif; ?>

        </div>

    </section>

</main>

<?php
mysqli_stmt_close($stmt_buku);
include "layout/footer.php";
?>
