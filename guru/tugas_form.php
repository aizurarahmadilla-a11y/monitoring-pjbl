<?php
// Satu file untuk Tambah Tugas (tanpa ?id) dan Edit Tugas (dengan ?id=...)
require_once "../includes/guru_layout.php";

$id_guru      = (int) $_SESSION['id_user'];
$id_tugas     = (int) ($_GET['id'] ?? $_POST['id_tugas'] ?? 0);
$mode_edit    = $id_tugas > 0;
$status_boleh = ['belum' => 'Belum dikerjakan', 'dikerjakan' => 'Dikerjakan', 'selesai' => 'Selesai'];
$error        = "";

// Proyek milik guru ini
$stmt = $koneksi->prepare("SELECT id_proyek, judul_proyek FROM proyek WHERE id_guru = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $id_guru);
$stmt->execute();
$daftar_proyek  = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$id_proyek_sah  = array_map('intval', array_column($daftar_proyek, 'id_proyek'));

// Kelompok pada proyek milik guru ini
$stmt = $koneksi->prepare(
    "SELECT k.id_kelompok, k.id_proyek, k.nama_kelompok
     FROM kelompok k
     JOIN proyek p ON p.id_proyek = k.id_proyek
     WHERE p.id_guru = ?
     ORDER BY k.nama_kelompok"
);
$stmt->bind_param("i", $id_guru);
$stmt->execute();
$daftar_kelompok = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$kelompok_per_proyek = [];
foreach ($daftar_kelompok as $k) {
    $kelompok_per_proyek[(int) $k['id_proyek']][] = (int) $k['id_kelompok'];
}

// Nilai awal formulir
$proyek_awal = (int) ($_GET['proyek'] ?? 0);
if (!in_array($proyek_awal, $id_proyek_sah, true)) {
    $proyek_awal = count($id_proyek_sah) === 1 ? $id_proyek_sah[0] : 0;
}
$form = [
    'id_proyek'   => $proyek_awal,
    'id_kelompok' => '',
    'judul'       => '',
    'deskripsi'   => '',
    'deadline'    => '',
    'status'      => 'belum',
];

// Mode edit: tugas harus berada pada proyek milik guru ini
if ($mode_edit) {
    $stmt = $koneksi->prepare(
        "SELECT t.*
         FROM tugas t
         JOIN proyek p ON p.id_proyek = t.id_proyek
         WHERE t.id_tugas = ? AND p.id_guru = ?"
    );
    $stmt->bind_param("ii", $id_tugas, $id_guru);
    $stmt->execute();
    $tugas = $stmt->get_result()->fetch_assoc();

    if (!$tugas) {
        flash_set('error', "Tugas tidak ditemukan.");
        ke_halaman("tugas.php");
    }

    $form = [
        'id_proyek'   => (int) $tugas['id_proyek'],
        'id_kelompok' => (string) ($tugas['id_kelompok'] ?? ''),
        'judul'       => $tugas['judul_tugas'],
        'deskripsi'   => (string) $tugas['deskripsi'],
        'deadline'    => (string) $tugas['deadline'],
        'status'      => $tugas['status'],
    ];
}

// ---------- Simpan ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();

    $form = [
        'id_proyek'   => (int) ($_POST['id_proyek'] ?? 0),
        'id_kelompok' => trim((string) ($_POST['id_kelompok'] ?? '')),
        'judul'       => trim($_POST['judul'] ?? ''),
        'deskripsi'   => trim($_POST['deskripsi'] ?? ''),
        'deadline'    => trim($_POST['deadline'] ?? ''),
        'status'      => $_POST['status'] ?? '',
    ];

    $deadline = tanggal_valid($form['deadline']);
    $ids_kel  = $kelompok_per_proyek[$form['id_proyek']] ?? [];

    // Tentukan kelompok tujuan (harus milik proyek yang dipilih)
    $target = [];
    if (!$mode_edit && $form['id_kelompok'] === 'semua') {
        $target = $ids_kel;
    } elseif (ctype_digit($form['id_kelompok']) && in_array((int) $form['id_kelompok'], $ids_kel, true)) {
        $target = [(int) $form['id_kelompok']];
    }

    if (!in_array($form['id_proyek'], $id_proyek_sah, true)) {
        $error = "Pilih proyek yang tersedia.";
    } elseif (!$ids_kel) {
        $error = "Proyek ini belum punya kelompok. Buat kelompok dulu di halaman detail proyek.";
    } elseif (!$target) {
        $error = "Pilih kelompok untuk tugas ini.";
    } elseif ($form['judul'] === '' || mb_strlen($form['judul']) > 150) {
        $error = "Judul tugas wajib diisi (maksimal 150 huruf).";
    } elseif (mb_strlen($form['deskripsi']) > 2000) {
        $error = "Deskripsi terlalu panjang (maksimal 2000 huruf).";
    } elseif ($deadline === null) {
        $error = "Deadline pengumpulan wajib diisi.";
    } elseif ($deadline === false) {
        $error = "Format deadline tidak valid.";
    } elseif (!array_key_exists($form['status'], $status_boleh)) {
        $error = "Status tugas tidak valid.";
    } else {
        if ($mode_edit) {
            $idk = $target[0];
            $stmt = $koneksi->prepare(
                "UPDATE tugas
                 SET id_proyek = ?, id_kelompok = ?, judul_tugas = ?, deskripsi = ?, deadline = ?, status = ?
                 WHERE id_tugas = ?"
            );
            $stmt->bind_param(
                "iissssi",
                $form['id_proyek'], $idk, $form['judul'], $form['deskripsi'], $deadline, $form['status'], $id_tugas
            );
            $stmt->execute();
            flash_set('sukses', "Tugas berhasil diperbarui.");
        } else {
            $stmt = $koneksi->prepare(
                "INSERT INTO tugas (id_proyek, id_kelompok, judul_tugas, deskripsi, deadline, status)
                 VALUES (?, ?, ?, ?, ?, ?)"
            );
            foreach ($target as $idk) {
                $stmt->bind_param(
                    "iissss",
                    $form['id_proyek'], $idk, $form['judul'], $form['deskripsi'], $deadline, $form['status']
                );
                $stmt->execute();
            }
            flash_set('sukses', count($target) > 1
                ? "Tugas berhasil dibuat untuk " . count($target) . " kelompok."
                : "Tugas berhasil ditambahkan.");
        }
        ke_halaman("tugas.php?proyek=" . $form['id_proyek']);
    }
}

