<?php
session_start();
require_once "config/koneksi.php";

if (isset($_SESSION['id_user'])) {
    header("Location: " . $_SESSION['role'] . "/dashboard.php");
    exit;
}

$error = "";

if (isset($_POST['daftar'])) {
    $nama     = trim($_POST['nama'] ?? '');
    $email    = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $ulang    = $_POST['password_ulang'] ?? '';

    if ($nama === '' || strlen($nama) > 100) {
        $error = "Nama wajib diisi (maksimal 100 huruf).";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
        $error = "Alamat email tidak valid.";
    } elseif (strlen($password) < 6) {
        $error = "Password minimal 6 karakter.";
    } elseif ($password !== $ulang) {
        $error = "Konfirmasi password tidak sama.";
    } else {
        $cek = $koneksi->prepare("SELECT 1 FROM users WHERE email = ? OR username = ? LIMIT 1");
        $cek->bind_param("ss", $email, $email);
        $cek->execute();

        if ($cek->get_result()->num_rows > 0) {
            $error = "Email ini sudah terdaftar. Silakan masuk.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $role = 'siswa'; // pendaftaran sendiri selalu menjadi siswa
            $stmt = $koneksi->prepare(
                "INSERT INTO users (nama, username, email, password, role) VALUES (?, ?, ?, ?, ?)"
            );
            $stmt->bind_param("sssss", $nama, $email, $email, $hash, $role);
            $stmt->execute();

            header("Location: login.php?daftar=berhasil");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar - Monitoring PjBL</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="halaman-login">

<main class="login-container">
    <h1>Buat akun</h1>
    <p class="sub">Daftar sebagai siswa dengan email aktifmu.</p>

    <?php if ($error): ?>
        <div class="alert alert-error" role="alert"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form action="" method="POST">
        <label for="nama">Nama lengkap</label>
        <input type="text" id="nama" name="nama" maxlength="100" required
               value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>">

        <label for="email">Email</label>
        <input type="email" id="email" name="email" maxlength="100" required
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">

        <label for="password">Password (minimal 6 karakter)</label>
        <input type="password" id="password" name="password" minlength="6" required>

        <label for="password_ulang">Ulangi password</label>
        <input type="password" id="password_ulang" name="password_ulang" minlength="6" required>

        <button type="submit" name="daftar">Daftar</button>
    </form>

    <p class="tautan-bawah">Sudah punya akun? <a href="login.php">Masuk</a></p>
</main>

</body>
</html>