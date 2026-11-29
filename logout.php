
<?php
// Memulai session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Menghapus seluruh data session
$_SESSION = [];

// Mengakhiri session
session_destroy();

// Mengarahkan kembali ke halaman utama perpustakaan
header("Location: index.php");
exit;
