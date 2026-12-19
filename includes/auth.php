<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function wajib_login(?string $roleWajib = null): void
{
    $baseUrl = '/monitoring-pjbl-main/monitoring-pjbl-main';

    if (empty($_SESSION['id_user']) || empty($_SESSION['role'])) {
        header("Location: {$baseUrl}/login.php");
        exit;
    }

    $roleUser = (string) $_SESSION['role'];

    if ($roleWajib !== null && $roleUser !== $roleWajib) {
        if ($roleUser === 'guru') {
            header("Location: {$baseUrl}/guru/dashboard.php");
            exit;
        }
        if ($roleUser === 'siswa') {
            header("Location: {$baseUrl}/siswa/dashboard.php");
            exit;
        }
        header("Location: {$baseUrl}/logout.php");
        exit;
    }
}