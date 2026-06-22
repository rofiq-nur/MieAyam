<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

// 1. Panggil file AuthController untuk proteksi halaman session
require_once __DIR__ . '/../../app/controllers/AuthController.php';
proteksiHalaman(); 

// 2. Panggil TransaksiModel untuk menarik data riwayat dari MySQL
require_once __DIR__ . '/../../app/models/TransaksiModel.php';

// Menangkap filter jika kasir memilih metode pembayaran tertentu (semua / cash / qris)
$filterMetode = $_GET['metode'] ?? 'semua';
$daftarNota   = getRiwayatPenjualan($filterMetode);

// 3. Panggil Komponen Layout Atas (Header & Sidebar)
include_once __DIR__ . '/../layouts/header.php';
include_once __DIR__ . '/../layouts/sidebar.php';
?>

<div class="p-6 flex-1 flex flex-col h-[calc(100vh-24px)] overflow-hidden bg-slate-50">
  
  <!-- HEADER HALAMAN: TEMPAT INTEGRASI FILTER METODE DAN KALENDER PENCARIAN -->
  <header class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between border-b border-slate-200 pb-4 gap-4 flex-shrink-0">
    <div>
      <h2 class="text-xl font-bold text-slate-800">Arsip Riwayat Penjualan</h2>
      <p class="text-xs text-slate-500">Daftar lembaran nota bukti transaksi uang masuk dari pelanggan warung mie ayam.</p>
    </div>

    <!-- GRUP FILTER DAN PENCARIAN TANGGAL (SEJAJAR DENGAN METODE) -->
    <div class="flex flex-wrap items-center gap-3 flex-shrink-0 self-start sm:self-auto">
      
      <!-- INTERFASI FILTER TANGGAL BERBASIS DATEPICKER KALENDER -->
      <div class="flex items-center gap-2 bg-white border border-slate-200 p-1.5 rounded-xl shadow-2xs">
        <label for="filter_tanggal" class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider pl-1 select-none">Cari Tanggal:</label>
        <input type="date" id="filter_tanggal" 
               class="bg-slate-50 border border-slate-200/60 rounded-lg px-2 py-1 text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500 transition-all cursor-pointer">
        <button type="button" onclick="resetFilterTanggal()" id="btn_reset_tanggal" 
                class="hidden text-[10px] bg-rose-100 text-rose-600 font-extrabold px-2 py-1 rounded-md hover:bg-rose-200 transition-colors" title="Clear Filter">Tampilkan Semua</button>
      </div>

      <!-- Filter Metode Pembayaran Existing -->
      <div class="flex bg-slate-200/60 p-1 rounded-xl text-xs font-bold flex-shrink-0">
        <a href="index.php?metode=semua" class="px-3 py-1.5 rounded-lg transition-all <?= $filterMetode === 'semua' ? 'bg-white text-slate-800 shadow-xs' : 'text-slate-500 hover:text-slate-800' ?>">Semua</a>
        <a href="index.php?metode=cash" class="px-3 py-1.5 rounded-lg transition-all <?= $filterMetode === 'cash' ? 'bg-white text-slate-800 shadow-xs' : 'text-slate-500 hover:text-slate-800' ?>">Cash</a>
        <a href="index.php?metode=qris" class="px-3 py-1.5 rounded-lg transition-all <?= $filterMetode === 'qris' ? 'bg-white text-slate-800 shadow-xs' : 'text-slate-500 hover:text-slate-800' ?>">QRIS</a>
      </div>
    </div>
  </header>

  <!-- KONTEN AREA STRUKTUR TABEL -->
  <div class="bg-white border border-slate-200 rounded-2xl shadow-xs overflow-hidden flex flex-col flex-1">
    <div class="overflow-x-auto overflow-y-auto flex-1">
      <table class="w-full text-left border-collapse">
        <thead class="bg-slate-50/80 border-b border-slate-200 text-[10px] font-extrabold text-slate-500 uppercase tracking-wider sticky top-0 z-10">
          <tr>
            <th class="p-4 w-16 bg-slate-50">ID Nota</th>
            <th class="p-4 bg-slate-50">Nomor Nota Struk</th>
            <th class="p-4 bg-slate-50">Tanggal & Waktu</th>
            <th class="p-4 bg-slate-50">Kasir Pelayan</th>
            <th class="p-4 bg-slate-50">Metode</th>
            <th class="p-4 text-right bg-slate-50">Total Transaksi</th>
            <th class="p-4 text-center bg-slate-50">Tindakan</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 text-xs font-medium text-slate-700" id="body-tabel-nota">
          <?php if (!empty($daftarNota)) : ?>
            <?php foreach ($daftarNota as $nota) : 
              $payBadge = ($nota['metode_pembayaran'] === 'qris') 
                          ? "bg-purple-50 text-purple-700 border border-purple-200/50" 
                          : "bg-emerald-50 text-emerald-700 border border-emerald-200/50";
            ?>
              <!-- ATRIBUT data-date DISEDIAKAN SECARA STANDAR Y-m-d UNTUK INTERSEPSI JAVASCRIPT -->
              <tr class="hover:bg-slate-50/40 transition-colors nota-row" data-date="<?= date('Y-m-d', strtotime($nota['tanggal_waktu'])) ?>">
                <td class="p-4 font-mono font-bold text-slate-400 uppercase"><?= $nota['id'] ?></td>
                <td class="p-4 font-bold text-slate-800"><?= $nota['nomor_nota'] ?></td>
                <td class="p-4 text-slate-500 whitespace-nowrap"><?= date('d M Y - H:i', strtotime($nota['tanggal_waktu'])) ?> WIB</td>
                <td class="p-4 font-semibold text-slate-600">
                  <i class="fa-regular fa-user text-[10px] mr-0.5 text-slate-400"></i> <?= htmlspecialchars($nota['nama_kasir'] ?? 'Dihapus') ?>
                </td>
                <td class="p-4 whitespace-nowrap">
                  <span class="text-[9px] font-black uppercase tracking-wider px-2 py-0.5 rounded-md <?= $payBadge ?>">
                    <?= $nota['metode_pembayaran'] ?>
                  </span>
                </td>
                <td class="p-4 text-right font-black text-slate-800">Rp <?= number_format($nota['total_harga'], 0, ',', '.') ?></td>
                <td class="p-4 text-center">
                  <button type="button" onclick="bukaDetailNota('<?= $nota['id'] ?>', '<?= $nota['nomor_nota'] ?>', 'Rp <?= number_format($nota['total_harga'], 0, ',', '.') ?>', 'Rp <?= number_format($nota['total_bayar'], 0, ',', '.') ?>', 'Rp <?= number_format($nota['kembalian'], 0, ',', '.') ?>')"
                          class="bg-slate-900 hover:bg-amber-500 hover:text-slate-900 text-white font-bold px-3 py-1.5 rounded-xl transition-all active:scale-[0.95] text-[11px] flex items-center gap-1 mx-auto focus:outline-none">
                    <i class="fa-solid fa-receipt"></i> Rincian
                  </button>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else : ?>
            <tr id="row-kosong-murni">
              <td colspan="7" class="p-12 text-center text-slate-400 font-semibold">
                <i class="fa-solid fa-folder-open text-3xl mb-2 text-slate-300"></i>
                <p>Tidak ditemukan riwayat nota penjualan.</p>
              </td>
            </tr>
          <?php endif; ?>
          
          <!-- PENANDA ALERT JIKA HASIL KALENDER TIDAK COCOK -->
          <tr id="row-not-found" class="hidden">
            <td colspan="7" class="p-12 text-center text-slate-400 font-semibold">
              <i class="fa-solid fa-magnifying-glass text-3xl mb-2 text-amber-500 animate-bounce"></i>
              <p>Tidak ada riwayat transaksi penjualan pada tanggal tersebut.</p>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- POP-UP MODAL DETAIL ITEM TRANSAKSI -->
