<?php

// Pastikan session dimulai jika belum ada demi proteksi halaman
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Panggil MenuModel untuk berinteraksi dengan database MySQL
require_once __DIR__ . '/../models/MenuModel.php';

// Menangkap action yang dikirim lewat URL, contoh: MenuController.php?action=tambah
$action = $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // 1. Ambil data input teks biasa dari form
    $id_menu     = $_POST['id_menu'] ?? '';
    $nama_menu   = trim($_POST['nama_menu']);
    $kategori    = $_POST['kategori'];
    $harga       = (int) $_POST['harga'];
    $status_stok = $_POST['status_stok'];
    
    // 2. Inisialisasi variabel nama file gambar
    $nama_file_gambar = null;

    // 3. Logika Proses Upload File Gambar (jika ada file yang diunggah)
    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
        $file_tmp  = $_FILES['gambar']['tmp_name'];
        $file_name = $_FILES['gambar']['name'];
        $ekstensi  = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        // Batasi ekstensi gambar demi keamanan server
        $ekstensi_boleh = ['jpg', 'jpeg', 'png', 'webp'];
        
        if (in_array($ekstensi, $ekstensi_boleh)) {
            // Amankan nama file dengan uniqid agar tidak bentrok di folder target
            $nama_file_gambar = 'menu_' . uniqid() . '.' . $ekstensi;
            $target_dir       = __DIR__ . '/../../uploads/' . $nama_file_gambar;
            
            // Buat folder uploads otomatis jika belum ada di root project
            if (!is_dir(__DIR__ . '/../../uploads/')) {
                mkdir(__DIR__ . '/../../uploads/', 0755, true);
            }
            
            // Pindahkan file dari folder temporary php ke folder uploads project
            move_uploaded_file($file_tmp, $target_dir);
        }
    }

    // 4. Arahkan eksekusi berdasarkan parameter ?action=
    if ($action === 'tambah') {
        if (!empty($nama_menu) && $harga > 0) {
            $proses = simpanMenuBaru($nama_menu, $kategori, $harga, $status_stok, $nama_file_gambar);
            if ($proses) {
                header("Location: ../../views/menu/index.php?status=sukses_tambah");
                exit();
            }
        }
        header("Location: ../../views/menu/index.php?status=gagal");
        exit();
    } 
    
    elseif ($action === 'edit' && !empty($id_menu)) {
        // Ambil data menu lama dari database untuk mengecek gambar lamanya
        $dataLama = getMenuById($id_menu);
        
        // Jika user tidak mengunggah file gambar baru, pakai nama file gambar yang lama
        if ($nama_file_gambar === null) {
            $nama_file_gambar = $dataLama['gambar'] ?? null;
        } else {
            // Jika user upload gambar baru, hapus file gambar lama dari folder uploads agar storage hemat
            if (!empty($dataLama['gambar'])) {
                $file_lama_path = __DIR__ . '/../../uploads/' . $dataLama['gambar'];
                if (file_exists($file_lama_path)) {
                    unlink($file_lama_path);
                }
            }
        }

        // Jalankan perintah update ke tingkat Model
        $proses = updateMenuExisting($id_menu, $nama_menu, $kategori, $harga, $status_stok, $nama_file_gambar);
        if ($proses) {
            header("Location: ../../views/menu/index.php?status=sukses_edit");
            exit();
        }
        header("Location: ../../views/menu/index.php?status=gagal");
        exit();
    }
}

// 5. Logika Proses Hapus Data (?action=hapus&id=...)
if ($action === 'hapus' && isset($_GET['id'])) {
    $id_hapus = $_GET['id'];
    
    // Ambil data detail menu dulu untuk mendapatkan nama file gambarnya
    $dataMenu = getMenuById($id_hapus);
    
    $proses_hapus = hapusMenuData($id_hapus);
    if ($proses_hapus) {
        // Jika data di database berhasil dihapus, hapus juga file gambar fisiknya di folder uploads
        if (!empty($dataMenu['gambar'])) {
            $file_hapus_path = __DIR__ . '/../../uploads/' . $dataMenu['gambar'];
            if (file_exists($file_hapus_path)) {
                unlink($file_hapus_path);
            }
        }
        header("Location: ../../views/menu/index.php?status=sukses_hapus");
        exit();
    }
    header("Location: ../../views/menu/index.php?status=gagal_hapus");
    exit();
}