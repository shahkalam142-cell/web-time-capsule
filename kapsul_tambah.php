<?php
include 'koneksi.php';
cek_login();

$kategori = [];
$kategori_gagal = false;
$kat_stid = oci_parse($conn, "SELECT id_kategori, nama_kategori FROM KATEGORI ORDER BY nama_kategori");
if (!$kat_stid || !oci_execute($kat_stid)) {
    $err = oci_error($kat_stid ?: $conn);
    error_log('Gagal memuat kategori kapsul: ' . $err['message']);
    $error_msg = 'Kategori belum dapat dimuat. Silakan coba beberapa saat lagi.';
    $kategori_gagal = true;
} else {
    while ($row = oci_fetch_assoc($kat_stid)) {
        $kategori[] = $row;
    }
}

$judul_kapsul = '';
$id_kategori = '';
$tanggal_buka = '';
$isi_pesan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($error_msg)) {
    $id_pengguna = $_SESSION['id_pengguna'];
    $judul_kapsul = trim($_POST['judul_kapsul'] ?? '');
    $id_kategori = trim($_POST['id_kategori'] ?? '');
    $tanggal_buka = trim($_POST['tanggal_buka'] ?? '');
    $isi_pesan = trim($_POST['isi_pesan'] ?? '');
    $tanggal_valid = DateTime::createFromFormat('!Y-m-d', $tanggal_buka);

    if ($judul_kapsul === '' || $isi_pesan === '' || $tanggal_buka === ''
        || !$tanggal_valid || $tanggal_valid->format('Y-m-d') !== $tanggal_buka
        || !in_array($id_kategori, array_map(function ($row) {
            return (string) $row['ID_KATEGORI'];
        }, $kategori), true)) {
        $error_msg = 'Lengkapi semua data dengan benar dan pilih kategori yang tersedia.';
    } elseif (strlen($judul_kapsul) > 150) {
        $error_msg = 'Judul kapsul terlalu panjang untuk disimpan (maksimal 150 byte).';
    } elseif (strlen($isi_pesan) > 4000) {
        $error_msg = 'Isi pesan terlalu panjang untuk disimpan (maksimal 4.000 byte).';
    }

    $nama_file = null;
    $file_path = null;

    if (empty($error_msg) && isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
            $error_msg = $_FILES['foto']['error'] === UPLOAD_ERR_INI_SIZE
                || $_FILES['foto']['error'] === UPLOAD_ERR_FORM_SIZE
                ? 'Ukuran foto maksimal 5 MB.'
                : 'Foto gagal diunggah. Silakan coba kembali.';
        } elseif ($_FILES['foto']['size'] > 5 * 1024 * 1024) {
            $error_msg = 'Ukuran foto maksimal 5 MB.';
        } else {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime_type = $finfo ? finfo_file($finfo, $_FILES['foto']['tmp_name']) : false;
            if ($finfo) {
                finfo_close($finfo);
            }

            $extensions = [
                'image/jpeg' => '.jpg',
                'image/png' => '.png',
                'image/gif' => '.gif',
            ];
            if (!$mime_type || !isset($extensions[$mime_type])) {
                $error_msg = 'Format foto harus JPG, PNG, atau GIF.';
            } else {
                $upload_dir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads';
                if (!is_dir($upload_dir) && !mkdir($upload_dir, 0775, true) && !is_dir($upload_dir)) {
                    $error_msg = 'Folder penyimpanan foto tidak dapat disiapkan.';
                } elseif (!is_writable($upload_dir)) {
                    $error_msg = 'Folder penyimpanan foto tidak dapat ditulis.';
                } else {
                    $nama_file = bin2hex(random_bytes(16)) . $extensions[$mime_type];
                    $file_path = $upload_dir . DIRECTORY_SEPARATOR . $nama_file;
                    if (!move_uploaded_file($_FILES['foto']['tmp_name'], $file_path)) {
                        $error_msg = 'Foto gagal disimpan. Silakan coba kembali.';
                        $file_path = null;
                        $nama_file = null;
                    }
                }
            }
        }
    }

    if (empty($error_msg)) {
        $sql = "INSERT INTO KAPSUL (id_pengguna, id_kategori, judul_kapsul, isi_pesan, nama_file_foto, tanggal_buka)
                VALUES (:id_u, :id_k, :judul, :isi, :foto, TO_DATE(:tgl_buka, 'YYYY-MM-DD'))";
        $stid = oci_parse($conn, $sql);
        if ($stid) {
            oci_bind_by_name($stid, ':id_u', $id_pengguna);
            oci_bind_by_name($stid, ':id_k', $id_kategori);
            oci_bind_by_name($stid, ':judul', $judul_kapsul);
            oci_bind_by_name($stid, ':isi', $isi_pesan);
            oci_bind_by_name($stid, ':foto', $nama_file);
            oci_bind_by_name($stid, ':tgl_buka', $tanggal_buka);
        }

        if ($stid && oci_execute($stid)) {
            header('Location: index.php?pesan=' . rawurlencode('Kapsul waktu berhasil disimpan dan dikunci!'));
            exit;
        }

        $err = oci_error($stid ?: $conn);
        error_log('Gagal menyimpan kapsul: ' . $err['message']);
        if ($file_path && is_file($file_path)) {
            unlink($file_path);
        }
        $error_msg = 'Kapsul gagal disimpan. Periksa kembali data Anda lalu coba lagi.';
    }
}

