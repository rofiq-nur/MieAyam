<?php

// 1. Aktifkan session PHP untuk memeriksa status login browser
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. Logika Pengecekan Gerbang Utama
if (isset($_SESSION['is_login']) && $_SESSION['is_login'] === true) {
    
    // Jika user SUDAH login, baca hak aksesnya (role kustom)
    if ($_SESSION['user_role'] === 'pemilik') {
        // Pemilik (pmlk1) otomatis diarahkan ke halaman dashboard laporan keuangan
        header("Location: views/dashboard/index.php");
    } else {
        // Kasir (ksr1) otomatis diarahkan langsung ke halaman mesin kasir POS
        header("Location: views/kasir/index.php");
    }
    
} else {
    
    // Jika user BELUM login atau sesi habis, arahkan ke halaman login
    header("Location: views/auth/login.php");
}

exit(); // Menghentikan eksekusi script agar pengalihan lokasi berjalan sempurna