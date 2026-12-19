<?php
require_once "../includes/guru_layout.php";

$id_guru   = (int) $_SESSION['id_user'];
$id_proyek = (int) ($_GET['id'] ?? $_POST['id_proyek'] ?? 0);
$status_proyek = ['draft', 'berjalan', 'selesai'];

// Proyek harus milik guru yang sedang login
$stmt = $koneksi->prepare("SELECT * FROM proyek WHERE id_proyek = ? AND id_guru = ?");
$stmt->bind_param("ii", $id_proyek, $id_guru);
$stmt->execute();
$proyek = $stmt->get_result()->fetch_assoc();

if (!$proyek) {
    flash_set('error', "Proyek tidak ditemukan.");
    ke_halaman("proyek.php");
}

$balik = "proyek_detail.php?id=" . $id_proyek;

// ---------- Proses formulir ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'ubah_status') {
        $baru = $_POST['status'] ?? '';
        if (in_array($baru, $status_proyek, true)) {
            $stmt = $koneksi->prepare("UPDATE proyek SET status = ? WHERE id_proyek = ?");
            $stmt->bind_param("si", $baru, $id_proyek);
            $stmt->execute();
            flash_set('sukses', "Status proyek diperbarui.");
        }

    } elseif ($aksi === 'tambah_kelompok') {
        $nama = trim($_POST['nama_kelompok'] ?? '');
        if ($nama === '' || mb_strlen($nama) > 100) {
            flash_set('error', "Nama kelompok wajib diisi (maksimal 100 huruf).");
        } else {
            $stmt = $koneksi->prepare("INSERT INTO kelompok (id_proyek, nama_kelompok) VALUES (?, ?)");
            $stmt->bind_param("is", $id_proyek, $nama);
            $stmt->execute();
            flash_set('sukses', "Kelompok \"$nama\" dibuat.");
        }

    } elseif ($aksi === 'hapus_kelompok') {
        $idk = (int) ($_POST['id_kelompok'] ?? 0);
        $stmt = $koneksi->prepare("DELETE FROM kelompok WHERE id_kelompok = ? AND id_proyek = ?");
        $stmt->bind_param("ii", $idk, $id_proyek);
        $stmt->execute();
        flash_set('sukses', "Kelompok dihapus. Tugasnya tetap ada, tetapi belum punya kelompok.");

    } elseif ($aksi === 'tambah_anggota') {
        $idk = (int) ($_POST['id_kelompok'] ?? 0);
        $ids = (int) ($_POST['id_siswa'] ?? 0);

        $cek = $koneksi->prepare("SELECT 1 FROM kelompok WHERE id_kelompok = ? AND id_proyek = ?");
        $cek->bind_param("ii", $idk, $id_proyek);
        $cek->execute();
        $kelompok_sah = $cek->get_result()->num_rows > 0;

        $cek = $koneksi->prepare("SELECT 1 FROM users WHERE id_user = ? AND role = 'siswa'");
        $cek->bind_param("i", $ids);
        $cek->execute();
        $siswa_sah = $cek->get_result()->num_rows > 0;

        $cek = $koneksi->prepare(
            "SELECT 1 FROM anggota_kelompok ak
             JOIN kelompok k ON k.id_kelompok = ak.id_kelompok
             WHERE k.id_proyek = ? AND ak.id_siswa = ?"
        );
        $cek->bind_param("ii", $id_proyek, $ids);
        $cek->execute();
        $sudah_masuk = $cek->get_result()->num_rows > 0;

        if (!$kelompok_sah || !$siswa_sah) {
            flash_set('error', "Kelompok atau siswa tidak valid.");
        } elseif ($sudah_masuk) {
            flash_set('error', "Siswa itu sudah ada di kelompok lain pada proyek ini.");
        } else {
            $stmt = $koneksi->prepare("INSERT INTO anggota_kelompok (id_kelompok, id_siswa) VALUES (?, ?)");
            $stmt->bind_param("ii", $idk, $ids);
            $stmt->execute();
            flash_set('sukses', "Anggota ditambahkan.");
        }

    } elseif ($aksi === 'hapus_anggota') {
        $ida = (int) ($_POST['id_anggota'] ?? 0);
        $stmt = $koneksi->prepare(
            "DELETE ak FROM anggota_kelompok ak
             JOIN kelompok k ON k.id_kelompok = ak.id_kelompok
             WHERE ak.id_anggota = ? AND k.id_proyek = ?"
        );
        $stmt->bind_param("ii", $ida, $id_proyek);
        $stmt->execute();
        flash_set('sukses', "Anggota dikeluarkan dari kelompok.");

    } elseif ($aksi === 'tambah_tugas') {
        $judul     = trim($_POST['judul_tugas'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? '');
        $deadline  = tanggal_valid($_POST['deadline'] ?? '');
        $pilih     = $_POST['id_kelompok'] ?? '';

        // Daftar kelompok milik proyek ini
        $stmt = $koneksi->prepare("SELECT id_kelompok FROM kelompok WHERE id_proyek = ?");
        $stmt->bind_param("i", $id_proyek);
        $stmt->execute();
        $id_kelompok_sah = array_map('intval', array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'id_kelompok'));

        $target = [];
        if ($pilih === 'semua') {
            $target = $id_kelompok_sah;
        } elseif (in_array((int) $pilih, $id_kelompok_sah, true)) {
            $target = [(int) $pilih];
        }

        if ($judul === '' || mb_strlen($judul) > 150) {
            flash_set('error', "Judul tugas wajib diisi (maksimal 150 huruf).");
        } elseif ($deadline === false) {
            flash_set('error', "Format deadline tidak valid.");
        } elseif (!$target) {
            flash_set('error', "Pilih kelompok untuk tugas ini. Buat kelompok dulu jika belum ada.");
        } else {
            $stmt = $koneksi->prepare(
                "INSERT INTO tugas
                (id_proyek, id_kelompok, judul_tugas, deskripsi, deadline, status, jenis_pengerjaan)
                VALUES (?, ?, ?, ?, ?, 'belum', 'kelompok')"
                );

            foreach ($target as $idk) {
                $stmt->bind_param("iisss", $id_proyek, $idk, $judul, $deskripsi, $deadline);
                $stmt->execute();
            }
            flash_set('sukses', count($target) > 1
                ? "Tugas dibuat untuk " . count($target) . " kelompok."
                : "Tugas berhasil ditambahkan.");
        }

    } elseif ($aksi === 'hapus_tugas') {
        $idt = (int) ($_POST['id_tugas'] ?? 0);
        $stmt = $koneksi->prepare("DELETE FROM tugas WHERE id_tugas = ? AND id_proyek = ?");
        $stmt->bind_param("ii", $idt, $id_proyek);
        $stmt->execute();
        flash_set('sukses', "Tugas dihapus.");
    }

    ke_halaman($balik);
}

