<?php
include 'koneksi.php';
cek_login();

$id_kapsul = $_GET['id'] ?? 0;

$cek = oci_parse($conn, "SELECT nama_file_foto FROM KAPSUL WHERE id_kapsul = :id AND id_pengguna = :id_u");
oci_bind_by_name($cek, ':id', $id_kapsul);
oci_bind_by_name($cek, ':id_u', $_SESSION['id_pengguna']);
oci_execute($cek);
if ($row = oci_fetch_assoc($cek)) {
    if (!empty($row['NAMA_FILE_FOTO']) && file_exists("uploads/" . $row['NAMA_FILE_FOTO'])) {
        unlink("uploads/" . $row['NAMA_FILE_FOTO']);
    }
}

$del = oci_parse($conn, "DELETE FROM KAPSUL WHERE id_kapsul = :id AND id_pengguna = :id_u");
oci_bind_by_name($del, ':id', $id_kapsul);
oci_bind_by_name($del, ':id_u', $_SESSION['id_pengguna']);
oci_execute($del);

header("Location: index.php?pesan=Kapsul berhasil dihapus!");
exit;
?>