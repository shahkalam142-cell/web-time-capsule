<?php
include 'koneksi.php';

function h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$username = '';
$nama_lengkap = '';
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');

    if ($username === '' || $password === '' || $nama_lengkap === '') {
        $error_msg = 'Semua kolom wajib diisi.';
    } elseif (strlen($username) > 50) {
        $error_msg = 'Username maksimal 50 byte.';
    } elseif (strlen($password) > 72) {
        $error_msg = 'Password maksimal 72 byte.';
    } elseif (strlen($nama_lengkap) > 100) {
        $error_msg = 'Nama lengkap maksimal 100 byte.';
    } else {
        $password_hash = password_hash($password, PASSWORD_BCRYPT);
        $sql = "INSERT INTO PENGGUNA (username, password, nama_lengkap)
                VALUES (:username, :password, :nama)";
        $stmt = oci_parse($conn, $sql);
        if ($stmt) {
            oci_bind_by_name($stmt, ':username', $username);
            oci_bind_by_name($stmt, ':password', $password_hash);
            oci_bind_by_name($stmt, ':nama', $nama_lengkap);
        }

        if ($stmt && oci_execute($stmt, OCI_COMMIT_ON_SUCCESS)) {
            header('Location: login.php?registered=1');
            exit;
        }

        $err = oci_error($stmt ?: $conn);
        error_log('Gagal menambahkan pengguna: ' . $err['message']);
        $error_msg = (int) $err['code'] === 1
            ? 'Username sudah digunakan. Silakan pilih username lain.'
            : 'Pengguna gagal ditambahkan. Periksa data Anda lalu coba kembali.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Pengguna - Web Time Capsule</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <main class="capsule-page">
        <header class="capsule-heading">
            <div>
                <p class="eyebrow">Mulai menyimpan kenangan</p>
                <h1>Buat Akun Baru</h1>
                <p class="heading-copy">Lengkapi data akun untuk mulai menggunakan Time Capsule.</p>
            </div>
            <a class="back-link" href="login.php">&larr; Kembali ke Login</a>
        </header>

        <section class="capsule-form-card" aria-labelledby="form-title">
            <div class="form-card-heading">
                <span class="form-icon" aria-hidden="true">👤</span>
                <div>
                    <h2 id="form-title">Informasi pengguna</h2>
                    <p>Akun baru akan langsung tersimpan ke database.</p>
                </div>
            </div>

            <?php if ($error_msg !== ''): ?>
                <div class="error-alert" role="alert"><?= h($error_msg) ?></div>
            <?php endif; ?>

            <form method="POST" class="capsule-form" autocomplete="on">
                <div class="form-field">
                    <label for="nama_lengkap">Nama lengkap</label>
                    <input type="text" id="nama_lengkap" name="nama_lengkap" maxlength="100"
                           value="<?= h($nama_lengkap) ?>" autocomplete="name" required>
                </div>

                <div class="form-field">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" maxlength="50"
                           value="<?= h($username) ?>" autocomplete="username" required>
                </div>

                <div class="form-field">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" maxlength="72"
                           autocomplete="new-password" required>
                    <small>Password disimpan dalam bentuk hash dan tidak bisa dibaca sebagai teks biasa.</small>
                </div>

                <button type="submit" class="submit-button">Tambah Pengguna</button>
            </form>
        </section>
    </main>
</body>
</html>
