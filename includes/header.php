<?php
$peran = $_SESSION['role'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($judul_halaman) ?> - Monitoring PjBL</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
<header class="topbar">
    <a class="brand" href="dashboard.php">Monitoring PjBL</a>
    <nav>
        <?php if ($peran === 'guru'): ?>
            <a href="dashboard.php">Dashboard</a>
            <a href="proyek.php">Proyek</a>
        <?php else: ?>
            <a href="dashboard.php">Dashboard</a>
            <a href="tugas.php">Tugas saya</a>
        <?php endif; ?>
    </nav>
    <div class="akun">
        <span><?= e($_SESSION['nama']) ?> (<?= e($peran) ?>)</span>
        <a href="../logout.php">Keluar</a>
    </div>
</header>
<main class="konten"></main>