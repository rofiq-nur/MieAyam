<?php

// Ambil koneksi database PDO dari folder config
require_once __DIR__ . '/../../config/database.php';

/**
 * Mengambil seluruh riwayat penjualan (Untuk halaman Riwayat Penjualan)
 * Digabung (JOIN) dengan tabel users untuk memunculkan nama kasir pelayan
 * @param string $filterMetode Optional filter ('semua', 'cash', 'qris')
 * @return array Kumpulan riwayat nota urut dari yang paling baru
 */
function getRiwayatPenjualan($filterMetode = 'semua') {
    global $pdo;
    
    $query = "SELECT t.*, u.nama_lengkap AS nama_kasir 
              FROM transaksi t
              LEFT JOIN users u ON t.user_id = u.id ";
              
    // Jika ada filter metode pembayaran khusus
    if ($filterMetode !== 'semua') {
        $query .= "WHERE t.metode_pembayaran = :metode ";
    }
    
    $query .= "ORDER BY t.tanggal_waktu DESC";
    
    $stmt = $pdo->prepare($query);
    
    if ($filterMetode !== 'semua') {
        $stmt->bindValue(':metode', $filterMetode);
    }
    
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Mengambil rincian menu yang dibeli di dalam selembar nota belanja
 * @param string $transaksiId (Contoh: 'trk1')
 * @return array Kumpulan item menu, kuantitas, dan subtotalnya
 */
function getDetailNota($transaksiId) {
    global $pdo;
    
    $query = "SELECT dt.*, m.nama_menu 
              FROM detail_transaksi dt
              JOIN menu m ON dt.menu_id = m.id
              WHERE dt.transaksi_id = ? 
              ORDER BY dt.id ASC";
              
    $stmt = $pdo->prepare($query);
    $stmt->execute([$transaksiId]);
    return $stmt->fetchAll();
}

/**
 * Membuat ID Transaksi Unik Baru secara Otomatis (trk1, trk2, dst.)
 * @return string ID transaksi kustom berikutnya
 */
function generateTransaksiId() {
    global $pdo;
    
    $query = "SELECT COUNT(*) AS total FROM transaksi";
    $stmt  = $pdo->query($query);
    $result = $stmt->fetch();
    
    $nextNumber = $result['total'] + 1;
    return 'trk' . $nextNumber;
}

/**
 * Menyimpan Transaksi Kasir Baru (Simpan Induk sekaligus Detail Item)
 * Menggunakan Database Transaction demi keamanan integritas data finansial
 * @param int $totalHarga
 * @param int $totalBayar
 * @param int $kembalian
 * @param string $metodeBayar ('cash', 'qris')
 * @param string $userId ID Kasir yang bertugas ('ksr1')
 * @param array $cartItems Kumpulan array keranjang belanja dari frontend
 * @return string|false Mengembalikan ID transaksi jika sukses, atau false jika gagal
 */
function simpanTransaksiBaru($totalHarga, $totalBayar, $kembalian, $metodeBayar, $userId, $cartItems) {
    global $pdo;
    
    try {
        // 1. Mulai mengunci database (Transaction Start)
        $pdo->beginTransaction();
        
        // 2. Siapkan data pengenal unik
        $transaksiId = generateTransaksiId(); // Contoh: trk3
        $nomorNota   = "TRX-" . date('Ymd') . "-" . strtoupper(substr(uniqid(), -4));
        $tanggalNow  = date('Y-m-d H:i:s');
        
        // 3. Insert ke tabel induk: transaksi
        $queryInduk = "INSERT INTO transaksi (id, nomor_nota, tanggal_waktu, total_harga, total_bayar, kembalian, metode_pembayaran, user_id) 
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmtInduk  = $pdo->prepare($queryInduk);
        $stmtInduk->execute([$transaksiId, $nomorNota, $tanggalNow, $totalHarga, $totalBayar, $kembalian, $metodeBayar, $userId]);
        
        // 4. Looping item keranjang untuk dimasukkan ke tabel anak: detail_transaksi
        $queryAnak = "INSERT INTO detail_transaksi (transaksi_id, menu_id, jumlah, harga_satuan, subtotal) 
                      VALUES (?, ?, ?, ?, ?)";
        $stmtAnak  = $pdo->prepare($queryAnak);
        
        foreach ($cartItems as $item) {
            // $item berisi: menu_id, jumlah, harga_satuan, subtotal
            $stmtAnak->execute([
                $transaksiId, 
                $item['menu_id'], 
                $item['jumlah'], 
                $item['harga_satuan'], 
                $item['subtotal']
            ]);
        }
        
        // 5. Jika semua baris sukses masuk tanpa error, sahkan perubahan ke DB!
        $pdo->commit();
        return $transaksiId; // Sukses, kembalikan ID untuk cetak struk
        
    } catch (Exception $e) {
        // 6. Jika ada salah satu item yang gagal/error, batalkan semua perintah!
        // Database akan kembali bersih seperti semula sebelum tombol bayar diklik
        $pdo->rollBack();
        return false;
    }
}