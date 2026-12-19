<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/../config/koneksi.php";
require_once __DIR__ . "/../includes/auth.php";

wajib_login('guru');

if (!function_exists('e')) {
    function e($teks)
    {
        return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
    }
}

/* Keamanan CSRF */
function csrf_field(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return '<input type="hidden" name="csrf" value="' .
        e($_SESSION['csrf']) . '">';
}

function csrf_cek(): void
{
    $kirim = $_POST['csrf'] ?? '';

    if (
        empty($_SESSION['csrf']) ||
        !hash_equals($_SESSION['csrf'], $kirim)
    ) {
        http_response_code(403);
        exit("Formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.");
    }
}

/* Pesan sekali tampil */
function flash_set(string $tipe, string $pesan): void
{
    $_SESSION['flash'] = [
        'tipe' => $tipe,
        'pesan' => $pesan
    ];
}

function flash_tampil(): string
{
    if (empty($_SESSION['flash'])) {
        return '';
    }

    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);

    $kelas = $f['tipe'] === 'sukses'
        ? 'alert-sukses'
        : 'alert-error';

    return '<div class="alert ' . $kelas .
        '" role="status">' . e($f['pesan']) . '</div>';
}

/* Bantuan tanggal */
function tanggal_valid($teks)
{
    $teks = trim((string) $teks);

    if ($teks === '') {
        return null;
    }

    $d = DateTime::createFromFormat('Y-m-d', $teks);

    return ($d && $d->format('Y-m-d') === $teks)
        ? $teks
        : false;
}

function tgl_indo($teks): string
{
    if (!$teks) {
        return '-';
    }

    $t = strtotime($teks);

    return $t ? date('d/m/Y', $t) : '-';
}

function ke_halaman(string $url): void
{
    header("Location: " . $url);
    exit;
}

/* Bantuan tampilan progres tugas */
if (!function_exists('tugas_persen')) {
    function tugas_persen($status, $persen): int
    {
        if ($status === 'selesai') {
            return 100;
        }

        return max(0, min(100, (int) $persen));
    }
}

if (!function_exists('tugas_bar')) {
    function tugas_bar($persen): string
    {
        $persen = max(0, min(100, (int) $persen));

        return '
            <div style="width:100%; min-width:90px;">
                <div style="
                    height:8px;
                    background:#e5e7eb;
                    border-radius:20px;
                    overflow:hidden;
                ">
                    <div style="
                        width:' . $persen . '%;
                        height:100%;
                        background:#4f46e5;
                        border-radius:20px;
                    "></div>
                </div>
                <small>' . $persen . '%</small>
            </div>
        ';
    }
}

if (!function_exists('tugas_badge')) {
    function tugas_badge($status, $deadline = null): string
    {
        $warna = [
            'belum' => '#64748b',
            'dikerjakan' => '#2563eb',
            'selesai' => '#16a34a'
        ];

        $label = [
            'belum' => 'Belum Dimulai',
            'dikerjakan' => 'Dikerjakan',
            'selesai' => 'Selesai'
        ];

        $teks = $label[$status] ?? ucfirst($status);
        $bg = $warna[$status] ?? '#64748b';

        if (
            $status !== 'selesai' &&
            !empty($deadline) &&
            $deadline < date('Y-m-d')
        ) {
            $teks = 'Terlambat';
            $bg = '#dc2626';
        }

        return '<span style="
            display:inline-block;
            padding:5px 10px;
            border-radius:20px;
            background:' . $bg . ';
            color:white;
            font-size:12px;
        ">' . e($teks) . '</span>';
    }
}


/* Header Guru */
function guru_header(
    string $judul,
    string $aktif,
    string $crumb = 'Guru'
): void {

    $nama = $_SESSION['nama'] ?? 'Guru';

    $menu = [
        'dashboard' => [
            'dashboard.php',
            'fa-house',
            'Dashboard'
        ],

        'proyek' => [
            'proyek.php',
            'fa-folder-open',
            'Proyek'
        ],
    ];
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title><?= e($judul) ?> | Monitoring PjBL</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap"
          rel="stylesheet">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <link rel="stylesheet" href="../assets/style.css">

</head>

<body class="panel-guru">

<aside class="sidebar">

    <div class="brand">
        <i class="fa-solid fa-graduation-cap brand-icon"></i>

        <h2>
            Monitoring<br>
            PjBL
        </h2>
    </div>

    <div class="menu-title">MENU GURU</div>

    <nav class="menu">

        <?php foreach ($menu as $kunci => [$href, $ikon, $label]): ?>

            <a href="<?= e($href) ?>"
               class="<?= $kunci === $aktif ? 'active' : '' ?>">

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

        <p><strong>Tips Guru!</strong></p>

        <p>
            Buat proyek, bentuk kelompok, tambahkan tugas,
            dan pantau perkembangan siswa.
        </p>

    </div>

</aside>

<main class="main">

    <header class="topbar">

        <div class="topbar-text">
            <i class="fa-solid fa-house"></i>

            &nbsp; Dashboard / <?= e($crumb) ?>
        </div>

        <div class="profile">

            <div class="profile-icon">
                <i class="fa-solid fa-chalkboard-user"></i>
            </div>

            <div>
                <div class="profile-name">
                    <?= e($nama) ?>
                </div>

                <div class="profile-role">
                    Guru
                </div>
            </div>

        </div>

    </header>

    <div class="content">

        <?= flash_tampil() ?>

<?php
}

/* Footer Guru */
function guru_footer(): void
{
?>

    </div>

    <footer class="footer">
        &copy; <?= date('Y') ?> Monitoring PjBL
        &middot; Sistem Monitoring Proyek Pembelajaran
    </footer>

</main>

</body>
</html>

<?php
}
?>
