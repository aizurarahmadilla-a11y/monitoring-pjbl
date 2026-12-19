<?php
require_once "../includes/siswa_layout.php";

$id_siswa = (int) $_SESSION['id_user'];

// Tugas milik kelompok siswa ini. Hanya tugas ini yang boleh diperbarui progresnya.
$stmt = $koneksi->prepare("
    SELECT t.id_tugas, t.judul_tugas, t.deskripsi, t.deadline, t.status,
           p.judul_proyek, k.nama_kelompok,
           (SELECT pr.persentase FROM progres pr WHERE pr.id_tugas = t.id_tugas
            ORDER BY pr.id_progres DESC LIMIT 1) AS persen
    FROM tugas t
    JOIN kelompok k ON k.id_kelompok = t.id_kelompok
    JOIN anggota_kelompok ak ON ak.id_kelompok = k.id_kelompok
    JOIN proyek p ON p.id_proyek = t.id_proyek
    WHERE ak.id_siswa = ?
    ORDER BY (t.status = 'selesai'), t.deadline IS NULL, t.deadline ASC, t.id_tugas DESC
");
$stmt->bind_param("i", $id_siswa);
$stmt->execute();
$daftar = [];
foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
    $daftar[(int) $row['id_tugas']] = $row;
}

$error = "";
$catatan_form = "";

// ---------- Simpan progres ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();

    $id_tugas = (int) ($_POST['id_tugas'] ?? 0);
    $persen   = filter_var($_POST['persentase'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 100]]);
    $catatan  = trim($_POST['catatan'] ?? '');
    $catatan_form = $catatan;

    if (!isset($daftar[$id_tugas])) {
        $error = "Tugas tidak ditemukan atau bukan milik kelompokmu.";
    } elseif ($persen === false) {
        $error = "Persentase progres harus berupa angka 0 sampai 100.";
    } elseif (mb_strlen($catatan) > 1000) {
        $error = "Catatan terlalu panjang (maksimal 1000 huruf).";
    } else {
        $status_baru = $persen >= 100 ? 'selesai' : ($persen > 0 ? 'dikerjakan' : 'belum');

        $koneksi->begin_transaction();
        try {
            $stmt = $koneksi->prepare("INSERT INTO progres (id_tugas, id_siswa, persentase, catatan) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("iiis", $id_tugas, $id_siswa, $persen, $catatan);
            $stmt->execute();

            $stmt = $koneksi->prepare("UPDATE tugas SET status = ? WHERE id_tugas = ?");
            $stmt->bind_param("si", $status_baru, $id_tugas);
            $stmt->execute();

            $koneksi->commit();
            flash_set('sukses', "Progres berhasil diperbarui menjadi " . $persen . "%.");
            ke_halaman("update_progres.php?id=" . $id_tugas);
        } catch (Throwable $ex) {
            $koneksi->rollback();
            $error = "Progres gagal disimpan. Silakan coba lagi.";
        }
    }
}

// Tugas yang dipilih
$id_pilih = (int) ($_GET['id'] ?? $_POST['id_tugas'] ?? 0);
if (!isset($daftar[$id_pilih])) {
    $id_pilih = $daftar ? array_key_first($daftar) : 0;
}
$pilih = $daftar[$id_pilih] ?? null;

