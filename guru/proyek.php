
<?php
require_once "../includes/guru_layout.php";

$id_guru = (int) $_SESSION['id_user'];
$status_boleh = ['draft', 'berjalan', 'selesai'];

$form = [
    'judul' => '',
    'id_matkul' => '',
    'deskripsi' => '',
    'tujuan' => '',
    'mulai' => '',
    'deadline' => '',
    'status' => 'draft'
];

$error = "";

// Ambil daftar mata kuliah
$hasil_matkul = $koneksi->query(
    "SELECT id_matkul, nama_matkul
     FROM mata_kuliah
     ORDER BY nama_matkul ASC"
);

$daftar_matkul = $hasil_matkul->fetch_all(MYSQLI_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah') {
        $form = [
            'judul' => trim($_POST['judul'] ?? ''),
            'id_matkul' => trim($_POST['id_matkul'] ?? ''),
            'deskripsi' => trim($_POST['deskripsi'] ?? ''),
            'tujuan' => trim($_POST['tujuan'] ?? ''),
            'mulai' => trim($_POST['mulai'] ?? ''),
            'deadline' => trim($_POST['deadline'] ?? ''),
            'status' => $_POST['status'] ?? 'draft'
        ];

        $mulai = tanggal_valid($form['mulai']);
        $deadline = tanggal_valid($form['deadline']);
        $id_matkul = (int) $form['id_matkul'];

        if ($form['judul'] === '' || mb_strlen($form['judul']) > 150) {
            $error = "Judul proyek wajib diisi (maksimal 150 huruf).";

        } elseif ($id_matkul <= 0) {
            $error = "Silakan pilih mata kuliah.";

        } elseif ($mulai === false || $deadline === false) {
            $error = "Format tanggal tidak valid.";

        } elseif ($mulai && $deadline && $deadline < $mulai) {
            $error = "Deadline tidak boleh lebih awal dari tanggal mulai.";

        } elseif (!in_array($form['status'], $status_boleh, true)) {
            $error = "Status proyek tidak valid.";

        } else {
            // Pastikan mata kuliah tersedia
            $cek = $koneksi->prepare(
                "SELECT id_matkul FROM mata_kuliah WHERE id_matkul = ?"
            );
            $cek->bind_param("i", $id_matkul);
            $cek->execute();

            if (!$cek->get_result()->num_rows) {
                $error = "Mata kuliah tidak ditemukan.";
            } else {
                $stmt = $koneksi->prepare(
                    "INSERT INTO proyek
                    (id_guru, id_matkul, judul_proyek, deskripsi,
                     tujuan, tanggal_mulai, deadline, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                );

                $stmt->bind_param(
                    "iissssss",
                    $id_guru,
                    $id_matkul,
                    $form['judul'],
                    $form['deskripsi'],
                    $form['tujuan'],
                    $mulai,
                    $deadline,
                    $form['status']
                );

                $stmt->execute();
                $id_baru = $koneksi->insert_id;

                flash_set(
                    'sukses',
                    "Proyek berhasil dibuat. Sekarang bentuk kelompok dan tambahkan tugas."
                );

                ke_halaman("proyek_detail.php?id=" . $id_baru);
            }
        }

    } elseif ($aksi === 'hapus') {
        $id = (int) ($_POST['id_proyek'] ?? 0);

        $stmt = $koneksi->prepare(
            "DELETE FROM proyek WHERE id_proyek = ? AND id_guru = ?"
        );

        $stmt->bind_param("ii", $id, $id_guru);
        $stmt->execute();

        flash_set(
            $stmt->affected_rows > 0 ? 'sukses' : 'error',
            $stmt->affected_rows > 0
                ? "Proyek dihapus."
                : "Proyek tidak ditemukan."
        );

        ke_halaman("proyek.php");
    }
}

// Ambil daftar proyek beserta mata kuliah
$stmt = $koneksi->prepare(
    "SELECT
        p.id_proyek,
        p.judul_proyek,
        p.deadline,
        p.status,
        m.nama_matkul,
        (SELECT COUNT(*) FROM kelompok k
         WHERE k.id_proyek = p.id_proyek) AS jml_kelompok,
        (SELECT COUNT(*) FROM tugas t
         WHERE t.id_proyek = p.id_proyek) AS jml_tugas
     FROM proyek p
     LEFT JOIN mata_kuliah m ON m.id_matkul = p.id_matkul
     WHERE p.id_guru = ?
     ORDER BY p.created_at DESC"
);

