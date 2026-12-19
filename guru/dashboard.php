<?php
require_once __DIR__ . "/layout.php";

$id_guru = (int) $_SESSION['id_user'];

// Ringkasan proyek
$stmt = $koneksi->prepare("
    SELECT
        COUNT(*) AS total,
        COALESCE(SUM(status = 'berjalan'), 0) AS berjalan,
        COALESCE(SUM(status = 'selesai'), 0) AS selesai
    FROM proyek
    WHERE id_guru = ?
");
$stmt->bind_param("i", $id_guru);
$stmt->execute();
$ringkas = $stmt->get_result()->fetch_assoc();

// Ringkasan tugas
$stmt = $koneksi->prepare("
    SELECT COUNT(*) AS total
    FROM tugas t
    JOIN proyek p ON p.id_proyek = t.id_proyek
    WHERE p.id_guru = ?
");
$stmt->bind_param("i", $id_guru);
$stmt->execute();
$total_tugas = (int) $stmt->get_result()->fetch_assoc()['total'];

// Tugas terbaru
$stmt = $koneksi->prepare("
    SELECT t.id_tugas, t.judul_tugas, t.deadline, t.status, p.judul_proyek, k.nama_kelompok,
           (SELECT pr.persentase FROM progres pr WHERE pr.id_tugas = t.id_tugas
            ORDER BY pr.id_progres DESC LIMIT 1) AS persen
    FROM tugas t
    JOIN proyek p ON p.id_proyek = t.id_proyek
    LEFT JOIN kelompok k ON k.id_kelompok = t.id_kelompok
    WHERE p.id_guru = ?
    ORDER BY t.created_at DESC, t.id_tugas DESC
    LIMIT 6
");
$stmt->bind_param("i", $id_guru);
$stmt->execute();
$tugas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Proyek terbaru
$stmt = $koneksi->prepare("
    SELECT id_proyek, judul_proyek, deadline, status
    FROM proyek
    WHERE id_guru = ?
    ORDER BY created_at DESC
    LIMIT 5
");
$stmt->bind_param("i", $id_guru);
$stmt->execute();
$proyek = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

guru_header("Dashboard Guru", "dashboard", "Guru");
?>

<section class="welcome">
    <h1>Halo, <?= e($_SESSION['nama'] ?? 'Guru') ?>! &#128075;</h1>
    <p>Selamat datang di Sistem Monitoring Proyek Pembelajaran. Kelola proyek, kelompok, dan tugas siswa dari sini.</p>
    <i class="fa-solid fa-chalkboard-user welcome-icon"></i>
</section>

<div class="section-heading">
    <h2>Ringkasan</h2>
    <small>Data proyek dan tugas milikmu</small>
</div>

<div class="stats">
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fa-solid fa-folder-open"></i></div>
        <div><div class="stat-number"><?= (int) $ringkas['total'] ?></div><div class="stat-label">Total Proyek</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon purple"><i class="fa-solid fa-spinner"></i></div>
        <div><div class="stat-number"><?= (int) $ringkas['berjalan'] ?></div><div class="stat-label">Proyek Berjalan</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="fa-solid fa-circle-check"></i></div>
        <div><div class="stat-number"><?= (int) $ringkas['selesai'] ?></div><div class="stat-label">Proyek Selesai</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon orange"><i class="fa-solid fa-list-check"></i></div>
        <div><div class="stat-number"><?= $total_tugas ?></div><div class="stat-label">Total Tugas</div></div>
    </div>
</div>

<section class="task-card">
    <div class="task-header">
        <h2><i class="fa-solid fa-list-check"></i> Tugas terbaru</h2>
        <div class="aksi">
            <a href="tugas.php" class="btn btn-ghost btn-sm">Lihat semua</a>
            <a href="tugas_form.php" class="btn btn-sm"><i class="fa-solid fa-plus"></i> Tambah tugas</a>
        </div>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Tugas</th>
                    <th>Proyek</th>
                    <th>Kelompok</th>
                    <th>Deadline</th>
                    <th>Progres</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$tugas): ?>
                <tr>
                    <td colspan="6">
                        <div class="empty">
                            <i class="fa-solid fa-list-check"></i>
                            <h3>Belum ada tugas</h3>
                            <p>Klik "Tambah tugas" untuk memberi tugas pertama kepada sebuah kelompok.</p>
                        </div>
                    </td>
                </tr>
            <?php else: foreach ($tugas as $t): ?>
                <tr>
                    <td class="task-name"><?= e($t['judul_tugas']) ?></td>
                    <td><?= e($t['judul_proyek']) ?></td>
                    <td><?= e($t['nama_kelompok'] ?? '-') ?></td>
                    <td><?= e(tgl_indo($t['deadline'])) ?></td>
                    <td><?= tugas_bar(tugas_persen($t['status'], $t['persen'])) ?></td>
                    <td><?= tugas_badge($t['status'], $t['deadline']) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="task-card">
    <div class="task-header">
        <h2><i class="fa-solid fa-folder-open"></i> Proyek terbaru</h2>
        <a href="proyek.php" class="btn btn-ghost btn-sm">Kelola proyek</a>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Judul Proyek</th>
                    <th>Deadline</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$proyek): ?>
                <tr>
                    <td colspan="5">
                        <div class="empty">
                            <i class="fa-solid fa-folder-open"></i>
                            <h3>Belum ada proyek</h3>
                            <p>Buat proyek terlebih dahulu di menu Proyek.</p>
                        </div>
                    </td>
                </tr>
            <?php else: $no = 1; foreach ($proyek as $p): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td class="task-name"><a href="proyek_detail.php?id=<?= (int) $p['id_proyek'] ?>"><?= e($p['judul_proyek']) ?></a></td>
                    <td><?= e(tgl_indo($p['deadline'])) ?></td>
                    <td><span class="status status-<?= e($p['status']) ?>"><?= e($p['status']) ?></span></td>
                    <td><a class="btn btn-ghost btn-sm" href="proyek_detail.php?id=<?= (int) $p['id_proyek'] ?>">Kelola</a></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php guru_footer(); ?>