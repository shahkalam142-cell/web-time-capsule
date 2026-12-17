<?php
include 'koneksi.php';
cek_login();

function h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$filter_status = $_GET['status'] ?? '';
if (!in_array($filter_status, ['TERBUKA', 'TERKUNCI'], true)) {
    $filter_status = '';
}

$sql_join = "SELECT pembuat, judul_kapsul, kategori,
                    TO_CHAR(tanggal_dibuat, 'DD-MM-YYYY') AS tgl_buat,
                    TO_CHAR(tanggal_buka, 'DD-MM-YYYY') AS tgl_buka,
                    status_kapsul
             FROM V_LAPORAN_KAPSUL";
if ($filter_status !== '') {
    $sql_join .= " WHERE status_kapsul = :st";
}
$sql_join .= " ORDER BY tanggal_buka ASC";

$laporan = [];
$total_terbuka = 0;
$total_terkunci = 0;
$error_msg = '';
$stid_join = oci_parse($conn, $sql_join);
if ($stid_join && $filter_status !== '') {
    oci_bind_by_name($stid_join, ':st', $filter_status);
}

if (!$stid_join || !oci_execute($stid_join)) {
    $err = oci_error($stid_join ?: $conn);
    error_log('Gagal memuat laporan kapsul: ' . $err['message']);
    $error_msg = 'Laporan belum dapat dimuat. Silakan coba kembali.';
} else {
    while ($row = oci_fetch_assoc($stid_join)) {
        $laporan[] = $row;
        if ($row['STATUS_KAPSUL'] === 'TERBUKA') {
            $total_terbuka++;
        } else {
            $total_terkunci++;
        }
    }
}

$kategori = [];
$group_error = '';
$sql_group = "SELECT kat.nama_kategori, COUNT(k.id_kapsul) AS total_kapsul
              FROM KATEGORI kat
              LEFT JOIN KAPSUL k ON kat.id_kategori = k.id_kategori
              GROUP BY kat.nama_kategori
              ORDER BY total_kapsul DESC, kat.nama_kategori ASC";
$stid_group = oci_parse($conn, $sql_group);
if (!$stid_group || !oci_execute($stid_group)) {
    $err = oci_error($stid_group ?: $conn);
    error_log('Gagal memuat rekap kategori: ' . $err['message']);
    $group_error = 'Rekap kategori belum dapat dimuat.';
} else {
    while ($row = oci_fetch_assoc($stid_group)) {
        $kategori[] = $row;
    }
}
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
    <main class="report-page">
        <header class="report-hero">
            <div>
                <p class="report-eyebrow">Ringkasan data</p>
                <h1>Laporan Time Capsule</h1>
                <p>Pantau kapsul berdasarkan status dan kategori.</p>
            </div>
            <a class="report-back-link" href="index.php">&larr; Kembali ke Dashboard</a>
        </header>

        <?php if ($error_msg !== ''): ?>
            <div class="error-alert report-error" role="alert"><?= h($error_msg) ?></div>
        <?php endif; ?>

        <section class="report-stats" aria-label="Ringkasan hasil laporan">
            <article class="report-stat-card">
                <span class="report-stat-icon report-stat-blue" aria-hidden="true">▤</span>
                <div>
                    <p>Kapsul ditampilkan</p>
                    <strong><?= count($laporan) ?></strong>
                </div>
            </article>
            <article class="report-stat-card">
                <span class="report-stat-icon report-stat-green" aria-hidden="true">✓</span>
                <div>
                    <p>Siap dibuka</p>
                    <strong><?= $total_terbuka ?></strong>
                </div>
            </article>
            <article class="report-stat-card">
                <span class="report-stat-icon report-stat-amber" aria-hidden="true">⌛</span>
                <div>
                    <p>Masih terkunci</p>
                    <strong><?= $total_terkunci ?></strong>
                </div>
            </article>
        </section>

        <section class="report-panel">
            <div class="report-section-heading">
                <div>
                    <h2>Daftar kapsul</h2>
                    <p>Data kapsul diurutkan berdasarkan tanggal buka.</p>
                </div>
                <form method="GET" class="report-filter">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="" <?= $filter_status === '' ? 'selected' : '' ?>>Semua status</option>
                        <option value="TERBUKA" <?= $filter_status === 'TERBUKA' ? 'selected' : '' ?>>Terbuka</option>
                        <option value="TERKUNCI" <?= $filter_status === 'TERKUNCI' ? 'selected' : '' ?>>Terkunci</option>
                    </select>
                    <button type="submit" class="report-filter-button">Terapkan</button>
                </form>
            </div>

            <?php if (empty($laporan) && $error_msg === ''): ?>
                <div class="report-empty">
                    <span aria-hidden="true">📭</span>
                    <h3>Belum ada data kapsul</h3>
                    <p><?= $filter_status === '' ? 'Belum ada kapsul yang tersimpan.' : 'Tidak ada kapsul dengan status ini.' ?></p>
                </div>
            <?php elseif (!empty($laporan)): ?>
                <div class="report-table-scroll" role="region" aria-label="Daftar kapsul" tabindex="0">
                    <table class="report-table">
                        <thead>
                            <tr>
                                <th>Pembuat</th>
                                <th>Judul kapsul</th>
                                <th>Kategori</th>
                                <th>Tanggal dibuat</th>
                                <th>Tanggal buka</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($laporan as $row): ?>
                                <?php $is_open = $row['STATUS_KAPSUL'] === 'TERBUKA'; ?>
                                <tr>
                                    <td><?= h($row['PEMBUAT']) ?></td>
                                    <td class="report-title-cell"><?= h($row['JUDUL_KAPSUL']) ?></td>
                                    <td><?= h($row['KATEGORI']) ?></td>
                                    <td><?= h($row['TGL_BUAT']) ?></td>
                                    <td><?= h($row['TGL_BUKA']) ?></td>
                                    <td>
                                        <span class="report-status <?= $is_open ? 'report-status-open' : 'report-status-locked' ?>">
                                            <?= $is_open ? 'Terbuka' : 'Terkunci' ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <section class="report-panel category-panel">
            <div class="report-section-heading">
                <div>
                    <h2>Kapsul per kategori</h2>
                    <p>Jumlah kapsul yang tersimpan pada setiap kategori.</p>
                </div>
            </div>

            <?php if ($group_error !== ''): ?>
                <p class="report-inline-error"><?= h($group_error) ?></p>
            <?php elseif (empty($kategori)): ?>
                <div class="report-empty report-empty-compact">
                    <p>Belum ada kategori untuk ditampilkan.</p>
                </div>
            <?php else: ?>
                <div class="category-summary-grid">
                    <?php foreach ($kategori as $row): ?>
                        <article class="category-summary-card">
                            <span><?= h($row['NAMA_KATEGORI']) ?></span>
                            <strong><?= (int) $row['TOTAL_KAPSUL'] ?></strong>
                            <small>kapsul tersimpan</small>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
