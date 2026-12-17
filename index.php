<?php
include 'koneksi.php';
cek_login();

$id_user = $_SESSION['id_pengguna'];
$is_admin = (($_SESSION['peran'] ?? '') === 'ADMIN');
$sql = "SELECT id_kapsul, judul_kapsul, kategori, pembuat,
               TO_CHAR(tanggal_dibuat, 'DD Mon YYYY') AS tgl_buat,
               TO_CHAR(tanggal_buka, 'DD Mon YYYY') AS tgl_buka,
               status_kapsul, sisa_hari
        FROM V_LAPORAN_KAPSUL";
if (!$is_admin) {
    $sql .= " WHERE id_pengguna = :id_u";
}
$sql .= " ORDER BY tanggal_buka ASC";
$stid = oci_parse($conn, $sql);
if (!$is_admin) {
    oci_bind_by_name($stid, ':id_u', $id_user);
}
oci_execute($stid);

$daftar_kapsul = [];
$total_terbuka = 0;
$total_terkunci = 0;
while ($r = oci_fetch_assoc($stid)) {
    $daftar_kapsul[] = $r;
    if ($r['STATUS_KAPSUL'] == 'TERBUKA') {
        $total_terbuka++;
    } else {
        $total_terkunci++;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Web Time Capsule</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* Banner Biru Utama */
        .hero-banner {
            background: linear-gradient(135deg, #0284c7 0%, #0369a1 60%, #1e3a8a 100%);
            color: #ffffff;
            padding: 28px 32px;
            border-radius: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
            margin-bottom: 24px;
            box-shadow: 0 12px 28px -8px rgba(2, 132, 199, 0.35);
        }
        .hero-banner h2 {
            color: #ffffff;
            margin-bottom: 4px;
            font-size: 1.55rem;
        }
        .hero-banner p {
            color: #e0f2fe;
            margin: 0;
            font-size: 0.92rem;
        }
        .nav-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .nav-btn {
            display: inline-block;
            padding: 9px 16px;
            border-radius: 10px;
            font-size: 0.88rem;
            font-weight: 600;
            text-decoration: none;
            background-color: rgba(255, 255, 255, 0.16);
            color: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.25);
            transition: all 0.2s ease;
        }
        .nav-btn:hover {
            background-color: #ffffff;
            color: #0369a1;
            text-decoration: none;
        }
        .nav-btn-primary {
            background-color: #f59e0b;
            color: #ffffff;
            border-color: #f59e0b;
        }
        .nav-btn-primary:hover {
            background-color: #d97706;
            color: #ffffff;
        }
        .nav-btn-danger {
            background-color: rgba(239, 68, 68, 0.25);
            border-color: rgba(252, 165, 165, 0.4);
        }
        .nav-btn-danger:hover {
            background-color: #ef4444;
            color: #ffffff;
        }
        .nav-btn-optional {
            background-color: transparent;
            color: #ffffff;
            border-style: dashed;
        }
        .nav-btn-optional:hover {
            background-color: #ffffff;
            color: #0369a1;
        }
        .admin-shortcuts {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 14px;
            margin-bottom: 24px;
        }
        .admin-shortcut {
            display: flex;
            align-items: center;
            gap: 13px;
            padding: 18px;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            background: #ffffff;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
            color: #1e293b;
            text-decoration: none;
            transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
        }
        .admin-shortcut:hover {
            transform: translateY(-2px);
            border-color: #7dd3fc;
            box-shadow: 0 10px 22px rgba(15, 23, 42, 0.08);
            text-decoration: none;
        }
        .admin-shortcut-icon {
            display: inline-flex;
            width: 46px;
            height: 46px;
            flex-shrink: 0;
            align-items: center;
            justify-content: center;
            border-radius: 13px;
            background: #e0f2fe;
            font-size: 1.35rem;
        }
        .admin-shortcut-copy {
            flex: 1;
        }
        .admin-shortcut-copy strong {
            display: block;
            color: #0f172a;
            font-size: 0.95rem;
        }
        .admin-shortcut-copy small {
            display: block;
            margin-top: 2px;
            color: #64748b;
            font-size: 0.78rem;
        }
        .admin-shortcut-arrow {
            color: #0284c7;
            font-size: 1.2rem;
            font-weight: 700;
        }

        /* 3 Kartu Ringkasan Statistik */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 16px;
            margin-bottom: 28px;
        }
        .stat-card {
            background-color: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 20px 24px;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            flex-shrink: 0;
        }
        .stat-info span {
            display: block;
            font-size: 0.82rem;
            color: #64748b;
            font-weight: 600;
        }
        .stat-info strong {
            font-family: 'Fraunces', serif;
            font-size: 1.5rem;
            color: #0f172a;
        }

        /* Layout Galeri Kartu Kapsul Waktu */
        .capsule-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(310px, 1fr));
            gap: 20px;
            margin-top: 16px;
        }
        .capsule-item {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 18px;
            padding: 22px;
            box-shadow: 0 6px 18px rgba(15, 23, 42, 0.05);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .capsule-item:hover {
            transform: translateY(-4px);
            box-shadow: 0 14px 28px rgba(15, 23, 42, 0.1);
        }
        .capsule-item.unlocked {
            border-top: 5px solid #16a34a;
        }
        .capsule-item.locked {
            border-top: 5px solid #f59e0b;
        }
        .cap-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
            gap: 8px;
        }
        .cap-cat {
            font-size: 0.78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #0369a1;
            background: #e0f2fe;
            padding: 4px 10px;
            border-radius: 999px;
        }
        .cap-status-open {
            font-size: 0.78rem;
            font-weight: 700;
            color: #15803d;
            background: #dcfce7;
            padding: 4px 10px;
            border-radius: 999px;
        }
        .cap-status-lock {
            font-size: 0.78rem;
            font-weight: 700;
            color: #b45309;
            background: #fef3c7;
            padding: 4px 10px;
            border-radius: 999px;
        }
        .cap-title {
            font-family: 'Fraunces', Georgia, serif;
            font-size: 1.25rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 6px;
            line-height: 1.35;
        }
        .cap-created {
            font-size: 0.82rem;
            color: #64748b;
            margin-bottom: 16px;
        }
        .cap-owner {
            margin-top: -10px;
            margin-bottom: 14px;
            color: #475569;
            font-size: 0.82rem;
        }
        .cap-timebox {
            background: #f8fafc;
            border: 1px dashed #cbd5e1;
            border-radius: 12px;
            padding: 12px 14px;
            margin-bottom: 18px;
        }
        .cap-timebox small {
            display: block;
            font-size: 0.75rem;
            color: #64748b;
            text-transform: uppercase;
            font-weight: 600;
        }
        .cap-timebox strong {
            font-size: 1rem;
            color: #0f172a;
        }
        .cap-timebox span {
            display: block;
            font-size: 0.82rem;
            margin-top: 2px;
            font-weight: 600;
        }
        .cap-actions {
            display: flex;
            gap: 8px;
            border-top: 1px solid #f1f5f9;
            padding-top: 14px;
        }
        .cap-btn {
            flex: 1;
            text-align: center;
            padding: 8px 10px;
            border-radius: 9px;
            font-size: 0.84rem;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.15s ease;
        }
        .cap-btn-open {
            background: #0284c7;
            color: #ffffff;
        }
        .cap-btn-open:hover {
            background: #0369a1;
            color: #ffffff;
            text-decoration: none;
        }
        .cap-btn-edit {
            background: #f1f5f9;
            color: #334155;
        }
        .cap-btn-edit:hover {
            background: #e2e8f0;
            color: #0f172a;
            text-decoration: none;
        }
        .cap-btn-del {
            background: #fee2e2;
            color: #b91c1c;
        }
        .cap-btn-del:hover {
            background: #dc2626;
            color: #ffffff;
            text-decoration: none;
        }
        .empty-vault {
            background: #ffffff;
            border: 2px dashed #cbd5e1;
            border-radius: 18px;
            padding: 48px 24px;
            text-align: center;
            margin-top: 16px;
        }
    </style>
