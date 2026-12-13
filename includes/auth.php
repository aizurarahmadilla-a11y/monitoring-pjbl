<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function wajib_login(string $role): void
{
    if (!isset($_SESSION['id_user'])) {
        header("Location: ../login.php");
        exit;
    }
    if ($_SESSION['role'] !== $role) {
        header("Location: ../" . $_SESSION['role'] . "/dashboard.php");
        exit;
    }
}

function e($teks): string
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

// Pesan sekali tampil (setelah simpan/hapus)
function set_pesan(string $teks, string $jenis = 'sukses'): void
{
    $_SESSION['pesan'] = ['teks' => $teks, 'jenis' => $jenis];
}

function tampilkan_pesan(): void
{
    if (!empty($_SESSION['pesan'])) {
        $p = $_SESSION['pesan'];
        unset($_SESSION['pesan']);
        echo '<div class="alert alert-' . e($p['jenis']) . '" role="status">' . e($p['teks']) . '</div>';
    }
}