
// State Aplikasi di Sisi Client (Frontend)
const posState = {
    cart: [],
    metode_pembayaran: 'cash',
    total_harga: 0
};

/**
 * Format Angka Menjadi Nilai Rupiah Tradisional (Untuk Tampilan Teks)
 */
function formatRupiah(angka) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0
    }).format(angka);
}

/**
 * NEW FEATURE HELPER: Mengubah angka mentah menjadi format ribuan biasa
 * Contoh: 120000 -> 120.000
 */
function formatRibuanLokal(angka) {
    return new Intl.NumberFormat('id-ID').format(angka);
}


function formatInputRupiah(inputEl) {
    // 1. Ambil nilai input, buang semua karakter yang BUKAN angka murni
    let angkaMurni = inputEl.value.replace(/[^0-9]/g, '');
    
    if (angkaMurni === '') {
        inputEl.value = '';
        hitungKembalian();
        return;
    }

    // 2. Format angka murni menggunakan Intl.NumberFormat lokal Indonesia
    let angkaFormat = formatRibuanLokal(parseInt(angkaMurni));
    
    // 3. Kembalikan string gabungan "Rp. " ke dalam box input layar kasir
    inputEl.value = "Rp. " + angkaFormat;

    // 4. Jalankan fungsi hitung kembalian bawaan
    hitungKembalian();
}

/**
 * Memasukkan Menu Mie Ayam/Minuman ke Dalam Keranjang Belanja
 */
function addToCart(menuId, namaMenu, harga) {
    const existingItem = posState.cart.find(item => item.menu_id === menuId);

    if (existingItem) {
        existingItem.jumlah += 1;
        existingItem.subtotal = existingItem.jumlah * existingItem.harga_satuan;
    } else {
        posState.cart.push({
            menu_id: menuId,
            nama_menu: namaMenu,
            jumlah: 1,
            harga_satuan: parseInt(harga),
            subtotal: parseInt(harga)
        });
    }

    renderCart();
}

/**
 * Mengubah Kuantitas Porsi (+ atau -) Langsung dari List Keranjang
 */
function updateQty(menuId, perubahan) {
    const item = posState.cart.find(item => item.menu_id === menuId);
    if (!item) return;

    item.jumlah += perubahan;

    if (item.jumlah <= 0) {
        posState.cart = posState.cart.filter(item => item.menu_id !== menuId);
    } else {
        item.subtotal = item.jumlah * item.harga_satuan;
    }

    renderCart();
}

/**
 * Mengubah Pilihan Metode Pembayaran (Cash / QRIS) Lengkap dengan Pemaksaan String Kelas Utuh
 */
function setMetodePembayaran(metode) {
    posState.metode_pembayaran = metode;
    
    const inputBayar = document.getElementById('input-bayar');
    const cashSection = document.getElementById('cash-payment-section');
    const btnCash = document.getElementById('btn-pay-cash');
    const btnQris = document.getElementById('btn-pay-qris');

    if (!btnCash || !btnQris) return;

    if (metode === 'qris') {
        // 1. Sembunyikan form input tunai
        if (cashSection) cashSection.classList.add('hidden');
        
        // 2. Set nominal QRIS otomatis uang pas terformat
        if (inputBayar) inputBayar.value = "Rp. " + formatRibuanLokal(posState.total_harga);

        // 3. PAKSA tombol QRIS menjadi aktif menyala (Orange)
        btnQris.className = "py-2.5 px-3 rounded-xl text-xs font-bold border flex items-center justify-center gap-1.5 transition-all border-amber-500 text-amber-700 bg-amber-50/50 whitespace-nowrap";

        // 4. PAKSA tombol Cash kembali menjadi redup (Abu-abu)
        btnCash.className = "py-2.5 px-3 rounded-xl text-xs font-bold border flex items-center justify-center gap-1.5 transition-all border-slate-200 text-slate-600 hover:bg-slate-100 whitespace-nowrap";

    } else {
        // 1. Munculkan kembali form input tunai
        if (cashSection) cashSection.classList.remove('hidden');
        if (inputBayar) inputBayar.value = '';

        // 2. PAKSA tombol Cash menjadi aktif menyala (Orange)
        btnCash.className = "py-2.5 px-3 rounded-xl text-xs font-bold border flex items-center justify-center gap-1.5 transition-all border-amber-500 text-amber-700 bg-amber-50/50 whitespace-nowrap";

        // 3. PAKSA tombol QRIS kembali menjadi redup (Abu-abu)
        btnQris.className = "py-2.5 px-3 rounded-xl text-xs font-bold border flex items-center justify-center gap-1.5 transition-all border-slate-200 text-slate-600 hover:bg-slate-100 whitespace-nowrap";
    }
    
    hitungKembalian();
}

/**
 * Menghitung Uang Kembalian Pelanggan secara Real-time dengan Pembersih Karakter Teks
 */