</head>
<body>

    <div class="hero-banner">
        <div>
            <h2>⏳ Halo, <?= htmlspecialchars($_SESSION['nama_lengkap']) ?>!</h2>
            <p><?= $is_admin
                ? 'Kelola data dan pantau seluruh kapsul yang tersimpan.'
                : 'Setiap kapsul menyimpan cerita hari ini untuk dibuka kembali di masa depan.' ?></p>
        </div>
        <nav class="nav-actions" aria-label="Navigasi utama">
            <?php if ($is_admin): ?>
                <a href="kapsul_tambah.php" class="nav-btn nav-btn-optional">+ Buat Kapsul</a>
            <?php else: ?>
                <a href="kapsul_tambah.php" class="nav-btn nav-btn-primary">+ Buat Kapsul Baru</a>
                <a href="laporan.php" class="nav-btn">📊 Laporan & Rekap</a>
            <?php endif; ?>
            <a href="logout.php" class="nav-btn nav-btn-danger">Logout</a>
        </nav>
    </div>

    <?php if ($is_admin): ?>
        <section class="admin-shortcuts" aria-label="Menu administrator">
            <a class="admin-shortcut" href="kategori.php">
                <span class="admin-shortcut-icon" aria-hidden="true">🏷️</span>
                <span class="admin-shortcut-copy">
                    <strong>Kelola Kategori</strong>
                    <small>Tambah, ubah, dan hapus kategori</small>
                </span>
                <span class="admin-shortcut-arrow" aria-hidden="true">→</span>
            </a>
            <a class="admin-shortcut" href="pengguna.php">
                <span class="admin-shortcut-icon" aria-hidden="true">👥</span>
                <span class="admin-shortcut-copy">
                    <strong>Kelola Pengguna</strong>
                    <small>Atur akun pengguna aplikasi</small>
                </span>
                <span class="admin-shortcut-arrow" aria-hidden="true">→</span>
            </a>
            <a class="admin-shortcut" href="laporan.php">
                <span class="admin-shortcut-icon" aria-hidden="true">📊</span>
                <span class="admin-shortcut-copy">
                    <strong>Laporan & Rekap</strong>
                    <small>Lihat status kapsul dan kategori</small>
                </span>
                <span class="admin-shortcut-arrow" aria-hidden="true">→</span>
            </a>
        </section>
    <?php endif; ?>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon" style="background:#e0f2fe; color:#0284c7;">📦</div>
            <div class="stat-info">
                <span><?= $is_admin ? 'Total Kapsul' : 'Total Kapsul Saya' ?></span>
                <strong><?= count($daftar_kapsul) ?> Kapsul</strong>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background:#dcfce7; color:#15803d;">🔓</div>
            <div class="stat-info">
                <span>Siap Dibuka</span>
                <strong><?= $total_terbuka ?> Kapsul</strong>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background:#fef3c7; color:#d97706;">🔒</div>
            <div class="stat-info">
                <span>Tersegel Waktu</span>
                <strong><?= $total_terkunci ?> Kapsul</strong>
            </div>
        </div>
    </div>

    <?php if (isset($_GET['pesan'])): ?>
        <p style="background:#dcfce7; color:#15803d; border:1px solid #bbf7d0; padding:12px 16px; border-radius:12px; font-weight:600; margin-bottom:20px;">
            ✅ <?= htmlspecialchars($_GET['pesan']) ?>
        </p>
    <?php endif; ?>

    <div style="display:flex; justify-content:space-between; align-items:center;">
        <h3 style="margin:0;"><?= $is_admin ? 'Semua Kapsul Waktu' : 'Galeri Kapsul Waktu Saya' ?></h3>
        <span style="font-size:0.85rem; color:#64748b;">Diurutkan berdasarkan tanggal buka terdekat</span>
    </div>

    <?php if (count($daftar_kapsul) === 0): ?>
        <div class="empty-vault">
            <div style="font-size:40px; margin-bottom:10px;">⏳</div>
            <h3><?= $is_admin ? 'Belum Ada Kapsul Tersimpan' : 'Belum Ada Kapsul Waktu' ?></h3>
            <p><?= $is_admin
                ? 'Kapsul yang dibuat pengguna akan tampil di halaman ini.'
                : 'Mulai simpan pesan, target, atau foto kenangan pertamamu sekarang.' ?></p>
            <?php if (!$is_admin): ?>
                <a href="kapsul_tambah.php" class="nav-btn nav-btn-primary" style="margin-top:8px;">+ Buat Kapsul Pertama</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="capsule-grid">
            <?php foreach ($daftar_kapsul as $row): 
                $is_open = ($row['STATUS_KAPSUL'] == 'TERBUKA');
            ?>
            <div class="capsule-item <?= $is_open ? 'unlocked' : 'locked' ?>">
                <div>
                    <div class="cap-top">
                        <span class="cap-cat"><?= htmlspecialchars($row['KATEGORI']) ?></span>
                        <?php if ($is_open): ?>
                            <span class="cap-status-open">🔓 Terbuka</span>
                        <?php else: ?>
                            <span class="cap-status-lock">🔒 Terkunci</span>
                        <?php endif; ?>
                    </div>

                    <div class="cap-title"><?= htmlspecialchars($row['JUDUL_KAPSUL']) ?></div>
                    <?php if ($is_admin): ?>
                        <div class="cap-owner">Pemilik: <?= htmlspecialchars($row['PEMBUAT'], ENT_QUOTES, 'UTF-8') ?></div>
                    <?php endif; ?>
                    <div class="cap-created">Dibuat pada <?= $row['TGL_BUAT'] ?></div>

                    <div class="cap-timebox">
                        <small>Jadwal Pembukaan</small>
                        <strong>📅 <?= $row['TGL_BUKA'] ?></strong>
                        <?php if ($is_open): ?>
                            <span style="color:#15803d;">✨ Kapsul sudah dapat dibaca</span>
                        <?php else: ?>
                            <span style="color:#d97706;">⏳ Terbuka dalam <?= $row['SISA_HARI'] ?> hari lagi</span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="cap-actions">
                    <a href="kapsul_buka.php?id=<?= $row['ID_KAPSUL'] ?>" class="cap-btn cap-btn-open">
                        <?= $is_open ? 'Baca Isi' : 'Lihat Segel' ?>
                    </a>
                    <?php if (!$is_admin): ?>
                        <a href="kapsul_edit.php?id=<?= $row['ID_KAPSUL'] ?>" class="cap-btn cap-btn-edit">Ubah</a>
                        <a href="kapsul_hapus.php?id=<?= $row['ID_KAPSUL'] ?>" class="cap-btn cap-btn-del" onclick="return confirm('Hapus kapsul ini?')">Hapus</a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</body>
</html>