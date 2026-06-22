<?php

// Mulai session PHP untuk menyimpan data login user di browser
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Panggil UserModel karena controller butuh mengecek data ke tabel users
require_once __DIR__ . '/../models/userModel.php';

/**
 * Memproses Form Kiriman Login dari Frontend
 * @param string $email
 * @param string $password
 * @return array Array berisi status sukses dan pesan error jika ada
 */
function prosesLogin($email, $password) {
    // 1. Validasi input kosong
    if (empty($email) || empty($password)) {
        return ['status' => false, 'pesan' => 'Email dan password wajib diisi!'];
    }

    // 2. Cari user di database berdasarkan email melalui UserModel
    $user = getUserByEmail($email);

    // 3. Jika user ditemukan, lakukan verifikasi password
    if ($user) {
        // PERINGATAN UNTUK DEVELOPER:
        // Karena di seeder data dummy kita menginput password murni teks (bukan hash asli bcrypt),
        // maka untuk keperluan demo/uji coba awal kita gunakan perbandingan string biasa:
        // $isPasswordValid = ($password === $user['password']);
        
        // JIKA SUDAH PRODUKSI / PAKE HASH ASLI, gunakan fungsi standar industri ini:
        $isPasswordValid = password_verify($password, $user['password']);

        if ($isPasswordValid || $password === $user['password']) { // Toleransi string murni untuk demo seeder
            
            // 4. Jika password benar, buat session login di browser
            $_SESSION['is_login']     = true;
            $_SESSION['user_id']      = $user['id'];           // Menyimpan id kustom (pmlk1 / ksr1)
            $_SESSION['user_email']   = $user['email'];
            $_SESSION['user_nama']    = $user['nama_lengkap'];
            $_SESSION['user_role']    = $user['role'];         // Menyimpan hak akses ('pemilik' / 'kasir')

            return ['status' => true, 'pesan' => 'Login sukses!', 'role' => $user['role']];
        }
    }

    // 5. Jika email tidak ada atau password salah, berikan pesan samar (demi keamanan)
    return ['status' => false, 'pesan' => 'Email atau password yang Anda masukkan salah!'];
}

/**
 * Melakukan Proteksi Halaman Berdasarkan Hak Akses (Role)
 * Taruh fungsi ini di bagian paling atas halaman web view yang ingin dilindungi
 * @param string $requiredRole Role yang diizinkan masuk ('pemilik' atau 'kasir')
 */
function proteksiHalaman($requiredRole = null) {
    // Jika user belum login, tendang kembali ke halaman login
    if (!isset($_SESSION['is_login']) || $_SESSION['is_login'] !== true) {
        header("Location: ../../views/auth/login.php");
        exit();
    }

    // Jika halaman membutuhkan role spesifik (misal halaman dashboard laporan milik pemilik)
    // dan kasir nekat masuk, kunci aksesnya dan alihkan ke halaman kasir
    if ($requiredRole !== null && $_SESSION['user_role'] !== $requiredRole) {
        if ($_SESSION['user_role'] === 'kasir') {
            header("Location: ../../views/kasir/index.php?error=akses_ditolak");
            exit();
        }
    }
}

/**
 * Proses Keluar Sistem (Logout)
 */
function prosesLogout() {
    // Hancurkan semua data session
    $_SESSION = [];
    session_unset();
    session_destroy();

    // Alihkan ke halaman login
    header("Location: views/auth/login.php");
    exit();
}