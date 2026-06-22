<?php

// Ambil koneksi database PDO dari folder config
require_once __DIR__ . '/../../config/database.php';

/**
 * Mencari data user berdasarkan email (Sangat penting untuk proses Login)
 */
function getUserByEmail($email) {
    global $pdo;
    $query = "SELECT * FROM users WHERE email = ?";
    $stmt  = $pdo->prepare($query);
    $stmt->execute([$email]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/**
 * Mencari data user berdasarkan ID Kustom
 */
function getUserById($id) {
    global $pdo;
    $query = "SELECT * FROM users WHERE id = ?";
    $stmt  = $pdo->prepare($query);
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/**
 * SINKRONISASI CRUD: Mengambil seluruh data user dari tabel 'users' phpMyAdmin
 */
function getAllUser() {
    global $pdo;
    try {
        $query = "SELECT * FROM users ORDER BY role ASC, id ASC";
        $stmt  = $pdo->query($query);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return [];
    }
}


function generateCustomId($role) {
    global $pdo;
    
    // Tentukan prefix sesuai role
    $prefix = ($role === 'pemilik') ? 'pmlk' : 'ksr';
    
    $query = "SELECT id FROM users WHERE role = ? 
              ORDER BY CAST(REPLACE(id, ?, '') AS UNSIGNED) DESC LIMIT 1";
              
    $stmt  = $pdo->prepare($query);
    $stmt->execute([$role, $prefix]);
    $lastUser = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($lastUser) {
        // Ambil ID terakhir, buang teks prefix-nya, lalu ubah ke angka integer
        // Contoh: 'ksr2' menjadi '2'
        $lastNumber = (int) str_replace($prefix, '', $lastUser['id']);
        $nextNumber = $lastNumber + 1;
    } else {
        // Jika belum ada user dengan role ini, mulai dari 1
        $nextNumber = 1;
    }
    
    // Gabungkan kembali menjadi ksr1, ksr2, ksr3, dst.
    return $prefix . $nextNumber;
}


function simpanUserBaru($username, $nama_lengkap, $password, $role) {
    global $pdo;
    try {
        $idCustom = generateCustomId($role);
        
        // SINKRONISASI: Password langsung dimasukkan tanpa fungsi password_hash()
        $query = "INSERT INTO users (id, email, password, nama_lengkap, role) VALUES (?, ?, ?, ?, ?)";
        $stmt  = $pdo->prepare($query);
        return $stmt->execute([$idCustom, $username, $password, $nama_lengkap, $role]);
    } catch (PDOException $e) {
        // PENGAMAN UTAMA: Tulis error ke session agar bisa dibaca di halaman depan
        $_SESSION['mysql_error'] = $e->getMessage();
        return false;
    }
}


function updateUserExisting($id, $username, $nama_lengkap, $password, $role) {
    global $pdo;
    try {
        if (!empty($password)) {
            // SINKRONISASI: Update password langsung menggunakan string teks biasa (Plain Text)
            $query = "UPDATE users SET email = ?, nama_lengkap = ?, password = ?, role = ? WHERE id = ?";
            $stmt  = $pdo->prepare($query);
            return $stmt->execute([$username, $nama_lengkap, $password, $role, $id]);
        } else {
            // Jika password dikosongkan saat edit, kolom password di database tidak ikut diubah
            $query = "UPDATE users SET email = ?, nama_lengkap = ?, role = ? WHERE id = ?";
            $stmt  = $pdo->prepare($query);
            return $stmt->execute([$username, $nama_lengkap, $role, $id]);
        }
    } catch (PDOException $e) {
        $_SESSION['mysql_error'] = $e->getMessage();
        return false;
    }
}

/**
 * SINKRONISASI CRUD: Menghapus akun user/karyawan dari database
 */
function hapusUserData($id) {
    global $pdo;
    try {
        $query = "DELETE FROM users WHERE id = ?";
        $stmt  = $pdo->prepare($query);
        return $stmt->execute([$id]);
    } catch (PDOException $e) {
        return false;
    }
}