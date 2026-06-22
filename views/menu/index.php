<?php

// 1. Panggil file AuthController untuk proteksi halaman session
require_once __DIR__ . '/../../app/controllers/AuthController.php';
// Proteksi: Hanya pemilik yang boleh mengelola master data menu kuliner
proteksiHalaman('pemilik'); 

// 2. Panggil MenuModel untuk operasi data MySQL
require_once __DIR__ . '/../../app/models/MenuModel.php';

$notif_sukses = false;
$notif_gagal = false;

// 3. Logika POST: Memproses Tambah Baru atau Update Data Existing
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action       = $_POST['action_type'] ?? 'tambah';
    $id_menu      = $_POST['id_menu'] ?? '';
    $nama_menu    = trim($_POST['nama_menu']);
    $kategori     = $_POST['kategori'];
    $harga        = (int) $_POST['harga']; // Menerima angka murni dari hidden input hasil saringan JS
    $status_stok  = $_POST['status_stok'];

    if (!empty($nama_menu) && $harga > 0 && !empty($kategori)) {
        
        // Logika tambahan untuk Upload Gambar kustom ke folder uploads/
        $nama_file_gambar = null;
        if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
            $file_tmp  = $_FILES['gambar']['tmp_name'];
            $file_name = $_FILES['gambar']['name'];
            $ekstensi  = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            
            // Validasi format gambar yang diperbolehkan
            $ekstensi_boleh = ['jpg', 'jpeg', 'png', 'webp'];
            if (in_array($ekstensi, $ekstensi_boleh)) {
                $nama_file_gambar = 'menu_' . uniqid() . '.' . $ekstensi;
                $target_dir       = __DIR__ . '/../../uploads/' . $nama_file_gambar;
                
                // Buat folder uploads jika belum ada demi keamanan runtime
                if (!is_dir(__DIR__ . '/../../uploads/')) {
                    mkdir(__DIR__ . '/../../uploads/', 0755, true);
                }
                
                move_uploaded_file($file_tmp, $target_dir);
            }
        }

        if ($action === 'tambah') {
            $proses = simpanMenuBaru($nama_menu, $kategori, $harga, $status_stok, $nama_file_gambar);
            if ($proses) $notif_sukses = "Menu baru berhasil ditambahkan!";
            else $notif_gagal = "Gagal menambahkan menu baru.";
        } 
        elseif ($action === 'edit' && !empty($id_menu)) {
            $dataLama = getMenuById($id_menu);
            
            if ($nama_file_gambar === null) {
                $nama_file_gambar = $dataLama['gambar'] ?? null;
            } else {
                if (!empty($dataLama['gambar'])) {
                    $file_lama_path = __DIR__ . '/../../uploads/' . $dataLama['gambar'];
                    if (file_exists($file_lama_path)) {
                        unlink($file_lama_path);
                    }
                }
            }

            $proses = updateMenuExisting($id_menu, $nama_menu, $kategori, $harga, $status_stok, $nama_file_gambar);
            if ($proses) {
                $notif_sukses = "Data menu berhasil diperbarui!";
                header("Refresh:1; url=index.php");
            } else {
                $notif_gagal = "Gagal memperbarui data menu.";
            }
        }
    } else {
        $notif_gagal = "Kolom nama menu dan harga wajib diisi dengan benar!";
    }
}

// 4. Logika GET: Menghapus Data Menu (Jika parameter ?delete=id masuk)
if (isset($_GET['delete'])) {
    $id_hapus = $_GET['delete'];
    $dataMenu = getMenuById($id_hapus);
    
    $proses_hapus = hapusMenuData($id_hapus);
    if ($proses_hapus) {
        if (!empty($dataMenu['gambar'])) {
            $file_hapus_path = __DIR__ . '/../../uploads/' . $dataMenu['gambar'];
            if (file_exists($file_hapus_path)) {
                unlink($file_hapus_path);
            }
        }
        $notif_sukses = "Menu berhasil dihapus dari database!";
        header("Refresh:1; url=index.php");
    } else {
        $notif_gagal = "Gagal menghapus menu. Kemungkinan data terikat riwayat transaksi.";
    }
}

// 5. Logika GET: Mengambil Data Spesifik Menu untuk Dimasukkan ke Form Edit
$editMode = false;
$menuEditData = [];
if (isset($_GET['edit'])) {
    $id_edit = $_GET['edit'];
    $menuEditData = getMenuById($id_edit); 
    if ($menuEditData) {
        $editMode = true;
    }
}

