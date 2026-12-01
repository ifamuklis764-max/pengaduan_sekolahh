<?php
require_once __DIR__ . '/../config/koneksi.php';

function cek_login() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: /pengaduan_sekolah/auth/login.php');
        exit;
    }
}

function cek_role($role) {
    cek_login();
    if ($_SESSION['role'] !== $role) {
        echo "<script>alert('Akses ditolak!');window.location='../auth/login.php';</script>";
        exit;
    }
}
?>