<?php

// Ambil nama file untuk menandai menu mana yang sedang aktif menyala
$halaman_sekarang = basename($_SERVER['PHP_SELF']);
$folder_sekarang  = basename(dirname($_SERVER['PHP_SELF']));
$role_user        = $_SESSION['user_role'] ?? 'kasir';
?>

<aside class="w-64 bg-slate-900 text-slate-300 flex flex-col min-h-screen flex-shrink-0 border-r border-slate-800">
  
  <div class="p-6 border-b border-slate-800 flex items-center gap-3">
    <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-amber-400 to-amber-500 flex items-center justify-center text-slate-900 shadow-md shadow-amber-500/10">
      <i class="fa-solid fa-bowl-food text-base"></i>
    </div>
    <div>
      <h1 class="text-sm font-black text-white uppercase tracking-wider">Mie Ayam & Bakso </h1>
      <p class="text-[10px] text-slate-500 font-bold uppercase tracking-widest">Mas Ari</p>
    </div>
  </div>

  <nav class="flex-1 p-4 space-y-1.5 overflow-y-auto">
    <p class="text-[9px] font-extrabold text-slate-500 uppercase tracking-widest px-3 mb-2">Menu Utama</p>

    <?php if ($role_user === 'pemilik') : ?>
      
      <a href="../dashboard/index.php" 
         class="flex items-center gap-3 px-4 py-3 rounded-xl text-xs font-bold tracking-wide transition-all <?= $folder_sekarang === 'dashboard' ? 'bg-amber-500 text-slate-900 shadow-lg shadow-amber-500/10' : 'hover:bg-slate-800 hover:text-white' ?>">
        <i class="fa-solid fa-chart-pie text-sm w-5 text-center"></i>
        <span>Dashboard Laporan</span>
      </a>

      <a href="../pengeluaran/index.php" 
         class="flex items-center gap-3 px-4 py-3 rounded-xl text-xs font-bold tracking-wide transition-all <?= $folder_sekarang === 'pengeluaran' ? 'bg-amber-500 text-slate-900 shadow-lg shadow-amber-500/10' : 'hover:bg-slate-800 hover:text-white' ?>">
        <i class="fa-solid fa-file-invoice-dollar text-sm w-5 text-center"></i>
        <span>Catat Pengeluaran</span>
      </a>

      <p class="text-[9px] font-extrabold text-slate-500 uppercase tracking-widest px-3 pt-4 mb-2">Manajemen Data </p>

      <a href="../menu/index.php" 
         class="flex items-center gap-3 px-4 py-3 rounded-xl text-xs font-bold tracking-wide transition-all <?= $folder_sekarang === 'menu' ? 'bg-amber-500 text-slate-900 shadow-lg shadow-amber-500/10' : 'hover:bg-slate-800 hover:text-white' ?>">
        <i class="fa-solid fa-utensils text-sm w-5 text-center"></i>
        <span>Kelola Data Menu</span>
      </a>

      <a href="../user/index.php" 
         class="flex items-center gap-3 px-4 py-3 rounded-xl text-xs font-bold tracking-wide transition-all <?= $folder_sekarang === 'user' ? 'bg-amber-500 text-slate-900 shadow-lg shadow-amber-500/10' : 'hover:bg-slate-800 hover:text-white' ?>">
        <i class="fa-solid fa-users-gear text-sm w-5 text-center"></i>
        <span>Kelola Data User</span>
      </a>

    <?php else : ?>
      
      <a href="../kasir/index.php" 
         class="flex items-center gap-3 px-4 py-3 rounded-xl text-xs font-bold tracking-wide transition-all <?= $folder_sekarang === 'kasir' ? 'bg-amber-500 text-slate-900 shadow-lg shadow-amber-500/10' : 'hover:bg-slate-800 hover:text-white' ?>">
        <i class="fa-solid fa-cash-register text-sm w-5 text-center"></i>
        <span>Kasir</span>
      </a>

    <?php endif; ?>

    <p class="text-[9px] font-extrabold text-slate-500 uppercase tracking-widest px-3 pt-4 mb-2">Arsip Nota</p>
    
    <a href="../riwayat/index.php" 
       class="flex items-center gap-3 px-4 py-3 rounded-xl text-xs font-bold tracking-wide transition-all <?= $folder_sekarang === 'riwayat' ? 'bg-amber-500 text-slate-900 shadow-lg shadow-amber-500/10' : 'hover:bg-slate-800 hover:text-white' ?>">
      <i class="fa-solid fa-clock-rotate-left text-sm w-5 text-center"></i>
      <span>Riwayat Penjualan</span>
    </a>

  </nav>

  <div class="p-4 border-t border-slate-800 bg-slate-950/40">
    <div class="flex items-center gap-3 bg-slate-900/50 p-2.5 rounded-xl border border-slate-800/60 mb-2">
      <div class="w-8 h-8 rounded-lg bg-amber-500/10 text-amber-500 flex items-center justify-center font-extrabold text-xs">
        <?= strtoupper(substr($_SESSION['user_nama'] ?? 'U', 0, 2)) ?>
      </div>
      <div class="truncate max-w-[130px]">
        <h4 class="text-xs font-bold text-white truncate"><?= htmlspecialchars($_SESSION['user_nama'] ?? 'Karyawan') ?></h4>
        <p class="text-[9px] font-bold text-slate-500 uppercase tracking-wider"><?= htmlspecialchars($_SESSION['user_role'] ?? 'KASIR') ?></p>
      </div>
    </div>
    
    <a href="../../logout.php" 
       class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-xs font-bold tracking-wide text-rose-400 hover:bg-rose-500/10 hover:text-rose-300 transition-all">
      <i class="fa-solid fa-right-from-bracket text-sm w-5 text-center"></i>
      <span>Keluar (logout)</span>
    </a>
  </div>

</aside>