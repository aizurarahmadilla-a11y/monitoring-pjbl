
<?php
require_once "../includes/siswa_layout.php";

$id_siswa = (int) $_SESSION['id_user'];

// ============================================
// RINGKASAN TUGAS SISWA
// Tugas individu + tugas kelompok
// ============================================

$sql_ringkas = "
    SELECT COUNT(*) AS total,
           COALESCE(SUM(t.status = 'selesai'), 0) AS selesai,
           COALESCE(SUM(t.status = 'dikerjakan'), 0) AS dikerjakan,
           COALESCE(SUM(t.status = 'belum'), 0) AS belum
    FROM tugas t
    WHERE
        (
            t.jenis_pengerjaan = 'individu'
            AND t.id_siswa = ?
        )
        OR
        (
            t.jenis_pengerjaan = 'kelompok'
            AND EXISTS (
                SELECT 1
                FROM anggota_kelompok ak
                WHERE ak.id_kelompok = t.id_kelompok
                AND ak.id_siswa = ?
            )
        )
";
$stmt = $koneksi->prepare($sql_ringkas);

if (!$stmt) {
    die("Query Ringkasan Gagal: " . $koneksi->error);
}

$stmt->bind_param("ii", $id_siswa, $id_siswa);
$stmt->execute();

$ringkas = $stmt->get_result()->fetch_assoc();


// ============================================
// DAFTAR TUGAS SISWA
// Individu + Kelompok
// ============================================

$sql_tugas = "
    SELECT
        t.id_tugas,
        t.judul_tugas,
        t.deskripsi,
        t.deadline,
        t.status,
        t.jenis_pengerjaan,

        p.judul_proyek,

        COALESCE(k.nama_kelompok, 'Individu')
            AS nama_kelompok,

        (
            SELECT pr.persentase
            FROM progres pr
            WHERE pr.id_tugas = t.id_tugas
            AND pr.id_siswa = ?
            ORDER BY pr.tanggal_update DESC
            LIMIT 1
        ) AS persen

    FROM tugas t

    JOIN proyek p
        ON p.id_proyek = t.id_proyek

    LEFT JOIN kelompok k
        ON k.id_kelompok = t.id_kelompok

    WHERE
        (
            t.jenis_pengerjaan = 'individu'
            AND t.id_siswa = ?
        )
        OR
        (
            t.jenis_pengerjaan = 'kelompok'
            AND EXISTS (
                SELECT 1
                FROM anggota_kelompok ak
                WHERE ak.id_kelompok = t.id_kelompok
                AND ak.id_siswa = ?
            )
        )

    ORDER BY
        (t.status = 'selesai') ASC,
        t.deadline IS NULL ASC,
        t.deadline ASC,
        t.id_tugas DESC

    LIMIT 8
";

$stmt = $koneksi->prepare($sql_tugas);
$stmt->bind_param("iii", $id_siswa, $id_siswa, $id_siswa);
$stmt->execute();

$tugas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);


// ============================================
// HEADER DASHBOARD
// ============================================

siswa_header("Dashboard Siswa", "dashboard", "Siswa");
?>

<section class="welcome">
    <h1>
        Halo, <?= e($_SESSION['nama'] ?? 'Siswa') ?>!
        &#128075;
    </h1>

    <p>
        Selamat datang di Sistem Monitoring Proyek Pembelajaran.
        Yuk, pantau perkembangan proyekmu hari ini!
    </p>

    <i class="fa-solid fa-graduation-cap welcome-icon"></i>
</section>

<div class="section-heading">
    <h2>Ringkasan Aktivitas</h2>
    <small>Statistik tugas kamu</small>
</div>

<div class="stats">

    <div class="stat-card">
        <div class="stat-icon blue">
            <i class="fa-solid fa-folder-open"></i>
        </div>

        <div>
            <div class="stat-number">
                <?= (int) $ringkas['total'] ?>
            </div>

            <div class="stat-label">
                Total Tugas
            </div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon green">
            <i class="fa-solid fa-circle-check"></i>
        </div>

        <div>
            <div class="stat-number">
                <?= (int) $ringkas['selesai'] ?>
            </div>

            <div class="stat-label">
                Tugas Selesai
            </div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon purple">
            <i class="fa-solid fa-clock"></i>
        </div>

        <div>
            <div class="stat-number">
                <?= (int) $ringkas['dikerjakan'] ?>
            </div>

            <div class="stat-label">
                Tugas Berlangsung
            </div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon orange">
            <i class="fa-solid fa-hourglass-start"></i>
        </div>

        <div>
            <div class="stat-number">
                <?= (int) $ringkas['belum'] ?>
            </div>

            <div class="stat-label">
                Belum Dimulai
            </div>
        </div>
    </div>

</div>

<section class="task-card">

    <div class="task-header">
        <h2>
            <i class="fa-solid fa-list-check"></i>
            Tugas Kamu
        </h2>

        <a href="update_progres.php" class="btn">
            Update Progres
            <i class="fa-solid fa-arrow-right"></i>
        </a>
    </div>

    <div class="table-wrap">

        <table>
            <thead>
                <tr>
                    <th>Tugas</th>
                    <th>Proyek</th>
                    <th>Jenis Pengerjaan</th>
                    <th>Kelompok / Penerima</th>
                    <th>Deadline</th>
                    <th>Progres</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>

            <?php if (!$tugas): ?>

                <tr>
                    <td colspan="7">

                        <div class="empty">
                            <i class="fa-solid fa-folder-open"></i>

                            <h3>Belum ada tugas</h3>

                            <p>
                                Tugas akan muncul di sini setelah guru
                                memberikan tugas kepada kamu atau kelompokmu.
                                Pastikan kamu sudah terdaftar pada kelompok
                                yang sesuai.
                            </p>
                        </div>

                    </td>
                </tr>

            <?php else: ?>

                <?php foreach ($tugas as $t): ?>

                    <tr>

                        <td class="task-name">
                            <a href="update_progres.php?id=<?= (int) $t['id_tugas'] ?>">
                                <?= e($t['judul_tugas']) ?>
                            </a>
                        </td>

                        <td>
                            <?= e($t['judul_proyek']) ?>
                        </td>

                        <td>
                            <?= e(ucfirst($t['jenis_pengerjaan'])) ?>
                        </td>

                        <td>
                            <?= e($t['nama_kelompok']) ?>
                        </td>

                        <td>
                            <?= e(tgl_indo($t['deadline'])) ?>
                        </td>

                        <td>
                            <?= tugas_bar(
                                tugas_persen(
                                    $t['status'],
                                    $t['persen']
                                )
                            ) ?>
                        </td>

                        <td>
                            <?= tugas_badge(
                                $t['status'],
                                $t['deadline']
                            ) ?>
                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php endif; ?>

            </tbody>
        </table>

    </div>

</section>

<?php siswa_footer(); ?>
