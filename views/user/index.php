<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

// 1. Panggil file AuthController untuk proteksi halaman session
require_once __DIR__ . '/../../app/controllers/AuthController.php';
proteksiHalaman('pemilik'); 

// 2. Panggil userModel untuk operasi data MySQL
require_once __DIR__ . '/../../app/models/userModel.php';

$notif_sukses = false;
$notif_gagal = false;

// 3. Logika POST: Memproses Tambah Karyawan Baru atau Update Akun Lama
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action       = $_POST['action_type'] ?? 'tambah';
    $id_user      = $_POST['id_user'] ?? '';
    $username     = trim($_POST['username']);
    $nama_lengkap = trim($_POST['nama_lengkap']);
    $role         = $_POST['role'];
    $password     = $_POST['password']; 

    if (!empty($username) && !empty($nama_lengkap) && !empty($role)) {
        if ($action === 'tambah') {
            if (!empty($password)) {
                $proses = simpanUserBaru($username, $nama_lengkap, $password, $role);
                if ($proses) {
                    $notif_sukses = "Akun karyawan baru berhasil didaftarkan!";
                } else {
                    $notif_gagal = "Gagal mendaftarkan akun. Email kemungkinan sudah digunakan.";
                }
            } else {
                $notif_gagal = "Password wajib diisi untuk karyawan baru!";
            }
        } elseif ($action === 'edit' && !empty($id_user)) {
            $proses = updateUserExisting($id_user, $username, $nama_lengkap, $password, $role);
            if ($proses) {
                $notif_sukses = "Data akun karyawan berhasil diperbarui!";
                header("Refresh:1; url=index.php");
            } else {
                $notif_gagal = "Gagal memperbarui data akun karyawan.";
            }
        }
    } else {
        $notif_gagal = "Semua kolom input wajib diisi dengan benar!";
    }
}

// 4. Logika GET: Menghapus Akun User (Jika parameter ?delete=id masuk)
if (isset($_GET['delete'])) {
    $id_hapus = $_GET['delete'];
    
    if ($id_hapus === $_SESSION['user_id']) {
        $notif_gagal = "Gagal! Anda tidak bisa menghapus akun Anda sendiri yang sedang digunakan.";
    } else {
        $proses_hapus = hapusUserData($id_hapus);
        if ($proses_hapus) {
            $notif_sukses = "Akun karyawan berhasil dihapus dari sistem!";
            header("Refresh:1; url=index.php");
        } else {
            $notif_gagal = "Gagal menghapus akun. User ini kemungkinan memiliki data riwayat transaksi kasir.";
        }
    }
}

// 5. Logika GET: Mengambil Data Spesifik User untuk Dimasukkan ke Form Edit
$editMode = false;
$userEditData = [];
if (isset($_GET['edit'])) {
    $id_edit = $_GET['edit'];
    $userEditData = getUserById($id_edit); 
    if ($userEditData) {
        $editMode = true;
    }
}

// 6. Ambil seluruh master data user dari tabel database
$daftarUser = getAllUser();

