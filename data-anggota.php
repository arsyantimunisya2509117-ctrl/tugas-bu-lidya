
<?php
// =============================================
// HALAMAN DATA ANGGOTA PERPUSTAKAAN
// PERPUSTAKAAN AL-KAUTSAR MAN 2 REMBANG
// =============================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Memeriksa login petugas
if (empty($_SESSION['petugas'])) {
    header("Location: loginpetugas.php");
    exit;
}

// Menghubungkan ke database
require_once __DIR__ . "/koneksi.php";

// =============================================
// FUNGSI MEMBUAT OUTPUT AMAN
// =============================================

function e($data)
{
    return htmlspecialchars((string)$data, ENT_QUOTES, 'UTF-8');
}

// =============================================
// PESAN PEMBERITAHUAN
// =============================================

$pesan = "";
$jenis_pesan = "";

// =============================================
// PROSES TAMBAH, EDIT, DAN HAPUS
// =============================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $aksi = $_POST['aksi'] ?? '';

    try {

        // =====================================
        // TAMBAH ANGGOTA
        // =====================================

        if ($aksi === 'tambah') {

            $nama = trim($_POST['nama_anggota'] ?? '');
            $nomor = trim($_POST['nomor_anggota'] ?? '');
            $kelas = trim($_POST['kelas'] ?? '');
            $alamat = trim($_POST['alamat'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $tanggal_lahir = trim($_POST['tanggal_lahir'] ?? '');
            $jenis_kelamin = trim($_POST['jenis_kelamin'] ?? '');
            $telepon = trim($_POST['telepon'] ?? '');
            $minat = trim($_POST['minat_koleksi'] ?? '');
            $password = $_POST['password'] ?? '';
            $status = $_POST['status_anggota'] ?? 'Aktif';

            $daftar_kelas = [
                'X-MIPA', 'X-IPS', 'X-Keagamaan', 'X-Bahasa',
                'XI-MIPA', 'XI-IPS', 'XI-Keagamaan', 'XI-Bahasa',
                'XII-MIPA', 'XII-IPS', 'XII-Keagamaan', 'XII-Bahasa'
            ];

            if (
                $nama === '' || $nomor === '' || $kelas === '' ||
                $alamat === '' || $email === '' || $tanggal_lahir === '' ||
                $jenis_kelamin === '' || $telepon === '' ||
                $minat === '' || $password === ''
            ) {
                throw new Exception("Semua data anggota wajib diisi.");
            }

            if (!preg_match('/^[0-9]+$/', $nomor)) {
                throw new Exception("Nomor anggota harus berupa angka.");
            }

            if (!in_array($kelas, $daftar_kelas, true)) {
                throw new Exception("Pilihan kelas tidak valid.");
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new Exception("Format email tidak valid.");
            }

            if (!in_array($jenis_kelamin, ['Laki-laki', 'Perempuan'], true)) {
                throw new Exception("Jenis kelamin tidak valid.");
            }

            if (!in_array($status, ['Aktif', 'Tidak Aktif'], true)) {
                throw new Exception("Status anggota tidak valid.");
            }

            if (strlen($password) < 6) {
                throw new Exception("Password minimal 6 karakter.");
            }

            // Memeriksa nomor anggota agar tidak duplikat
            $cek = $koneksi->prepare(
                "SELECT id_anggota FROM data_anggota
                 WHERE nomor_anggota = ?"
            );
            $cek->bind_param("s", $nomor);
            $cek->execute();
            $hasil_cek = $cek->get_result();

            if ($hasil_cek->num_rows > 0) {
                throw new Exception("Nomor anggota sudah digunakan.");
            }

            // Memeriksa email agar tidak duplikat
            $cek_email = $koneksi->prepare(
                "SELECT id_anggota FROM data_anggota
                 WHERE email = ?"
            );
            $cek_email->bind_param("s", $email);
            $cek_email->execute();
            $hasil_email = $cek_email->get_result();

            if ($hasil_email->num_rows > 0) {
                throw new Exception("Email sudah digunakan.");
            }

            // Mengamankan password
            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            // Menyimpan anggota ke database
            $stmt = $koneksi->prepare(
                "INSERT INTO data_anggota
                (
                    nama_anggota,
                    nomor_anggota,
                    kelas,
                    alamat,
                    email,
                    tanggal_lahir,
                    jenis_kelamin,
                    telepon,
                    minat_koleksi,
                    password,
                    status_anggota
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "sssssssssss",
                $nama,
                $nomor,
                $kelas,
                $alamat,
                $email,
                $tanggal_lahir,
                $jenis_kelamin,
                $telepon,
                $minat,
                $password_hash,
                $status
            );

            $stmt->execute();

            $pesan = "Anggota berhasil ditambahkan ke database.";
            $jenis_pesan = "berhasil";

        // =====================================
        // EDIT ANGGOTA
        // =====================================

        } elseif ($aksi === 'edit') {

            $id = (int)($_POST['id_anggota'] ?? 0);
            $nama = trim($_POST['nama_anggota'] ?? '');
            $status = $_POST['status_anggota'] ?? '';

            if ($id <= 0 || $nama === '') {
                throw new Exception("Data anggota tidak lengkap.");
            }

            if (!in_array($status, ['Aktif', 'Tidak Aktif'], true)) {
                throw new Exception("Status anggota tidak valid.");
            }

            $stmt = $koneksi->prepare(
                "UPDATE data_anggota
                 SET nama_anggota = ?, status_anggota = ?
                 WHERE id_anggota = ?"
            );

            $stmt->bind_param("ssi", $nama, $status, $id);
            $stmt->execute();

            if ($stmt->affected_rows >= 0) {
                $pesan = "Data anggota berhasil diperbarui.";
                $jenis_pesan = "berhasil";
            }

        // =====================================
        // HAPUS ANGGOTA
        // =====================================

        } elseif ($aksi === 'hapus') {

            $id = (int)($_POST['id_anggota'] ?? 0);

            if ($id <= 0) {
                throw new Exception("ID anggota tidak valid.");
            }

            // Memeriksa peminjaman yang masih aktif
            $cek_pinjam = $koneksi->prepare(
                "SELECT COUNT(*) AS jumlah
                 FROM data_peminjaman
                 WHERE id_anggota = ?
                 AND status_peminjaman = 'Sedang Dipinjam'"
            );

            $cek_pinjam->bind_param("i", $id);
            $cek_pinjam->execute();

            $data_pinjam = $cek_pinjam->get_result()->fetch_assoc();

            if ((int)$data_pinjam['jumlah'] > 0) {
                throw new Exception(
                    "Anggota tidak dapat dihapus karena masih memiliki buku yang dipinjam."
                );
            }

            // Menghapus data anggota
            $stmt = $koneksi->prepare(
                "DELETE FROM data_anggota WHERE id_anggota = ?"
            );

            $stmt->bind_param("i", $id);
            $stmt->execute();

            if ($stmt->affected_rows > 0) {
                $pesan = "Data anggota berhasil dihapus dari database.";
                $jenis_pesan = "berhasil";
            } else {
                throw new Exception("Data anggota tidak ditemukan.");
            }

        } else {
            throw new Exception("Aksi tidak dikenal.");
        }

    } catch (Throwable $error) {

        $pesan = $error->getMessage();
        $jenis_pesan = "gagal";
    }
}

// =============================================
// MENGAMBIL RINGKASAN DATA DARI MYSQL
// =============================================

$query_ringkasan = $koneksi->query(
    "SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status_anggota = 'Aktif' THEN 1 ELSE 0 END) AS aktif,
        SUM(CASE WHEN status_anggota = 'Tidak Aktif' THEN 1 ELSE 0 END) AS tidak_aktif
     FROM data_anggota"
);

$ringkasan = $query_ringkasan->fetch_assoc();

$total_anggota = (int)($ringkasan['total'] ?? 0);
$total_aktif = (int)($ringkasan['aktif'] ?? 0);
$total_tidak_aktif = (int)($ringkasan['tidak_aktif'] ?? 0);

// =============================================
// MENGAMBIL SELURUH DATA ANGGOTA DARI MYSQL
// =============================================

$query_anggota = $koneksi->query(
    "SELECT
        id_anggota,
        nama_anggota,
        nomor_anggota,
        kelas,
        email,
        telepon,
        minat_koleksi,
        status_anggota
     FROM data_anggota
     ORDER BY id_anggota ASC"
);

// =============================================
// PENGATURAN HALAMAN
// =============================================

$judul_halaman = "Data Anggota - Perpustakaan Al-Kautsar";
$css_halaman = "data-anggota.css";

include "layout/header.php";
?>

<main class="anggota-wrapper">

    <!-- HEADER HALAMAN -->
    <section class="anggota-header">

        <div>
            <h2>Data Anggota Perpustakaan</h2>

            <p>
                Kelola informasi dan status keanggotaan
                Perpustakaan Al-Kautsar MAN 2 Rembang.
            </p>
        </div>

        <a href="dashboard.php" class="btn-kembali">
            Kembali ke Dashboard
        </a>

    </section>

    <!-- PESAN -->
    <?php if ($pesan !== '') : ?>

        <div class="pesan-anggota <?= e($jenis_pesan) ?>">
            <?= e($pesan) ?>
        </div>

    <?php endif; ?>

    <!-- RINGKASAN ANGGOTA -->
    <section class="anggota-ringkasan">

        <div class="anggota-statistik">
            <h3>Total Anggota</h3>
            <p><?= $total_anggota ?></p>
        </div>

        <div class="anggota-statistik">
            <h3>Anggota Aktif</h3>
            <p><?= $total_aktif ?></p>
        </div>

        <div class="anggota-statistik">
            <h3>Anggota Tidak Aktif</h3>
            <p><?= $total_tidak_aktif ?></p>
        </div>

    </section>

    <!-- FORM TAMBAH ANGGOTA -->
    <section class="anggota-panel">

        <h3>Tambah Anggota Baru</h3>

        <form method="POST" class="form-anggota">

            <input type="hidden" name="aksi" value="tambah">

            <div class="form-group">
                <label for="nama_anggota">Nama Anggota</label>
                <input type="text"
                    id="nama_anggota"
                    name="nama_anggota"
                    placeholder="Masukkan nama anggota"
                    required>
            </div>

            <div class="form-group">
                <label for="nomor_anggota">Nomor Anggota (NIS)</label>
                <input type="text"
                    id="nomor_anggota"
                    name="nomor_anggota"
                    placeholder="Contoh: 250911713546"
                    inputmode="numeric"
                    required>
            </div>

            <div class="form-group">
                <label for="kelas">Kelas</label>
                <select id="kelas" name="kelas" required>
                    <option value="">Pilih Kelas</option>

                    <optgroup label="Kelas X">
                        <option value="X-MIPA">X MIPA</option>
                        <option value="X-IPS">X IPS</option>
                        <option value="X-Keagamaan">X Keagamaan</option>
                        <option value="X-Bahasa">X Bahasa</option>
                    </optgroup>

                    <optgroup label="Kelas XI">
                        <option value="XI-MIPA">XI MIPA</option>
                        <option value="XI-IPS">XI IPS</option>
                        <option value="XI-Keagamaan">XI Keagamaan</option>
                        <option value="XI-Bahasa">XI Bahasa</option>
                    </optgroup>

                    <optgroup label="Kelas XII">
                        <option value="XII-MIPA">XII MIPA</option>
                        <option value="XII-IPS">XII IPS</option>
                        <option value="XII-Keagamaan">XII Keagamaan</option>
                        <option value="XII-Bahasa">XII Bahasa</option>
                    </optgroup>
                </select>
            </div>

            <div class="form-group">
                <label for="alamat">Alamat</label>
                <input type="text"
                    id="alamat"
                    name="alamat"
                    placeholder="Masukkan alamat"
                    required>
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email"
                    id="email"
                    name="email"
                    placeholder="contoh@email.com"
                    required>
            </div>

            <div class="form-group">
                <label for="tanggal_lahir">Tanggal Lahir</label>
                <input type="date"
                    id="tanggal_lahir"
                    name="tanggal_lahir"
                    required>
            </div>

            <div class="form-group">
                <label for="jenis_kelamin">Jenis Kelamin</label>
                <select id="jenis_kelamin" name="jenis_kelamin" required>
                    <option value="">Pilih Jenis Kelamin</option>
                    <option value="Laki-laki">Laki-laki</option>
                    <option value="Perempuan">Perempuan</option>
                </select>
            </div>

            <div class="form-group">
                <label for="telepon">Nomor Telepon</label>
                <input type="tel"
                    id="telepon"
                    name="telepon"
                    placeholder="Masukkan nomor telepon"
                    required>
            </div>

            <div class="form-group">
                <label for="minat_koleksi">Minat Koleksi</label>
                <input type="text"
                    id="minat_koleksi"
                    name="minat_koleksi"
                    placeholder="Contoh: Sains, Pendidikan, Agama"
                    required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password"
                    id="password"
                    name="password"
                    placeholder="Minimal 6 karakter"
                    minlength="6"
                    required>
            </div>

            <div class="form-group">
                <label for="status_anggota">Status Anggota</label>
                <select id="status_anggota"
                    name="status_anggota"
                    required>
                    <option value="Aktif">Aktif</option>
                    <option value="Tidak Aktif">Tidak Aktif</option>
                </select>
            </div>

            <button type="submit" class="btn-tambah">
                + Tambah Anggota
            </button>

        </form>

    </section>

    <!-- TABEL DATA ANGGOTA -->
    <section class="anggota-panel">

        <h3>Daftar Anggota Perpustakaan</h3>

        <div class="tabel-responsif">

            <table class="tabel-anggota">

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>ID Anggota</th>
                        <th>Nomor Anggota</th>
                        <th>Nama Anggota</th>
                        <th>Kelas</th>
                        <th>Email</th>
                        <th>Telepon</th>
                        <th>Minat Koleksi</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($query_anggota->num_rows === 0) : ?>

                    <tr>
                        <td colspan="10" class="data-kosong">
                            Belum ada data anggota.
                        </td>
                    </tr>

                <?php else : ?>

                    <?php $nomor = 1; ?>

                    <?php while ($anggota = $query_anggota->fetch_assoc()) : ?>

                        <tr>

                            <td><?= $nomor++ ?></td>

                            <td><?= e($anggota['id_anggota']) ?></td>

                            <td><?= e($anggota['nomor_anggota']) ?></td>

                            <td><?= e($anggota['nama_anggota']) ?></td>

                            <td><?= e($anggota['kelas']) ?></td>

                            <td><?= e($anggota['email']) ?></td>

                            <td><?= e($anggota['telepon']) ?></td>

                            <td><?= e($anggota['minat_koleksi']) ?></td>

                            <td>
                                <span class="status-anggota <?= $anggota['status_anggota'] === 'Aktif' ? 'aktif' : 'tidak-aktif' ?>">
                                    <?= e($anggota['status_anggota']) ?>
                                </span>
                            </td>

                            <td>

                                <div class="aksi-anggota">

                                    <!-- FORM EDIT -->
                                    <form method="POST" class="form-edit-anggota">

                                        <input type="hidden"
                                            name="aksi"
                                            value="edit">

                                        <input type="hidden"
                                            name="id_anggota"
                                            value="<?= e($anggota['id_anggota']) ?>">

                                        <input type="text"
                                            name="nama_anggota"
                                            value="<?= e($anggota['nama_anggota']) ?>"
                                            required
                                            aria-label="Nama anggota">

                                        <select name="status_anggota"
                                            aria-label="Status anggota">

                                            <option value="Aktif"
                                                <?= $anggota['status_anggota'] === 'Aktif' ? 'selected' : '' ?>>
                                                Aktif
                                            </option>

                                            <option value="Tidak Aktif"
                                                <?= $anggota['status_anggota'] === 'Tidak Aktif' ? 'selected' : '' ?>>
                                                Tidak Aktif
                                            </option>

                                        </select>

                                        <button type="submit" class="btn-edit">
                                            Simpan
                                        </button>

                                    </form>

                                    <!-- FORM HAPUS -->
                                    <form method="POST"
                                        onsubmit="return confirm('Yakin ingin menghapus anggota ini?');">

                                        <input type="hidden"
                                            name="aksi"
                                            value="hapus">

                                        <input type="hidden"
                                            name="id_anggota"
                                            value="<?= e($anggota['id_anggota']) ?>">

                                        <button type="submit" class="btn-hapus">
                                            Hapus
                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

<?php
include "layout/footer.php";
?>