guru_header($mode_edit ? "Edit Tugas" : "Tambah Tugas", "tugas", "Tugas / " . ($mode_edit ? "Edit" : "Tambah"));
?>

<a href="tugas.php" class="back-link"><i class="fa-solid fa-arrow-left"></i> Kembali ke daftar tugas</a>

<?php if ($error): ?>
    <div class="alert alert-error" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<section class="task-card">
    <div class="task-header">
        <h2>
            <i class="fa-solid <?= $mode_edit ? 'fa-pen' : 'fa-plus' ?>"></i>
            <?= $mode_edit ? 'Edit tugas' : 'Tambah tugas baru' ?>
        </h2>
    </div>

    <?php if (!$daftar_proyek): ?>
        <div class="empty">
            <i class="fa-solid fa-folder-open"></i>
            <h3>Belum ada proyek</h3>
            <p>Tugas harus berada di dalam sebuah proyek. Buat proyek dulu, lalu bentuk kelompoknya.</p>
            <p style="margin-top:14px"><a href="proyek.php" class="btn btn-sm">Buat proyek</a></p>
        </div>
    <?php else: ?>
    <form method="POST">
        <?= csrf_field() ?>
        <?php if ($mode_edit): ?>
            <input type="hidden" name="id_tugas" value="<?= $id_tugas ?>">
        <?php endif; ?>

        <div class="form-grid">
            <div class="field">
                <label for="id_proyek">Proyek</label>
                <select id="id_proyek" name="id_proyek" required>
                    <option value="">Pilih proyek</option>
                    <?php foreach ($daftar_proyek as $p): ?>
                        <option value="<?= (int) $p['id_proyek'] ?>" <?= $form['id_proyek'] === (int) $p['id_proyek'] ? 'selected' : '' ?>>
                            <?= e($p['judul_proyek']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label for="id_kelompok">Kelompok</label>
                <select id="id_kelompok" name="id_kelompok" required>
                    <option value="">Pilih kelompok</option>
                    <?php if (!$mode_edit): ?>
                        <option value="semua" <?= $form['id_kelompok'] === 'semua' ? 'selected' : '' ?>>Semua kelompok pada proyek ini</option>
                    <?php endif; ?>
                    <?php foreach ($daftar_kelompok as $k): ?>
                        <option value="<?= (int) $k['id_kelompok'] ?>"
                                data-proyek="<?= (int) $k['id_proyek'] ?>"
                                <?= (string) $k['id_kelompok'] === (string) $form['id_kelompok'] ? 'selected' : '' ?>>
                            <?= e($k['nama_kelompok']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <span class="hint">Daftar kelompok menyesuaikan proyek yang dipilih.</span>
            </div>

            <div class="field full">
                <label for="judul">Judul tugas</label>
                <input type="text" id="judul" name="judul" maxlength="150" required value="<?= e($form['judul']) ?>">
            </div>

            <div class="field full">
                <label for="deskripsi">Deskripsi tugas</label>
                <textarea id="deskripsi" name="deskripsi" maxlength="2000" placeholder="Jelaskan apa yang harus dikerjakan kelompok."><?= e($form['deskripsi']) ?></textarea>
            </div>

            <div class="field">
                <label for="deadline">Deadline pengumpulan</label>
                <input type="date" id="deadline" name="deadline" required value="<?= e($form['deadline']) ?>">
            </div>

            <div class="field">
                <label for="status">Status tugas</label>
                <select id="status" name="status" required>
                    <?php foreach ($status_boleh as $nilai => $label): ?>
                        <option value="<?= e($nilai) ?>" <?= $form['status'] === $nilai ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn"><i class="fa-solid fa-floppy-disk"></i> <?= $mode_edit ? 'Simpan perubahan' : 'Simpan tugas' ?></button>
            <a href="tugas.php" class="btn btn-ghost">Batal</a>
        </div>
    </form>

    <script>
    // Tampilkan hanya kelompok yang berada pada proyek terpilih
    (function () {
        var proyek = document.getElementById('id_proyek');
        var kelompok = document.getElementById('id_kelompok');

        function saring() {
            var pid = proyek.value;
            Array.prototype.forEach.call(kelompok.options, function (o) {
                if (o.value === '') { return; }
                var cocok = (o.value === 'semua') ? pid !== '' : o.getAttribute('data-proyek') === pid;
                o.disabled = !cocok;
                o.hidden = !cocok;
            });
            var terpilih = kelompok.options[kelompok.selectedIndex];
            if (terpilih && terpilih.disabled) { kelompok.value = ''; }
        }

        proyek.addEventListener('change', saring);
        saring();
    })();
    </script>
    <?php endif; ?>
</section>

<?php guru_footer(); ?>