// 7. Panggil Komponen Layout Atas (Header & Sidebar)
include_once __DIR__ . '/../layouts/header.php';
include_once __DIR__ . '/../layouts/sidebar.php';
?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="p-6 flex-1 flex flex-col min-h-screen overflow-y-auto">
  
  <header class="mb-8 flex items-center justify-between border-b border-slate-200 pb-4">
    <div>
      <h2 class="text-xl font-bold text-slate-800">Manajemen Akun Karyawan</h2>
      <p class="text-xs text-slate-500">Daftarkan akun kasir baru atau atur ulang hak akses operasional manajemen warung.</p>
    </div>
  </header>

  <?php if ($notif_sukses) : ?>
    <div class="mb-6 bg-emerald-50 border border-emerald-200 text-emerald-700 p-4 rounded-xl text-xs flex items-center gap-2">
      <i class="fa-solid fa-user-check text-base"></i>
      <span class="font-bold"><?= $notif_sukses ?></span>
    </div>
  <?php endif; ?>
  
  <?php if ($notif_gagal) : ?>
    <div class="mb-6 bg-rose-50 border border-rose-200 text-rose-700 p-4 rounded-xl text-xs flex flex-col gap-1">
      <div class="flex items-center gap-2">
        <i class="fa-solid fa-user-shield text-base"></i>
        <span class="font-bold"><?= $notif_gagal ?></span>
      </div>
      <?php 
        // Bersihkan session log database di background tanpa mencetaknya ke layar HTML
        if (isset($_SESSION['mysql_error'])) { 
            unset($_SESSION['mysql_error']); 
        } 
      ?>
    </div>
  <?php endif; ?>

  <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
    
    <div class="lg:col-span-4 bg-white border border-slate-200 p-6 rounded-2xl shadow-xs">
      <h3 class="text-sm font-bold text-slate-800 mb-4 border-b border-slate-100 pb-2 flex items-center justify-between">
        <span>
          <i class="fa-solid <?= $editMode ? 'fa-user-pen text-blue-500' : 'fa-user-plus text-amber-500' ?> mr-1"></i> 
          <?= $editMode ? 'Ubah Akun Karyawan' : 'Registrasi User Baru' ?>
        </span>
        <?php if ($editMode) : ?>
          <a href="index.php" class="text-[10px] text-slate-400 hover:text-slate-600 underline font-medium">Batal</a>
        <?php endif; ?>
      </h3>
      
      <form action="" method="POST" class="space-y-4">
        <input type="hidden" name="action_type" value="<?= $editMode ? 'edit' : 'tambah' ?>">
        <input type="hidden" name="id_user" value="<?= $editMode ? $userEditData['id'] : '' ?>">

        <div>
          <label class="block text-[10px] font-extrabold text-slate-500 uppercase tracking-wider mb-1.5">Nama Lengkap</label>
          <input type="text" name="nama_lengkap" required placeholder="Contoh: Ainur Rofiq"
                 value="<?= $editMode ? htmlspecialchars($userEditData['nama_lengkap'] ?? '') : '' ?>"
                 class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500 transition-all">
        </div>

        <div>
          <label class="block text-[10px] font-extrabold text-slate-500 uppercase tracking-wider mb-1.5">Email</label>
          <input type="text" name="username" required placeholder="Contoh: rofiq34@gmail.com"
                 value="<?= $editMode ? htmlspecialchars($userEditData['username'] ?? $userEditData['email'] ?? '') : '' ?>"
                 class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500 transition-all">
        </div>

        <div>
          <label class="block text-[10px] font-extrabold text-slate-500 uppercase tracking-wider mb-1.5">
            Password <?= $editMode ? '(Kosongkan jika tidak diganti)' : 'Akses' ?>
          </label>
          <input type="password" name="password" <?= $editMode ? '' : 'required' ?> placeholder="••••••••"
                 class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500 transition-all">
        </div>

        <div>
          <label class="block text-[10px] font-extrabold text-slate-500 uppercase tracking-wider mb-1.5">Otoritas Akses Sistem</label>
          <select name="role" required
                  class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500 transition-all">
            <option value="kasir" <?= $editMode && ($userEditData['role'] ?? '') === 'kasir' ? 'selected' : '' ?>>Kasir</option>
            <option value="pemilik" <?= $editMode && ($userEditData['role'] ?? '') === 'pemilik' ? 'selected' : '' ?>>Pemilik</option>
          </select>
        </div>

        <button type="submit"
                class="w-full text-white font-bold py-3 px-4 rounded-xl shadow-lg transition-all active:scale-[0.99] text-xs flex items-center justify-center gap-2 mt-2 <?= $editMode ? 'bg-blue-600 hover:bg-blue-500 shadow-blue-500/10' : 'bg-slate-900 hover:bg-slate-800 shadow-slate-900/10' ?>">
          <i class="fa-solid fa-user-shield"></i>
          <?= $editMode ? 'Perbarui Akun Karyawan' : 'Daftarkan Karyawan Baru' ?>
        </button>
      </form>
    </div>

    <div class="lg:col-span-8 bg-white border border-slate-200 rounded-2xl shadow-xs overflow-hidden">
      <div class="p-4 border-b border-slate-100 bg-slate-50/60">
        <h3 class="text-sm font-bold text-slate-800">Daftar Karyawan Aktif</h3>
      </div>
      
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
          <thead>
            <tr class="bg-slate-100/70 border-b border-slate-200 text-[10px] font-extrabold text-slate-500 uppercase tracking-wider">
              <th class="p-4 w-20">ID User</th>
              <th class="p-4">Nama Lengkap</th>
              <th class="p-4">Username</th>
              <th class="p-4">Password Akses</th>
              <th class="p-4 text-center">Hak Akses Role</th>
              <th class="p-4 text-center">Aksi Operasional</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 text-xs font-medium text-slate-700">
            <?php if (!empty($daftarUser)) : ?>
              <?php foreach ($daftarUser as $index => $row) : 
                $isOwner  = (($row['role'] ?? '') === 'pemilik');
                $roleClass = $isOwner 
                             ? "bg-purple-50 text-purple-700 border border-purple-200/40" 
                             : "bg-amber-50 text-amber-700 border border-amber-200/40";
                
                $elementId = "pass-hidden-" . $index;
              ?>
                <tr class="hover:bg-slate-50/50 transition-colors">
                  <td class="p-4 font-mono font-bold text-slate-400 uppercase"><?= $row['id'] ?></td>
                  <td class="p-4 font-bold text-slate-800 whitespace-nowrap">
                    <i class="fa-regular fa-user text-[10px] mr-1 text-slate-400"></i>
                    <?= htmlspecialchars($row['nama_lengkap'] ?? '') ?>
                  </td>
                  <td class="p-4 font-mono text-slate-500 font-bold">
                    <?= htmlspecialchars($row['username'] ?? $row['email'] ?? 'belum diatur') ?>
                  </td>
                  
                  <td class="p-4 whitespace-nowrap">
                    <div class="flex items-center gap-2 bg-slate-100 px-2.5 py-1.5 rounded-lg border border-slate-200/60 w-max">
                      <span id="<?= $elementId ?>" class="font-mono text-[10px] text-slate-400 tracking-wide">••••••••••••••••</span>
                      <button type="button" 
                              onclick="toggleIntipPassword('<?= $elementId ?>', '<?= htmlspecialchars($row['password']) ?>')" 
                              class="text-slate-400 hover:text-slate-700 transition-colors focus:outline-none p-0.5">
                        <i class="fa-regular fa-eye text-xs" id="icon-<?= $elementId ?>"></i>
                      </button>
                    </div>
                  </td>

                  <td class="p-4 text-center whitespace-nowrap">
                    <span class="text-[9px] font-black uppercase tracking-wider px-2.5 py-1 rounded-md <?= $roleClass ?>">
                      <?= htmlspecialchars($row['role'] ?? 'kasir') ?>
                    </span>
                  </td>
                  <td class="p-4">
                    <div class="flex items-center justify-center gap-2">
                      <a href="index.php?edit=<?= $row['id'] ?>" 
                         class="border border-slate-200 hover:border-blue-500 bg-white hover:bg-blue-50 text-slate-600 hover:text-blue-600 p-2 rounded-xl transition-all font-bold text-[11px] flex items-center gap-1 shadow-2xs">
                        <i class="fa-solid fa-user-gear"></i> Atur
                      </a>
                      
                      <a href="#" 
                         data-id="<?= $row['id'] ?>" 
                         data-nama="<?= htmlspecialchars($row['nama_lengkap'] ?? '') ?>"
                         class="btn-hapus-user border border-slate-200 hover:border-rose-500 bg-white hover:bg-rose-50 text-slate-400 hover:text-rose-600 p-2 rounded-xl transition-all font-bold text-[11px] flex items-center gap-1 shadow-2xs cursor-pointer">
                        <i class="fa-regular fa-trash-can"></i> Hapus
                      </a>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else : ?>
              <tr>
                <td colspan="6" class="p-12 text-center text-slate-400 font-semibold">
                  <i class="fa-solid fa-users-slash text-3xl mb-2 text-slate-300"></i>
                  <p>Tidak ada data akun karyawan terdaftar.</p>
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
function toggleIntipPassword(elementId, plainPassword) {
    const textSpan = document.getElementById(elementId);
    const iconEye  = document.getElementById('icon-' + elementId);
    
    if (!textSpan || !iconEye) return;

    if (textSpan.innerText === '••••••••••••••••') {
        textSpan.innerText = plainPassword;
        textSpan.classList.remove('text-slate-400');
        textSpan.classList.add('text-slate-700', 'font-bold');
        iconEye.className = "fa-regular fa-eye-slash text-xs text-amber-600";
    } else {
        textSpan.innerText = '••••••••••••••••';
        textSpan.classList.remove('text-slate-700', 'font-bold');
        textSpan.classList.add('text-slate-400');
        iconEye.className = "fa-regular fa-eye text-xs text-slate-400";
    }
}

