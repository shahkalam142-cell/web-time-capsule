<?php
include 'koneksi.php';

$error = "";
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    $sql = "SELECT id_pengguna, nama_lengkap FROM PENGGUNA WHERE username = :u AND password = :p";
    $stid = oci_parse($conn, $sql);
    oci_bind_by_name($stid, ':u', $username);
    oci_bind_by_name($stid, ':p', $password);
    oci_execute($stid);

    if ($row = oci_fetch_assoc($stid)) {
        $_SESSION['id_pengguna']  = $row['ID_PENGGUNA'];
        $_SESSION['nama_lengkap'] = $row['NAMA_LENGKAP'];
        header("Location: index.php");
        exit;
    } else {
        $error = "Username atau Password salah!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Web Time Capsule</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* Animasi Latar Gradien Bergerak Halus */
        body.login-page {
            background: linear-gradient(-45deg, #e0f2fe, #bae6fd, #fef3c7, #e0e7ff);
            background-size: 300% 300%;
            animation: skyFlow 12s ease infinite;
        }

        @keyframes skyFlow {
            0%   { background-position: 0% 50%; }
            50%  { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        /* Animasi Kartu Login Muncul Halus */
        .login-card {
            animation: cardEntrance 0.65s cubic-bezier(0.22, 1, 0.36, 1) forwards;
        }

        @keyframes cardEntrance {
            from {
                opacity: 0;
                transform: translateY(22px) scale(0.98);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        /* Animasi Ikon Jam Pasir Mengambang Lembut */
        .login-icon {
            animation: iconFloat 3.5s ease-in-out infinite;
        }

        @keyframes iconFloat {
            0%, 100% { transform: translateY(0); }
            50%      { transform: translateY(-6px); }
        }

        /* Input Fokus Lebih Halus */
        .login-card input[type="text"],
        .login-card input[type="password"] {
            transition: border-color 0.25s ease, box-shadow 0.25s ease, background-color 0.25s ease;
        }

        /* Tombol Masuk dengan Efek Shimmer & Hover Interaktif */
        .btn-vault {
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            margin-top: 10px;
            padding: 14px 20px;
            font-size: 0.98rem;
            font-weight: 700;
            letter-spacing: 0.02em;
            color: #ffffff;
            background: linear-gradient(135deg, #0284c7 0%, #0369a1 50%, #f59e0b 140%);
            background-size: 160% 100%;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            box-shadow: 0 8px 20px -4px rgba(2, 132, 199, 0.4);
            transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1),
                        box-shadow 0.25s ease,
                        background-position 0.4s ease;
        }

        /* Kilau Cahaya Melintas Otomatis */
        .btn-vault::before {
            content: "";
            position: absolute;
            top: 0;
            left: -100%;
            width: 60%;
            height: 100%;
            background: linear-gradient(
                120deg,
                transparent,
                rgba(255, 255, 255, 0.35),
                transparent
            );
            transform: skewX(-25deg);
            animation: buttonShimmer 3.8s infinite;
        }

        @keyframes buttonShimmer {
            0%   { left: -100%; }
            45%  { left: 150%; }
            100% { left: 150%; }
        }

        /* Efek Saat Kursor Diarahkan ke Tombol */
        .btn-vault:hover {
            transform: translateY(-3px);
            background-position: 100% 0;
            box-shadow: 0 12px 26px -4px rgba(245, 158, 11, 0.45),
                        0 6px 14px -2px rgba(2, 132, 199, 0.3);
        }

        /* Efek Saat Tombol Diklik */
        .btn-vault:active {
            transform: translateY(0) scale(0.98);
            box-shadow: 0 4px 10px rgba(2, 132, 199, 0.3);
        }

        .btn-vault .arrow-icon {
            display: inline-block;
            transition: transform 0.25s ease;
        }

        .btn-vault:hover .arrow-icon {
            transform: translateX(5px);
        }
    </style>
</head>
<body class="login-page">

    <div class="login-card">
        <div class="login-header">
            <div class="login-icon">⏳</div>
            <h2>Web Time Capsule</h2>
            <p>Masuk untuk membuka atau menyimpan kenangan</p>
        </div>

        <?php if ($error): ?>
            <div class="error-alert"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" placeholder="Masukkan username" required>

            <label for="password">Password</label>
            <input type="password" id="password" name="password" placeholder="Masukkan password" required>

            <button type="submit" class="btn-vault">
                <span>Masuk ke Brankas Waktu</span>
                <span class="arrow-icon">➔</span>
            </button>
        </form>

        <p style="text-align:center; margin-top:20px; margin-bottom:0; font-size:0.83rem; color:#64748b;">
            Akun uji coba: <b>andi</b> / <b>12345</b>
        </p>
    </div>

</body>
</html>