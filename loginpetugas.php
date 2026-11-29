
<?php
// Mulai session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Data login petugas
$username_benar = "arsyanti";
$password_benar = "glam123";

$pesan_error = "";

// Proses ketika tombol Masuk ditekan
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST['username'] ?? "");
    $password = $_POST['password'] ?? "";

    if (
        $username === $username_benar &&
        $password === $password_benar
    ) {
        // Regenerasi ID session
        session_regenerate_id(true);

        // Simpan status login
        $_SESSION['petugas'] = $username;

        // Masuk dashboard setelah login berhasil
        header("Location: dashboard.php");
        exit;

    } else {
        $pesan_error = "Username atau kata sandi salah!";
    }
}

// Pengaturan halaman
$judul_halaman = "Login Petugas - Perpustakaan Al-Kautsar";
$css_halaman = "login-petugas.css";

// Memanggil header
include "layout/header.php";
?>

<main class="login-halaman">
    <div class="login-kartu">

        <h2>Login Petugas</h2>

        <p class="login-intro">
            Khusus petugas perpustakaan untuk mengelola koleksi.
        </p>

        <?php if ($pesan_error !== "") : ?>
            <p class="login-error">
                <?= htmlspecialchars($pesan_error) ?>
            </p>
        <?php endif; ?>

        
<form action="loginpetugas.php" method="POST" autocomplete="off">

    <div class="login-grup">
        <label for="username">
            Username <span class="wajib">*</span>
        </label>

        <input
            type="text"
            id="username"
            name="username"
            required
            minlength="3"
            maxlength="30"
            placeholder="Masukkan username"
            value=""
            autocomplete="off"
            autocapitalize="none"
            spellcheck="false"
        >
    </div>

    <div class="login-grup">
        <label for="password">
            Kata Sandi <span class="wajib">*</span>
        </label>

        <input
            type="password"
            id="password"
            name="password"
            required
            placeholder="Masukkan kata sandi"
            value=""
            autocomplete="new-password"
        >
    </div>

    <button type="submit" class="login-tombol">
        Masuk
    </button>

</form>


        <p class="login-kembali">
            <a href="index.php">&larr; Kembali ke Beranda</a>
        </p>

    </div>
</main>

<?php include "layout/footer.php"; ?>