// 6. Ambil semua daftar master menu untuk dirender ke komponen tabel kanan
$daftarMenu = getAllMenu();

// 7. Panggil Komponen Layout Atas (Header & Sidebar)
include_once __DIR__ . '/../layouts/header.php';
include_once __DIR__ . '/../layouts/sidebar.php';
?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="p-6 flex-1 flex flex-col min-h-screen overflow-y-auto">
  
  <header class="mb-8 flex items-center justify-between border-b border-slate-200 pb-4">
    <div>
      <h2 class="text-xl font-bold text-slate-800">Manajemen Data Menu</h2>
      <p class="text-xs text-slate-500">Kelola daftar varian mie ayam, minuman, serta status ketersediaan stok dapur.</p>
    </div>
  </header>

  <?php if ($notif_sukses) : ?>
    <div class="mb-6 bg-emerald-50 border border-emerald-200 text-emerald-700 p-4 rounded-xl text-xs flex items-center gap-2 animate-pulse">
      <i class="fa-solid fa-circle-check text-base"></i>
      <span class="font-bold"><?= $notif_sukses ?></span>
    </div>
  <?php endif; ?>
  
  <?php if ($notif_gagal) : ?>
    <div class="mb-6 bg-rose-50 border border-rose-200 text-rose-700 p-4 rounded-xl text-xs flex items-center gap-2">
      <i class="fa-solid fa-circle-exclamation text-base"></i>
      <span class="font-bold"><?= $notif_gagal ?></span>
    </div>
  <?php endif; ?>

  <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
    
    <div class="lg:col-span-4 bg-white border border-slate-200 p-6 rounded-2xl shadow-xs">
      <h3 class="text-sm font-bold text-slate-800 mb-4 border-b border-slate-100 pb-2 flex items-center justify-between">
        <span>
          <i class="fa-solid <?= $editMode ? 'fa-pen-to-square text-blue-500' : 'fa-plus text-amber-500' ?> mr-1"></i> 
          <?= $editMode ? 'Edit Menu Lama' : 'Tambah Menu Baru' ?>
        </span>
        <?php if ($editMode) : ?>
          <a href="index.php" class="text-[10px] text-slate-400 hover:text-slate-600 underline font-medium">Batal Edit</a>
        <?php endif; ?>
      </h3>
      
      <form action="" method="POST" enctype="multipart/form-data" id="form_menu" class="space-y-4">
        <input type="hidden" name="action_type" value="<?= $editMode ? 'edit' : 'tambah' ?>">
        <input type="hidden" name="id_menu" value="<?= $editMode ? $menuEditData['id'] : '' ?>">

        <div>
          <label class="block text-[10px] font-extrabold text-slate-500 uppercase tracking-wider mb-1.5">Nama Menu</label>
          <input type="text" name="nama_menu" required placeholder="Contoh: Mie Ayam Pangsit Jumbo"
                 value="<?= $editMode ? htmlspecialchars($menuEditData['nama_menu']) : '' ?>"
                 class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500 transition-all">
        </div>

        <div>
          <label class="block text-[10px] font-extrabold text-slate-500 uppercase tracking-wider mb-1.5">Kategori Menu</label>
          <select name="kategori" required
                  class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500 transition-all">
            <option value="makanan" <?= $editMode && $menuEditData['kategori'] === 'makanan' ? 'selected' : '' ?>>Makanan </option>
            <option value="minuman" <?= $editMode && $menuEditData['kategori'] === 'minuman' ? 'selected' : '' ?>>Minuman</option>
            <option value="tambahan" <?= $editMode && $menuEditData['kategori'] === 'tambahan' ? 'selected' : '' ?>>Tambahan</option>
          </select>
        </div>

        <div>
          <label class="block text-[10px] font-extrabold text-slate-500 uppercase tracking-wider mb-1.5">Harga Jual (Rp)</label>
          <div class="relative">
            <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-xs font-bold text-slate-400">Rp</span>
            
            <input type="text" id="harga_display" required placeholder="Contoh: 15.000"
                   value="<?= $editMode ? number_format($menuEditData['harga'], 0, ',', '.') : '' ?>"
                   class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-4 py-2.5 text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500 transition-all">
            
            <input type="hidden" name="harga" id="harga_asli" value="<?= $editMode ? $menuEditData['harga'] : '' ?>">
          </div>
        </div>

        <div>
          <label class="block text-[10px] font-extrabold text-slate-500 uppercase tracking-wider mb-1.5">Status Ketersediaan</label>
          <div class="grid grid-cols-2 gap-3">
            <label class="border rounded-xl p-3 flex items-center gap-2 cursor-pointer text-xs font-semibold select-none transition-all hover:bg-slate-50">
              <input type="radio" name="status_stok" value="tersedia" <?= !$editMode || $menuEditData['status_stok'] === 'tersedia' ? 'checked' : '' ?> class="accent-amber-500">
              <span class="text-slate-700">Tersedia</span>
            </label>
            <label class="border rounded-xl p-3 flex items-center gap-2 cursor-pointer text-xs font-semibold select-none transition-all hover:bg-slate-50">
              <input type="radio" name="status_stok" value="habis" <?= $editMode && $menuEditData['status_stok'] === 'habis' ? 'checked' : '' ?> class="accent-rose-500">
              <span class="text-slate-700">Habis</span>
            </label>
          </div>
        </div>

        <div>
          <label class="block text-[10px] font-extrabold text-slate-500 uppercase tracking-wider mb-1.5">Gambar Menu (Opsional)</label>
          <input type="file" name="gambar" accept="image/*"
                 class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-amber-50 file:text-amber-700 hover:file:bg-amber-100 border border-slate-200 rounded-xl p-1.5 bg-slate-50 focus:outline-none">
          <?php if ($editMode && !empty($menuEditData['gambar'])) : ?>
            <p class="text-[10px] text-slate-400 mt-1 italic">*Kosongkan jika tidak ingin mengubah foto kuliner lama.</p>
          <?php endif; ?>
        </div>

        <button type="submit"
                class="w-full text-white font-bold py-3 px-4 rounded-xl shadow-lg transition-all active:scale-[0.99] text-xs flex items-center justify-center gap-2 mt-2 <?= $editMode ? 'bg-blue-600 hover:bg-blue-500 shadow-blue-500/10' : 'bg-slate-900 hover:bg-slate-800 shadow-slate-900/10' ?>">
          <i class="fa-solid fa-circle-check"></i>
          <?= $editMode ? 'Simpan Perubahan Menu' : 'Simpan Master Menu Baru' ?>
        </button>
      </form>
    </div>

    <div class="lg:col-span-8 bg-white border border-slate-200 rounded-2xl shadow-xs overflow-hidden">
      <div class="p-4 border-b border-slate-100 bg-slate-50/60">
        <h3 class="text-sm font-bold text-slate-800">Daftar Menu Aktif Warung</h3>
      </div>
      
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
          <thead>
            <tr class="bg-slate-100/70 border-b border-slate-200 text-[10px] font-extrabold text-slate-500 uppercase tracking-wider">
              <th class="p-4 w-16">Gambar</th>
              <th class="p-4 w-20">ID Kode</th>
              <th class="p-4">Nama Menu</th>
              <th class="p-4">Kategori</th>
              <th class="p-4 text-right">Harga Jual</th>
              <th class="p-4 text-center">Status Stok</th>
              <th class="p-4 text-center">Aksi Manajemen</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 text-xs font-medium text-slate-700">
            <?php if (!empty($daftarMenu)) : ?>
              <?php foreach ($daftarMenu as $row) : 
                $isTersedia = ($row['status_stok'] === 'tersedia');
                $stokBadge  = $isTersedia 
                              ? "bg-emerald-50 text-emerald-700 border border-emerald-200/40" 
                              : "bg-rose-50 text-rose-700 border border-rose-200/40";
                
                $previewGambar = '../../uploads/' . $row['gambar'];
                $hasImage      = (!empty($row['gambar']) && file_exists(__DIR__ . '/../../uploads/' . $row['gambar']));
              ?>
                <tr class="hover:bg-slate-50/50 transition-colors">
                  <td class="p-4">
                    <?php if ($hasImage) : ?>
                      <img src="<?= $previewGambar ?>" alt="Foto Menu" class="w-10 h-10 object-cover rounded-xl border border-slate-200 shadow-2xs">
                    <?php else : ?>
                      <div class="w-10 h-10 bg-slate-100 border border-slate-200 rounded-xl flex items-center justify-center text-slate-400 text-sm font-bold">
                        <?= $row['kategori'] === 'minuman' ? '🥤' : ($row['kategori'] === 'tambahan' ? '🍘' : '🍜') ?>
                      </div>
                    <?php endif; ?>
                  </td>
                  
                  <td class="p-4 font-mono font-bold text-slate-400 uppercase"><?= $row['id'] ?></td>
                  <td class="p-4 font-bold text-slate-800 whitespace-nowrap"><?= htmlspecialchars($row['nama_menu']) ?></td>
                  <td class="p-4 whitespace-nowrap">
                    <span class="text-[9px] font-bold uppercase tracking-widest px-2 py-0.5 rounded-full bg-slate-100 text-slate-500">
                      <?= $row['kategori'] ?>
                    </span>
                  </td>
                  <td class="p-4 text-right font-extrabold text-slate-800 whitespace-nowrap">Rp <?= number_format($row['harga'], 0, ',', '.') ?></td>
                  <td class="p-4 text-center whitespace-nowrap">
                    <span class="text-[9px] font-black uppercase tracking-wider px-2.5 py-1 rounded-md <?= $stokBadge ?>">
                      <?= $row['status_stok'] ?>
                    </span>
                  </td>
                  <td class="p-4">
                    <div class="flex items-center justify-center gap-2">
                      <a href="index.php?edit=<?= $row['id'] ?>" 
                         class="border border-slate-200 hover:border-blue-500 bg-white hover:bg-blue-50 text-slate-600 hover:text-blue-600 p-2 rounded-xl transition-all font-bold text-[11px] flex items-center gap-1 shadow-2xs">
                        <i class="fa-solid fa-pen-to-square"></i> Edit
                      </a>
                      
                      <a href="#" 
                         data-id="<?= $row['id'] ?>" 
                         data-nama="<?= htmlspecialchars($row['nama_menu']) ?>"
                         class="btn-hapus-menu border border-slate-200 hover:border-rose-500 bg-white hover:bg-rose-50 text-slate-400 hover:text-rose-600 p-2 rounded-xl transition-all font-bold text-[11px] flex items-center gap-1 shadow-2xs cursor-pointer">
                        <i class="fa-regular fa-trash-can"></i> Hapus
                      </a>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else : ?>
              <tr>
                <td colspan="7" class="p-12 text-center text-slate-400 font-semibold">
                  <i class="fa-solid fa-utensils text-3xl mb-2 text-slate-300"></i>
                  <p>Master data makanan dan minuman mie ayam masih kosong.</p>
                </td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const hargaDisplay = document.getElementById("harga_display");
    const hargaAsli = document.getElementById("harga_asli");
    const formMenu = document.getElementById("form_menu");

    function formatKeRupiah(nilai) {
        let stringAngka = nilai.replace(/[^,\d]/g, "").toString(),
            split   = stringAngka.split(","),
            sisa    = split[0].length % 3,
            rupiah  = split[0].substr(0, sisa),
            ribuan  = split[0].substr(sisa).match(/\d{3}/gi);

        if (ribuan) {
            let separator = sisa ? "." : "";
            rupiah += separator + ribuan.join(".");
        }

        return split[1] !== undefined ? rupiah + "," + split[1] : rupiah;
    }

    hargaDisplay.addEventListener("keyup", function(e) {
        let cleanValue = this.value.replace(/\./g, "");
        hargaAsli.value = cleanValue;

        this.value = formatKeRupiah(this.value);
    });

    formMenu.addEventListener("submit", function() {
        hargaAsli.value = hargaDisplay.value.replace(/\./g, "");
    });

    // ====================================================================
    // LOGIKA INTERSEPSI SWEETALERT2 UNTUK TOMBOL HAPUS MENU KULINER
    // ====================================================================
    const tombolHapus = document.querySelectorAll('.btn-hapus-menu');
    
    tombolHapus.forEach(tombol => {
        tombol.addEventListener('click', function(e) {
            e.preventDefault(); // Menghentikan redirect instan
            
            const idMenu   = this.getAttribute('data-id');
            const namaMenu = this.getAttribute('data-nama');
            
            Swal.fire({
                title: 'Apakah Anda Yakin?',
                text: `Varian kuliner "${namaMenu}" akan dihapus permanen dari master data warung.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#0f172a', // Sesuai warna bg-slate-950 tema anda
                cancelButtonColor: '#f43f5e',  // Warna rose-500 peringatan
                confirmButtonText: '<i class="fa-solid fa-trash-can mr-1"></i> Ya, Hapus Data!',
                cancelButtonText: 'Batal',
                background: '#ffffff',
                customClass: {
                    popup: 'rounded-2xl',
                    title: 'text-sm font-bold text-slate-800',
                    htmlContainer: 'text-xs text-slate-500 font-semibold'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    // Teruskan instruksi redirect parameter jika konfirmasi sukses
                    window.location.href = `index.php?delete=${idMenu}`;
                }
            });
        });
    });
});
</script>

<?php
// 8. Panggil Komponen Layout Bawah (Footer)
include_once __DIR__ . '/../layouts/footer.php';
?>