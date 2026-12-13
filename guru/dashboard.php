<?php
require_once "../config/koneksi.php";
require_once "../includes/auth.php";
wajib_login('guru');

$id_guru = (int) $_SESSION['id_user'];

$stmt = $koneksi->prepare(
    "SELECT
        COUNT(*) AS total,
        COALESCE(SUM(status = 'berjalan'), 0) AS berjalan,
        COALESCE(SUM(status = 'selesai'), 0)  AS selesai
     FROM proyek WHERE id_guru = ?"
);
$stmt->bind_param("i", $id_guru);
$stmt->execute();
$ringkas = $stmt->get_result()->fetch_assoc();

$stmt = $koneksi->prepare(
    "SELECT id_proyek, judul_proyek, deadline, status
     FROM proyek WHERE id_guru = ? ORDER BY created_at DESC LIMIT 10"
);
$stmt->bind_param("i", $id_guru);
$stmt->execute();
$proyek = $stmt->get_result();

$judul_halaman = "Dashboard Guru";
include "../includes/header.php";
?>
<h1>Halo, <?= e($_SESSION['nama']) ?></h1>

<section class="ringkasan">
    <div><strong><?= (int) $ringkas['total'] ?></strong> proyek</div>
    <div><strong><?= (int) $ringkas['berjalan'] ?></strong> sedang berjalan</div>
    <div><strong><?= (int) $ringkas['selesai'] ?></strong> selesai</div>
</section>

<h2>Proyek terbaru</h2>
<table>
    <thead>
        <tr><th>Judul</th><th>Deadline</th><th>Status</th></tr>
    </thead>
    <tbody>
    <?php if ($proyek->num_rows === 0): ?>
        <tr><td colspan="3">Belum ada proyek. <a href="proyek.php">Buat proyek pertamamu.</a></td></tr>
    <?php endif; ?>
    <?php while ($p = $proyek->fetch_assoc()): ?>
        <tr>
            <td><?= e($p['judul_proyek']) ?></td>
            <td><?= e($p['deadline'] ?? '-') ?></td>
            <td><span class="badge badge-<?= e($p['status']) ?>"><?= e($p['status']) ?></span></td>
        </tr>
    <?php endwhile; ?>
    </tbody>
</table>
<?php include "../includes/footer.php"; ?>