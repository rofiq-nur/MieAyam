<?php

// 1. Panggil file AuthController untuk proteksi halaman
require_once __DIR__ . '/../../app/controllers/AuthController.php';

// Proteksi Ketat: Hanya user dengan role 'pemilik' (pmlk1) yang boleh membuka halaman ini
proteksiHalaman('pemilik'); 

// 2. Panggil Komponen Layout Atas (Header & Sidebar)
// File ini otomatis membuka tag HTML, mengaktifkan Tailwind, dan membuat sidebar navigasi
include_once __DIR__ . '/../layouts/header.php';
include_once __DIR__ . '/../layouts/sidebar.php';
?>

<div class="p-6 flex-1 flex flex-col min-h-screen overflow-y-auto">
  
  <header class="mb-8 flex items-center justify-between border-b border-slate-200 pb-4">
    <div>
      <h2 class="text-xl font-bold text-slate-800">Ringkasan Laporan Finansial</h2>
      <p class="text-xs text-slate-500">Pantau perputaran uang masuk, pengeluaran operasional, dan laba bersih warung mie ayam.</p>
    </div>
    <div class="text-xs font-semibold bg-emerald-500/10 text-emerald-700 px-3 py-1.5 rounded-xl border border-emerald-500/20 uppercase tracking-wider font-mono">
      <i class="fa-solid fa-shield-halved mr-1"></i> Mode: <?= htmlspecialchars($_SESSION['user_role']) ?>
    </div>
  </header>

  <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
    
    <div class="bg-white border border-slate-200 p-6 rounded-2xl shadow-xs relative overflow-hidden group">
      <div class="absolute -right-4 -bottom-4 text-7xl opacity-5 text-slate-900 group-hover:scale-110 transition-transform">
        <i class="fa-solid fa-money-bill-trend-up"></i>
      </div>
      <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-widest mb-1">Total Pendapatan Kotor</p>
      <h3 class="text-3xl font-extrabold text-slate-800" id="dash-pendapatan">Rp 0</h3>
      <span class="text-[10px] text-emerald-600 font-bold bg-emerald-50 px-2 py-0.5 rounded-md mt-2 inline-block">
        <i class="fa-solid fa-arrow-up text-[8px] mr-0.5"></i> Dari Kasir 
      </span>
    </div>

    <div class="bg-white border border-slate-200 p-6 rounded-2xl shadow-xs relative overflow-hidden group">
      <div class="absolute -right-4 -bottom-4 text-7xl opacity-5 text-slate-900 group-hover:scale-110 transition-transform">
        <i class="fa-solid fa-file-invoice-dollar"></i>
      </div>
      <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-widest mb-1">Total Uang Keluar</p>
      <h3 class="text-3xl font-extrabold text-slate-800" id="dash-pengeluaran">Rp 0</h3>
      <span class="text-[10px] text-rose-600 font-bold bg-rose-50 px-2 py-0.5 rounded-md mt-2 inline-block">
        <i class="fa-solid fa-arrow-down text-[8px] mr-0.5"></i> Operasional & Bahan Baku
      </span>
    </div>

    <div class="bg-white border border-slate-200 p-6 rounded-2xl shadow-xs relative overflow-hidden group">
      <div class="absolute -right-4 -bottom-4 text-7xl opacity-5 text-slate-900 group-hover:scale-110 transition-transform">
        <i class="fa-solid fa-scale-balanced"></i>
      </div>
      <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-widest mb-1">Estimasi Laba Bersih</p>
      <h3 class="text-3xl font-extrabold text-slate-800" id="dash-laba">Rp 0</h3>
      <span class="text-[10px] text-slate-500 font-bold bg-slate-100 px-2 py-0.5 rounded-md mt-2 inline-block">
        Bersih Setelah Dipotong Beban
      </span>
    </div>

  </div>

  <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    
    <div class="lg:col-span-7 bg-white border border-slate-200 p-6 rounded-2xl shadow-xs space-y-6">
      <div>
        <h3 class="text-sm font-bold text-slate-800">Komparasi Arus Keuangan</h3>
        <p class="text-[11px] text-slate-400">Visualisasi perbandingan volume uang masuk dibanding uang keluar.</p>
      </div>
      
      <div class="space-y-4 pt-2">
        <div class="space-y-1.5">
          <div class="flex justify-between text-xs font-bold text-slate-600">
            <span><i class="fa-solid fa-circle text-emerald-500 text-[8px] mr-1"></i> Pendapatan</span>
            <span id="bar-pendapatan-text">Rp 0</span>
          </div>
          <div class="w-full bg-slate-100 h-7 rounded-lg overflow-hidden">
            <div id="bar-pendapatan" class="bg-gradient-to-r from-emerald-400 to-emerald-500 h-full w-0 transition-all duration-1000 ease-out"></div>
          </div>
        </div>

        <div class="space-y-1.5">
          <div class="flex justify-between text-xs font-bold text-slate-600">
            <span><i class="fa-solid fa-circle text-rose-500 text-[8px] mr-1"></i> Pengeluaran</span>
            <span id="bar-pengeluaran-text">Rp 0</span>
          </div>
          <div class="w-full bg-slate-100 h-7 rounded-lg overflow-hidden">
            <div id="bar-pengeluaran" class="bg-gradient-to-r from-rose-400 to-rose-500 h-full w-0 transition-all duration-1000 ease-out"></div>
          </div>
        </div>
      </div>
    </div>

    <div class="lg:col-span-5 bg-white border border-slate-200 p-6 rounded-2xl shadow-xs flex flex-col">
      <div class="mb-4">
        <h3 class="text-sm font-bold text-slate-800"><i class="fa-solid fa-fire text-amber-500 mr-1"></i> Produk Paling Terlaris</h3>
        <p class="text-[11px] text-slate-400">Peringkat 5 menu kuliner dengan akumulasi porsi penjualan tertinggi.</p>
      </div>

      <div class="space-y-3" id="best-seller-container">
        <div class="text-xs text-slate-400 py-6 text-center animate-pulse">
          <i class="fa-solid fa-spinner fa-spin mr-1"></i> Menghitung statistik penjualan database...
        </div>
      </div>
    </div>

  </div>

</div>

<?php
include_once __DIR__ . '/../layouts/footer.php';
?>