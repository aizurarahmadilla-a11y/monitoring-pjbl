
<?php
require_once "../includes/siswa_layout.php";

$id_siswa = (int) $_SESSION['id_user'];

$filter = $_GET['status'] ?? 'semua';

if (!in_array($filter, ['semua', 'belum', 'dikerjakan', 'selesai'], true)) {
    $filter = 'semua';
}

// Mengambil tugas individu dan tugas kelompok milik siswa
$stmt = $koneksi->prepare("
    SELECT
        t.id_tugas,
        t.judul_tugas,
        t.deskripsi,
        t.deadline,
        t.status,
        t.jenis_pengerjaan,
        p.judul_proyek,
        COALESCE(k.nama_kelompok, 'Individu') AS nama_kelompok,

        (
            SELECT pr.persentase
            FROM progres pr
            WHERE pr.id_tugas = t.id_tugas
              AND pr.id_siswa = ?
            ORDER BY pr.id_progres DESC
            LIMIT 1
        ) AS persen

    FROM tugas t

    JOIN proyek p
        ON p.id_proyek = t.id_proyek

    LEFT JOIN kelompok k
        ON k.id_kelompok = t.id_kelompok

    WHERE
        (
            t.id_siswa = ?
            AND t.id_kelompok IS NULL
        )
        OR
        (
            t.id_kelompok IS NOT NULL
            AND EXISTS (
                SELECT 1
                FROM anggota_kelompok ak
                WHERE ak.id_kelompok = t.id_kelompok
                  AND ak.id_siswa = ?
            )
        )

    ORDER BY
        (t.status = 'selesai'),
        t.deadline IS NULL,
        t.deadline ASC,
        t.id_tugas DESC
");

$stmt->bind_param("iii", $id_siswa, $id_siswa, $id_siswa);
$stmt->execute();

$semua = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Menghitung jumlah tugas berdasarkan status
$hitung = [
    'semua' => count($semua),
    'belum' => 0,
    'dikerjakan' => 0,
    'selesai' => 0
];

foreach ($semua as $t) {
    if (isset($hitung[$t['status']])) {
        $hitung[$t['status']]++;
    }
}

// Filter tugas
$tampil = $filter === 'semua'
    ? $semua
    : array_values(array_filter(
        $semua,
        fn($t) => $t['status'] === $filter
    ));

$tab = [
    'semua'      => 'Semua',
    'belum'      => 'Belum dikerjakan',
    'dikerjakan' => 'Dikerjakan',
    'selesai'    => 'Selesai',
];

siswa_header("Tugas Saya", "tugas", "Tugas Saya");
?>

<h1 class="page-title">Tugas Saya</h1>
<p class="page-sub">Tugas individu dan kelompok yang diberikan oleh guru.</p>

<div class="notice">
    <i class="fa-solid fa-circle-info"></i>
    Tugas dibuat oleh guru. Kamu dapat melihat detailnya dan memperbarui progres pengerjaan.
</div>

<div class="tabs">
    <?php foreach ($tab as $kunci => $label): ?>
        <a class="tab <?= $filter === $kunci ? 'active' : '' ?>"
           href="tugas_saya.php?status=<?= e($kunci) ?>">
            <?= e($label) ?> (<?= (int) $hitung[$kunci] ?>)
        </a>
    <?php endforeach; ?>
</div>

<?php if (!$tampil): ?>

    <section class="task-card">
        <div class="empty">
            <i class="fa-solid fa-folder-open"></i>

            <h3>
                <?= $semua
                    ? 'Tidak ada tugas pada kategori ini'
                    : 'Belum ada tugas' ?>
            </h3>

            <p>
                <?php if ($semua): ?>
                    Coba pilih kategori lain di atas.
                <?php else: ?>
                    Tugas akan muncul di sini setelah guru memberikannya
                    kepada kamu atau kelompokmu.
                <?php endif; ?>
            </p>
        </div>
    </section>

<?php else: ?>

    <div class="task-grid">

    <?php foreach ($tampil as $t):

        $kelas = $t['status'] === 'selesai'
            ? 'is-selesai'
            : (
                tugas_terlambat($t['deadline'], $t['status'])
                    ? 'is-terlambat'
                    : ''
            );

    ?>

        <article class="task-item <?= $kelas ?>">

            <div class="task-item-head">
                <h3><?= e($t['judul_tugas']) ?></h3>

                <div>
                    <?= tugas_badge($t['status'], $t['deadline']) ?>
                </div>
            </div>

            <div class="task-meta">

                <span>
                    <i class="fa-solid fa-folder-open"></i>
                    <?= e($t['judul_proyek']) ?>
                </span>

                <span>
                    <?php if ($t['id_kelompok'] ?? null): ?>
                        <i class="fa-solid fa-users"></i>
                    <?php else: ?>
                        <i class="fa-solid fa-user"></i>
                    <?php endif; ?>

                    <?= e($t['nama_kelompok']) ?>
                </span>

                <span>
                    <i class="fa-solid fa-calendar-day"></i>
                    Deadline <?= e(tgl_indo($t['deadline'])) ?>
                </span>

            </div>

            <p class="task-desc">
                <?= trim((string) $t['deskripsi']) !== ''
                    ? nl2br(e($t['deskripsi']))
                    : '<span class="muted">Tidak ada deskripsi.</span>' ?>
            </p>

            <div class="task-foot">

                <?= tugas_bar(
                    tugas_persen($t['status'], $t['persen'])
                ) ?>

                <a class="btn btn-block"
                   href="update_progres.php?id=<?= (int) $t['id_tugas'] ?>">

                    <i class="fa-solid fa-chart-line"></i>
                    Update progres

                </a>

            </div>

        </article>

    <?php endforeach; ?>

    </div>

<?php endif; ?>

<?php siswa_footer(); ?>