function h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Kapsul Baru - Web Time Capsule</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <main class="capsule-page">
        <header class="capsule-heading">
            <div>
                <p class="eyebrow">Simpan cerita untuk masa depan</p>
                <h1>Buat Time Capsule</h1>
                <p class="heading-copy">Tulis pesan yang ingin kamu buka kembali pada waktu yang tepat.</p>
            </div>
            <a class="back-link" href="index.php">&larr; Kembali ke Dashboard</a>
        </header>

        <section class="capsule-form-card" aria-labelledby="form-title">
            <div class="form-card-heading">
                <span class="form-icon" aria-hidden="true">⏳</span>
                <div>
                    <h2 id="form-title">Detail kapsul</h2>
                    <p>Lengkapi informasi di bawah ini sebelum menguncinya.</p>
                </div>
            </div>

            <?php if (!empty($error_msg)): ?>
                <div class="error-alert" role="alert"><?= h($error_msg) ?></div>
            <?php endif; ?>

            <?php if (empty($kategori) && !$kategori_gagal): ?>
                <p class="empty-category">Belum ada kategori yang tersedia. Tambahkan kategori terlebih dahulu.</p>
            <?php elseif (!empty($kategori)): ?>
                <form method="POST" enctype="multipart/form-data" class="capsule-form">
                    <div class="form-field">
                        <label for="judul_kapsul">Judul kapsul</label>
                        <input type="text" id="judul_kapsul" name="judul_kapsul" maxlength="150"
                               value="<?= h($judul_kapsul) ?>"
                               placeholder="Contoh: Pesan untuk diriku di tahun 2030" required>
                    </div>

                    <div class="form-field">
                        <label for="id_kategori">Kategori kenangan</label>
                        <select id="id_kategori" name="id_kategori" required>
                            <option value="">Pilih kategori</option>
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
                               value="<?= h($tanggal_buka) ?>" required>
                        <small>Pilih tanggal saat pesan ini boleh dibaca kembali.</small>
                    </div>

                    <div class="form-field">
                        <label for="isi_pesan">Isi pesan atau kenangan</label>
                        <textarea id="isi_pesan" name="isi_pesan" rows="6" maxlength="4000"
                                  placeholder="Tuliskan cerita, harapan, atau pesan untuk dirimu di masa depan..." required><?= h($isi_pesan) ?></textarea>
                    </div>

                    <div class="form-field">
                        <label for="foto">Foto kenangan <span class="optional-label">Opsional</span></label>
                        <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/gif">
                        <small>Format JPG, PNG, atau GIF. Maksimal 5 MB.</small>
                    </div>

                    <button type="submit" class="submit-button">🔒 Kunci &amp; Simpan Kapsul</button>
                </form>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
