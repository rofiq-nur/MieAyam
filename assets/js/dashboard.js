
// Jalankan fungsi otomatis saat halaman dashboard selesai dimuat oleh browser
document.addEventListener("DOMContentLoaded", function() {
    initDashboardData();
});

/**
 * Format Angka Menjadi Nilai Rupiah Tradisional
 */
function formatRupiah(angka) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0
    }).format(angka);
}

/**
 * Menginisialisasi dan Mengambil Seluruh Data Laporan dari Server Backend
 */
function initDashboardData() {
    // 1. Tarik ringkasan keuangan (Pendapatan, Pengeluaran, Laba Bersih)
    fetch('../../app/controllers/LaporanController.php?action=get_ringkasan')
        .then(response => {
            if (!response.ok) throw new Error('Gagal memuat API Laporan');
            return response.json();
        })
        .then(res => {
            if (res.status === true) {
                renderWidgetsAndCharts(res.data);
            }
        })
        .catch(err => console.error("Dashboard Error:", err));

    // 2. Tarik statistik produk kuliner mie ayam terlaris
    fetch('../../app/controllers/LaporanController.php?action=get_grafik_terlaris')
        .then(response => response.json())
        .then(res => {
            if (res.status === true) {
                renderBestSellers(res.data);
            }
        })
        .catch(err => console.error("Statistik Menu Error:", err));
}

/**
 * Merender Widget Angka dan Menghitung Persentase Lebar Grafik Batang
 * @param {Object} data - Objek keuangan berisi total_pendapatan, total_pengeluaran, laba_bersih
 */
function renderWidgetsAndCharts(data) {
    // Tangkap elemen-elemen HTML Widget
    const dashPendapatan  = document.getElementById('dash-pendapatan');
    const dashPengeluaran = document.getElementById('dash-pengeluaran');
    const dashLaba        = document.getElementById('dash-laba');
    
    // Tangkap elemen Grafik Batang
    const barPendapatan     = document.getElementById('bar-pendapatan');
    const barPengeluaran    = document.getElementById('bar-pengeluaran');
    const textBarPendapatan  = document.getElementById('bar-pendapatan-text');
    const textBarPengeluaran = document.getElementById('bar-pengeluaran-text');

    // 1. Cetak angka keuangan asli dari MySQL ke dalam Widget Screen
    if (dashPendapatan)  dashPendapatan.innerText  = formatRupiah(data.total_pendapatan);
    if (dashPengeluaran) dashPengeluaran.innerText = formatRupiah(data.total_pengeluaran);
    
    if (dashLaba) {
        dashLaba.innerText = formatRupiah(data.laba_block = data.laba_bersih);
        // Warnai teks menjadi merah jika rugi, dan hijau jika untung
        if (data.laba_bersih >= 0) {
            dashLaba.className = "text-3xl font-extrabold text-emerald-600";
        } else {
            dashLaba.className = "text-3xl font-extrabold text-rose-600";
        }
    }

    // 2. Kalkulasi Logika Lebar Grafik Batang secara Proporsional
    const pendapatan  = parseInt(data.total_pendapatan);
    const pengeluaran = parseInt(data.total_pengeluaran);
    
    // Cari nilai tertinggi sebagai dasar pembagi (100%) agar grafik tidak melebihi layar
    const nilaiMaksimal = Math.max(pendapatan, pengeluaran, 1); 
    
    const persenPendapatan  = (pendapatan / nilaiMaksimal) * 100;
    const persenPengeluaran = (pengeluaran / nilaiMaksimal) * 100;

    // Isikan lebar persentase ke CSS Width elemen bar HTML Tailwind
    if (barPendapatan)  barPendapatan.style.width = `${persenPendapatan}%`;
    if (barPengeluaran) barPengeluaran.style.width = `${persenPengeluaran}%`;

    // Isikan teks indikator nominal di atas batang grafik
    if (textBarPendapatan)  textBarPendapatan.innerText  = formatRupiah(pendapatan);
    if (textBarPengeluaran) textBarPengeluaran.innerText = formatRupiah(pengeluaran);
}

/**
 * Merender Daftar Menu Terlaris Hasil Olahan Grouping SQL ke Layar Dashboard
 * @param {Array} menuList - Kumpulan array top 5 menu terlaris dari database
 */
function renderBestSellers(menuList) {
    const container = document.getElementById('best-seller-container');
    if (!container) return;

    if (menuList.length === 0) {
        container.innerHTML = `<div class="text-xs text-slate-400 py-6 text-center">Belum ada data penjualan terekam</div>`;
        return;
    }

    // Warna ikon medali urutan juara terlaris (Emas, Perak, Perunggu, Abu-abu)
    const warnaMedal = ['text-amber-500', 'text-slate-400', 'text-amber-700', 'text-slate-300', 'text-slate-300'];

    container.innerHTML = menuList.map((menu, index) => {
        return `
            <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50 hover:bg-slate-100/70 border border-slate-100 transition-all">
                <div class="flex items-center space-x-3">
                    <span class="font-bold text-sm ${warnaMedal[index] || 'text-slate-300'}">#${index + 1}</span>
                    <div>
                        <h4 class="text-xs font-bold text-slate-800">${menu.nama_menu}</h4>
                        <p class="text-[10px] text-slate-400 font-semibold">${menu.total_porsi_terjual} Porsi Terjual</p>
                    </div>
                </div>
                <span class="text-xs font-bold text-slate-700">${formatRupiah(menu.total_omset_menu)}</span>
            </div>
        `;
    }).join('');
}