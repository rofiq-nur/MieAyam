<?php

// 1. Pastikan session diaktifkan terlebih dahulu agar bisa dihancurkan
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. Panggil fungsi prosesLogout() yang sudah kita racik di AuthController
require_once __DIR__ . '/app/controllers/AuthController.php';

// Eksekusi pembersihan total session
prosesLogout();