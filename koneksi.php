<?php
session_start();
$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'pengaduan_sekolah';

$conn = mysqli_connect($host, $user, $pass, $db);
if (!$conn) {
    die('Koneksi gagal: ' . mysqli_connect_error());
}
?>