<?php
include 'koneksi.php';
cek_login();

$id_kapsul = $_GET['id'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $judul_kapsul = $_POST['judul_kapsul'];
    $id_kategori  = $_POST['id_kategori'];
    $tanggal_buka = $_POST['tanggal_buka'];

    $sql = "UPDATE KAPSUL 
            SET judul_kapsul = :judul, id_kategori = :id_k, tanggal_buka = TO_DATE(:tgl_buka, 'YYYY-MM-DD')
            WHERE id_kapsul = :id AND id_pengguna = :id_u";
    $stid = oci_parse($conn, $sql);
    oci_bind_by_name($stid, ':judul', $judul_kapsul);
    oci_bind_by_name($stid, ':id_k', $id_kategori);
    oci_bind_by_name($stid, ':tgl_buka', $tanggal_buka);
    oci_bind_by_name($stid, ':id', $id_kapsul);
    oci_bind_by_name($stid, ':id_u', $_SESSION['id_pengguna']);

    if (oci_execute($stid)) {
        header("Location: index.php?pesan=Data kapsul berhasil diperbarui!");
        exit;
    }
}

$stid = oci_parse($conn, "SELECT judul_kapsul, id_kategori, TO_CHAR(tanggal_buka, 'YYYY-MM-DD') AS tgl_buka FROM KAPSUL WHERE id_kapsul = :id");
oci_bind_by_name($stid, ':id', $id_kapsul);
oci_execute($stid);
$data = oci_fetch_assoc($stid);

$kat_stid = oci_parse($conn, "SELECT id_kategori, nama_kategori FROM KATEGORI ORDER BY nama_kategori");
oci_execute($kat_stid);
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

    <div style="max-width: 640px; margin: 0 auto;">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:8px;">
            <h2 style="margin:0;">✏️ Ubah Metadata Kapsul</h2>
            <a href="index.php">&larr; Kembali ke Dashboard</a>
        </div>
        <hr>

        <form method="POST">
            <label for="judul_kapsul">Judul Kapsul</label>
            <input type="text" id="judul_kapsul" name="judul_kapsul" value="<?= htmlspecialchars($data['JUDUL_KAPSUL']) ?>" required>

            <label for="id_kategori">Kategori Kenangan</label>
            <select id="id_kategori" name="id_kategori" required>
                <?php while ($k = oci_fetch_assoc($kat_stid)): ?>
                    <option value="<?= $k['ID_KATEGORI'] ?>" <?= ($k['ID_KATEGORI'] == $data['ID_KATEGORI']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($k['NAMA_KATEGORI']) ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <label for="tanggal_buka">Tanggal Buka</label>
            <input type="date" id="tanggal_buka" name="tanggal_buka" value="<?= $data['TGL_BUKA'] ?>" required>

            <button type="submit" style="width:100%;">💾 Simpan Perubahan</button>
        </form>
    </div>

</body>
</html>