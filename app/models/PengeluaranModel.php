<?php

// Ambil koneksi database PDO dari folder config
require_once __DIR__ . '/../../config/database.php';

/**
 * Mengambil seluruh riwayat pengeluaran warung mie ayam
 * Digabung (JOIN) dengan tabel users untuk mengetahui siapa yang mencatat pengeluaran
 * @return array Kumpulan data riwayat pengeluaran dari yang terbaru
 */
function getRiwayatPengeluaran() {
    global $pdo;
    
    $query = "SELECT p.*, u.nama_lengkap AS nama_pencatat 
              FROM pengeluaran p
              LEFT JOIN users u ON p.user_id = u.id 
              ORDER BY p.tanggal DESC, p.id DESC";
              
    $stmt = $pdo->query($query);
    return $stmt->fetchAll();
}

/**
 * Membuat ID Pengeluaran Unik Baru secara Otomatis (pngl1, pngl2, dst.)
 * @return string ID pengeluaran kustom berikutnya
 */
function generatePengeluaranId() {
    global $pdo;
    
    $query = "SELECT COUNT(*) AS total FROM pengeluaran";
    $stmt  = $pdo->query($query);
    $result = $stmt->fetch();
    
    $nextNumber = $result['total'] + 1;
    return 'pngl' . $nextNumber;
}

/**
 * Mencatat Data Pengeluaran Baru Warung Mie Ayam
 * @param string $tanggal Format: YYYY-MM-DD
 * @param string $kategori ('bahan_baku', 'operasional', 'gaji', 'lainnya')
 * @param int $nominal
 * @param string $keterangan
 * @param string $userId ID User/Pemilik yang menginput ('pmlk1')
 * @return bool true jika sukses, false jika gagal
 */
function simpanPengeluaranBaru($tanggal, $kategori, $nominal, $keterangan, $userId) {
    global $pdo;
    
    // Generate ID unik kustom baru (Contoh: pngl3)
    $pengeluaranId = generatePengeluaranId();
    
    $query = "INSERT INTO pengeluaran (id, tanggal, kategori_pengeluaran, nominal, keterangan, user_id) 
              VALUES (?, ?, ?, ?, ?, ?)";
    $stmt  = $pdo->prepare($query);
    
    return $stmt->execute([$pengeluaranId, $tanggal, $kategori, $nominal, $keterangan, $userId]);
}

/**
 * Fungsi Pembantu Dashboard: Menghitung Total Pengeluaran Kotor
 * @return int Total nominal uang keluar
 */
function getTotalPengeluaranKotor() {
    global $pdo;
    
    $query = "SELECT SUM(nominal) AS total FROM pengeluaran";
    $stmt  = $pdo->query($query);
    $result = $stmt->fetch();
    
    return (int) ($result['total'] ?? 0);
}

/**
 * Fungsi Pembantu Dashboard: Menghitung Total Pendapatan Kotor (Dari tabel transaksi)
 * Diletakkan di sini untuk mempermudah perhitungan laba rugi di sisi controller dashboard nanti
 * @return int Total nominal uang masuk dari kasir
 */
function getTotalPendapatanKotor() {
    global $pdo;
    
    $query = "SELECT SUM(total_harga) AS total FROM transaksi";
    $stmt  = $pdo->query($query);
    $result = $stmt->fetch();
    
    return (int) ($result['total'] ?? 0);
}

/**
 * Mengambil data satu pengeluaran spesifik berdasarkan ID
 */
function getPengeluaranById($id) {
    global $pdo;
    $query = "SELECT * FROM pengeluaran WHERE id = ?";
    $stmt  = $pdo->prepare($query);
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/**
 * Melakukan update data pengeluaran existing
 */
function updatePengeluaranExisting($id, $tanggal, $kategori, $nominal, $keterangan) {
    global $pdo;
    $query = "UPDATE pengeluaran SET tanggal = ?, kategori_pengeluaran = ?, nominal = ?, keterangan = ? WHERE id = ?";
    $stmt  = $pdo->prepare($query);
    return $stmt->execute([$tanggal, $kategori, $nominal, $keterangan, $id]);
}

/**
 * Menghapus data pengeluaran dari database
 */
function hapusPengeluaranData($id) {
    global $pdo;
    $query = "DELETE FROM pengeluaran WHERE id = ?";
    $stmt  = $pdo->prepare($query);
    return $stmt->execute([$id]);
}