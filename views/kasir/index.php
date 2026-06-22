<?php

require_once __DIR__ . '/../../app/controllers/AuthController.php';
proteksiHalaman(); 

require_once __DIR__ . '/../../app/models/MenuModel.php';
$daftarMenu = getAllMenu(); 

include_once __DIR__ . '/../layouts/header.php';
include_once __DIR__ . '/../layouts/sidebar.php';
?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="p-6 flex-1 flex flex-col h-screen max-h-screen overflow-hidden bg-slate-50" style="height: calc(100vh - 24px) !important;">
  
  <header class="mb-4 flex items-center justify-between border-b border-slate-200 pb-4 flex-shrink-0">
    <div>
      <h2 class="text-xl font-bold text-slate-800">Mesin Kasir</h2>
      <p class="text-xs text-slate-500">Klik pada menu untuk memasukkan pesanan mie ayam ke keranjang.</p>
    </div>
    <div class="text-xs font-semibold bg-amber-500/10 text-amber-700 px-3 py-1.5 rounded-xl border border-amber-500/20">
      <i class="fa-solid fa-user-tag mr-1"></i> Melayani: <?= htmlspecialchars($_SESSION['user_nama']) ?>
    </div>
  </header>

  <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch flex-1 h-full max-h-[calc(100vh-140px)] overflow-hidden pb-2">    
    
    <div class="lg:col-span-7 xl:col-span-8 h-full overflow-y-auto pr-2 flex-shrink-0">
      <div class="grid grid-cols-2 md:grid-cols-3 gap-4 pb-6">
        
        <?php if (!empty($daftarMenu)) : ?>
          <?php foreach ($daftarMenu as $menu) : 
            $iconFallback = '🍜';
            if ($menu['kategori'] === 'minuman') $iconFallback = '🥤';
            if ($menu['kategori'] === 'tambahan') $iconFallback = '🍘';
            
            $isHabis = ($menu['status_stok'] === 'habis');
            
            $pathGambarLocal = __DIR__ . '/../../uploads/' . $menu['gambar'];
            $pathGambarUrl   = '../../uploads/' . $menu['gambar'];
            $hasImage        = (!empty($menu['gambar']) && file_exists($pathGambarLocal));
          ?>
            <div <?php if (!$isHabis) : ?>
                 onclick="addToCart('<?= $menu['id'] ?>', '<?= htmlspecialchars($menu['nama_menu']) ?>', <?= $menu['harga'] ?>)"
                 <?php endif; ?>
                 class="bg-white border <?= $isHabis ? 'border-slate-200 opacity-50 cursor-not-allowed' : 'border-slate-200 hover:border-amber-400 cursor-pointer active:scale-[0.98]' ?> p-4 rounded-2xl shadow-xs hover:shadow-md transition-all flex flex-col justify-between h-36 relative group overflow-hidden">
              
              <?php if ($hasImage) : ?>
                <div class="absolute right-0 top-0 bottom-0 w-24 h-full opacity-25 group-hover:opacity-40 group-hover:scale-105 transition-all bg-cover bg-center rounded-r-2xl z-0" 
                     style="background-image: url('<?= $pathGambarUrl ?>');">
                </div>
              <?php else : ?>
                <div class="absolute -right-2 -top-2 text-5xl opacity-10 group-hover:rotate-12 group-hover:scale-110 transition-transform z-0">
                  <?= $iconFallback ?>
                </div>
              <?php endif; ?>
              
              <span class="text-[9px] font-bold uppercase tracking-widest px-2 py-0.5 rounded-full bg-slate-100 text-slate-500 w-max z-10 relative">
                <?= $menu['kategori'] ?>
              </span>
              
              <div class="z-10 relative">
                <h4 class="font-extrabold text-sm text-slate-800 mt-2 truncate group-hover:text-amber-600 transition-colors">
                  <?= htmlspecialchars($menu['nama_menu']) ?>
                </h4>
                <p class="text-xs font-black text-slate-700 mt-0.5">
                  Rp <?= number_format($menu['harga'], 0, ',', '.') ?>
                </p>
              </div>

              <?php if ($isHabis) : ?>
                <div class="absolute inset-0 bg-slate-900/10 backdrop-blur-xs flex items-center justify-center z-20">
                  <span class="bg-rose-600 text-white text-[10px] font-black px-2.5 py-1 rounded-md uppercase tracking-wider shadow-md">Stok Habis</span>
                </div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        <?php else : ?>
          <div class="col-span-full bg-white p-12 text-center rounded-2xl border border-slate-200 text-slate-400 font-medium">
            <i class="fa-solid fa-folder-open text-3xl mb-2 text-slate-300"></i>
            <p>Belum ada data menu di database mie_ayam.</p>
          </div>
        <?php endif; ?>

      </div>
    </div>

    <div class="lg:col-span-5 xl:col-span-4 bg-white border border-slate-200 rounded-2xl shadow-xs overflow-hidden flex flex-col h-full max-h-full min-w-[320px] flex-shrink-0">  
      
      <div class="p-4 border-b border-slate-100 bg-slate-50 flex items-center justify-between flex-shrink-0">
        <div class="flex items-center gap-2">
          <i class="fa-solid fa-shopping-basket text-amber-500"></i>
          <h3 class="font-bold text-sm text-slate-800">Detail Keranjang</h3>
        </div>
        <button type="button" onclick="clearCart()" class="text-xs text-rose-500 hover:text-rose-700 font-semibold flex items-center gap-1.5 transition-all">
          <i class="fa-regular fa-trash-can"></i> Kosongkan
        </button>
      </div>

      <div class="p-4 overflow-y-auto flex-1 space-y-3" id="cart-items-container" style="max-height: calc(100vh - 540px) !important; min-h: 100px;">
        <div class="h-full flex flex-col items-center justify-center text-slate-400 py-6">
          <i class="fa-solid fa-cart-shopping text-2xl mb-2 text-slate-300"></i>
          <p class="text-xs font-medium text-slate-400 text-center">Keranjang masih kosong</p>
        </div>
      </div>

      <div class="p-4 border-t border-slate-100 bg-slate-50/70 space-y-3 flex-shrink-0 sticky bottom-0">
        <div>
          <label class="block text-[10px] font-extrabold text-slate-500 tracking-wider uppercase mb-1">Metode Pembayaran</label>
          <div class="grid grid-cols-2 gap-2">
            <button type="button" onclick="setMetodePembayaran('cash')" id="btn-pay-cash" 
                    class="py-2.5 px-3 rounded-xl text-xs font-bold border flex items-center justify-center gap-1.5 transition-all border-amber-500 text-amber-700 bg-amber-50/50 whitespace-nowrap">
              <i class="fa-solid fa-money-bill-wave"></i> Tunai (Cash)
            </button>
            <button type="button" onclick="setMetodePembayaran('qris')" id="btn-pay-qris" 
                    class="py-2.5 px-3 rounded-xl text-xs font-bold border flex items-center justify-center gap-1.5 transition-all border-slate-200 text-slate-600 hover:bg-slate-100 whitespace-nowrap">
              <i class="fa-solid fa-qrcode"></i> QRIS
            </button>
          </div>
        </div>

        <div class="flex justify-between items-center py-1.5 border-y border-dashed border-slate-200">
          <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Total Pembayaran</span>
          <span class="text-xl font-black text-slate-800" id="cart-total-display">Rp 0</span>
        </div>

        <div id="cash-payment-section">
          <label class="block text-xs font-bold text-slate-600 mb-1">Uang Diterima (Rp)</label>
          <input type="text" id="input-bayar" oninput="formatInputRupiah(this)" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-2 text-sm font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-500 transition-all placeholder-slate-400" placeholder="Rp. 0">
        </div>

        <div id="change-display-section" class="flex justify-between items-center py-0.5">
          <span class="text-xs text-slate-500 font-medium">Uang Kembalian</span>
          <span class="text-sm font-bold text-emerald-600" id="cart-kembalian-display">Rp 0</span>
        </div>

        <button type="button" onclick="interseptorValidasiBayar()" class="w-full bg-amber-500 hover:bg-amber-600 active:scale-[0.98] text-slate-950 font-bold py-3.5 px-4 rounded-xl shadow-lg shadow-amber-500/15 flex items-center justify-center gap-2 transition-all text-sm focus:outline-none">
          <i class="fa-solid fa-cash-register"></i> Bayar & Simpan Transaksi
        </button>
      </div>
    </div>

  </div>
