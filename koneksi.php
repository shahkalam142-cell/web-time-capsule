<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$db_user = "SYSTEM";
$db_pass = "localhost";
$db_conn = "localhost:1521/XEPDB1";

$conn = oci_connect(
    $db_user,
    $db_pass,
    $db_conn,
    'AL32UTF8'
);

if (!$conn) {
    $e = oci_error();
    die("Koneksi Oracle Gagal: " . htmlentities($e['message']));
}

function cek_login() {
    if (!isset($_SESSION['id_pengguna'])) {
        header("Location: login.php");
        exit;
    }
}

function cek_admin() {
    cek_login();
    if (!isset($_SESSION['peran']) || $_SESSION['peran'] !== 'ADMIN') {
        http_response_code(403);
        exit('Akses khusus admin.');
    }
}
?>