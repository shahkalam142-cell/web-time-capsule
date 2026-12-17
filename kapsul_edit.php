<?php
include 'koneksi.php';
cek_login();

function h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$id_kapsul = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
$data = null;
$kategori = [];
$error_msg = '';
$not_found = false;
$kategori_gagal = false;

if (!$id_kapsul || $id_kapsul < 1) {
    $not_found = true;
} else {
    $sql = "SELECT judul_kapsul, id_kategori, TO_CHAR(tanggal_buka, 'YYYY-MM-DD') AS tgl_buka
            FROM KAPSUL
            WHERE id_kapsul = :id AND id_pengguna = :id_u";
    $stid = oci_parse($conn, $sql);
    if ($stid) {
        oci_bind_by_name($stid, ':id', $id_kapsul);
        oci_bind_by_name($stid, ':id_u', $_SESSION['id_pengguna']);
    }

    if (!$stid || !oci_execute($stid)) {
        $err = oci_error($stid ?: $conn);
        error_log('Gagal memuat kapsul untuk diedit: ' . $err['message']);
        $error_msg = 'Data kapsul belum dapat dimuat. Silakan coba kembali.';
    } else {
        $data = oci_fetch_assoc($stid);
        $not_found = !$data;
    }
}

if ($data) {
    $kat_stid = oci_parse($conn, "SELECT id_kategori, nama_kategori FROM KATEGORI ORDER BY nama_kategori");
    if (!$kat_stid || !oci_execute($kat_stid)) {
        $err = oci_error($kat_stid ?: $conn);
        error_log('Gagal memuat kategori kapsul: ' . $err['message']);
        $error_msg = 'Kategori belum dapat dimuat. Silakan coba kembali.';
        $kategori_gagal = true;
    } else {
        while ($row = oci_fetch_assoc($kat_stid)) {
            $kategori[] = $row;
        }
    }
}

$judul_kapsul = $data['JUDUL_KAPSUL'] ?? '';
$id_kategori = isset($data['ID_KATEGORI']) ? (string) $data['ID_KATEGORI'] : '';
$tanggal_buka = $data['TGL_BUKA'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $data && empty($error_msg)) {
    $judul_kapsul = trim($_POST['judul_kapsul'] ?? '');
    $id_kategori = trim($_POST['id_kategori'] ?? '');
    $tanggal_buka = trim($_POST['tanggal_buka'] ?? '');
    $tanggal_valid = DateTime::createFromFormat('!Y-m-d', $tanggal_buka);
    $kategori_ids = array_map(function ($row) {
        return (string) $row['ID_KATEGORI'];
    }, $kategori);

    if ($judul_kapsul === '' || $tanggal_buka === ''
        || !$tanggal_valid || $tanggal_valid->format('Y-m-d') !== $tanggal_buka
        || !in_array($id_kategori, $kategori_ids, true)) {
        $error_msg = 'Lengkapi semua data dengan benar dan pilih kategori yang tersedia.';
    } elseif ($tanggal_buka < $data['TGL_BUKA']) {
        $error_msg = 'Tanggal buka tidak dapat dimajukan. Kapsul hanya dapat ditunda.';
    } elseif (strlen($judul_kapsul) > 150) {
        $error_msg = 'Judul kapsul terlalu panjang untuk disimpan (maksimal 150 byte).';
    }

    if (empty($error_msg)) {
        $sql = "UPDATE KAPSUL
                SET judul_kapsul = :judul,
                    id_kategori = :id_k,
                    tanggal_buka = TO_DATE(:tgl_buka, 'YYYY-MM-DD')
                WHERE id_kapsul = :id AND id_pengguna = :id_u";
        $update_stid = oci_parse($conn, $sql);
        if ($update_stid) {
            oci_bind_by_name($update_stid, ':judul', $judul_kapsul);
            oci_bind_by_name($update_stid, ':id_k', $id_kategori);
            oci_bind_by_name($update_stid, ':tgl_buka', $tanggal_buka);
            oci_bind_by_name($update_stid, ':id', $id_kapsul);
            oci_bind_by_name($update_stid, ':id_u', $_SESSION['id_pengguna']);
        }

        if ($update_stid && oci_execute($update_stid)) {
            header('Location: index.php?pesan=' . rawurlencode('Data kapsul berhasil diperbarui!'));
            exit;
        }

        $err = oci_error($update_stid ?: $conn);
        error_log('Gagal memperbarui kapsul: ' . $err['message']);
        $error_msg = 'Perubahan kapsul gagal disimpan. Periksa kembali data Anda lalu coba lagi.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ubah Kapsul - Web Time Capsule</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <main class="capsule-page">
        <header class="capsule-heading">
            <div>
                <p class="eyebrow">Perbarui kenanganmu</p>
                <h1>Ubah Kapsul</h1>
                <p class="heading-copy">Sesuaikan judul, kategori, atau jadwal pembukaan kapsul.</p>
            </div>
            <a class="back-link" href="index.php">&larr; Kembali ke Dashboard</a>
        </header>

        <section class="capsule-form-card" aria-labelledby="form-title">
            <div class="form-card-heading">
                <span class="form-icon" aria-hidden="true">✏️</span>
                <div>
                    <h2 id="form-title">Metadata kapsul</h2>
                    <p>Perubahan akan disimpan ke database kapsul Anda.</p>
                </div>
            </div>

            <?php if ($not_found): ?>
                <div class="error-alert" role="alert">Kapsul tidak ditemukan atau bukan milik akun Anda.</div>
            <?php elseif (!empty($error_msg)): ?>
                <div class="error-alert" role="alert"><?= h($error_msg) ?></div>
            <?php endif; ?>

            <?php if ($data && !$kategori_gagal && !empty($kategori)): ?>
                <form method="POST" class="capsule-form">
                    <div class="form-field">
                        <label for="judul_kapsul">Judul kapsul</label>
                        <input type="text" id="judul_kapsul" name="judul_kapsul" maxlength="150"
                               value="<?= h($judul_kapsul) ?>" required>
                    </div>

                    <div class="form-field">
                        <label for="id_kategori">Kategori kenangan</label>
                        <select id="id_kategori" name="id_kategori" required>
                            <?php foreach ($kategori as $item): ?>
                                <option value="<?= h($item['ID_KATEGORI']) ?>"
                                    <?= ((string) $item['ID_KATEGORI'] === $id_kategori) ? 'selected' : '' ?>>
                                    <?= h($item['NAMA_KATEGORI']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-field">
                        <label for="tanggal_buka">Tanggal kapsul bisa dibuka</label>
                        <input type="date" id="tanggal_buka" name="tanggal_buka"
                               min="<?= h($data['TGL_BUKA']) ?>" value="<?= h($tanggal_buka) ?>" required>
                    </div>

                    <button type="submit" class="submit-button">💾 Simpan Perubahan</button>
                </form>
            <?php elseif ($data && !$kategori_gagal && empty($kategori)): ?>
                <p class="empty-category">Belum ada kategori yang tersedia untuk kapsul ini.</p>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
