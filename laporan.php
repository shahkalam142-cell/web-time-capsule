<?php
include 'koneksi.php';
cek_login();

$filter_status = $_GET['status'] ?? '';

if ($filter_status === 'TERBUKA' || $filter_status === 'TERKUNCI') {
    $sql_join = "SELECT pembuat, judul_kapsul, kategori, 
                        TO_CHAR(tanggal_dibuat, 'DD-MM-YYYY') AS tgl_buat,
                        TO_CHAR(tanggal_buka, 'DD-MM-YYYY') AS tgl_buka,
                        status_kapsul
                 FROM V_LAPORAN_KAPSUL 
                 WHERE status_kapsul = :st
                 ORDER BY tanggal_buka ASC";
    $stid_join = oci_parse($conn, $sql_join);
    oci_bind_by_name($stid_join, ':st', $filter_status);
} else {
    $sql_join = "SELECT pembuat, judul_kapsul, kategori, 
                        TO_CHAR(tanggal_dibuat, 'DD-MM-YYYY') AS tgl_buat,
                        TO_CHAR(tanggal_buka, 'DD-MM-YYYY') AS tgl_buka,
                        status_kapsul
                 FROM V_LAPORAN_KAPSUL 
                 ORDER BY tanggal_buka ASC";
    $stid_join = oci_parse($conn, $sql_join);
}
oci_execute($stid_join);

$sql_group = "SELECT kat.nama_kategori, COUNT(k.id_kapsul) AS total_kapsul
              FROM KATEGORI kat
              LEFT JOIN KAPSUL k ON kat.id_kategori = k.id_kategori
              GROUP BY kat.nama_kategori
              ORDER BY total_kapsul DESC";
$stid_group = oci_parse($conn, $sql_group);
oci_execute($stid_group);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Time Capsule - Web Time Capsule</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
        <div>
            <h2 style="margin-bottom:4px;">📊 Laporan Seluruh Kapsul Waktu</h2>
            <p style="margin:0; font-size:0.9rem;">Rekapitulasi data dari relasi 3 tabel (JOIN) dan pengelompokan kategori.</p>
        </div>
        <a href="index.php">&larr; Kembali ke Dashboard</a>
    </div>
    <hr>

    <form method="GET" style="max-width:380px; padding:18px 22px; margin-bottom:22px;">
        <label for="status" style="margin-bottom:8px;">Filter Status Kapsul</label>
        <select id="status" name="status" onchange="this.form.submit()" style="margin-bottom:0;">
            <option value="">-- Semua Status --</option>
            <option value="TERBUKA" <?= ($filter_status == 'TERBUKA') ? 'selected' : '' ?>>TERBUKA</option>
            <option value="TERKUNCI" <?= ($filter_status == 'TERKUNCI') ? 'selected' : '' ?>>TERKUNCI</option>
        </select>
    </form>

    <table>
        <thead>
            <tr>
                <th>Pembuat Kapsul</th>
                <th>Judul Kapsul</th>
                <th>Kategori</th>
                <th>Tanggal Dibuat</th>
                <th>Tanggal Buka</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($r = oci_fetch_assoc($stid_join)): ?>
            <tr>
                <td><?= htmlspecialchars($r['PEMBUAT']) ?></td>
                <td><strong><?= htmlspecialchars($r['JUDUL_KAPSUL']) ?></strong></td>
                <td><?= htmlspecialchars($r['KATEGORI']) ?></td>
                <td><?= $r['TGL_BUAT'] ?></td>
                <td><?= $r['TGL_BUKA'] ?></td>
                <td>
                    <?php if ($r['STATUS_KAPSUL'] === 'TERBUKA'): ?>
                        <span style="display:inline-block; padding:4px 12px; border-radius:999px; background:#dcfce7; color:#15803d; font-weight:700; font-size:0.82rem;">TERBUKA</span>
                    <?php else: ?>
                        <span style="display:inline-block; padding:4px 12px; border-radius:999px; background:#fee2e2; color:#b91c1c; font-weight:700; font-size:0.82rem;">TERKUNCI</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>

    <hr>

    <h3>Rekap Jumlah Kapsul per Kategori (GROUP BY)</h3>
    <table style="max-width: 520px;">
        <thead>
            <tr>
                <th>Nama Kategori</th>
                <th style="text-align:center;">Jumlah Kapsul</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($g = oci_fetch_assoc($stid_group)): ?>
            <tr>
                <td><strong><?= htmlspecialchars($g['NAMA_KATEGORI']) ?></strong></td>
                <td style="text-align:center; font-weight:700;"><?= $g['TOTAL_KAPSUL'] ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>

</body>
</html>