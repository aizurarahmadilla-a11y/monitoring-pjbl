<?php
require_once "../config/koneksi.php";
require_once "../includes/auth.php";
wajib_login('siswa');

$id_siswa = (int) $_SESSION['id_user'];

$stmt = $koneksi->prepare(
    "SELECT t.id_tugas, t.judul_tugas, t.deadline, t.status,
            p.judul_proyek, k.nama_kelompok
     FROM anggota_kelompok ak
     JOIN kelompok k ON k.id_kelompok = ak.id_kelompok
     JOIN proyek p   ON p.id_proyek   = k.id_proyek
     JOIN tugas t    ON t.id_kelompok = k.id_kelompok
     WHERE ak.id_siswa = ?
     ORDER BY t.deadline ASC"
);
$stmt->bind_param("i", $id_siswa);
$stmt->execute();
$tugas = $stmt->get_result();

$judul_halaman = "Dashboard Siswa";
include "../includes/header.php";
?>
<h1>Halo, <?= e($_SESSION['nama']) ?></h1>

<h2>Tugas kelompokmu</h2>
<table>
    <thead>
        <tr><th>Tugas</th><th>Proyek</th><th>Kelompok</th><th>Deadline</th><th>Status</th></tr>
    </thead>
    <tbody>
    <?php if ($tugas->num_rows === 0): ?>
        <tr><td colspan="5">Belum ada tugas. Kamu belum masuk kelompok atau guru belum membuat tugas.</td></tr>
    <?php endif; ?>
    <?php while ($t = $tugas->fetch_assoc()): ?>
        <tr>
            <td><?= e($t['judul_tugas']) ?></td>
            <td><?= e($t['judul_proyek']) ?></td>
            <td><?= e($t['nama_kelompok']) ?></td>
            <td><?= e($t['deadline'] ?? '-') ?></td>
            <td><span class="badge badge-<?= e($t['status']) ?>"><?= e($t['status']) ?></span></td>
        </tr>
    <?php endwhile; ?>
    </tbody>
</table>
<p><a href="tugas.php">Update progres tugas</a></p>
<?php include "../includes/footer.php"; ?>