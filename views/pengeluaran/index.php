<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 1. Panggil file AuthController untuk proteksi halaman
require_once __DIR__ . '/../../app/controllers/AuthController.php';
proteksiHalaman('pemilik'); 

// 2. Panggil PengeluaranModel untuk operasi database
require_once __DIR__ . '/../../app/models/PengeluaranModel.php';

$notif_sukses = false;
$notif_gagal = false;

// 3. Proses jika ada pengiriman form (POST) untuk Tambah atau Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action     = $_POST['action_type'] ?? 'tambah';
    $id_jurnal  = $_POST['id_jurnal'] ?? '';
    $tanggal    = $_POST['tanggal'];
    $kategori   = $_POST['kategori_pengeluaran'];
    $nominal    = (int) $_POST['nominal'];
    $keterangan = trim($_POST['keterangan']);
    $userId     = $_SESSION['user_id']; 

    if (!empty($tanggal) && !empty($kategori) && $nominal > 0 && !empty($keterangan)) {
        try {
            if ($action === 'tambah') {
                $simpan = simpanPengeluaranBaru($tanggal, $kategori, $nominal, $keterangan, $userId);
                if ($simpan) {
                    $notif_sukses = "Pengeluaran berhasil dicatat ke dalam database!";
                } else {
                    $notif_gagal = "Gagal menyimpan data ke database. Coba lagi!";
                }
            } elseif ($action === 'edit' && !empty($id_jurnal)) {
                $update = updatePengeluaranExisting($id_jurnal, $tanggal, $kategori, $nominal, $keterangan);
                if ($update) {
                    $notif_sukses = "Data catatan pengeluaran berhasil diperbarui!";
                    header("Refresh:1; url=index.php");
                } else {
                    $notif_gagal = "Gagal memperbarui data pengeluaran.";
                }
            }
        } catch (PDOException $e) {
            // PENGAMAN UTAMA: Jika terjadi duplikasi primary key (Integrity constraint violation)
            if ($e->getCode() == 23000 || strpos($e->getMessage(), '1062') !== false) {
                $notif_gagal = "Gagal menyimpan! ID Jurnal duplikat. Silakan coba klik tombol simpan sekali lagi.";
            } else {
                $notif_gagal = "Terjadi kesalahan database: " . $e->getMessage();
            }
        }
    } else {
        $notif_gagal = "Semua kolom form wajib diisi dengan benar!";
    }
}

// 4. Logika GET: Menghapus Catatan Pengeluaran (?delete=id)
if (isset($_GET['delete'])) {
    $id_hapus = $_GET['delete'];
    $proses_hapus = hapusPengeluaranData($id_hapus);
    if ($proses_hapus) {
        $notif_sukses = "Catatan pengeluaran berhasil dihapus!";
        header("Refresh:1; url=index.php");
    } else {
        $notif_gagal = "Gagal menghapus catatan pengeluaran.";
    }
}

// 5. Logika GET: Mengambil Data Spesifik Pengeluaran untuk Dimasukkan ke Form Edit
$editMode = false;
$pengeluaranEditData = [];
if (isset($_GET['edit'])) {
    $id_edit = $_GET['edit'];
    $pengeluaranEditData = getPengeluaranById($id_edit); 
    if ($pengeluaranEditData) {
        $editMode = true;
    }
}

// 6. Ambil data riwayat pengeluaran terbaru untuk tabel
$daftarPengeluaran = getRiwayatPengeluaran();