// ---------- Data untuk tampilan ----------
$stmt = $koneksi->prepare("SELECT id_kelompok, nama_kelompok FROM kelompok WHERE id_proyek = ? ORDER BY nama_kelompok");
$stmt->bind_param("i", $id_proyek);
$stmt->execute();
$kelompok = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$stmt = $koneksi->prepare(
    "SELECT ak.id_anggota, ak.id_kelompok, u.nama
     FROM anggota_kelompok ak
     JOIN kelompok k ON k.id_kelompok = ak.id_kelompok
     JOIN users u ON u.id_user = ak.id_siswa
     WHERE k.id_proyek = ?
     ORDER BY u.nama"
);
$stmt->bind_param("i", $id_proyek);
$stmt->execute();
$anggota = [];
foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $a) {
    $anggota[$a['id_kelompok']][] = $a;
}

// Siswa yang belum masuk kelompok mana pun di proyek ini
$stmt = $koneksi->prepare(
    "SELECT id_user, nama, username FROM users
     WHERE role = 'siswa'
       AND id_user NOT IN (
            SELECT ak.id_siswa FROM anggota_kelompok ak
            JOIN kelompok k ON k.id_kelompok = ak.id_kelompok
            WHERE k.id_proyek = ?)
     ORDER BY nama"
);
$stmt->bind_param("i", $id_proyek);
$stmt->execute();
$siswa_bebas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$stmt = $koneksi->prepare(
    "SELECT t.id_tugas, t.judul_tugas, t.deadline, t.status, k.nama_kelompok
     FROM tugas t
     LEFT JOIN kelompok k ON k.id_kelompok = t.id_kelompok
     WHERE t.id_proyek = ?
     ORDER BY t.deadline IS NULL, t.deadline ASC, t.id_tugas DESC"
);
$stmt->bind_param("i", $id_proyek);
$stmt->execute();
$tugas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

