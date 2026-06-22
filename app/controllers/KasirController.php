<?php

// Pastikan session sudah berjalan untuk mengambil ID Kasir yang aktif
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Panggil model transaksi dan menu untuk validasi data
require_once __DIR__ . '/../models/TransaksiModel.php';
require_once __DIR__ . '/../models/MenuModel.php';

// Membaca request method dari frontend kasir
$action = $_GET['action'] ?? '';

// Routing sederhana di dalam controller kasir
switch ($action) {
    case 'checkout':
        prosesCheckoutKasir();
        break;
    default:
        header("HTTP/1.0 404 Not Found");
        echo json_encode(['status' => false, 'message' => 'Aksi tidak ditemukan']);
        break;
}

/**
 * Menerima dan memproses data belanjaan dari halaman kasir
 */
function prosesCheckoutKasir() {
    // Mengatur agar output berupa JSON
    header('Content-Type: application/json');

    // Pastikan hanya request POST yang diproses
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['status' => false, 'message' => 'Metode request harus POST!']);
        exit();
    }

    // Ambil ID Kasir dari session yang sedang login (id kustom seperti 'ksr1')
    $userId = $_SESSION['user_id'] ?? null;
    if (!$userId) {
        echo json_encode(['status' => false, 'message' => 'Sesi login habis. Silakan login kembali!']);
        exit();
    }

    // Ambil data JSON yang dikirim oleh JavaScript di frontend
    $inputRaw = file_get_contents('php://input');
    $data     = json_decode($inputRaw, true);

    $cartItems  = $data['cart'] ?? [];
    $totalBayar = (int) ($data['total_bayar'] ?? 0);
    $metodeBayar= $data['metode_pembayaran'] ?? 'cash';

    // 1. Validasi keranjang kosong
    if (empty($cartItems)) {
        echo json_encode(['status' => false, 'message' => 'Keranjang belanja masih kosong!']);
        exit();
    }

    // 2. Hitung ulang total harga di sisi server (Backend) untuk keamanan data finansial
    // Mencegah kecurangan jika ada user nakal mengubah harga via inspect element di browser
    $totalHargaServer = 0;
    $validatedCart    = [];

    foreach ($cartItems as $item) {
        $menuId = $item['menu_id'];
        $jumlah = (int) $item['jumlah'];

        // Ambil harga asli dari database berdasarkan ID Menu (miym1, esth1)
        $menuData = getMenuById($menuId);
        
        if ($menuData && $menuData['status_stok'] === 'tersedia') {
            $hargaSatuan = (int) $menuData['harga'];
            $subtotal    = $hargaSatuan * $jumlah;
            
            $totalHargaServer += $subtotal;

            // Masukkan ke array baru yang sudah tervalidasi harga aslinya
            $validatedCart[] = [
                'menu_id'      => $menuId,
                'jumlah'       => $jumlah,
                'harga_satuan' => $hargaSatuan,
                'subtotal'     => $subtotal
            ];
        } else {
            echo json_encode(['status' => false, 'message' => 'Ada menu yang tidak valid atau stok habis!']);
            exit();
        }
    }

    // 3. Validasi kecukupan uang pembayaran (Khusus metode Cash)
    $kembalian = 0;
    if ($metodeBayar === 'cash') {
        if ($totalBayar < $totalHargaServer) {
            echo json_encode(['status' => false, 'message' => 'Uang pembayaran yang dimasukkan kurang!']);
            exit();
        }
        $kembalian = $totalBayar - $totalHargaServer;
    } else {
        // Jika QRIS, otomatis dianggap uang pas (total bayar disamakan total harga)
        $totalBayar = $totalHargaServer;
    }

    // 4. Perintahkan TransaksiModel untuk menyimpan data (Menggunakan Database Transaction di Model)
    $suksesId = simpanTransaksiBaru($totalHargaServer, $totalBayar, $kembalian, $metodeBayar, $userId, $validatedCart);

    // 5. Berikan respon balik ke frontend kasir
    if ($suksesId) {
        // Ambil data transaksi yang baru disimpan untuk dikirim balik (buat cetak struk di sisi client)
        echo json_encode([
            'status'     => true,
            'message'    => 'Transaksi berhasil disimpan!',
            'id_transaksi'=> $suksesId,
            'total_harga'=> $totalHargaServer,
            'total_bayar'=> $totalBayar,
            'kembalian'  => $kembalian
        ]);
    } else {
        echo json_encode(['status' => false, 'message' => 'Gagal menyimpan transaksi ke database!']);
    }
    exit();
}