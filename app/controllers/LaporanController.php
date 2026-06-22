<?php

// Pastikan session berjalan untuk memeriksa hak akses pemilik
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Panggil model pengeluaran karena di sana terdapat fungsi SUM pendapatan & pengeluaran kotor
require_once __DIR__ . '/../models/PengeluaranModel.php';
require_once __DIR__ . '/../models/TransaksiModel.php';

// Menangkap parameter action dari URL
$action = $_GET['action'] ?? '';

// Proteksi: Hanya pengguna yang sudah login yang bisa mengakses API data laporan ini
if (!isset($_SESSION['is_login']) || $_SESSION['is_login'] !== true) {
    header('Content-Type: application/json');
    header("HTTP/1.1 401 Unauthorized");
    echo json_encode(['status' => false, 'message' => 'Akses ditolak. Silakan login terlebih dahulu.']);
    exit();
}

// Routing aksi laporan
switch ($action) {
    case 'get_ringkasan':
        getRingkasanKeuangan();
        break;
    case 'get_grafik_terlaris':
        getMenuTerlarisAPI();
        break;
    default:
        header("HTTP/1.0 404 Not Found");
        echo json_encode(['status' => false, 'message' => 'Aksi laporan tidak ditemukan']);
        break;
}

/**
 * Mengolah angka pendapatan, pengeluaran, dan kalkulasi laba bersih
 */
function getRingkasanKeuangan() {
    header('Content-Type: application/json');

    // 1. Ambil data agregat (SUM) dari database melalui fungsi di Model
    $pendapatanKotor  = getTotalPendapatanKotor();
    $pengeluaranKotor = getTotalPengeluaranKotor();

    // 2. Hitung Laba Bersih (Pendapatan - Pengeluaran)
    $labaBersih = $pendapatanKotor - $pengeluaranKotor;

    // 3. Kembalikan data dalam bentuk JSON terstruktur
    echo json_encode([
        'status' => true,
        'data' => [
            'total_pendapatan'  => $pendapatanKotor,
            'total_pengeluaran' => $pengeluaranKotor,
            'laba_bersih'       => $labaBersih,
            'status_bisnis'     => ($labaBersih >= 0) ? 'UNTUNG' : 'RUGI'
        ]
    ]);
    exit();
}

/**
 * Mengolah statistik menu terlaris langsung dari data transaksi di database
 */
function getMenuTerlarisAPI() {
    header('Content-Type: application/json');
    global $pdo;

    // Menggunakan query GROUP BY dan SUM untuk menghitung total porsi terjual per menu
    $query = "SELECT m.nama_menu, SUM(dt.jumlah) AS total_porsi_terjual, SUM(dt.subtotal) AS total_omset_menu
              FROM detail_transaksi dt
              JOIN menu m ON dt.menu_id = m.id
              GROUP BY dt.menu_id
              ORDER BY total_porsi_terjual DESC
              LIMIT 5"; // Kita batasi hanya mengambil top 5 menu terlaris

    try {
        $stmt = $pdo->query($query);
        $dataMenu = $stmt->fetchAll();

        echo json_encode([
            'status' => true,
            'data' => $dataMenu
        ]);
    } catch (Exception $e) {
        echo json_encode([
            'status' => false,
            'message' => 'Gagal mengambil data statistik menu: ' . $e->getMessage()
        ]);
    }
    exit();
}