guru_header($proyek['judul_proyek'], "proyek", "Proyek / Detail");
?>

<a href="proyek.php" class="back-link"><i class="fa-solid fa-arrow-left"></i> Kembali ke daftar proyek</a>

<!-- Info proyek -->
<section class="task-card">
    <div class="task-header">
        <h2><i class="fa-solid fa-folder-open"></i> <?= e($proyek['judul_proyek']) ?></h2>
        <form method="POST" class="inline-form">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="ubah_status">
            <input type="hidden" name="id_proyek" value="<?= $id_proyek ?>">
            <select name="status" aria-label="Status proyek">
                <?php foreach ($status_proyek as $s): ?>
                    <option value="<?= e($s) ?>" <?= $proyek['status'] === $s ? 'selected' : '' ?>><?= e(ucfirst($s)) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-ghost btn-sm">Simpan status</button>
        </form>
    </div>

    <dl class="info-grid">
        <div><dt>Tanggal mulai</dt><dd><?= e(tgl_indo($proyek['tanggal_mulai'])) ?></dd></div>
        <div><dt>Deadline</dt><dd><?= e(tgl_indo($proyek['deadline'])) ?></dd></div>
        <div><dt>Status</dt><dd><span class="status status-<?= e($proyek['status']) ?>"><?= e($proyek['status']) ?></span></dd></div>
    </dl>

    <?php if (trim((string) $proyek['deskripsi']) !== ''): ?>
        <p class="info-text"><strong>Deskripsi.</strong> <?= nl2br(e($proyek['deskripsi'])) ?></p>
    <?php endif; ?>
    <?php if (trim((string) $proyek['tujuan']) !== ''): ?>
        <p class="info-text"><strong>Tujuan.</strong> <?= nl2br(e($proyek['tujuan'])) ?></p>
    <?php endif; ?>
</section>

