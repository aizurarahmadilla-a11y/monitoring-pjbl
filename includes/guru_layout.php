<?php
// Kerangka bersama untuk semua halaman guru.
// Dipanggil paling atas di setiap file guru/*.php

require_once __DIR__ . "/../config/koneksi.php";
require_once __DIR__ . "/auth.php";
require_once __DIR__ . "/fungsi_umum.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
wajib_login('guru');

/* ---------- Tampilan ---------- */
function guru_header(string $judul, string $aktif, string $crumb = 'Guru'): void
{
    $nama = $_SESSION['nama'] ?? 'Guru';
    $menu = [
        'dashboard' => ['dashboard.php', 'fa-house', 'Dashboard'],
        'proyek'    => ['proyek.php', 'fa-folder-open', 'Proyek'],
        'tugas'     => ['tugas.php', 'fa-list-check', 'Tugas'],
    ];
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($judul) ?> | Monitoring PjBL</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/panel.css">
    <link rel="stylesheet" href="../assets/tugas.css">
</head>
<body>

<aside class="sidebar">
    <div class="brand">
        <i class="fa-solid fa-graduation-cap brand-icon"></i>
        <h2>Monitoring<br>PjBL</h2>
    </div>

    <div class="menu-title">MENU GURU</div>

    <nav class="menu">
        <?php foreach ($menu as $kunci => [$href, $ikon, $label]): ?>
            <a href="<?= e($href) ?>" class="<?= $kunci === $aktif ? 'active' : '' ?>">
                <i class="fa-solid <?= e($ikon) ?>"></i>
                <span><?= e($label) ?></span>
            </a>
        <?php endforeach; ?>
        <a href="../logout.php">
            <i class="fa-solid fa-right-from-bracket"></i>
            <span>Keluar</span>
        </a>
    </nav>

    <div class="sidebar-bottom">
        <i class="fa-solid fa-lightbulb"></i>
        <p><strong>Tips guru</strong></p>
        <p>Urutan kerja: buat proyek, bentuk kelompok, lalu tambahkan tugas.</p>
    </div>
</aside>

<main class="main">
    <header class="topbar">
        <div class="topbar-text">
            <i class="fa-solid fa-house"></i>
            &nbsp; Dashboard / <?= e($crumb) ?>
        </div>
        <div class="profile">
            <div class="profile-icon"><i class="fa-solid fa-chalkboard-user"></i></div>
            <div>
                <div class="profile-name"><?= e($nama) ?></div>
                <div class="profile-role">Guru</div>
            </div>
        </div>
    </header>

    <div class="content">
        <?= flash_tampil() ?>
<?php
}

function guru_footer(): void
{
    ?>
    </div>

    <footer class="footer">
        &copy; <?= date('Y') ?> Monitoring PjBL &middot; Sistem Monitoring Proyek Pembelajaran
    </footer>
</main>

</body>
</html>
<?php
}