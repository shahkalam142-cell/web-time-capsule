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
$edit_id = filter_var($_GET['edit'] ?? '', FILTER_VALIDATE_INT);
$edit_data = null;
$nama_kategori = '';
$deskripsi = '';

if ($edit_id && $edit_id > 0) {
    $edit_stid = oci_parse($conn, "SELECT nama_kategori, deskripsi FROM KATEGORI WHERE id_kategori = :id");
    if ($edit_stid) {
        oci_bind_by_name($edit_stid, ':id', $edit_id);
    }

    if (!$edit_stid || !oci_execute($edit_stid)) {
        $err = oci_error($edit_stid ?: $conn);
        error_log('Gagal memuat kategori untuk diedit: ' . $err['message']);
        $error_msg = 'Data kategori belum dapat dimuat.';
    } else {
        $edit_data = oci_fetch_assoc($edit_stid);
        if (!$edit_data) {
            $error_msg = 'Kategori tidak ditemukan.';
        } else {
            $nama_kategori = $edit_data['NAMA_KATEGORI'];
            $deskripsi = $edit_data['DESKRIPSI'] ?? '';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $posted_token = $_POST['csrf_token'] ?? '';
    if (!is_string($posted_token) || !hash_equals($csrf_token, $posted_token)) {
        $error_msg = 'Sesi formulir tidak valid. Muat ulang halaman lalu coba kembali.';
    } else {
        $action = $_POST['action'] ?? '';
        if ($action === 'create' || $action === 'update') {
            $nama_kategori = trim($_POST['nama_kategori'] ?? '');
            $deskripsi = trim($_POST['deskripsi'] ?? '');
            $posted_id = filter_var($_POST['id_kategori'] ?? '', FILTER_VALIDATE_INT);

            if ($nama_kategori === '') {
                $error_msg = 'Nama kategori wajib diisi.';
            } elseif (strlen($nama_kategori) > 100) {
                $error_msg = 'Nama kategori maksimal 100 byte.';
            } elseif (strlen($deskripsi) > 255) {
                $error_msg = 'Deskripsi maksimal 255 byte.';
            } elseif ($action === 'update' && (!$posted_id || $posted_id < 1)) {
                $error_msg = 'Kategori yang akan diubah tidak valid.';
            }

            if ($error_msg === '') {
                $duplicate_sql = "SELECT COUNT(*) AS TOTAL FROM KATEGORI
                                  WHERE LOWER(nama_kategori) = LOWER(:nama)";
                if ($action === 'update') {
                    $duplicate_sql .= " AND id_kategori <> :id";
                }
                $duplicate_stid = oci_parse($conn, $duplicate_sql);
                if ($duplicate_stid) {
                    oci_bind_by_name($duplicate_stid, ':nama', $nama_kategori);
                    if ($action === 'update') {
                        oci_bind_by_name($duplicate_stid, ':id', $posted_id);
                    }
                }

                if (!$duplicate_stid || !oci_execute($duplicate_stid)) {
                    $err = oci_error($duplicate_stid ?: $conn);
                    error_log('Gagal memeriksa nama kategori: ' . $err['message']);
                    $error_msg = 'Kategori belum dapat disimpan. Silakan coba kembali.';
                } else {
                    $duplicate = oci_fetch_assoc($duplicate_stid);
                    if ((int) $duplicate['TOTAL'] > 0) {
                        $error_msg = 'Nama kategori tersebut sudah digunakan.';
                    } else {
                        if ($action === 'create') {
                            $sql = "INSERT INTO KATEGORI (nama_kategori, deskripsi)
                                    VALUES (:nama, :deskripsi)";
                        } else {
                            $sql = "UPDATE KATEGORI
                                    SET nama_kategori = :nama, deskripsi = :deskripsi
                                    WHERE id_kategori = :id";
                        }
                        $save_stid = oci_parse($conn, $sql);
                        if ($save_stid) {
                            oci_bind_by_name($save_stid, ':nama', $nama_kategori);
                            oci_bind_by_name($save_stid, ':deskripsi', $deskripsi);
                            if ($action === 'update') {
                                oci_bind_by_name($save_stid, ':id', $posted_id);
                            }
                        }

                        if (!$save_stid || !oci_execute($save_stid, OCI_COMMIT_ON_SUCCESS)) {
                            $err = oci_error($save_stid ?: $conn);
                            error_log('Gagal menyimpan kategori: ' . $err['message']);
                            $error_msg = 'Kategori gagal disimpan. Silakan coba kembali.';
                        } elseif ($action === 'update' && oci_num_rows($save_stid) === 0) {
                            $error_msg = 'Kategori tidak ditemukan.';
                        } else {
                            $success_key = $action === 'create' ? 'created' : 'updated';
                            header('Location: kategori.php?success=' . $success_key);
                            exit;
                        }
                    }
                }
            }
        } elseif ($action === 'delete') {
            $posted_id = filter_var($_POST['id_kategori'] ?? '', FILTER_VALIDATE_INT);
            if (!$posted_id || $posted_id < 1) {
                $error_msg = 'Kategori yang akan dihapus tidak valid.';
            } else {
                $count_stid = oci_parse($conn, "SELECT COUNT(*) AS TOTAL FROM KAPSUL WHERE id_kategori = :id");
                if ($count_stid) {
                    oci_bind_by_name($count_stid, ':id', $posted_id);
                }

                if (!$count_stid || !oci_execute($count_stid)) {
                    $err = oci_error($count_stid ?: $conn);
                    error_log('Gagal memeriksa penggunaan kategori: ' . $err['message']);
                    $error_msg = 'Kategori belum dapat dihapus. Silakan coba kembali.';
                } else {
                    $usage = oci_fetch_assoc($count_stid);
                    if ((int) $usage['TOTAL'] > 0) {
                        $error_msg = 'Kategori masih digunakan oleh kapsul dan tidak dapat dihapus.';
                    } else {
                        $delete_stid = oci_parse($conn, "DELETE FROM KATEGORI WHERE id_kategori = :id");
                        if ($delete_stid) {
                            oci_bind_by_name($delete_stid, ':id', $posted_id);
                        }

                        if (!$delete_stid || !oci_execute($delete_stid, OCI_COMMIT_ON_SUCCESS)) {
                            $err = oci_error($delete_stid ?: $conn);
                            error_log('Gagal menghapus kategori: ' . $err['message']);
                            $error_msg = 'Kategori gagal dihapus. Silakan coba kembali.';
                        } elseif (oci_num_rows($delete_stid) === 0) {
                            $error_msg = 'Kategori tidak ditemukan.';
                        } else {
                            header('Location: kategori.php?success=deleted');
                            exit;
                        }
                    }
                }
            }
        } else {
            $error_msg = 'Aksi kategori tidak dikenali.';
        }
    }
}

$success_messages = [
    'created' => 'Kategori berhasil ditambahkan.',
    'updated' => 'Kategori berhasil diperbarui.',
    'deleted' => 'Kategori berhasil dihapus.',
];
$success_key = $_GET['success'] ?? '';
$success_msg = is_string($success_key) ? ($success_messages[$success_key] ?? '') : '';

$kategori = [];
$list_gagal = false;
$list_stid = oci_parse($conn, "SELECT kat.id_kategori, kat.nama_kategori, kat.deskripsi, COUNT(k.id_kapsul) AS total_kapsul
                               FROM KATEGORI kat
                               LEFT JOIN KAPSUL k ON k.id_kategori = kat.id_kategori
                               GROUP BY kat.id_kategori, kat.nama_kategori, kat.deskripsi
                               ORDER BY kat.nama_kategori");
if (!$list_stid || !oci_execute($list_stid)) {
    $err = oci_error($list_stid ?: $conn);
    error_log('Gagal memuat daftar kategori: ' . $err['message']);
    $error_msg = 'Daftar kategori belum dapat dimuat.';
    $list_gagal = true;
} else {
    while ($row = oci_fetch_assoc($list_stid)) {
        $kategori[] = $row;
    }
}

$is_editing = $edit_id && $edit_data;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Kategori - Web Time Capsule</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <main class="admin-page">
        <header class="capsule-heading">
            <div>
                <p class="eyebrow">Area administrator</p>
                <h1>Kelola Kategori</h1>
                <p class="heading-copy">Atur kategori yang tersedia untuk kapsul kenangan.</p>
            </div>
            <a class="back-link" href="index.php">&larr; Dashboard</a>
        </header>

        <?php if ($error_msg !== ''): ?>
            <div class="error-alert" role="alert"><?= h($error_msg) ?></div>
        <?php elseif ($success_msg !== ''): ?>
            <div class="success-alert" role="status"><?= h($success_msg) ?></div>
        <?php endif; ?>

        <section class="capsule-form-card admin-form-card">
            <div class="form-card-heading">
                <span class="form-icon" aria-hidden="true"><?= $is_editing ? '✏️' : '🏷️' ?></span>
                <div>
                    <h2><?= $is_editing ? 'Ubah kategori' : 'Tambah kategori' ?></h2>
                    <p>Kategori yang masih digunakan kapsul tidak dapat dihapus.</p>
                </div>
            </div>

            <form method="POST" class="capsule-form">
                <input type="hidden" name="csrf_token" value="<?= h($csrf_token) ?>">
                <input type="hidden" name="action" value="<?= $is_editing ? 'update' : 'create' ?>">
                <?php if ($is_editing): ?>
                    <input type="hidden" name="id_kategori" value="<?= h($edit_id) ?>">
                <?php endif; ?>

                <div class="form-field">
                    <label for="nama_kategori">Nama kategori</label>
                    <input type="text" id="nama_kategori" name="nama_kategori" maxlength="100"
                           value="<?= h($nama_kategori) ?>" required>
                </div>
                <div class="form-field">
                    <label for="deskripsi">Deskripsi <span class="optional-label">Opsional</span></label>
                    <textarea id="deskripsi" name="deskripsi" rows="3" maxlength="255"><?= h($deskripsi) ?></textarea>
                </div>
                <div class="admin-form-actions">
                    <button type="submit" class="submit-button"><?= $is_editing ? 'Simpan Perubahan' : 'Tambah Kategori' ?></button>
                    <?php if ($is_editing): ?>
                        <a class="admin-secondary-button" href="kategori.php">Batal</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <section class="report-panel admin-list-panel">
            <div class="report-section-heading">
                <div>
                    <h2>Daftar kategori</h2>
                    <p><?= count($kategori) ?> kategori tersedia.</p>
                </div>
            </div>

            <?php if (!$kategori && !$list_gagal): ?>
                <div class="report-empty report-empty-compact">
                    <p>Belum ada kategori. Tambahkan kategori pertama di atas.</p>
                </div>
            <?php elseif ($kategori): ?>
                <div class="report-table-scroll">
                    <table class="report-table admin-table">
                        <thead>
                            <tr>
                                <th>Nama kategori</th>
                                <th>Deskripsi</th>
                                <th>Jumlah kapsul</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($kategori as $row): ?>
                                <tr>
                                    <td class="report-title-cell"><?= h($row['NAMA_KATEGORI']) ?></td>
                                    <td><?= h($row['DESKRIPSI'] ?? '') ?></td>
                                    <td><?= (int) $row['TOTAL_KAPSUL'] ?></td>
                                    <td>
                                        <div class="admin-row-actions">
                                            <a class="admin-action admin-action-edit" href="kategori.php?edit=<?= h($row['ID_KATEGORI']) ?>">Ubah</a>
                                            <form method="POST" onsubmit="return confirm('Hapus kategori ini?')">
                                                <input type="hidden" name="csrf_token" value="<?= h($csrf_token) ?>">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id_kategori" value="<?= h($row['ID_KATEGORI']) ?>">
                                                <button class="admin-action admin-action-delete" type="submit">Hapus</button>
                                            </form>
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
