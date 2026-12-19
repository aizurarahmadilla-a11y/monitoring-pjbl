<?php
// Fungsi bantu yang dipakai bersama oleh halaman Guru dan Siswa.
// Dimuat oleh includes/guru_layout.php dan includes/siswa_layout.php.

date_default_timezone_set('Asia/Jakarta');

// e() sudah ada di includes/auth.php. Blok ini hanya pengaman agar tidak terjadi deklarasi ganda.
if (!function_exists('e')) {
    function e($teks)
    {
        return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
    }
}

/* ---------- Keamanan formulir (CSRF) ---------- */
function csrf_field(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

function csrf_cek(): void
{
    $kirim = $_POST['csrf'] ?? '';
    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $kirim)) {
        http_response_code(403);
        exit("Formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.");
    }
}

/* ---------- Pesan sekali tampil ---------- */
function flash_set(string $tipe, string $pesan): void
{
    $_SESSION['flash'] = ['tipe' => $tipe, 'pesan' => $pesan];
}

function flash_tampil(): string
{
    if (empty($_SESSION['flash'])) {
        return '';
    }
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    $kelas = $f['tipe'] === 'sukses' ? 'alert-sukses' : 'alert-error';
    return '<div class="alert ' . $kelas . '" role="status">' . e($f['pesan']) . '</div>';
}

/* ---------- Tanggal ---------- */
// null = kosong, false = tidak valid, string = tanggal Y-m-d yang benar
function tanggal_valid($teks)
{
    $teks = trim((string) $teks);
    if ($teks === '') {
        return null;
    }
    $d = DateTime::createFromFormat('Y-m-d', $teks);
    return ($d && $d->format('Y-m-d') === $teks) ? $teks : false;
}

function tgl_indo($teks): string
{
    if (!$teks) {
        return '-';
    }
    $t = strtotime($teks);
    return $t ? date('d/m/Y', $t) : '-';
}

function tgl_waktu_indo($teks): string
{
    if (!$teks) {
        return '-';
    }
    $t = strtotime($teks);
    return $t ? date('d/m/Y H:i', $t) : '-';
}

function ke_halaman(string $url): void
{
    header("Location: " . $url);
    exit;
}

/* ---------- Tampilan tugas (dipakai Guru dan Siswa) ---------- */
function tugas_terlambat($deadline, string $status): bool
{
    return !empty($deadline) && $status !== 'selesai' && $deadline < date('Y-m-d');
}

function tugas_persen(string $status, $persen): int
{
    if ($status === 'selesai') {
        return 100;
    }
    return max(0, min(100, (int) $persen));
}

function tugas_badge(string $status, $deadline = null): string
{
    $label = [
        'belum'      => 'Belum dikerjakan',
        'dikerjakan' => 'Dikerjakan',
        'selesai'    => 'Selesai',
    ][$status] ?? $status;

    $html = '<span class="status status-' . e($status) . '">' . e($label) . '</span>';
    if (tugas_terlambat($deadline, $status)) {
        $html .= ' <span class="status status-terlambat">Terlambat</span>';
    }
    return $html;
}

function tugas_bar(int $persen): string
{
    $persen = max(0, min(100, $persen));
    return '<div class="bar-wrap"><div class="bar"><span style="width:' . $persen . '%"></span></div>'
         . '<small>' . $persen . '%</small></div>';
}