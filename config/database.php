<?php

// 1. Pengaturan kredensial database
$host     = "localhost";
$db_name  = "mie_ayam"; 
$username = "root";     
$password = "";         
$charset  = "utf8mb4";

// 2. Mengatur DSN (Data Source Name)
$dsn = "mysql:host=$host;dbname=$db_name;charset=$charset";

// 3. Mengatur opsi konfigurasi PDO
$options = [
    // Mengaktifkan mode error exception agar jika ada query salah, langsung ketahuan bug-nya
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    
    // Mengatur agar hasil query otomatis dikembalikan dalam bentuk Array Asosiatif (nama kolom)
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    
    // Menonaktifkan emulasi agar query dieksekusi secara native dan lebih aman
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    // 4. Inisialisasi koneksi PDO ke database mie_ayam
    $pdo = new PDO($dsn, $username, $password, $options);
    
    // Catatan untuk developer: Koneksi Berhasil!
    // Kamu bisa uncomment baris di bawah ini untuk tes saat pertama kali run, lalu hapus lagi.
    // echo "Koneksi ke database mie_ayam sukses!";
    
} catch (PDOException $e) {
    // 5. Menangani jika koneksi gagal tanpa membocorkan password ke layar browser
    die("Gagal terhubung ke database mie_ayam! Error: " . $e->getMessage());
}