<?php
include 'koneksi.php';
cek_login();

$id_kapsul = $_GET['id'] ?? 0;
$sql = "SELECT judul_kapsul, pembuat, kategori, isi_pesan, nama_file_foto,
               TO_CHAR(tanggal_dibuat, 'DD Month YYYY') AS tgl_buat,
               TO_CHAR(tanggal_buka, 'DD Month YYYY') AS tgl_buka,
               status_kapsul, sisa_hari
        FROM V_LAPORAN_KAPSUL 
        WHERE id_kapsul = :id";
$stid = oci_parse($conn, $sql);
oci_bind_by_name($stid, ':id', $id_kapsul);
oci_execute($stid);
$kapsul = oci_fetch_assoc($stid);

if (!$kapsul) {
    die("Kapsul tidak ditemukan.");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Kapsul - Web Time Capsule</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <div style="max-width: 720px; margin: 0 auto;">
        <div style="margin-bottom: 14px;">
            <a href="index.php">&larr; Kembali ke Dashboard</a>
        </div>

        <h2 style="margin-bottom: 6px;"><?= htmlspecialchars($kapsul['JUDUL_KAPSUL']) ?></h2>
        <p style="font-size: 0.9rem;">
            <b>Kategori:</b> <?= htmlspecialchars($kapsul['KATEGORI']) ?> &nbsp;|&nbsp; 
            <b>Dibuat pada:</b> <?= $kapsul['TGL_BUAT'] ?>
        </p>
        <hr>

        <?php if ($kapsul['STATUS_KAPSUL'] === 'TERKUNCI'): ?>
            <div style="background: linear-gradient(135deg, #111827 0%, #1f2937 100%); color: #f8fafc; border-top: 5px solid #d97706; border-radius: 16px; padding: 42px 32px; text-align: center; box-shadow: 0 20px 35px -10px rgba(0, 0, 0, 0.25);">
                <div style="font-size: 42px; margin-bottom: 12px;">🔒</div>
                <h3 style="color: #fef3c7; font-size: 1.35rem; margin-bottom: 8px;">KAPSUL INI MASIH TERKUNCI</h3>
                <p style="color: #cbd5e1; margin-bottom: 16px;">Pesan dan foto di dalam kapsul ini disegel oleh waktu hingga tanggal:</p>
                <div style="display: inline-block; background: rgba(217, 119, 6, 0.2); border: 1px solid #d97706; color: #fcd34d; padding: 10px 24px; border-radius: 10px; font-family: 'Fraunces', serif; font-size: 1.4rem; font-weight: 700; margin-bottom: 16px;">
                    <?= $kapsul['TGL_BUKA'] ?>
                </div>
                <p style="color: #94a3b8; margin: 0; font-size: 0.92rem;">
                    Sisa waktu tunggu: <b style="color: #ffffff;"><?= $kapsul['SISA_HARI'] ?> hari lagi</b>
                </p>
            </div>
        <?php else: ?>
            <div style="background: #ffffff; border: 1px solid #e7e5e4; border-left: 5px solid #15803d; border-radius: 16px; padding: 32px; box-shadow: 0 4px 16px rgba(28, 25, 23, 0.06);">
                <div style="margin-bottom: 18px;">
                    <span style="display: inline-block; padding: 5px 14px; border-radius: 999px; background: #dcfce7; color: #15803d; font-weight: 700; font-size: 0.82rem;">
                        🔓 KAPSUL TERBUKA (Sejak <?= $kapsul['TGL_BUKA'] ?>)
                    </span>
                </div>

                <p style="white-space: pre-line; font-size: 1.02rem; color: #1c1917; line-height: 1.8;">
                    <?= htmlspecialchars($kapsul['ISI_PESAN']) ?>
                </p>
                
                <?php if (!empty($kapsul['NAMA_FILE_FOTO'])): ?>
                    <hr>
                    <p style="font-weight: 600; color: #111827; margin-bottom: 8px;">📸 Foto Kenangan:</p>
                    <img src="uploads/<?= htmlspecialchars($kapsul['NAMA_FILE_FOTO']) ?>" alt="Foto Kenangan">
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

</body>
</html>