<!-- Kelompok -->
<section class="task-card">
    <div class="task-header">
        <h2><i class="fa-solid fa-users"></i> Kelompok dan anggota</h2>
    </div>

    <?php if (!$kelompok): ?>
        <div class="empty">
            <i class="fa-solid fa-users"></i>
            <h3>Belum ada kelompok</h3>
            <p>Buat kelompok pertama di bawah, lalu masukkan siswa ke dalamnya.</p>
        </div>
    <?php else: ?>
        <div class="group-grid">
        <?php foreach ($kelompok as $k): $anggota_k = $anggota[$k['id_kelompok']] ?? []; ?>
            <div class="group-card">
                <div class="group-head">
                    <h3><?= e($k['nama_kelompok']) ?></h3>
                    <form method="POST" onsubmit="return confirm('Hapus kelompok ini?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="aksi" value="hapus_kelompok">
                        <input type="hidden" name="id_proyek" value="<?= $id_proyek ?>">
                        <input type="hidden" name="id_kelompok" value="<?= (int) $k['id_kelompok'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                    </form>
                </div>

                <?php if (!$anggota_k): ?>
                    <p class="muted" style="margin-bottom:14px">Belum ada anggota.</p>
                <?php else: ?>
                    <ul class="member-list">
                    <?php foreach ($anggota_k as $a): ?>
                        <li>
                            <span><?= e($a['nama']) ?></span>
                            <form method="POST">
                                <?= csrf_field() ?>
                                <input type="hidden" name="aksi" value="hapus_anggota">
                                <input type="hidden" name="id_proyek" value="<?= $id_proyek ?>">
                                <input type="hidden" name="id_anggota" value="<?= (int) $a['id_anggota'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Keluarkan</button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <?php if ($siswa_bebas): ?>
                    <form method="POST" class="inline-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="aksi" value="tambah_anggota">
                        <input type="hidden" name="id_proyek" value="<?= $id_proyek ?>">
                        <input type="hidden" name="id_kelompok" value="<?= (int) $k['id_kelompok'] ?>">
                        <select name="id_siswa" required aria-label="Pilih siswa">
                            <option value="">Pilih siswa</option>
                            <?php foreach ($siswa_bebas as $s): ?>
                                <option value="<?= (int) $s['id_user'] ?>"><?= e($s['nama']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-ghost btn-sm">Tambah anggota</button>
                    </form>
                <?php else: ?>
                    <p class="muted">Semua siswa sudah masuk kelompok.</p>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST" class="inline-form">
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="tambah_kelompok">
        <input type="hidden" name="id_proyek" value="<?= $id_proyek ?>">
        <input type="text" name="nama_kelompok" maxlength="100" placeholder="Nama kelompok baru" required aria-label="Nama kelompok baru">
        <button type="submit" class="btn btn-sm">Buat kelompok</button>
    </form>
</section>

<!-- Tugas -->
<section class="task-card">
    <div class="task-header">
        <h2><i class="fa-solid fa-list-check"></i> Tugas proyek</h2>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Tugas</th>
                    <th>Kelompok</th>
                    <th>Deadline</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$tugas): ?>
                <tr>
                    <td colspan="5">
                        <div class="empty">
                            <i class="fa-solid fa-list-check"></i>
                            <h3>Belum ada tugas</h3>
                            <p>Tambahkan tugas lewat formulir di bawah. Siswa akan melihatnya di dashboard mereka.</p>
                        </div>
                    </td>
                </tr>
            <?php else: foreach ($tugas as $t): ?>
                <tr>
                    <td class="task-name"><?= e($t['judul_tugas']) ?></td>
                    <td><?= e($t['nama_kelompok'] ?? '-') ?></td>
                    <td><?= e(tgl_indo($t['deadline'])) ?></td>
                    <td><span class="status status-<?= e($t['status']) ?>"><?= e($t['status']) ?></span></td>
                    <td>
                        <form method="POST" onsubmit="return confirm('Hapus tugas ini?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="aksi" value="hapus_tugas">
                            <input type="hidden" name="id_proyek" value="<?= $id_proyek ?>">
                            <input type="hidden" name="id_tugas" value="<?= (int) $t['id_tugas'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <hr class="divider">

    <h3 style="font-size:15px;margin-bottom:16px">Tambah tugas</h3>
    <?php if (!$kelompok): ?>
        <p class="muted">Buat kelompok dulu supaya tugas bisa diberikan.</p>
    <?php else: ?>
        <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="tambah_tugas">
            <input type="hidden" name="id_proyek" value="<?= $id_proyek ?>">

            <div class="form-grid">
                <div class="field full">
                    <label for="judul_tugas">Judul tugas</label>
                    <input type="text" id="judul_tugas" name="judul_tugas" maxlength="150" required>
                </div>
                <div class="field full">
                    <label for="deskripsi_tugas">Deskripsi</label>
                    <textarea id="deskripsi_tugas" name="deskripsi"></textarea>
                </div>
                <div class="field">
                    <label for="id_kelompok">Untuk kelompok</label>
                    <select id="id_kelompok" name="id_kelompok" required>
                        <option value="">Pilih kelompok</option>
                        <option value="semua">Semua kelompok</option>
                        <?php foreach ($kelompok as $k): ?>
                            <option value="<?= (int) $k['id_kelompok'] ?>"><?= e($k['nama_kelompok']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="deadline_tugas">Deadline</label>
                    <input type="date" id="deadline_tugas" name="deadline">
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn">Simpan tugas</button>
            </div>
        </form>
    <?php endif; ?>
</section>

<?php guru_footer(); ?>