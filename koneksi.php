<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$db_user = "TIMECAPSULE";
$db_pass = "kapsul123";
$db_conn = "localhost:1521/XE";

$conn = oci_connect($db_user, $db_pass, $db_conn, 'AL32UTF8');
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
?>