</div>

<div id="custom-alert-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
  <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-xs"></div>
  <div class="bg-white border border-slate-100 rounded-3xl p-6 w-full max-w-sm relative z-10 shadow-2xl text-center transform scale-95 opacity-0 transition-all duration-300" id="alert-modal-content">
    <div class="w-16 h-16 bg-emerald-50 text-emerald-500 rounded-2xl flex items-center justify-center text-3xl mx-auto border border-emerald-100 shadow-lg shadow-emerald-500/10 mb-4 animate-bounce">
      <i class="fa-solid fa-circle-check"></i>
    </div>
    <h3 class="text-base font-black text-slate-800 tracking-wide">Transaksi Berhasil!</h3>
    <p class="text-xs text-slate-500 mt-1 mb-5" id="alert-modal-message">Pesanan telah berhasil disimpan ke sistem.</p>
    <button type="button" onclick="closeCustomAlert()" class="w-full bg-slate-900 hover:bg-slate-800 text-white font-bold py-3 px-4 rounded-xl text-xs transition-all active:scale-[0.98] shadow-lg shadow-slate-900/10 focus:outline-none">
      Selesai & Cetak Nota
    </button>
  </div>
</div>

<script>
function interseptorValidasiBayar() {
    // Tarik element nominal angka murni belanjaan
    const totalBelanja = parseInt(document.getElementById("cart-total-display").innerText.replace(/[^0-9]/g, "")) || 0;
    const inputBayarText = document.getElementById("input-bayar").value;
    const uangDiterima  = parseInt(inputBayarText.replace(/[^0-9]/g, "")) || 0;
    
    // Deteksi barier jika keranjang belanjaan kosong melompong
    if (totalBelanja === 0) {
        Swal.fire({
            title: 'Keranjang Kosong!',
            text: 'Silakan klik varian mie ayam atau minuman terlebih dahulu sebelum bayar.',
            icon: 'info',
            confirmButtonColor: '#f59e0b',
            customClass: { popup: 'rounded-2xl', title: 'text-sm font-bold', htmlContainer: 'text-xs' }
        });
        return;
    }

    // INTERSEPSI PROSES: Mengganti alert kaku menjadi SweetAlert2 saat uang pembayaran kurang
    if (uangDiterima < totalBelanja) {
        Swal.fire({
            title: 'Gagal Proses!',
            text: 'Nominal uang pembayaran masih kurang dari total belanja.',
            icon: 'error',
            confirmButtonColor: '#e11d48', // Penanda tombol merah rose-600
            background: '#ffffff',
            customClass: {
                popup: 'rounded-2xl shadow-2xl border border-slate-100',
                title: 'text-base font-extrabold text-slate-800',
                htmlContainer: 'text-xs text-slate-500 font-semibold'
            }
        });
        return;
    }

    // Jika nominal valid & cukup, teruskan ke fungsi mesin POS inti bawaan kodinganmu
    if (typeof prosesTransaksiCheckout === "function") {
        prosesTransaksiCheckout();
    }
}

function tampilkanCustomAlert(nomorNota) {
    const modal = document.getElementById('custom-alert-modal');
    const content = document.getElementById('alert-modal-content');
    const message = document.getElementById('alert-modal-message');
    
    if (modal && content && message) {
        message.innerHTML = `Transaksi sukses dicatat dengan <span class="font-mono font-bold text-amber-600 bg-amber-50 px-1.5 py-0.5 rounded border border-amber-200/40">Nomor Nota: ${nomorNota}</span>`;
        modal.classList.remove('hidden');
        setTimeout(() => {
            content.classList.remove('scale-95', 'opacity-0');
            content.classList.add('scale-100', 'opacity-100');
        }, 10);
    }
}

function closeCustomAlert() {
    const modal = document.getElementById('custom-alert-modal');
    const content = document.getElementById('alert-modal-content');
    
    if (modal && content) {
        content.classList.remove('scale-100', 'opacity-100');
        content.classList.add('scale-95', 'opacity-0');
        setTimeout(() => {
            modal.classList.add('hidden');
            window.location.reload();
        }, 300);
    }
}
</script>

<?php
include_once __DIR__ . '/../layouts/footer.php';
?>