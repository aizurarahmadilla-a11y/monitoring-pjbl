
<?php
session_start();

require_once __DIR__ . "/config/koneksi.php";

function redirect_by_role(string $role): void
{
    if ($role === 'guru') {
        header("Location: guru/dashboard.php");
        exit;
    }

    if ($role === 'siswa') {
        header("Location: siswa/dashboard.php");
        exit;
    }

    session_destroy();
    header("Location: login.php");
    exit;
}

if (isset($_SESSION['id_user'], $_SESSION['role'])) {
    redirect_by_role((string) $_SESSION['role']);
}

$error = "";
$sukses = (($_GET['daftar'] ?? '') === 'berhasil')
    ? "Pendaftaran berhasil. Silakan masuk."
    : "";

if (isset($_POST['login'])) {
    $akun = trim($_POST['akun'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($akun === '' || $password === '') {
        $error = "Email/username dan password wajib diisi.";
    } else {
        $stmt = $koneksi->prepare(
            "SELECT id_user, id_kelas, nama, password, role
             FROM users
             WHERE username = ? OR email = ?
             LIMIT 1"
        );

        if (!$stmt) {
            die("Kesalahan database: " . $koneksi->error);
        }

        $stmt->bind_param("ss", $akun, $akun);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user && password_verify($password, $user['password'])) {
            if (!in_array($user['role'], ['guru', 'siswa'], true)) {
                $error = "Role akun tidak valid.";
            } else {
                session_regenerate_id(true);

                $_SESSION['id_user'] = (int) $user['id_user'];
                $_SESSION['id_kelas'] = $user['id_kelas'] !== null
                    ? (int) $user['id_kelas']
                    : null;
                $_SESSION['nama'] = $user['nama'];
                $_SESSION['role'] = $user['role'];

                redirect_by_role($user['role']);
            }
        } else {
            $error = "Email/username atau password salah.";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk | Monitoring PjBL</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Poppins', sans-serif;
            min-height: 100vh;
            background: linear-gradient(135deg, #eaf2ff, #e9e7ff, #f5f7ff);
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 25px;
        }

        .login-container {
            width: 100%;
            max-width: 440px;
            background: white;
            padding: 42px;
            border-radius: 25px;
            box-shadow: 0 15px 50px rgba(40, 70, 130, .12);
        }

        .logo {
            width: 75px;
            height: 75px;
            margin: 0 auto 20px;
            border-radius: 22px;
            background: linear-gradient(135deg, #397fe9, #7559db);
            color: white;
            display: grid;
            place-items: center;
            font-size: 34px;
        }

        .login-container h1 {
            text-align: center;
            font-size: 26px;
            font-weight: 800;
            color: #244477;
        }

        .sub {
            text-align: center;
            color: #8995aa;
            font-size: 12px;
            line-height: 1.8;
            margin: 10px 0 30px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #405475;
            margin-bottom: 9px;
        }

        .input-box {
            display: flex;
            align-items: center;
            gap: 12px;
            border: 1px solid #dfe6f2;
            border-radius: 12px;
            padding: 0 15px;
            transition: .2s;
        }

        .input-box:focus-within {
            border-color: #5489e8;
            box-shadow: 0 0 0 3px rgba(84,137,232,.10);
        }

        .input-box i {
            color: #8a9bb8;
        }

        .input-box input {
            width: 100%;
            border: none;
            outline: none;
            padding: 15px 0;
            font-family: inherit;
            font-size: 13px;
            color: #344563;
            background: transparent;
        }

        button {
            width: 100%;
            padding: 15px;
            border: none;
            border-radius: 12px;
            background: linear-gradient(135deg, #397fe9, #665edc);
            color: white;
            font-family: inherit;
            font-weight: 700;
            font-size: 14px;
            cursor: pointer;
            transition: .2s;
            margin-top: 8px;
        }

        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 18px rgba(57,127,233,.25);
        }

        .tautan-bawah {
            text-align: center;
            font-size: 12px;
            color: #8793a8;
            margin-top: 25px;
        }

        .tautan-bawah a {
            color: #397fe9;
            text-decoration: none;
            font-weight: 700;
        }

        .alert {
            padding: 12px;
            border-radius: 10px;
            font-size: 12px;
            margin-bottom: 18px;
        }

        .alert-sukses {
            background: #e5f8ed;
            color: #18834c;
        }

        .alert-error {
            background: #fff0f0;
            color: #d14343;
        }

        @media (max-width: 480px) {
            .login-container {
                padding: 30px 23px;
            }
        }
    </style>
</head>

<body>

<main class="login-container">

    <div class="logo">
        <i class="fa-solid fa-graduation-cap"></i>
    </div>

    <h1>Monitoring PjBL</h1>

    <p class="sub">
        Sistem Monitoring Proyek Pembelajaran.<br>
        Pantau proyek, tugas, dan progres belajar kelompok.
    </p>

    <?php if ($sukses): ?>
        <div class="alert alert-sukses">
            <?= htmlspecialchars($sukses) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <div class="form-group">
            <label for="akun">Email atau Username</label>
            <div class="input-box">
                <i class="fa-regular fa-user"></i>
                <input
                    type="text"
                    id="akun"
                    name="akun"
                    placeholder="Masukkan email atau username"
                    required
                    value="<?= htmlspecialchars($_POST['akun'] ?? '') ?>"
                >
            </div>
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <div class="input-box">
                <i class="fa-solid fa-lock"></i>
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Masukkan password"
                    required
                >
            </div>
        </div>

        <button type="submit" name="login">
            Masuk <i class="fa-solid fa-arrow-right"></i>
        </button>

    </form>

    <p class="tautan-bawah">
        Belum punya akun?
        <a href="register.php">Daftar sekarang</a>
    </p>

</main>

</body>
</html>
