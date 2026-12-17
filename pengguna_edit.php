<?php
include 'koneksi.php';
cek_admin();

function h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$id_pengguna = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
$data = null;
$error_msg = '';
$username = '';
$nama_lengkap = '';
$csrf_token = $_SESSION['csrf_token'] ?? '';

if ($csrf_token === '') {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    $csrf_token = $_SESSION['csrf_token'];
}

if (!$id_pengguna || $id_pengguna < 1) {
    $error_msg = 'Pengguna tidak ditemukan.';
} else {
    $select_stid = oci_parse($conn, "SELECT username, nama_lengkap, peran FROM PENGGUNA WHERE id_pengguna = :id");
    if ($select_stid) {
        oci_bind_by_name($select_stid, ':id', $id_pengguna);
    }

    if (!$select_stid || !oci_execute($select_stid)) {
        $err = oci_error($select_stid ?: $conn);
        error_log('Gagal memuat pengguna untuk diedit: ' . $err['message']);
        $error_msg = 'Data pengguna belum dapat dimuat.';
    } else {
        $data = oci_fetch_assoc($select_stid);
        if (!$data) {
            $error_msg = 'Pengguna tidak ditemukan.';
        } else {
            $username = $data['USERNAME'];
            $nama_lengkap = $data['NAMA_LENGKAP'];
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $data) {
    $posted_token = $_POST['csrf_token'] ?? '';
    $username = trim($_POST['username'] ?? '');
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!is_string($posted_token) || !hash_equals($csrf_token, $posted_token)) {
        $error_msg = 'Sesi formulir tidak valid. Muat ulang halaman lalu coba kembali.';
    } elseif ($username === '' || $nama_lengkap === '') {
        $error_msg = 'Username dan nama lengkap wajib diisi.';
    } elseif (strlen($username) > 50) {
        $error_msg = 'Username maksimal 50 byte.';
    } elseif (strlen($nama_lengkap) > 100) {
        $error_msg = 'Nama lengkap maksimal 100 byte.';
    } elseif ($password !== '' && strlen($password) > 72) {
        $error_msg = 'Password baru maksimal 72 byte.';
    } else {
        $duplicate_stid = oci_parse($conn, "SELECT COUNT(*) AS TOTAL FROM PENGGUNA WHERE LOWER(username) = LOWER(:username) AND id_pengguna <> :id");
        if ($duplicate_stid) {
            oci_bind_by_name($duplicate_stid, ':username', $username);
            oci_bind_by_name($duplicate_stid, ':id', $id_pengguna);
        }

        if (!$duplicate_stid || !oci_execute($duplicate_stid)) {
            $err = oci_error($duplicate_stid ?: $conn);
            error_log('Gagal memeriksa username pengguna: ' . $err['message']);
            $error_msg = 'Perubahan pengguna belum dapat disimpan.';
        } else {
            $duplicate = oci_fetch_assoc($duplicate_stid);
            if ((int) $duplicate['TOTAL'] > 0) {
                $error_msg = 'Username tersebut sudah digunakan.';
            } else {
                if ($password === '') {
                    $sql = "UPDATE PENGGUNA SET username = :username, nama_lengkap = :nama WHERE id_pengguna = :id";
                } else {
                    $sql = "UPDATE PENGGUNA
                            SET username = :username, nama_lengkap = :nama, password = :password
                            WHERE id_pengguna = :id";
                }
                $update_stid = oci_parse($conn, $sql);
                if ($update_stid) {
                    oci_bind_by_name($update_stid, ':username', $username);
                    oci_bind_by_name($update_stid, ':nama', $nama_lengkap);
                    oci_bind_by_name($update_stid, ':id', $id_pengguna);
                    if ($password !== '') {
                        $password_hash = password_hash($password, PASSWORD_BCRYPT);
                        oci_bind_by_name($update_stid, ':password', $password_hash);
                    }
                }

                if (!$update_stid || !oci_execute($update_stid, OCI_COMMIT_ON_SUCCESS)) {
                    $err = oci_error($update_stid ?: $conn);
                    error_log('Gagal memperbarui pengguna: ' . $err['message']);
                    $error_msg = 'Perubahan pengguna gagal disimpan. Silakan coba kembali.';
                } elseif (oci_num_rows($update_stid) === 0) {
                    $error_msg = 'Pengguna tidak ditemukan.';
                } else {
                    if ((string) $id_pengguna === (string) $_SESSION['id_pengguna']) {
                        $_SESSION['nama_lengkap'] = $nama_lengkap;
                    }
                    header('Location: pengguna.php?success=updated');
                    exit;
                }
            }
        }
    }
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ubah Pengguna - Web Time Capsule</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <main class="admin-page">
        <header class="capsule-heading">
            <div>
                <p class="eyebrow">Area administrator</p>
                <h1>Ubah Pengguna</h1>
                <p class="heading-copy">Perbarui nama, username, atau password akun.</p>
            </div>
            <a class="back-link" href="pengguna.php">&larr; Daftar Pengguna</a>
        </header>

        <section class="capsule-form-card admin-form-card">
            <div class="form-card-heading">
                <span class="form-icon" aria-hidden="true">👤</span>
                <div>
                    <h2>Informasi akun</h2>
                    <p>Peran admin hanya dapat diubah melalui pengelolaan database.</p>
                </div>
            </div>

            <?php if ($error_msg !== ''): ?>
                <div class="error-alert" role="alert"><?= h($error_msg) ?></div>
            <?php endif; ?>

            <?php if ($data): ?>
                <form method="POST" class="capsule-form" autocomplete="off">
                    <input type="hidden" name="csrf_token" value="<?= h($csrf_token) ?>">
                    <div class="form-field">
                        <label for="nama_lengkap">Nama lengkap</label>
                        <input type="text" id="nama_lengkap" name="nama_lengkap" maxlength="100"
                               value="<?= h($nama_lengkap) ?>" required>
                    </div>
                    <div class="form-field">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" maxlength="50"
                               value="<?= h($username) ?>" required>
                    </div>
                    <div class="form-field">
                        <label for="password">Password baru <span class="optional-label">Opsional</span></label>
                        <input type="password" id="password" name="password" maxlength="72"
                               autocomplete="new-password">
                        <small>Kosongkan jika tidak ingin mengganti password.</small>
                    </div>
                    <button type="submit" class="submit-button">Simpan Perubahan</button>
                </form>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
