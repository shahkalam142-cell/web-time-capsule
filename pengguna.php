<?php
include 'koneksi.php';
cek_admin();

function h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $posted_token = $_POST['csrf_token'] ?? '';
    if (!is_string($posted_token) || !hash_equals($csrf_token, $posted_token)) {
        $error_msg = 'Sesi formulir tidak valid. Muat ulang halaman lalu coba kembali.';
    } elseif (($_POST['action'] ?? '') !== 'delete') {
        $error_msg = 'Aksi pengguna tidak dikenali.';
    } else {
        $id_pengguna = filter_var($_POST['id_pengguna'] ?? '', FILTER_VALIDATE_INT);
        if (!$id_pengguna || $id_pengguna < 1) {
            $error_msg = 'Pengguna yang akan dihapus tidak valid.';
        } elseif ((string) $id_pengguna === (string) $_SESSION['id_pengguna']) {
            $error_msg = 'Anda tidak dapat menghapus akun yang sedang digunakan.';
        } else {
            $target_stid = oci_parse($conn, "SELECT peran FROM PENGGUNA WHERE id_pengguna = :id");
            if ($target_stid) {
                oci_bind_by_name($target_stid, ':id', $id_pengguna);
            }

            if (!$target_stid || !oci_execute($target_stid)) {
                $err = oci_error($target_stid ?: $conn);
                error_log('Gagal memeriksa pengguna sebelum penghapusan: ' . $err['message']);
                $error_msg = 'Pengguna belum dapat dihapus. Silakan coba kembali.';
            } else {
                $target = oci_fetch_assoc($target_stid);
                if (!$target) {
                    $error_msg = 'Pengguna tidak ditemukan.';
                } elseif ($target['PERAN'] === 'ADMIN') {
                    $error_msg = 'Akun admin tidak dapat dihapus dari halaman ini.';
                } else {
                    $usage_stid = oci_parse($conn, "SELECT COUNT(*) AS TOTAL FROM KAPSUL WHERE id_pengguna = :id");
                    if ($usage_stid) {
                        oci_bind_by_name($usage_stid, ':id', $id_pengguna);
                    }

                    if (!$usage_stid || !oci_execute($usage_stid)) {
                        $err = oci_error($usage_stid ?: $conn);
                        error_log('Gagal memeriksa kapsul milik pengguna: ' . $err['message']);
                        $error_msg = 'Pengguna belum dapat dihapus. Silakan coba kembali.';
                    } else {
                        $usage = oci_fetch_assoc($usage_stid);
                        if ((int) $usage['TOTAL'] > 0) {
                            $error_msg = 'Pengguna masih memiliki kapsul. Hapus atau pindahkan kapsulnya terlebih dahulu.';
                        } else {
                            $delete_stid = oci_parse($conn, "DELETE FROM PENGGUNA WHERE id_pengguna = :id AND peran <> 'ADMIN'");
                            if ($delete_stid) {
                                oci_bind_by_name($delete_stid, ':id', $id_pengguna);
                            }

                            if (!$delete_stid || !oci_execute($delete_stid, OCI_COMMIT_ON_SUCCESS)) {
                                $err = oci_error($delete_stid ?: $conn);
                                error_log('Gagal menghapus pengguna: ' . $err['message']);
                                $error_msg = 'Pengguna gagal dihapus. Silakan coba kembali.';
                            } elseif (oci_num_rows($delete_stid) === 0) {
                                $error_msg = 'Pengguna tidak ditemukan atau merupakan admin.';
                            } else {
                                header('Location: pengguna.php?success=deleted');
                                exit;
                            }
                        }
                    }
                }
            }
        }
    }
}

$success_msg = (($_GET['success'] ?? '') === 'deleted') ? 'Pengguna berhasil dihapus.' : '';
$pengguna = [];
$list_stid = oci_parse($conn, "SELECT p.id_pengguna, p.username, p.nama_lengkap, p.peran, COUNT(k.id_kapsul) AS total_kapsul
                               FROM PENGGUNA p
                               LEFT JOIN KAPSUL k ON k.id_pengguna = p.id_pengguna
                               GROUP BY p.id_pengguna, p.username, p.nama_lengkap, p.peran
                               ORDER BY p.nama_lengkap");
if (!$list_stid || !oci_execute($list_stid)) {
    $err = oci_error($list_stid ?: $conn);
    error_log('Gagal memuat daftar pengguna: ' . $err['message']);
    $error_msg = 'Daftar pengguna belum dapat dimuat.';
} else {
    while ($row = oci_fetch_assoc($list_stid)) {
        $pengguna[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pengguna - Web Time Capsule</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <main class="admin-page">
        <header class="capsule-heading">
            <div>
                <p class="eyebrow">Area administrator</p>
                <h1>Kelola Pengguna</h1>
                <p class="heading-copy">Lihat dan perbarui akun tanpa menampilkan password.</p>
            </div>
            <a class="back-link" href="index.php">&larr; Dashboard</a>
        </header>

        <?php if ($error_msg !== ''): ?>
            <div class="error-alert" role="alert"><?= h($error_msg) ?></div>
        <?php elseif ($success_msg !== ''): ?>
            <div class="success-alert" role="status"><?= h($success_msg) ?></div>
        <?php endif; ?>

        <section class="report-panel admin-list-panel">
            <div class="report-section-heading">
                <div>
                    <h2>Daftar akun</h2>
                    <p><?= count($pengguna) ?> pengguna terdaftar.</p>
                </div>
                <a class="admin-primary-button" href="tambah_pengguna.php">+ Tambah Pengguna</a>
            </div>

            <?php if (!$pengguna): ?>
                <div class="report-empty report-empty-compact">
                    <p>Belum ada akun pengguna.</p>
                </div>
            <?php else: ?>
                <div class="report-table-scroll">
                    <table class="report-table admin-table">
                        <thead>
                            <tr>
                                <th>Nama lengkap</th>
                                <th>Username</th>
                                <th>Peran</th>
                                <th>Jumlah kapsul</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pengguna as $row): ?>
                                <tr>
                                    <td class="report-title-cell"><?= h($row['NAMA_LENGKAP']) ?></td>
                                    <td><?= h($row['USERNAME']) ?></td>
                                    <td>
                                        <span class="admin-role-badge <?= $row['PERAN'] === 'ADMIN' ? 'admin-role-admin' : '' ?>">
                                            <?= h($row['PERAN']) ?>
                                        </span>
                                    </td>
                                    <td><?= (int) $row['TOTAL_KAPSUL'] ?></td>
                                    <td>
                                        <div class="admin-row-actions">
                                            <a class="admin-action admin-action-edit" href="pengguna_edit.php?id=<?= h($row['ID_PENGGUNA']) ?>">Ubah</a>
                                            <?php if ($row['PERAN'] !== 'ADMIN' && (string) $row['ID_PENGGUNA'] !== (string) $_SESSION['id_pengguna']): ?>
                                                <form method="POST" onsubmit="return confirm('Hapus akun pengguna ini?')">
                                                    <input type="hidden" name="csrf_token" value="<?= h($csrf_token) ?>">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="id_pengguna" value="<?= h($row['ID_PENGGUNA']) ?>">
                                                    <button class="admin-action admin-action-delete" type="submit">Hapus</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
