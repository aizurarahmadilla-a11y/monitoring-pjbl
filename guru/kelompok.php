<?php
require_once "../config/koneksi.php";
require_once "../includes/auth.php";
wajib_login('guru');

$id_guru   = (int) $_SESSION['id_user'];
$id_proyek = (int) ($_GET['id'] ?? 0);

// Fungsi bantu: apakah query ini menghasilkan minimal satu baris?
function ada(mysqli $db, string $sql, string $tipe, ...$param): bool
{
    $s = $db->prepare($sql);
    $s->bind_param($tipe, ...$param);
    $s->execute();
    return $s->get_result()->num_rows > 0;
}

// Proyek harus milik guru yang sedang login
$stmt = $koneksi->prepare("SELECT id_proyek, judul_proyek FROM proyek WHERE id_proyek = ? AND id_guru = ?");
$stmt->bind_param("ii", $id_proyek, $id_guru);
$stmt->execute();
$proyek = $stmt->get_result()->fetch_assoc();

if (!$proyek) {
    set_pesan("Proyek tidak ditemukan.", "error");
    header("Location: proyek.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah_kelompok') {
        $nama = trim($_POST['nama_kelompok'] ?? '');
        if ($nama === '' || strlen($nama) > 100) {
            set_pesan("Nama kelompok wajib diisi (maksimal 100 huruf).", "error");
        } else {
            $s = $koneksi->prepare("INSERT INTO kelompok (id_proyek, nama_kelompok) VALUES (?, ?)");
            $s->bind_param("is", $id_proyek, $nama);
            $s->execute();
            set_pesan("Kelompok ditambahkan.");
        }
    }

    if ($aksi === 'hapus_kelompok') {
        $idk = (int) ($_POST['id_kelompok'] ?? 0);
        $s = $koneksi->prepare("DELETE FROM tugas WHERE id_kelompok = ? AND id_proyek = ?");
        $s->bind_param("ii", $idk, $id_proyek);
        $s->execute();
        $s = $koneksi->prepare("DELETE FROM kelompok WHERE id_kelompok = ? AND id_proyek = ?");
        $s->bind_param("ii", $idk, $id_proyek);
        $s->execute();
        set_pesan("Kelompok beserta tugasnya dihapus.");
    }

    if ($aksi === 'tambah_anggota') {
        $idk = (int) ($_POST['id_kelompok'] ?? 0);
        $ids = (int) ($_POST['id_siswa'] ?? 0);

        if (!ada($koneksi, "SELECT 1 FROM kelompok WHERE id_kelompok = ? AND id_proyek = ?", "ii", $idk, $id_proyek)) {
            set_pesan("Kelompok tidak ditemukan.", "error");
        } elseif (!ada($koneksi, "SELECT 1 FROM users WHERE id_user = ? AND role = 'siswa'", "i", $ids)) {
            set_pesan("Siswa tidak ditemukan.", "error");
        } elseif (ada($koneksi,
            "SELECT 1 FROM anggota_kelompok ak JOIN kelompok k ON k.id_kelompok = ak.id_kelompok
             WHERE ak.id_siswa = ? AND k.id_proyek = ?", "ii", $ids, $id_proyek)) {
            set_pesan("Siswa ini sudah masuk kelompok lain di proyek ini.", "error");
        } else {
            $s = $koneksi->prepare("INSERT INTO anggota_kelompok (id_kelompok, id_siswa) VALUES (?, ?)");
            $s->bind_param("ii", $idk, $ids);
            $s->execute();
            set_pesan("Anggota ditambahkan.");
        }
    }

    if ($aksi === 'hapus_anggota') {
        $ida = (int) ($_POST['id_anggota'] ?? 0);
        $s = $koneksi->prepare(
            "DELETE ak FROM anggota_kelompok ak
             JOIN kelompok k ON k.id_kelompok = ak.id_kelompok
             WHERE ak.id_anggota = ? AND k.id_proyek = ?"
        );
        $s->bind_param("ii", $ida, $id_proyek);
        $s->execute();
        set_pesan("Anggota dikeluarkan dari kelompok.");
    }

    if ($aksi === 'tambah_tugas') {
        $judul    = trim($_POST['judul_tugas'] ?? '');
        $desk     = trim($_POST['deskripsi'] ?? '');
        $deadline = ($_POST['deadline'] ?? '') ?: null;
        $target   = (int) ($_POST['id_kelompok'] ?? 0); // 0 = semua kelompok

        if ($judul === '' || strlen($judul) > 150) {
            set_pesan("Judul tugas wajib diisi (maksimal 150 huruf).", "error");
        } else {
            if ($target === 0) {
                $s = $koneksi->prepare("SELECT id_kelompok FROM kelompok WHERE id_proyek = ?");
                $s->bind_param("i", $id_proyek);
                $s->execute();
                $daftar = array_column($s->get_result()->fetch_all(MYSQLI_ASSOC), 'id_kelompok');
            } elseif (ada($koneksi, "SELECT 1 FROM kelompok WHERE id_kelompok = ? AND id_proyek = ?", "ii", $target, $id_proyek)) {
                $daftar = [$target];
            } else {
                $daftar = [];
            }

            if (!$daftar) {
                set_pesan("Belum ada kelompok untuk diberi tugas.", "error");
            } else {
                $s = $koneksi->prepare(
                    "INSERT INTO tugas (id_proyek, id_kelompok, judul_tugas, deskripsi, deadline) VALUES (?, ?, ?, ?, ?)"
                );
                foreach ($daftar as $idk) {
                    $s->bind_param("iisss", $id_proyek, $idk, $judul, $desk, $deadline);
                    $s->execute();
                }
                set_pesan("Tugas dibuat untuk " . count($daftar) . " kelompok.");
            }
        }
    }

    if ($aksi === 'hapus_tugas') {
        $idt = (int) ($_POST['id_tugas'] ?? 0);
        $s = $koneksi->prepare("DELETE FROM tugas WHERE id_tugas = ? AND id_proyek = ?");
        $s->bind_param("ii", $idt, $id_proyek);
        $s->execute();
        set_pesan("Tugas dihapus.");
    }

    header("Location: kelompok.php?id=" . $id_proyek);
    exit;
}

// ---- Data untuk ditampilkan ----
$s = $koneksi->prepare("SELECT id_kelompok, nama_kelompok FROM kelompok WHERE id_proyek = ? ORDER BY id_kelompok");
$s->bind_param("i", $id_proyek);
$s->execute();
$kelompok = $s->get_result()->fetch_all(MYSQLI_ASSOC);

// Siswa yang belum punya kelompok di proyek ini
$s = $koneksi->prepare(
    "SELECT id_user, nama, email, username FROM users
     WHERE role = 'siswa' AND id_user NOT IN (
        SELECT ak.id_siswa FROM anggota_kelompok ak
        JOIN kelompok k ON k.id_kelompok = ak.id_kelompok WHERE k.id_proyek = ?)
     ORDER BY nama"
);
$s->bind_param("i", $id_proyek);
$s->execute();
$siswa_bebas = $s->get_result()->fetch_all(MYSQLI_ASSOC);

$q_anggota = $koneksi->prepare(
    "SELECT ak.id_anggota, u.nama FROM anggota_kelompok ak
     JOIN users u ON u.id_user = ak.id_siswa WHERE ak.id_kelompok = ? ORDER BY u.nama"
);
$q_tugas = $koneksi->prepare(
    "SELECT t.id_tugas, t.judul_tugas, t.deadline, t.status,
            (SELECT pr.persentase FROM progres pr WHERE pr.id_tugas = t.id_tugas
             ORDER BY pr.id_progres DESC LIMIT 1) AS persen
     FROM tugas t WHERE t.id_kelompok = ? ORDER BY t.deadline, t.id_tugas"
);

$judul_halaman = "Kelola Proyek";
include "../includes/header.php";
?>
<a class="tautan-kembali" href="proyek.php">&larr; Semua proyek</a>
<h1><?= e($proyek['judul_proyek']) ?></h1>
<?php tampilkan_pesan(); ?>

<section class="kartu">
    <h2>Tambah kelompok</h2>
    <form method="POST">
        <input type="hidden" name="aksi" value="tambah_kelompok">
        <label for="nama_kelompok">Nama kelompok</label>
        <input type="text" id="nama_kelompok" name="nama_kelompok" maxlength="100" required placeholder="Contoh: Kelompok 1">
        <button type="submit">Tambah kelompok</button>
    </form>
</section>

<?php if (!$kelompok): ?>
    <p>Belum ada kelompok. Buat kelompok pertama di atas, lalu masukkan siswanya.</p>
<?php endif; ?>

<?php foreach ($kelompok as $k):
    $q_anggota->bind_param("i", $k['id_kelompok']);
    $q_anggota->execute();
    $anggota = $q_anggota->get_result()->fetch_all(MYSQLI_ASSOC);

    $q_tugas->bind_param("i", $k['id_kelompok']);
    $q_tugas->execute();
    $tugas = $q_tugas->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<section class="kartu">
    <div class="kartu-judul">
        <h2><?= e($k['nama_kelompok']) ?></h2>
        <form method="POST" onsubmit="return confirm('Hapus kelompok ini beserta semua tugasnya?');">
            <input type="hidden" name="aksi" value="hapus_kelompok">
            <input type="hidden" name="id_kelompok" value="<?= (int) $k['id_kelompok'] ?>">
            <button type="submit" class="btn-kecil btn-bahaya">Hapus kelompok</button>
        </form>
    </div>

    <h3>Anggota</h3>
    <?php if (!$anggota): ?><p class="meta">Belum ada anggota.</p><?php endif; ?>
    <ul class="daftar-anggota">
    <?php foreach ($anggota as $a): ?>
        <li>
            <span><?= e($a['nama']) ?></span>
            <form method="POST">
                <input type="hidden" name="aksi" value="hapus_anggota">
                <input type="hidden" name="id_anggota" value="<?= (int) $a['id_anggota'] ?>">
                <button type="submit" class="btn-kecil btn-bahaya">Keluarkan</button>
            </form>
        </li>
    <?php endforeach; ?>
    </ul>

    <?php if ($siswa_bebas): ?>
    <form method="POST" class="baris">
        <input type="hidden" name="aksi" value="tambah_anggota">
        <input type="hidden" name="id_kelompok" value="<?= (int) $k['id_kelompok'] ?>">
        <div>
            <label for="siswa<?= (int) $k['id_kelompok'] ?>">Tambah anggota</label>
            <select id="siswa<?= (int) $k['id_kelompok'] ?>" name="id_siswa" required>
                <option value="">Pilih siswa</option>
                <?php foreach ($siswa_bebas as $sb): ?>
                    <option value="<?= (int) $sb['id_user'] ?>"><?= e($sb['nama']) ?> (<?= e($sb['email'] ?? $sb['username']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div><button type="submit" class="btn-kecil">Tambahkan</button></div>
    </form>
    <?php else: ?>
        <p class="meta">Semua siswa yang terdaftar sudah punya kelompok di proyek ini.</p>
    <?php endif; ?>

    <h3>Tugas</h3>
    <?php if (!$tugas): ?>
        <p class="meta">Belum ada tugas untuk kelompok ini.</p>
    <?php else: ?>
    <table>
        <thead><tr><th>Tugas</th><th>Deadline</th><th>Progres</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($tugas as $t): ?>
            <tr>
                <td><?= e($t['judul_tugas']) ?></td>
                <td><?= e($t['deadline'] ?? '-') ?></td>
                <td><?= (int) ($t['persen'] ?? 0) ?>%</td>
                <td><span class="badge badge-<?= e($t['status']) ?>"><?= e($t['status']) ?></span></td>
                <td>
                    <form method="POST" onsubmit="return confirm('Hapus tugas ini?');">
                        <input type="hidden" name="aksi" value="hapus_tugas">
                        <input type="hidden" name="id_tugas" value="<?= (int) $t['id_tugas'] ?>">
                        <button type="submit" class="btn-kecil btn-bahaya">Hapus</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</section>
<?php endforeach; ?>

<?php if ($kelompok): ?>
<section class="kartu">
    <h2>Buat tugas</h2>
    <form method="POST">
        <input type="hidden" name="aksi" value="tambah_tugas">

        <label for="judul_tugas">Judul tugas</label>
        <input type="text" id="judul_tugas" name="judul_tugas" maxlength="150" required>

        <label for="deskripsi">Penjelasan</label>
        <textarea id="deskripsi" name="deskripsi" rows="3"></textarea>

        <div class="baris">
            <div>
                <label for="deadline">Deadline</label>
                <input type="date" id="deadline" name="deadline">
            </div>
            <div>
                <label for="target">Untuk</label>
                <select id="target" name="id_kelompok">
                    <option value="0">Semua kelompok</option>
                    <?php foreach ($kelompok as $k): ?>
                        <option value="<?= (int) $k['id_kelompok'] ?>"><?= e($k['nama_kelompok']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <button type="submit">Buat tugas</button>
    </form>
</section>
<?php endif; ?>
<?php include "../includes/footer.php"; ?>