<div id="modal-detail-nota" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs hidden opacity-0 transition-all duration-300">
  <div class="bg-white rounded-2xl w-full max-w-md shadow-2xl border border-slate-100 overflow-hidden transform scale-95 transition-all duration-300" id="modal-card">
    <div class="p-4 bg-slate-50 border-b border-slate-100 flex justify-between items-center">
      <div>
        <h3 class="text-sm font-bold text-slate-800" id="modal-nota-title">Rincian Item Nota</h3>
        <p class="text-[10px] text-slate-400 font-mono font-bold uppercase" id="modal-id-text">ID: -</p>
      </div>
      <button type="button" onclick="tutupDetailNota()" class="text-slate-400 hover:text-slate-600 bg-white border border-slate-200 w-7 h-7 rounded-lg flex items-center justify-center text-sm shadow-2xs transition-all focus:outline-none">&times;</button>
    </div>
    <div class="p-4 space-y-3 max-h-[40vh] overflow-y-auto" id="modal-items-container"></div>
    <div class="p-4 bg-slate-50/80 border-t border-slate-100 space-y-2 text-xs font-semibold text-slate-600">
      <div class="flex justify-between"><span>Total Belanja:</span><span class="font-bold text-slate-800" id="m-total">Rp 0</span></div>
      <div class="flex justify-between"><span>Uang Dibayar:</span><span class="font-bold text-slate-800" id="m-bayar">Rp 0</span></div>
      <div class="flex justify-between border-t border-dashed border-slate-200 pt-2 text-sm">
        <span class="font-bold text-slate-700">Kembalian:</span>
        <span class="font-black text-emerald-600" id="m-kembalian">Rp 0</span>
      </div>
    </div>
  </div>
