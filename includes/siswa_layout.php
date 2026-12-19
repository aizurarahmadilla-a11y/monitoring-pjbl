<?php
// Kerangka bersama untuk semua halaman siswa.
// Dipanggil paling atas di setiap file siswa/*.php

require_once __DIR__ . "/../config/koneksi.php";
require_once __DIR__ . "/auth.php";
require_once __DIR__ . "/fungsi_umum.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
wajib_login('siswa');

function siswa_header(string $judul, string $aktif, string $crumb = 'Siswa'): void
{
    $nama = $_SESSION['nama'] ?? 'Siswa';
    $menu = [
    'dashboard' => ['dashboard.php', 'fa-house', 'Dashboard'],
    'proyek'    => ['proyek_saya.php', 'fa-diagram-project', 'Proyek Saya'],
    'tugas'     => ['tugas_saya.php', 'fa-folder-open', 'Tugas Saya'],
    'progres'   => ['update_progres.php', 'fa-chart-line', 'Update Progres'],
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

    <div class="menu-title">MENU UTAMA</div>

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
        <p><strong>Semangat belajar!</strong></p>
        <p>Terus pantau progres proyekmu dan selesaikan tugas tepat waktu.</p>
    </div>
</aside>

<main class="main">
    <header class="topbar">
        <div class="topbar-text">
            <i class="fa-solid fa-house"></i>
            &nbsp; Dashboard / <?= e($crumb) ?>
        </div>
        <div class="profile">
            <div class="profile-icon"><i class="fa-solid fa-user-graduate"></i></div>
            <div>
                <div class="profile-name"><?= e($nama) ?></div>
                <div class="profile-role">Siswa</div>
            </div>
        </div>
    </header>

    <div class="content">
        <?= flash_tampil() ?>
<?php
}

function siswa_footer(): void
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