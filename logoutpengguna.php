
<?php
// =============================================
// LOGOUT PENGGUNA
// PERPUSTAKAAN AL-KAUTSAR MAN 2 REMBANG
// =============================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Menghapus seluruh data session
$_SESSION = [];

// Menghapus cookie session
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Mengakhiri session
session_destroy();

// Kembali ke halaman utama perpustakaan
header("Location: index.php");
exit;
?>