function hitungKembalian() {
    const inputBayar = document.getElementById('input-bayar');
    const displayKembalian = document.getElementById('cart-kembalian-display');
    
    if (!inputBayar || !displayKembalian) return;

    // MODIFIKASI: Bersihkan teks "Rp. " dan "." dari input sebelum dihitung secara matematika
    const uangDiterima = parseInt(inputBayar.value.replace(/[^0-9]/g, '')) || 0;
    
    if (posState.metode_pembayaran === 'qris') {
        displayKembalian.innerText = formatRupiah(0);
        return;
    }

    const kembalian = uangDiterima - posState.total_harga;

    if (kembalian < 0) {
        displayKembalian.innerText = "Uang Kurang!";
        displayKembalian.className = "text-sm font-bold text-rose-500";
    } else {
        displayKembalian.innerText = formatRupiah(kembalian);
        displayKembalian.className = "text-sm font-bold text-emerald-600";
    }
}

/**
 * Merender Ulang Struktur HTML Komponen Keranjang Belanja
 */
function renderCart() {
    const container = document.getElementById('cart-items-container');
    const displayTotal = document.getElementById('cart-total-display');
    
    if (!container) return;

    posState.total_harga = posState.cart.reduce((sum, item) => sum + item.subtotal, 0);
    if (displayTotal) displayTotal.innerText = formatRupiah(posState.total_harga);

    if (posState.cart.length === 0) {
        container.innerHTML = `
            <div class="h-full flex flex-col items-center justify-center text-slate-400 py-6 sm:py-12">
                <i class="fa-solid fa-cart-shopping text-2xl mb-2 text-slate-300"></i>
                <p class="text-xs font-medium text-slate-400 text-center">Keranjang masih kosong</p>
            </div>
        `;
        return;
    }

    container.innerHTML = posState.cart.map(item => `
        <div class="flex items-center justify-between bg-slate-50 p-2.5 rounded-xl border border-slate-100">
            <div class="max-w-[150px]">
                <h4 class="text-xs font-bold text-slate-800 truncate">${item.nama_menu}</h4>
                <p class="text-[10px] text-slate-400 font-semibold">${formatRupiah(item.harga_satuan)}</p>
            </div>
            <div class="flex items-center gap-3">
                <div class="flex items-center bg-white border border-slate-200 rounded-lg overflow-hidden">
                    <button type="button" onclick="updateQty('${item.menu_id}', -1)" class="px-2 py-1 text-xs hover:bg-slate-100 text-slate-500 font-bold">-</button>
                    <span class="px-2.5 py-1 text-xs font-bold text-slate-800">${item.jumlah}</span>
                    <button type="button" onclick="updateQty('${item.menu_id}', 1)" class="px-2 py-1 text-xs hover:bg-slate-100 text-slate-500 font-bold">+</button>
                </div>
                <span class="text-xs font-bold text-slate-700 min-w-[60px] text-right">${formatRupiah(item.subtotal)}</span>
            </div>
        </div>
    `).join('');

    // Pastikan nilai pembayaran ikut ter-update jika keranjang berubah saat mode QRIS aktif
    if (posState.metode_pembayaran === 'qris') {
        document.getElementById('input-bayar').value = "Rp. " + formatRibuanLokal(posState.total_harga);
    }
    hitungKembalian();
}

/**
 * Mengosongkan Seluruh Isi Keranjang (Tombol Reset)
 */
function clearCart() {
    posState.cart = [];
    posState.metode_pembayaran = 'cash';
    renderCart();
}

/**
 * Mengirim Data Finansial Keranjang ke KasirController.php Melalui AJAX Fetch
 */
function prosesTransaksiCheckout() {
    if (posState.cart.length === 0) {
        alert("Keranjang belanja mie ayam masih kosong!");
        return;
    }

    // MODIFIKASI: Ekstrak string terformat menjadi angka integer murni sebelum dikirim ke database
    const uangBayar = parseInt(document.getElementById('input-bayar').value.replace(/[^0-9]/g, '')) || 0;

    if (posState.metode_pembayaran === 'cash' && uangBayar < posState.total_harga) {
        alert("Gagal proses! Nominal uang pembayaran masih kurang.");
        return;
    }

    const payloadData = {
        metode_pembayaran: posState.metode_pembayaran,
        total_bayar: uangBayar,
        cart: posState.cart
    };

    fetch('../../app/controllers/KasirController.php?action=checkout', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(payloadData)
    })
    .then(response => response.json())
    .then(result => {
        if (result.status === true) {
            
            // PERBAIKAN INTEGRASI: Memanggil fungsi modal kustom Tailwind, bukan alert browser lagi
            tampilkanCustomAlert(result.id_transaksi);
            
            // Reset keranjang belanjaan lokal client
            posState.cart = [];
            posState.metode_pembayaran = 'cash';
            
        } else {
            alert("Gagal menyimpan transaksi: " + result.message);
        }
    })
    .catch(error => {
        console.error("Koneksi API Error:", error);
        alert("Terjadi kegagalan komunikasi dengan server database!");
    });
}