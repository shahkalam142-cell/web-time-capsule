<?php
include 'koneksi.php';
cek_login();

$kat_stid = oci_parse($conn, "SELECT id_kategori, nama_kategori FROM KATEGORI ORDER BY nama_kategori");
oci_execute($kat_stid);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_pengguna  = $_SESSION['id_pengguna'];
    $id_kategori  = $_POST['id_kategori'];
    $judul_kapsul = $_POST['judul_kapsul'];
    $isi_pesan    = $_POST['isi_pesan'];
    $tanggal_buka = $_POST['tanggal_buka'];
    $nama_file    = null;

    if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
        $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        if (in_array($ext, $allowed)) {
            $nama_file = time() . "_" . basename($_FILES['foto']['name']);
            move_uploaded_file($_FILES['foto']['tmp_name'], "uploads/" . $nama_file);
        }
    }

    $sql = "INSERT INTO KAPSUL (id_pengguna, id_kategori, judul_kapsul, isi_pesan, nama_file_foto, tanggal_buka)
            VALUES (:id_u, :id_k, :judul, :isi, :foto, TO_DATE(:tgl_buka, 'YYYY-MM-DD'))";
    $stid = oci_parse($conn, $sql);
    oci_bind_by_name($stid, ':id_u', $id_pengguna);
    oci_bind_by_name($stid, ':id_k', $id_kategori);
    oci_bind_by_name($stid, ':judul', $judul_kapsul);
    oci_bind_by_name($stid, ':isi', $isi_pesan);
    oci_bind_by_name($stid, ':foto', $nama_file);
    oci_bind_by_name($stid, ':tgl_buka', $tanggal_buka);

    if (oci_execute($stid)) {
        header("Location: index.php?pesan=Kapsul waktu berhasil disimpan dan dikunci!");
        exit;
    } else {
        $err = oci_error($stid);
        $error_msg = "Gagal menyimpan: " . $err['message'];
    }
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

    <div style="max-width: 640px; margin: 0 auto;">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:8px;">
            <h2 style="margin:0;">⏳ Buat Time Capsule Baru</h2>
            <a href="index.php">&larr; Kembali ke Dashboard</a>
        </div>
        <hr>

        <?php if (!empty($error_msg)): ?>
            <div class="error-alert"><?= htmlspecialchars($error_msg) ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <label for="judul_kapsul">Judul Kapsul</label>
            <input type="text" id="judul_kapsul" name="judul_kapsul" placeholder="Contoh: Pesan untuk Diri Sendiri di Tahun 2030" required>

            <label for="id_kategori">Kategori Kenangan</label>
            <select id="id_kategori" name="id_kategori" required>
                <?php while ($k = oci_fetch_assoc($kat_stid)): ?>
                    <option value="<?= $k['ID_KATEGORI'] ?>"><?= htmlspecialchars($k['NAMA_KATEGORI']) ?></option>
                <?php endwhile; ?>
            </select>

            <label for="tanggal_buka">Tanggal Kapsul Bisa Dibuka</label>
            <input type="date" id="tanggal_buka" name="tanggal_buka" required>

            <label for="isi_pesan">Isi Pesan / Kenangan</label>
            <textarea id="isi_pesan" name="isi_pesan" rows="5" placeholder="Tuliskan cerita, harapan, atau pesan yang ingin Anda baca kembali nanti..." required></textarea>

            <label for="foto">Lampiran Foto (Opsional - JPG/PNG)</label>
            <input type="file" id="foto" name="foto" accept="image/*">

            <button type="submit" style="width:100%;">🔒 Kunci & Simpan Kapsul</button>
        </form>
    </div>

</body>
</html>