// 7. Panggil Komponen Layout Atas
include_once __DIR__ . '/../layouts/header.php';
include_once __DIR__ . '/../layouts/sidebar.php';
?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="p-6 flex-1 flex flex-col min-h-screen overflow-y-auto bg-slate-50">
  
  <header class="mb-8 flex items-center justify-between border-b border-slate-200 pb-4">
    <div>
      <h2 class="text-xl font-bold text-slate-800">Buku Pencatatan Pengeluaran</h2>
      <p class="text-xs text-slate-500">Catat semua biaya operasional, pembelian bahan baku mie, hingga upah gaji karyawan.</p>
    </div>
  </header>

  <?php if ($notif_sukses) : ?>
    <div class="mb-6 bg-emerald-50 border border-emerald-200 text-emerald-700 p-4 rounded-xl text-xs flex items-center gap-2">
      <i class="fa-solid fa-square-check text-base"></i>
      <span class="font-bold"><?= $notif_sukses ?></span>
    </div>
  <?php endif; ?>
  
  <?php if ($notif_gagal) : ?>
    <div class="mb-6 bg-rose-50 border border-rose-200 text-rose-700 p-4 rounded-xl text-xs flex items-center gap-2">
      <i class="fa-solid fa-triangle-exclamation text-base"></i>
      <span class="font-bold"><?= $notif_gagal ?></span>
    </div>
  <?php endif; ?>

  <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
    
    <div class="lg:col-span-4 bg-white border border-slate-200 p-6 rounded-2xl shadow-xs">
      <h3 class="text-sm font-bold text-slate-800 mb-4 border-b border-slate-100 pb-2 flex items-center justify-between">
        <span>
          <i class="fa-solid <?= $editMode ? 'fa-user-pen text-blue-500' : 'fa-pen-to-square text-amber-500' ?> mr-1"></i> 
          <?= $editMode ? 'Ubah Pengeluaran' : 'Tambah Pengeluaran' ?>
        </span>
        <?php if ($editMode) : ?>
          <a href="index.php" class="text-[10px] text-slate-400 hover:text-slate-600 underline font-medium">Batal</a>
        <?php endif; ?>
      </h3>
      
      <form action="" method="POST" id="form_pengeluaran" class="space-y-4">
        <input type="hidden" name="action_type" value="<?= $editMode ? 'edit' : 'tambah' ?>">
        <input type="hidden" name="id_jurnal" value="<?= $editMode ? $pengeluaranEditData['id'] : '' ?>">

        <div>
          <label class="block text-[10px] font-extrabold text-slate-500 uppercase tracking-wider mb-1.5">Tanggal Biaya</label>
          <input type="date" name="tanggal" required 
                 value="<?= $editMode ? $pengeluaranEditData['tanggal'] : date('Y-m-d') ?>"
                 class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500 transition-all">
        </div>

        <div>
          <label class="block text-[10px] font-extrabold text-slate-500 uppercase tracking-wider mb-1.5">Kategori Biaya</label>
          <select name="kategori_pengeluaran" required
                  class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500 transition-all">
            <option value="bahan_baku" <?= $editMode && $pengeluaranEditData['kategori_pengeluaran'] === 'bahan_baku' ? 'selected' : '' ?>>Bahan Baku (Ayam, Mie, Sawi, dll)</option>
            <option value="operasional" <?= $editMode && $pengeluaranEditData['kategori_pengeluaran'] === 'operasional' ? 'selected' : '' ?>>Operasional (Gas, Listrik, Air)</option>
            <option value="gaji" <?= $editMode && $pengeluaranEditData['kategori_pengeluaran'] === 'gaji' ? 'selected' : '' ?>>Gaji / Insentif Karyawan</option>
            <option value="lainnya" <?= $editMode && $pengeluaranEditData['kategori_pengeluaran'] === 'lainnya' ? 'selected' : '' ?>>Biaya Lain-lain</option>
          </select>
        </div>

        <div>
          <label class="block text-[10px] font-extrabold text-slate-500 uppercase tracking-wider mb-1.5">Nominal Pengeluaran (Rp)</label>
          <div class="relative">
            <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-xs font-bold text-slate-400">Rp</span>
            <input type="text" id="nominal_display" required placeholder="Contoh: 150.000"
                   value="<?= $editMode ? number_format($pengeluaranEditData['nominal'], 0, ',', '.') : '' ?>"
                   class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-4 py-2.5 text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500 transition-all">
            <input type="hidden" name="nominal" id="nominal_asli" value="<?= $editMode ? $pengeluaranEditData['nominal'] : '' ?>">
          </div>
        </div>

        <div>
          <label class="block text-[10px] font-extrabold text-slate-500 uppercase tracking-wider mb-1.5">Keterangan / Deskripsi Nota</label>
          <textarea name="keterangan" required rows="3" placeholder="Sebutkan detail belanja, misal: Beli Sawi Hijau 5 ikat & Kulit Pangsit"
                    class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500 transition-all placeholder:text-slate-400"><?= $editMode ? htmlspecialchars($pengeluaranEditData['keterangan']) : '' ?></textarea>
        </div>

        <button type="submit"
                class="w-full font-bold py-3 px-4 rounded-xl shadow-lg transition-all active:scale-[0.99] text-xs flex items-center justify-center gap-2 mt-2 <?= $editMode ? 'bg-blue-600 hover:bg-blue-500 text-white' : 'bg-slate-900 hover:bg-slate-800 text-white' ?>">
          <i class="fa-solid fa-floppy-disk"></i> <?= $editMode ? 'Perbarui Buku Pengeluaran' : 'Simpan Buku Pengeluaran' ?>
        </button>
      </form>
    </div>

    <div class="lg:col-span-8 bg-white border border-slate-200 rounded-2xl shadow-xs overflow-hidden flex flex-col">
      
      <div class="p-4 border-b border-slate-100 bg-slate-50/60 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <h3 class="text-sm font-bold text-slate-800" id="tabel-title">Arsip Pengeluaran Warung</h3>
        
        <div class="flex items-center gap-2 bg-white border border-slate-200 p-1.5 rounded-xl shadow-2xs self-start sm:self-auto">
          <label for="pencarian_tanggal" class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider pl-1 select-none">Cari Tanggal:</label>
          <input type="date" id="pencarian_tanggal" 
                 class="bg-slate-50 border border-slate-200/60 rounded-lg px-2 py-1 text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500 transition-all cursor-pointer">
          <button type="button" onclick="resetFilterTanggal()" id="btn_reset_tanggal" 
                  class="hidden text-[10px] bg-rose-100 text-rose-600 font-extrabold px-2 py-1 rounded-md hover:bg-rose-200 transition-colors">Tampilkan Semua</button>
        </div>
      </div>
      
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
          <thead>
            <tr class="bg-slate-100/70 border-b border-slate-200 text-[10px] font-extrabold text-slate-500 uppercase tracking-wider">
              <th class="p-4 w-20">ID Jurnal</th>
              <th class="p-4">Tanggal</th>
              <th class="p-4">Kategori</th>
              <th class="p-4">Keterangan Nota</th>
              <th class="p-4 text-right">Nominal</th>
              <th class="p-4">Petugas</th>
              <th class="p-4 text-center">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 text-xs font-medium text-slate-700">
            <?php if (!empty($daftarPengeluaran)) : ?>
              <?php foreach ($daftarPengeluaran as $row) : 
                $badgeStyle = "bg-slate-100 text-slate-600";
                if ($row['kategori_pengeluaran'] === 'bahan_baku')  $badgeStyle = "bg-amber-50 text-amber-700 border border-amber-200/50";
                if ($row['kategori_pengeluaran'] === 'operasional') $badgeStyle = "bg-blue-50 text-blue-700 border border-blue-200/50";
                if ($row['kategori_pengeluaran'] === 'gaji')        $badgeStyle = "bg-purple-50 text-purple-700 border border-purple-200/50";
              ?>
                <tr class="hover:bg-slate-50/50 transition-colors pengeluaran-row" data-date="<?= $row['tanggal'] ?>">
                  <td class="p-4 font-mono font-bold text-slate-400 uppercase"><?= $row['id'] ?></td>
                  <td class="p-4 whitespace-nowrap"><?= date('d M Y', strtotime($row['tanggal'])) ?></td>
                  <td class="p-4 whitespace-nowrap">
                    <span class="text-[9px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md <?= $badgeStyle ?>">
                      <?= str_replace('_', ' ', $row['kategori_pengeluaran']) ?>
                    </span>
                  </td>
                  <td class="p-4 max-w-xs break-words text-slate-500 font-semibold"><?= htmlspecialchars($row['keterangan']) ?></td>
                  <td class="p-4 text-right font-extrabold text-slate-800 whitespace-nowrap">Rp <?= number_format($row['nominal'], 0, ',', '.') ?></td>
                  <td class="p-4 text-slate-400 font-bold whitespace-nowrap">
                    <i class="fa-regular fa-user text-[10px] mr-0.5"></i> <?= htmlspecialchars($row['nama_pencatat'] ?? 'Sistem') ?>
                  </td>
                  <td class="p-4 whitespace-nowrap">
                    <div class="flex items-center justify-center gap-1.5">
                      <a href="index.php?edit=<?= $row['id'] ?>" 
                         class="border border-slate-200 hover:border-blue-500 bg-white hover:bg-blue-50 text-slate-600 hover:text-blue-600 px-2 py-1 rounded-lg transition-all font-bold text-[10px] flex items-center gap-1 shadow-2xs">
                        <i class="fa-solid fa-pen-to-square"></i>
                      </a>
                      <a href="#" 
                         data-id="<?= $row['id'] ?>"
                         data-nota="<?= htmlspecialchars($row['keterangan']) ?>"
                         class="btn-hapus-pengeluaran border border-slate-200 hover:border-rose-500 bg-white hover:bg-rose-50 text-slate-400 hover:text-rose-600 p-2 rounded-xl transition-all font-bold text-[10px] flex items-center gap-1 shadow-2xs cursor-pointer">
                        <i class="fa-regular fa-trash-can"></i>
                      </a>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else : ?>
              <tr id="row-kosong-murni">
                <td colspan="7" class="p-12 text-center text-slate-400 font-semibold">
                  <i class="fa-solid fa-receipt text-3xl mb-2 text-slate-300"></i>
                  <p>Belum ada catatan pengeluaran uang keluar di database.</p>
                </td>
              </tr>
            <?php endif; ?>

            <tr id="row-not-found" class="hidden">
              <td colspan="7" class="p-12 text-center text-slate-400 font-semibold">
                <i class="fa-solid fa-magnifying-glass text-3xl mb-2 text-amber-500"></i>
                <p>Tidak ada riwayat biaya operasional pada tanggal tersebut.</p>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const nominalDisplay   = document.getElementById("nominal_display");
    const nominalAsli      = document.getElementById("nominal_asli");
    const formPengeluaran  = document.getElementById("form_pengeluaran");
    const pencarianTanggal = document.getElementById("pencarian_tanggal");
    const btnResetTanggal  = document.getElementById("btn_reset_tanggal");
    const rows             = document.querySelectorAll(".pengeluaran-row");
    const rowNotFound      = document.getElementById("row-not-found");
    const rowKosongMurni   = document.getElementById("row-kosong-murni");
    const titleTabel       = document.getElementById("tabel-title");

    function formatKeRupiah(nilai) {
        let stringSimple = nilai.replace(/[^,\d]/g, "").toString(),
            split   = stringSimple.split(","),
            sisa    = split[0].length % 3,
            rupiah  = split[0].substr(0, sisa),
            ribuan  = split[0].substr(sisa).match(/\d{3}/gi);

        if (ribuan) {
            let separator = sisa ? "." : "";
            rupiah += separator + ribuan.join(".");
        }
        return split[1] !== undefined ? rupiah + "," + split[1] : rupiah;
    }

    nominalDisplay.addEventListener("keyup", function(e) {
        let cleanText = this.value.replace(/\./g, "");
        nominalAsli.value = cleanText;
        this.value = formatKeRupiah(this.value);
    });

    if (formPengeluaran) {
        formPengeluaran.addEventListener("submit", function() {
            nominalAsli.value = nominalDisplay.value.replace(/\./g, "");
        });
    }

    if (pencarianTanggal) {
        pencarianTanggal.addEventListener("change", function() {
            const tanggalTerpilih = this.value; 
            let adaData = 0;

            if (tanggalTerpilih) {
                btnResetTanggal.classList.remove("hidden");
                if (rowKosongMurni) rowKosongMurni.classList.add("hidden");

                rows.forEach(row => {
                    if (row.getAttribute("data-date") === tanggalTerpilih) {
                        row.style.display = "";
                        adaData++;
                    } else {
                        row.style.display = "none";
                    }
                });

                let dateObj = new Date(tanggalTerpilih);
                let options = { day: 'numeric', month: 'short', year: 'numeric' };
                let formattedDate = dateObj.toLocaleDateString('id-ID', options);
                titleTabel.innerText = `Arsip Biaya Tanggal: ${formattedDate} (${adaData} Data)`;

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

    // INTERSEPSI SWEETALERT2: Menghapus data pembukuan operasional secara aman
    const tombolHapusBiaya = document.querySelectorAll('.btn-hapus-pengeluaran');
    tombolHapusBiaya.forEach(tombol => {
        tombol.addEventListener('click', function(e) {
            e.preventDefault();
            const idJurnal = this.getAttribute('data-id');
            const notaDesc = this.getAttribute('data-nota');
            
            Swal.fire({
                title: 'Hapus Nota Biaya?',
                text: `Catatan biaya untuk "${notaDesc}" akan dibersihkan dari pembukuan finansial warung secara permanen.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#0f172a',
                cancelButtonColor: '#f43f5e',
                confirmButtonText: '<i class="fa-solid fa-trash-can mr-1"></i> Ya, Hapus!',
                cancelButtonText: 'Batal',
                background: '#ffffff',
                customClass: {
                    popup: 'rounded-2xl',
                    title: 'text-sm font-bold text-slate-800',
                    htmlContainer: 'text-xs text-slate-500 font-semibold'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = `index.php?delete=${idJurnal}`;
                }
            });
        });
    });
});

function resetFilterTanggal() {
    const pencarianTanggal = document.getElementById("pencarian_tanggal");
    const btnResetTanggal  = document.getElementById("btn_reset_tanggal");
    const rows             = document.querySelectorAll(".pengeluaran-row");
    const rowNotFound      = document.getElementById("row-not-found");
    const rowKosongMurni   = document.getElementById("row-kosong-murni");
    const titleTabel       = document.getElementById("tabel-title");

    if (pencarianTanggal) pencarianTanggal.value = "";
    if (btnResetTanggal) btnResetTanggal.classList.add("hidden");
    if (rowNotFound) rowNotFound.classList.add("hidden");
    if (rowKosongMurni) rowKosongMurni.classList.remove("hidden");
    
    titleTabel.innerText = "Arsip Pengeluaran Warung";

    rows.forEach(row => {
        row.style.display = "";
    });
}
</script>

<?php
include_once __DIR__ . '/../layouts/footer.php';
?>