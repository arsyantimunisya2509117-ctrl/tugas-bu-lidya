
<!DOCTYPE php>
<php lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Anggota | Perpustakaan Al-Kautsar</title>
    <link rel="stylesheet" href="loginpengguna.css">

    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@400;500;600;700&family=Roboto+Condensed:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>

<div class="login-container">

    <div class="login-card">

        <div class="login-logo">
            <div class="logo-circle">A</div>
            <h2>Perpustakaan Al-Kautsar</h2>
            <p>MAN 2 Rembang</p>
        </div>

        <div class="login-heading">
            <h1>Selamat Datang</h1>
            <p>Silakan masuk ke akun anggota perpustakaan Anda.</p>
        </div>

        <form action="prosesloginpengguna.php" method="POST">

            <div class="form-group">
                <label for="nomor_anggota">Nomor Anggota (NIS/NIP)</label>
                <input
                    type="text"
                    id="nomor_anggota"
                    name="nomor_anggota"
                    placeholder="Masukkan NIS atau NIP"
                    required
                    autocomplete="username">
            </div>

            <div class="form-group">
                <label for="password">Kata Sandi</label>
                <div class="password-wrapper">
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Masukkan kata sandi"
                        required
                        autocomplete="current-password">

                    <button type="button" class="toggle-password"
                        onclick="togglePassword()">Lihat</button>
                </div>
            </div>

            <div class="login-options">
                <label class="remember">
                    <input type="checkbox" name="ingat_saya" value="1">
                    Ingat Saya
                </label>
            </div>

            <button type="submit" class="btn-login">
                Login
            </button>

        </form>

        <div class="register-section">
            <p>Belum menjadi anggota?</p>
            <a href="formulir.php" class="btn-register">Daftar Sekarang</a>
        </div>

        <div class="login-footer">
            <p>© 2026 Perpustakaan Al-Kautsar MAN 2 Rembang</p>
            <span>Melayani dengan Ilmu, Membangun Generasi</span>
        </div>

    </div>

</div>

<script>
function togglePassword() {
    const password = document.getElementById("password");

    if (password.type === "password") {
        password.type = "text";
    } else {
        password.type = "password";
    }
}
</script>

</body>
</php>
