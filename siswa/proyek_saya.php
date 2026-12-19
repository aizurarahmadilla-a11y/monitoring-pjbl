
<?php
require_once "../includes/siswa_layout.php";

$id_siswa = (int) $_SESSION['id_user'];

// ============================================
// DAFTAR PROYEK YANG BERKAITAN DENGAN SISWA
// ============================================

$sql = "
    SELECT
        p.id_proyek,
        p.judul_proyek,
        p.deskripsi,
        p.tujuan,
        p.tanggal_mulai,
        p.deadline,
        p.status,
        mk.nama_matkul,

        (
            SELECT COUNT(*)
            FROM tugas t
            WHERE t.id_proyek = p.id_proyek
            AND (
                (
                    t.jenis_pengerjaan = 'individu'
                    AND t.id_siswa = ?
                )
                OR
                (
                    t.jenis_pengerjaan = 'kelompok'
                    AND EXISTS (
                        SELECT 1
                        FROM anggota_kelompok ak2
                        WHERE ak2.id_kelompok = t.id_kelompok
                        AND ak2.id_siswa = ?
                    )
                )
            )
        ) AS total_tugas

    FROM proyek p

    LEFT JOIN mata_kuliah mk
        ON mk.id_matkul = p.id_matkul

    WHERE
        EXISTS (
            SELECT 1
            FROM kelompok k
            JOIN anggota_kelompok ak
                ON ak.id_kelompok = k.id_kelompok
            WHERE k.id_proyek = p.id_proyek
            AND ak.id_siswa = ?
        )

        OR EXISTS (
            SELECT 1
            FROM tugas t
            WHERE t.id_proyek = p.id_proyek
            AND (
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
            )
        )

    ORDER BY p.created_at DESC
";

$stmt = $koneksi->prepare($sql);

if (!$stmt) {
    die("Query proyek gagal: " . $koneksi->error);
}

$stmt->bind_param(
    "iiiii",
    $id_siswa,
    $id_siswa,
    $id_siswa,
    $id_siswa,
    $id_siswa
);

$stmt->execute();

$proyek = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// ============================================
// HEADER
// ============================================

siswa_header("Proyek Saya", "proyek", "Proyek Saya");
?>

<div class="section-heading">
    <h2>Proyek Pembelajaran</h2>
    <small>Daftar proyek yang diberikan kepada kamu</small>
</div>

<?php if (empty($proyek)): ?>

    <section class="task-card">
        <div class="empty">
            <i class="fa-solid fa-diagram-project"></i>

            <h3>Belum ada proyek</h3>

            <p>
                Belum ada proyek yang diberikan kepada kamu.
                Proyek akan muncul setelah guru mengatur kelompok
                atau memberikan tugas kepadamu.
            </p>
        </div>
    </section>

<?php else: ?>

    <div class="stats">

        <?php foreach ($proyek as $p): ?>

            <section class="task-card">

                <div class="task-header">
                    <h2>
                        <i class="fa-solid fa-diagram-project"></i>
                        <?= e($p['judul_proyek']) ?>
                    </h2>

                    <?= tugas_badge($p['status'], $p['deadline']) ?>
                </div>

                <p>
                    <strong>Mata Kuliah:</strong>
                    <?= e($p['nama_matkul'] ?? 'Belum ditentukan') ?>
                </p>

                <p>
                    <strong>Deskripsi:</strong><br>
                    <?= nl2br(e($p['deskripsi'] ?? '-')) ?>
                </p>

                <p>
                    <strong>Tujuan:</strong><br>
                    <?= nl2br(e($p['tujuan'] ?? '-')) ?>
                </p>

                <p>
                    <strong>Tanggal Mulai:</strong>
                    <?= e(tgl_indo($p['tanggal_mulai'])) ?>
                </p>

                <p>
                    <strong>Deadline:</strong>
                    <?= e(tgl_indo($p['deadline'])) ?>
                </p>

                <p>
                    <strong>Jumlah Tugas:</strong>
                    <?= (int) $p['total_tugas'] ?> tugas
                </p>

            </section>

        <?php endforeach; ?>

    </div>

<?php endif; ?>

<?php siswa_footer(); ?>