// Riwayat update pada tugas yang dipilih
$riwayat = [];
if ($pilih) {
    $stmt = $koneksi->prepare("
        SELECT pr.persentase, pr.catatan, pr.tanggal_update, u.nama
        FROM progres pr
        JOIN users u ON u.id_user = pr.id_siswa
        WHERE pr.id_tugas = ?
        ORDER BY pr.id_progres DESC
        LIMIT 20
    ");
    $stmt->bind_param("i", $id_pilih);
    $stmt->execute();
    $riwayat = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

$persen_sekarang = $pilih ? tugas_persen($pilih['status'], $pilih['persen']) : 0;

siswa_header("Update Progres", "progres", "Update Progres");
?>

<h1 class="page-title">Update Progres</h1>
<p class="page-sub">Catat sejauh mana tugas kelompokmu sudah dikerjakan.</p>

<?php if ($error): ?>
    <div class="alert alert-error" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<?php if (!$pilih): ?>
    <section class="task-card">
        <div class="empty">
            <i class="fa-solid fa-chart-line"></i>
            <h3>Belum ada tugas untuk diperbarui</h3>
            <p>Tugas akan muncul di sini setelah guru memberikannya kepada kelompokmu.</p>
        </div>
    </section>
<?php else: ?>
<div class="split">

    <section class="task-card">
        <div class="task-header">
            <h2><i class="fa-solid fa-pen-to-square"></i> Perbarui progres</h2>
        </div>

        <div class="field">
            <label for="pilih_tugas">Pilih tugas</label>
            <select id="pilih_tugas" onchange="location.href='update_progres.php?id=' + this.value">
                <?php foreach ($daftar as $id => $t): ?>
                    <option value="<?= $id ?>" <?= $id === $id_pilih ? 'selected' : '' ?>>
                        <?= e($t['judul_tugas']) ?> (<?= e($t['judul_proyek']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="task-info">
            <h3><?= e($pilih['judul_tugas']) ?></h3>
            <div class="task-meta" style="margin-bottom:10px">
                <span><i class="fa-solid fa-folder-open"></i><?= e($pilih['judul_proyek']) ?></span>
                <span><i class="fa-solid fa-users"></i><?= e($pilih['nama_kelompok']) ?></span>
                <span><i class="fa-solid fa-calendar-day"></i>Deadline <?= e(tgl_indo($pilih['deadline'])) ?></span>
            </div>
            <p class="task-desc" style="margin-bottom:12px">
                <?= trim((string) $pilih['deskripsi']) !== '' ? nl2br(e($pilih['deskripsi'])) : '<span class="muted">Tidak ada deskripsi.</span>' ?>
            </p>
            <div style="margin-bottom:10px"><?= tugas_badge($pilih['status'], $pilih['deadline']) ?></div>
            <?= tugas_bar($persen_sekarang) ?>
        </div>

        <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="id_tugas" value="<?= $id_pilih ?>">

            <div class="form-grid">
                <div class="field full">
                    <label for="persentase">Progres pengerjaan (%)</label>
                    <div class="range-row">
                        <input type="range" id="slider" min="0" max="100" step="5" value="<?= $persen_sekarang ?>" aria-label="Geser progres">
                        <input type="number" id="persentase" name="persentase" min="0" max="100" required value="<?= $persen_sekarang ?>">
                    </div>
                    <span class="hint">Isi 100 jika tugas sudah selesai. Status tugas ikut berubah otomatis.</span>
                </div>
                <div class="field full">
                    <label for="catatan">Catatan (opsional)</label>
                    <textarea id="catatan" name="catatan" maxlength="1000" placeholder="Contoh: desain halaman login sudah selesai."><?= e($catatan_form) ?></textarea>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn"><i class="fa-solid fa-floppy-disk"></i> Simpan progres</button>
                <a href="tugas_saya.php" class="btn btn-ghost">Lihat semua tugas</a>
            </div>
        </form>
    </section>

    <section class="task-card">
        <div class="task-header">
            <h2><i class="fa-solid fa-clock-rotate-left"></i> Riwayat update</h2>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Oleh</th>
                        <th>Progres</th>
                        <th>Catatan</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$riwayat): ?>
                    <tr>
                        <td colspan="4">
                            <div class="empty">
                                <i class="fa-solid fa-chart-line"></i>
                                <h3>Belum ada update</h3>
                                <p>Update pertamamu akan tercatat di sini.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: foreach ($riwayat as $r): ?>
                    <tr>
                        <td><?= e(tgl_waktu_indo($r['tanggal_update'])) ?></td>
                        <td class="task-name"><?= e($r['nama']) ?></td>
                        <td><?= tugas_bar((int) $r['persentase']) ?></td>
                        <td><?= trim((string) $r['catatan']) !== '' ? nl2br(e($r['catatan'])) : '<span class="muted">-</span>' ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </section>

</div>

<script>
// Sinkronkan slider dan kolom angka
(function () {
    var slider = document.getElementById('slider');
    var angka  = document.getElementById('persentase');
    slider.addEventListener('input', function () { angka.value = slider.value; });
    angka.addEventListener('input', function () {
        var v = parseInt(angka.value, 10);
        if (!isNaN(v)) { slider.value = Math.max(0, Math.min(100, v)); }
    });
})();
</script>
<?php endif; ?>

<?php siswa_footer(); ?>