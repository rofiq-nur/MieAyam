<?php

// Start session untuk menampung data login
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Jika user sudah terlanjur login, alihkan langsung sesuai role-nya (tidak perlu login lagi)
if (isset($_SESSION['is_login']) && $_SESSION['is_login'] === true) {
    if ($_SESSION['user_role'] === 'pemilik') {
        header("Location: ../dashboard/index.php");
    } else {
        header("Location: ../kasir/index.php");
    }
    exit();
}

// Panggil AuthController untuk memproses data post
require_once __DIR__ . '/../../app/controllers/AuthController.php';

$error_pesan = '';

// Cek apakah ada kiriman form dari tombol login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']);
    $password = trim($_POST['password']);

    // Jalankan fungsi login dari AuthController
    $hasil = prosesLogin($email, $password);

    if ($hasil['status'] === true) {
        // Jika sukses, arahkan berdasarkan role hasil check database
        if ($hasil['role'] === 'pemilik') {
            header("Location: ../dashboard/index.php");
        } else {
            header("Location: ../kasir/index.php");
        }
        exit();
    } else {
        // Jika gagal, tangkap pesan error untuk dicetak di HTML
        $error_pesan = $hasil['pesan'];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - MIE Ayam & Bakso Mas Ari</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    body { font-family: 'Plus Jakarta Sans', sans-serif; }
    /* Sembunyikan ikon mata bawaan khusus Microsoft Edge agar tidak menumpuk */
    input::-ms-reveal,
    input::-ms-clear {
        display: none !important;
    }
  </style>
</head>
<body class="bg-slate-900 min-h-screen flex items-center justify-center p-4 relative overflow-hidden">

  <div class="absolute w-[500px] h-[500px] rounded-full bg-amber-500/10 -top-40 -left-40 blur-3xl"></div>
  <div class="absolute w-[400px] h-[400px] rounded-full bg-amber-600/5 -bottom-20 -right-20 blur-3xl"></div>

  <div class="w-full max-w-md bg-slate-800/80 backdrop-blur-md border border-slate-700/50 p-8 rounded-3xl shadow-2xl relative z-10">
    
    <div class="text-center mb-8">
      <div class="w-14 h-14 rounded-2xl bg-amber-500 flex items-center justify-center text-slate-950 mx-auto text-2xl shadow-xl shadow-amber-500/20 mb-4">
        <i class="fa-solid fa-bowl-food"></i>
      </div>
      <h2 class="text-2xl font-black text-white tracking-wide">MIE Ayam & Bakso Mas Ari</h2>
      <p class="text-xs text-slate-400 mt-1">Warung Mie Ayam, Bakso & Mieyago Mas Ari</p>
    </div>

    <?php if (!empty($error_pesan)) : ?>
      <div class="bg-rose-500/10 border border-rose-500/30 text-rose-400 p-4 rounded-xl text-xs flex items-center gap-3 mb-6 animate-pulse">
        <i class="fa-solid fa-triangle-exclamation text-base"></i>
        <span class="font-medium"><?= $error_pesan ?></span>
      </div>
    <?php endif; ?>

    <form action="" method="POST" class="space-y-5">
      
      <div>
        <label class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-2">Alamat Email</label>
        <div class="relative">
          <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-slate-500">
            <i class="fa-solid fa-envelope"></i>
          </span>
          <input type="email" name="email" required
                 class="w-full bg-slate-900/60 border border-slate-700 focus:border-amber-500 text-white placeholder-slate-500 text-sm rounded-xl pl-11 pr-4 py-3.5 focus:outline-none focus:ring-2 focus:ring-amber-500/20 transition-all"
                 placeholder="contoh: rofiq12@gmail.com"
                 value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
        </div>
      </div>

      <div>
        <label class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-2">Kata Sandi (Password)</label>
        <div class="relative flex items-center">
          <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-slate-500">
            <i class="fa-solid fa-lock"></i>
          </span>
          
          <input type="password" id="input-password-login" name="password" required
                 class="w-full bg-slate-900/60 border border-slate-700 focus:border-amber-500 text-white placeholder-slate-500 text-sm rounded-xl pl-11 pr-12 py-3.5 focus:outline-none focus:ring-2 focus:ring-amber-500/20 transition-all"
                 placeholder="••••••••">
          
          <button type="button" onclick="toggleMataLogin()" 
                  class="absolute inset-y-0 right-0 flex items-center pr-4 text-slate-500 hover:text-slate-300 transition-colors focus:outline-none">
            <i class="fa-regular fa-eye text-sm" id="icon-mata-login"></i>
          </button>
        </div>
      </div>

      <button type="submit" 
              class="w-full bg-amber-500 hover:bg-amber-600 active:scale-[0.99] text-slate-950 font-bold py-3.5 px-4 rounded-xl shadow-lg shadow-amber-500/10 flex items-center justify-center gap-2 transition-all mt-6 text-sm">
        <i class="fa-solid fa-right-to-bracket"></i> Masuk (Login)
      </button>

    </form>

  </div>

  <script>
  function toggleMataLogin() {
      const inputPass = document.getElementById('input-password-login');
      const iconMata  = document.getElementById('icon-mata-login');
      
      if (!inputPass || !iconMata) return;

      if (inputPass.type === 'password') {
          inputPass.type = 'text';
          iconMata.className = "fa-regular fa-eye-slash text-sm text-amber-500";
      } else {
          inputPass.type = 'password';
          iconMata.className = "fa-regular fa-eye text-sm text-slate-500";
      }
  }
  </script>

</body>
</html>