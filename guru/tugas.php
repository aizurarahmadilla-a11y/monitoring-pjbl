<?php
require_once "../includes/guru_layout.php";

$id_guru      = (int) $_SESSION['id_user'];
$status_boleh = ['belum', 'dikerjakan', 'selesai'];

// Filter dari URL (divalidasi)
$f_proyek = (int) ($_GET['proyek'] ?? $_POST['f_proyek'] ?? 0);
$f_status = $_GET['status'] ?? $_POST['f_status'] ?? '';
if (!in_array($f_status, $status_boleh, true)) {
    $f_status = '';
}

function url_daftar(int $proyek, string $status): string
{
    $q = [];
    if ($proyek > 0) { $q['proyek'] = $proyek; }
    if ($status !== '') { $q['status'] = $status; }
    return "tugas.php" . ($q ? "?" . http_build_query($q) : "");
}

// ---------- Hapus tugas ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();

    if (($_POST['aksi'] ?? '') === 'hapus') {
        $id = (int) ($_POST['id_tugas'] ?? 0);

        // Hanya tugas pada proyek milik guru ini yang boleh dihapus
        $stmt = $koneksi->prepare(
            "DELETE t FROM tugas t
             JOIN proyek p ON p.id_proyek = t.id_proyek
             WHERE t.id_tugas = ? AND p.id_guru = ?"
        );
        $stmt->bind_param("ii", $id, $id_guru);
        $stmt->execute();

        if ($stmt->affected_rows > 0) {
            flash_set('sukses', "Tugas berhasil dihapus.");
        } else {
            flash_set('error', "Tugas tidak ditemukan.");
        }
    }
    ke_halaman(url_daftar($f_proyek, $f_status));
}

// ---------- Data ----------
$stmt = $koneksi->prepare("SELECT id_proyek, judul_proyek FROM proyek WHERE id_guru = ? ORDER BY judul_proyek");
$stmt->bind_param("i", $id_guru);
$stmt->execute();
$daftar_proyek = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Ringkasan (semua tugas milik guru, tanpa filter)
$stmt = $koneksi->prepare(
    "SELECT COUNT(*) AS total,
            COALESCE(SUM(t.status = 'belum'), 0) AS belum,
            COALESCE(SUM(t.status = 'dikerjakan'), 0) AS dikerjakan,
            COALESCE(SUM(t.status = 'selesai'), 0) AS selesai
     FROM tugas t
     JOIN proyek p ON p.id_proyek = t.id_proyek
     WHERE p.id_guru = ?"
);
$stmt->bind_param("i", $id_guru);
$stmt->execute();
$ringkas = $stmt->get_result()->fetch_assoc();

// Daftar tugas dengan filter
$where = ["p.id_guru = ?"];
$tipe  = "i";
$param = [$id_guru];
if ($f_proyek > 0) {
    $where[] = "t.id_proyek = ?";
    $tipe   .= "i";
    $param[] = $f_proyek;
}
if ($f_status !== '') {
    $where[] = "t.status = ?";
    $tipe   .= "s";
    $param[] = $f_status;
}

$sql = "SELECT t.id_tugas, t.judul_tugas, t.deskripsi, t.deadline, t.status,
               p.judul_proyek, k.nama_kelompok,
               (SELECT pr.persentase FROM progres pr WHERE pr.id_tugas = t.id_tugas
                ORDER BY pr.id_progres DESC LIMIT 1) AS persen
        FROM tugas t
        JOIN proyek p ON p.id_proyek = t.id_proyek
        LEFT JOIN kelompok k ON k.id_kelompok = t.id_kelompok
        WHERE " . implode(" AND ", $where) . "
        ORDER BY t.deadline IS NULL, t.deadline ASC, t.id_tugas DESC";
$stmt = $koneksi->prepare($sql);
$stmt->bind_param($tipe, ...$param);
$stmt->execute();
$tugas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

guru_header("Tugas", "tugas", "Tugas");
?>

<div class="section-heading">
    <div>
        <h2 class="page-title" style="margin:0">Daftar Tugas</h2>
        <small>Tugas yang kamu berikan kepada kelompok siswa</small>
    </div>
    <a href="tugas_form.php<?= $f_proyek > 0 ? '?proyek=' . $f_proyek : '' ?>" class="btn"><i class="fa-solid fa-plus"></i> Tambah tugas</a>