$stmt->bind_param("i", $id_guru);
$stmt->execute();

$daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

guru_header("Proyek", "proyek", "Proyek");
?>

<?php if ($error): ?>
    <div class="alert alert-error" role="alert">
        <?= e($error) ?>
    </div>
<?php endif; ?>

<section class="task-card">
    <div class="task-header">
        <h2><i class="fa-solid fa-folder-open"></i> Proyek saya</h2>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Proyek</th>
                    <th>Mata Kuliah</th>
                    <th>Kelompok</th>
                    <th>Tugas</th>
                    <th>Deadline</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
            <?php if (!$daftar): ?>
                <tr>
                    <td colspan="7">
                        <div class="empty">
                            <i class="fa-solid fa-folder-open"></i>
                            <h3>Belum ada proyek</h3>
                            <p>Isi formulir di bawah untuk membuat proyek pertamamu.</p>
                        </div>
                    </td>
                </tr>
            <?php else: foreach ($daftar as $p): ?>
                <tr>
                    <td class="task-name">
                        <a href="proyek_detail.php?id=<?= (int) $p['id_proyek'] ?>">
                            <?= e($p['judul_proyek']) ?>
                        </a>
                    </td>

                    <td><?= e($p['nama_matkul'] ?? '-') ?></td>
                    <td><?= (int) $p['jml_kelompok'] ?></td>
                    <td><?= (int) $p['jml_tugas'] ?></td>
                    <td><?= e(tgl_indo($p['deadline'])) ?></td>

                    <td>
                        <span class="status status-<?= e($p['status']) ?>">
                            <?= e($p['status']) ?>
                        </span>
                    </td>

                    <td>
                        <div class="aksi">
                            <a class="btn btn-ghost btn-sm"
                               href="proyek_detail.php?id=<?= (int) $p['id_proyek'] ?>">
                                Kelola
                            </a>

                            <form method="POST"
                                  onsubmit="return confirm('Hapus proyek ini beserta kelompok dan tugasnya?');">
                                <?= csrf_field() ?>

                                <input type="hidden" name="aksi" value="hapus">
                                <input type="hidden" name="id_proyek"
                                       value="<?= (int) $p['id_proyek'] ?>">

                                <button type="submit" class="btn btn-danger btn-sm">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="task-card">
    <div class="task-header">
        <h2><i class="fa-solid fa-plus"></i> Buat proyek baru</h2>
    </div>

    <form method="POST">
        <?= csrf_field() ?>

        <input type="hidden" name="aksi" value="tambah">

        <div class="form-grid">

            <div class="field full">
                <label for="judul">Judul proyek</label>
                <input type="text" id="judul" name="judul"
                       maxlength="150" required
                       value="<?= e($form['judul']) ?>">
            </div>

            <div class="field full">
                <label for="id_matkul">Mata kuliah</label>

                <select id="id_matkul" name="id_matkul" required>
                    <option value="">-- Pilih Mata Kuliah --</option>

                    <?php foreach ($daftar_matkul as $m): ?>
                        <option value="<?= (int) $m['id_matkul'] ?>"
                            <?= (string) $form['id_matkul'] === (string) $m['id_matkul']
                                ? 'selected' : '' ?>>
                            <?= e($m['nama_matkul']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field full">
                <label for="deskripsi">Deskripsi</label>
                <textarea id="deskripsi" name="deskripsi"><?= e($form['deskripsi']) ?></textarea>
            </div>

            <div class="field full">
                <label for="tujuan">Tujuan pembelajaran</label>
                <textarea id="tujuan" name="tujuan"><?= e($form['tujuan']) ?></textarea>
            </div>

            <div class="field">
                <label for="mulai">Tanggal mulai</label>
                <input type="date" id="mulai" name="mulai"
                       value="<?= e($form['mulai']) ?>">
            </div>

            <div class="field">
                <label for="deadline">Deadline</label>
                <input type="date" id="deadline" name="deadline"
                       value="<?= e($form['deadline']) ?>">
            </div>

            <div class="field">
                <label for="status">Status</label>

                <select id="status" name="status">
                    <?php foreach ($status_boleh as $s): ?>
                        <option value="<?= e($s) ?>"
                            <?= $form['status'] === $s ? 'selected' : '' ?>>
                            <?= e(ucfirst($s)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

        </div>

        <div class="form-actions">
            <button type="submit" class="btn">
                Simpan proyek
            </button>
        </div>
    </form>
</section>

<?php guru_footer(); ?>
