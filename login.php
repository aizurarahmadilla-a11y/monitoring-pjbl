<?php
session_start();
require_once "config/koneksi.php";

if (isset($_SESSION['id_user'])) {
    header("Location: " . $_SESSION['role'] . "/dashboard.php");
    exit;
}

$error = "";

if (isset($_POST['login'])) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role     = $_POST['role'] ?? '';

    if (!in_array($role, ['guru', 'siswa'], true)) {
        $error = "Pilih role terlebih dahulu.";
    } else {
        $stmt = $koneksi->prepare(
            "SELECT id_user, id_kelas, nama, username, password, role
             FROM users WHERE username = ? AND role = ? LIMIT 1"
        );
        $stmt->bind_param("ss", $username, $role);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['id_user']  = $user['id_user'];
            $_SESSION['id_kelas'] = $user['id_kelas'];
            $_SESSION['nama']     = $user['nama'];
            $_SESSION['role']     = $user['role'];

            header("Location: " . $user['role'] . "/dashboard.php");
            exit;
        }
        $error = "Username, password, atau role tidak cocok.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Monitoring PjBL</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="halaman-login">

<main class="login-container">
    <h1>Monitoring PjBL</h1>
    <p class="sub">Pantau proyek, tugas, dan progres belajar kelompok.</p>

    <?php if ($error): ?>
        <div class="alert alert-error" role="alert"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form action="" method="POST">
        <label for="username">Username</label>
        <input type="text" id="username" name="username" required
               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">

        <label for="password">Password</label>
        <input type="password" id="password" name="password" required>

        <label for="role">Masuk sebagai</label>
        <select id="role" name="role" required>
            <option value="">Pilih role</option>
            <option value="guru"  <?= ($_POST['role'] ?? '') === 'guru'  ? 'selected' : '' ?>>Guru</option>
            <option value="siswa" <?= ($_POST['role'] ?? '') === 'siswa' ? 'selected' : '' ?>>Siswa</option>
        </select>

        <button type="submit" name="login">Masuk</button>
    </form>
</main>

</body>
</html>