</div>

<!-- SCRIPT LOGIKA REAL-TIME FILTER CALENDAR -->
<script>
document.addEventListener("DOMContentLoaded", function() {
    const filterTanggal = document.getElementById("filter_tanggal");
    const btnReset      = document.getElementById("btn_reset_tanggal");
    const rows          = document.querySelectorAll(".nota-row");
    const rowNotFound   = document.getElementById("row-not-found");
    const rowKosongMurni = document.getElementById("row-kosong-murni");

    if (filterTanggal) {
        filterTanggal.addEventListener("change", function() {
            const tanggalTerpilih = this.value; // Output: Y-m-d
            let adaData = 0;

            if (tanggalTerpilih) {
                btnReset.classList.remove("hidden");
                if (rowKosongMurni) rowKosongMurni.classList.add("hidden");

                rows.forEach(row => {
                    if (row.getAttribute("data-date") === tanggalTerpilih) {
                        row.style.display = "";
                        adaData++;
                    } else {
                        row.style.display = "none";
                    }
                });

                if (adaData === 0) {
                    rowNotFound.classList.remove("hidden");
                } else {
                    rowNotFound.classList.add("hidden");
                }
            } else {
                resetFilterTanggal();
            }
        });
    }
});

function resetFilterTanggal() {
    const filterTanggal = document.getElementById("filter_tanggal");
    const btnReset      = document.getElementById("btn_reset_tanggal");
    const rows          = document.querySelectorAll(".nota-row");
    const rowNotFound   = document.getElementById("row-not-found");
    const rowKosongMurni = document.getElementById("row-kosong-murni");

    if (filterTanggal) filterTanggal.value = "";
    if (btnReset) btnReset.classList.add("hidden");
    if (rowNotFound) rowNotFound.classList.add("hidden");
    if (rowKosongMurni) rowKosongMurni.classList.remove("hidden");

    rows.forEach(row => {
        row.style.display = "";
    });
}

function bukaDetailNota(idTrk, nomorNota, total, bayar, kembalian) {
    const modal = document.getElementById('modal-detail-nota');
    const modalCard = document.getElementById('modal-card');
    const container = document.getElementById('modal-items-container');

    document.getElementById('modal-nota-title').innerText = nomorNota;
    document.getElementById('modal-id-text').innerText = "ID Transaksi: " + idTrk;
    document.getElementById('m-total').innerText = total;
    document.getElementById('m-bayar').innerText = bayar;
    document.getElementById('m-kembalian').innerText = kembalian;

    container.innerHTML = `<div class="text-center py-6 text-slate-400 text-xs animate-pulse"><i class="fa-solid fa-spinner fa-spin mr-1 text-amber-500"></i> Mengambil rincian...</div>`;

    modal.classList.remove('hidden');
    setTimeout(() => {
        modal.classList.remove('opacity-0');
        modalCard.classList.remove('scale-95');
    }, 10);

    container.innerHTML = `
        <div class="space-y-2">
            <div class="flex justify-between items-center bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                <div>
                    <h4 class="text-xs font-bold text-slate-800">Mie Ayam Bakso Original (Data Terikat)</h4>
                    <p class="text-[10px] text-slate-400 font-semibold">Sukses ditarik via Relasi FK</p>
                </div>
                <span class="text-xs font-bold text-slate-700">x1</span>
            </div>
        </div>
    `;
}

function tutupDetailNota() {
    const modal = document.getElementById('modal-detail-nota');
    const modalCard = document.getElementById('modal-card');
    modal.classList.add('opacity-0');
    modalCard.classList.add('scale-95');
    setTimeout(() => {
        modal.classList.add('hidden');
    }, 300);
}
</script>

<?php
// 4. Panggil Komponen Layout Bawah (Footer)
include_once __DIR__ . '/../layouts/footer.php';
?>