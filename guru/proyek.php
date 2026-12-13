<?php
require_once "../config/koneksi.php";
require_once "../includes/auth.php";
wajib_login('guru');

$id_guru = (int) $_SESSION['id_user'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah') {
        $judul     = trim($_POST['judul_proyek'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? '');
        $tujuan    = trim($_POST['tujuan'] ?? '');
        $mulai     = $_POST['tanggal_mulai'] ?: null;
        $deadline  = $_POST['deadline'] ?: null;
        $status    = $_POST['status'] ?? 'draft';

        if ($judul === '') {
            set_pesan("Judul proyek wajib diisi.", "error");
        } elseif (!in_array($status, ['draft', 'berjalan', 'selesai'], true)) {
            set_pesan("Status tidak valid.", "error");
        } else {
            $stmt = $koneksi->prepare(
                "INSERT INTO proyek (id_guru, judul_proyek, deskripsi, tujuan, tanggal_mulai, deadline, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->bind_param("issssss", $id_guru, $judul, $deskripsi, $tujuan, $mulai, $deadline, $status);
            $stmt->execute();
            set_pesan("Proyek berhasil ditambahkan.");
        }
    }

    if ($aksi === 'hapus') {
        $id = (int) ($_POST['id_proyek'] ?? 0);
        $stmt = $koneksi->prepare("DELETE FROM proyek WHERE id_proyek = ? AND id_guru = ?");
        $stmt->bind_param("ii", $id, $id_guru);
        $stmt->execute();
        set_pesan("Proyek dihapus.");
    }

    header("Location: proyek.php");
    exit;
}

$stmt = $koneksi->prepare(
    "SELECT id_proyek, judul_proyek, tanggal_mulai, deadline, status
     FROM proyek WHERE id_guru = ? ORDER BY created_at DESC"
);
$stmt->bind_param("i", $id_guru);
$stmt->execute();
$proyek = $stmt->get_result();

$judul_halaman = "Proyek";
include "../includes/header.php";
?>
<h1>Proyek</h1>
<?php tampilkan_pesan(); ?>

<section class="kartu">
    <h2>Tambah proyek</h2>
    <form method="POST">
        <input type="hidden" name="aksi" value="tambah">

        <label for="judul_proyek">Judul proyek</label>
        <input type="text" id="judul_proyek" name="judul_proyek" maxlength="150" required>

        <label for="deskripsi">Deskripsi</label>
        <textarea id="deskripsi" name="deskripsi" rows="3"></textarea>

        <label for="tujuan">Tujuan pembelajaran</label>
        <textarea id="tujuan" name="tujuan" rows="2"></textarea>

        <div class="baris">
            <div>
                <label for="tanggal_mulai">Tanggal mulai</label>
                <input type="date" id="tanggal_mulai" name="tanggal_mulai">
            </div>
            <div>
                <label for="deadline">Deadline</label>
                <input type="date" id="deadline" name="deadline">
            </div>
            <div>
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="draft">Draft</option>
                    <option value="berjalan">Berjalan</option>
                    <option value="selesai">Selesai</option>
                </select>
            </div>
        </div>

        <button type="submit">Simpan proyek</button>
    </form>
</section>

<h2>Daftar proyek</h2>
<table>
    <thead>
        <tr><th>Judul</th><th>Mulai</th><th>Deadline</th><th>Status</th><th>Aksi</th></tr>
    </thead>
    <tbody>
    <?php if ($proyek->num_rows === 0): ?>
        <tr><td colspan="5">Belum ada proyek. Isi form di atas untuk membuat yang pertama.</td></tr>
    <?php endif; ?>
    <?php while ($p = $proyek->fetch_assoc()): ?>
        <tr>
            <td><?= e($p['judul_proyek']) ?></td>
            <td><?= e($p['tanggal_mulai'] ?? '-') ?></td>
            <td><?= e($p['deadline'] ?? '-') ?></td>
            <td><span class="badge badge-<?= e($p['status']) ?>"><?= e($p['status']) ?></span></td>
            <td>
                <form method="POST" onsubmit="return confirm('Hapus proyek ini beserta kelompok dan tugasnya?');">
                    <input type="hidden" name="aksi" value="hapus">
                    <input type="hidden" name="id_proyek" value="<?= (int) $p['id_proyek'] ?>">
                    <button type="submit" class="btn-kecil btn-bahaya">Hapus</button>
                </form>
            </td>
        </tr>
    <?php endwhile; ?>
    </tbody>
</table>
<?php include "../includes/footer.php"; ?>