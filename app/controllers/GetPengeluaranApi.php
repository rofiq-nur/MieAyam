<?php

header('Content-Type: application/json');

// Jalankan session jika belum aktif untuk proteksi barier
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Hanya ijinkan role pemilik yang bisa menarik ringkasan feeds biaya ini
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'pemilik') {
    echo json_encode([]);
    exit();
}

require_once __DIR__ . '/../models/PengeluaranModel.php';
$daftarPengeluaran = getRiwayatPengeluaran();

$events = [];

if (!empty($daftarPengeluaran)) {
    foreach ($daftarPengeluaran as $row) {
        // Tentukan warna penanda kalender berdasarkan kategori biaya agar rapi
        $color = '#64748b'; // default slate
        if ($row['kategori_pengeluaran'] === 'bahan_baku')  $color = '#f59e0b'; // Amber
        if ($row['kategori_pengeluaran'] === 'operasional') $color = '#3b82f6'; // Blue
        if ($row['kategori_pengeluaran'] === 'gaji')        $color = '#a855f7'; // Purple

        $events[] = [
            'id'    => $row['id'],
            'title' => 'Rp ' . number_format($row['nominal'], 0, ',', '.') . ' - ' . $row['keterangan'],
            'start' => $row['tanggal'], // Format Y-m-d otomatis terbaca sempurna oleh FullCalendar
            'backgroundColor' => $color,
            'borderColor'     => $color,
            'allDay' => true
        ];
    }
}

echo json_encode($events);