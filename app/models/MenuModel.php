<?php

// Ambil koneksi database PDO dari folder config
require_once __DIR__ . '/../../config/database.php';

/**
 * Mengambil semua data menu dari database
 * @return array Kumpulan data menu mie ayam dan minuman
 */
function getAllMenu() {
    global $pdo;
    
    // Diurutkan berdasarkan kategori dan status stok yang tersedia di atas
    $query = "SELECT * FROM menu ORDER BY kategori ASC, status_stok DESC, id ASC";
    $stmt  = $pdo->query($query);
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC); // Memastikan return format associative array
}

/**
 * Mengambil data satu menu spesifik berdasarkan ID Kustom
 * @param string $id (Contoh: 'miym1', 'esth1')
 * @return array|false Data menu berupa array, atau false jika tidak ditemukan
 */
function getMenuById($id) {
    global $pdo;
    
    $query = "SELECT * FROM menu WHERE id = ?";
    $stmt  = $pdo->prepare($query);
    $stmt->execute([$id]); // SINKRON: Menggunakan tanda $id variabel murni
    
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/**
 * Membuat ID Unik Menu Otomatis secara Dinamis (Anti-Duplikat & Anti-Tabrakan)
 * @param string $kategori ('makanan', 'minuman', 'tambahan')
 * @return string ID kustom baru yang dijamin unik
 */
function generateMenuId($kategori) {
    global $pdo;
    
    // 1. Tentukan singkatan prefix berdasarkan kategori menu
    if ($kategori === 'makanan') {
        $prefix = 'miym'; // Singkatan Mie Ayam
    } elseif ($kategori === 'minuman') {
        $prefix = 'esth'; // Singkatan Es Teh / Minuman umum
    } else {
        $prefix = 'krpk'; // Singkatan Kerupuk / Tambahan umum
    }
    
    // 2. Mengambil ID tertinggi yang berakhiran prefix tersebut dari database
    $query = "SELECT MAX(CAST(SUBSTRING(id, LENGTH(?) + 1) AS UNSIGNED)) AS max_id 
              FROM menu WHERE id LIKE ?";
    $stmt  = $pdo->prepare($query);
    $stmt->execute([$prefix, $prefix . '%']);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // 3. Tambahkan 1 dari angka terbesar yang pernah tercatat di sistem
    $nextNumber = ($result['max_id'] ?? 0) + 1;
    
    return $prefix . $nextNumber;
}

/**
 * Mengdaftar menu berdasarkan kategori tertentu (Untuk filter di halaman Kasir)
 * @param string $kategori ('makanan', 'minuman', 'tambahan')
 * @return array Kumpulan data menu yang sesuai kategori
 */
function getMenuByCategory($kategori) {
    global $pdo;
    
    $query = "SELECT * FROM menu WHERE kategori = ? AND status_stok = 'tersedia' ORDER BY id ASC";
    $stmt  = $pdo->prepare($query);
    $stmt->execute([$kategori]);
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Menambah Menu Kuliner Baru ke Daftar Jualan (Fungsi Lama)
 */
function insertMenu($nama_menu, $harga, $kategori) {
    global $pdo;
    
    $idCustom = generateMenuId($kategori);
    $query = "INSERT INTO menu (id, nama_menu, harga, kategori, status_stok) VALUES (?, ?, ?, ?, 'tersedia')";
    $stmt  = $pdo->prepare($query);
    
    return $stmt->execute([$idCustom, $nama_menu, $harga, $kategori]);
}

/**
 * Memperbarui Status Stok Menu (Fungsi Lama)
 */
function updateMenuStock($id, $status) {
    global $pdo;
    
    $query = "UPDATE menu SET status_stok = ? WHERE id = ?";
    $stmt  = $pdo->prepare($query);
    
    return $stmt->execute([$status, $id]);
}


/**
 * JEMBATAN CRUD: Menyimpan menu baru lengkap dengan status stok dan file gambar kustom
 */
function simpanMenuBaru($nama_menu, $kategori, $harga, $status_stok, $gambar) {
    global $pdo;
    try {
        $idCustom = generateMenuId($kategori);
        
        $query = "INSERT INTO menu (id, nama_menu, harga, kategori, status_stok, gambar) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt  = $pdo->prepare($query);
        
        return $stmt->execute([$idCustom, $nama_menu, $harga, $kategori, $status_stok, $gambar]);
    } catch (PDOException $e) {
        return false;
    }
}

/**
 * JEMBATAN CRUD: Melakukan update menyeluruh data menu kuliner existing
 */
function updateMenuExisting($id, $nama_menu, $kategori, $harga, $status_stok, $gambar) {
    global $pdo;
    
    $query = "UPDATE menu SET nama_menu = ?, kategori = ?, harga = ?, status_stok = ?, gambar = ? WHERE id = ?";
    $stmt  = $pdo->prepare($query);
    
    return $stmt->execute([$nama_menu, $kategori, $harga, $status_stok, $gambar, $id]);
}

/**
 * JEMBATAN CRUD: Menghapus data menu dari database secara aman
 */
function hapusMenuData($id) {
    global $pdo;
    try {
        $query = "DELETE FROM menu WHERE id = ?";
        $stmt  = $pdo->prepare($query);
        return $stmt->execute([$id]);
    } catch (PDOException $e) {
        return false;
    }
}