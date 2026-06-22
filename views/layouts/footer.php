<?php

// Ambil nama file halaman aktif untuk menentukan file JS mana yang perlu dimuat
$current_page = basename($_SERVER['PHP_SELF']);
?>

    </div> 
  </div> 

  <div id="toast-notif" class="fixed bottom-6 right-6 z-50 transform translate-y-12 opacity-0 transition-all duration-300 pointer-events-none">
    <div class="bg-slate-900 text-white px-5 py-3.5 rounded-xl flex items-center gap-3 shadow-2xl border border-slate-800">
      <div class="w-7 h-7 rounded-full bg-emerald-500/20 text-emerald-400 flex items-center justify-center text-xs" id="toast-icon">
        <i class="fa-solid fa-check"></i>
      </div>
      <div>
        <h4 class="text-xs font-bold" id="toast-title">Notifikasi</h4>
        <p class="text-[10px] text-slate-400 font-medium" id="toast-desc">Tindakan berhasil diproses.</p>
      </div>
    </div>
  </div>

  <script>
    /**
     * Fungsi Global Toast Alert untuk memunculkan notifikasi pop-up mini di sudut kanan bawah
     * @param {string} title - Judul notifikasi
     * @param {string} desc - Deskripsi pesan singkat
     * @param {string} type - Tipe notifikasi ('emerald' untuk sukses, 'rose' untuk gagal/error)
     */
    function showGlobalToast(title, desc, type = 'emerald') {
      const toast = document.getElementById('toast-notif');
      const toastIcon = document.getElementById('toast-icon');
      const txtTitle = document.getElementById('toast-title');
      const txtDesc = document.getElementById('toast-desc');
      
      if (!toast || !toastIcon) return;

      txtTitle.innerText = title;
      txtDesc.innerText = desc;

      if (type === 'emerald') {
        toastIcon.className = "w-7 h-7 rounded-full bg-emerald-500/20 text-emerald-400 flex items-center justify-center text-xs";
        toastIcon.innerHTML = `<i class="fa-solid fa-check"></i>`;
      } else {
        toastIcon.className = "w-7 h-7 rounded-full bg-rose-500/20 text-rose-400 flex items-center justify-center text-xs";
        toastIcon.innerHTML = `<i class="fa-solid fa-exclamation-triangle"></i>`;
      }

      // Animasi Memunculkan Toast (Mengubah utility class Tailwind)
      toast.classList.remove('translate-y-12', 'opacity-0', 'pointer-events-none');
      toast.classList.add('translate-y-0', 'opacity-100');

      // Sembunyikan kembali otomatis setelah 3 detik
      setTimeout(() => {
        toast.classList.add('translate-y-12', 'opacity-0', 'pointer-events-none');
        toast.classList.remove('translate-y-0', 'opacity-100');
      }, 3000);
    }

    // SINKRONISASI OTOMATIS: Deteksi parameter URL untuk memicu Toast setelah redirect hapus/edit/tambah data
    document.addEventListener("DOMContentLoaded", function() {
        const urlParams = new URLSearchParams(window.location.search);
        const status = urlParams.get('status');

        if (status) {
            if (status === 'sukses_tambah') {
                showGlobalToast("Berhasil Simpan", "Data baru berhasil direkam ke sistem.", "emerald");
            } else if (status === 'sukses_edit') {
                showGlobalToast("Berhasil Perbarui", "Perubahan data sukses disimpan.", "emerald");
            } else if (status === 'sukses_hapus') {
                showGlobalToast("Berhasil Hapus", "Catatan master data telah dibersihkan dari database.", "emerald");
            } else if (status === 'gagal') {
                showGlobalToast("Operasi Gagal", "Terjadi kendala pemrosesan data, cek kembali inputan.", "rose");
            } else if (status === 'gagal_hapus') {
                showGlobalToast("Gagal Hapus", "Data masih terikat dengan berkas transaksi lain.", "rose");
            }
            
            // Bersihkan parameter status di URL agar tampilan kembali rapi dan bersih
            window.history.replaceState({}, document.title, window.location.pathname);
        }
    });
  </script>

  <?php 
    $folder_aktif = basename(dirname($_SERVER['PHP_SELF'])); 
    
    if ($folder_aktif === 'kasir') : 
  ?>
      <script src="../../assets/js/kasir.js"></script>
  <?php elseif ($folder_aktif === 'dashboard') : ?>
      <script src="../../assets/js/dashboard.js"></script>
  <?php endif; ?>

</body>
</html>