document.addEventListener("DOMContentLoaded", function() {
    // Interseptor Tombol Hapus Menggunakan Animasi SweetAlert2
    const tombolHapusUser = document.querySelectorAll('.btn-hapus-user');
    
    tombolHapusUser.forEach(tombol => {
        tombol.addEventListener('click', function(e) {
            e.preventDefault();
            
            const idUser   = this.getAttribute('data-id');
            const namaUser = this.getAttribute('data-nama');
            
            Swal.fire({
                title: 'Hapus Akun Karyawan?',
                text: `Akun milik "${namaUser}" akan dicabut hak aksesnya dari sistem operasional warung secara permanen.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#0f172a', // Slate-900 tema utama Mie Mania
                cancelButtonColor: '#f43f5e',  // Rose-500 untuk tombol batal
                confirmButtonText: '<i class="fa-solid fa-user-slash mr-1"></i> Ya, Hapus Akun!',
                cancelButtonText: 'Batal',
                background: '#ffffff',
                customClass: {
                    popup: 'rounded-2xl',
                    title: 'text-sm font-bold text-slate-800',
                    htmlContainer: 'text-xs text-slate-500 font-semibold'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = `index.php?delete=${idUser}`;
                }
            });
        });
    });
});
</script>

<?php
include_once __DIR__ . '/../layouts/footer.php';
?>