</div>

<div class="stats">
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fa-solid fa-list-check"></i></div>
        <div><div class="stat-number"><?= (int) $ringkas['total'] ?></div><div class="stat-label">Total Tugas</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon orange"><i class="fa-solid fa-hourglass-start"></i></div>
        <div><div class="stat-number"><?= (int) $ringkas['belum'] ?></div><div class="stat-label">Belum Dikerjakan</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon purple"><i class="fa-solid fa-spinner"></i></div>
        <div><div class="stat-number"><?= (int) $ringkas['dikerjakan'] ?></div><div class="stat-label">Dikerjakan</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="fa-solid fa-circle-check"></i></div>
        <div><div class="stat-number"><?= (int) $ringkas['selesai'] ?></div><div class="stat-label">Selesai</div></div>
    </div>
</div>

<section class="task-card">
    <form method="GET" class="filter-bar">
        <div class="field">
            <label for="proyek">Proyek</label>
            <select id="proyek" name="proyek">
                <option value="0">Semua proyek</option>
                <?php foreach ($daftar_proyek as $p): ?>
                    <option value="<?= (int) $p['id_proyek'] ?>" <?= $f_proyek === (int) $p['id_proyek'] ? 'selected' : '' ?>><?= e($p['judul_proyek']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="">Semua status</option>
                <option value="belum" <?= $f_status === 'belum' ? 'selected' : '' ?>>Belum dikerjakan</option>
                <option value="dikerjakan" <?= $f_status === 'dikerjakan' ? 'selected' : '' ?>>Dikerjakan</option>
                <option value="selesai" <?= $f_status === 'selesai' ? 'selected' : '' ?>>Selesai</option>
            </select>
        </div>
        <div class="aksi">
            <button type="submit" class="btn">Terapkan filter</button>
            <?php if ($f_proyek > 0 || $f_status !== ''): ?>
                <a href="tugas.php" class="btn btn-ghost">Reset</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<section class="task-card">
    <div class="task-header">
        <h2><i class="fa-solid fa-list-check"></i> Semua tugas (<?= count($tugas) ?>)</h2>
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
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$tugas): ?>
                <tr>
                    <td colspan="7">
                        <div class="empty">
                            <i class="fa-solid fa-list-check"></i>
                            <h3>Belum ada tugas</h3>
                            <p>
                                <?php if ($f_proyek > 0 || $f_status !== ''): ?>
                                    Tidak ada tugas yang cocok dengan filter ini.
                                <?php else: ?>
                                    Klik "Tambah tugas" untuk memberi tugas kepada kelompok siswa.
                                <?php endif; ?>
                            </p>
                        </div>
                    </td>
                </tr>
            <?php else: foreach ($tugas as $t): ?>
                <tr>
                    <td class="task-name">
                        <?= e($t['judul_tugas']) ?>
                        <?php if (trim((string) $t['deskripsi']) !== ''): ?>
                            <span class="sub-text"><?= e(mb_strimwidth($t['deskripsi'], 0, 70, '...')) ?></span>
                        <?php endif; ?>
                    </td>
                    <td><?= e($t['judul_proyek']) ?></td>
                    <td><?= e($t['nama_kelompok'] ?? '-') ?></td>
                    <td><?= e(tgl_indo($t['deadline'])) ?></td>
                    <td><?= tugas_bar(tugas_persen($t['status'], $t['persen'])) ?></td>
                    <td><?= tugas_badge($t['status'], $t['deadline']) ?></td>
                    <td>
                        <div class="aksi">
                            <a class="btn btn-ghost btn-sm" href="tugas_form.php?id=<?= (int) $t['id_tugas'] ?>"><i class="fa-solid fa-pen"></i> Edit</a>
                            <form method="POST" onsubmit="return confirm('Hapus tugas ini? Riwayat progresnya juga ikut terhapus.');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="aksi" value="hapus">
                                <input type="hidden" name="id_tugas" value="<?= (int) $t['id_tugas'] ?>">
                                <input type="hidden" name="f_proyek" value="<?= $f_proyek ?>">
                                <input type="hidden" name="f_status" value="<?= e($f_status) ?>">
                                <button type="submit" class="btn btn-danger btn-sm"><i class="fa-solid fa-trash"></i> Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php guru_footer(); ?>