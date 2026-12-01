<?php
require_once __DIR__ . '/config/koneksi.php';

if (isset($_SESSION['user_id'], $_SESSION['role'])) {
    if ($_SESSION['role'] === 'pelapor') {
        header('Location: pelapor/dashboard.php');
    } elseif ($_SESSION['role'] === 'petugas') {
        header('Location: petugas/dashboard.php');
    } elseif ($_SESSION['role'] === 'admin') {
        header('Location: admin/dashboard.php');
    } else {
        session_destroy();
        header('Location: auth/login.php');
    }
    exit;
}

$statsResult = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total,
            COALESCE(SUM(status = 'Selesai'), 0) AS selesai,
            COALESCE(SUM(status IN ('Baru', 'Diproses')), 0) AS ditangani
     FROM complaints"
);
if (!$statsResult) {
    die('Gagal mengambil ringkasan layanan: ' . mysqli_error($conn));
}
$stats = mysqli_fetch_assoc($statsResult);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>RuangSuara — Sampaikan Aspirasimu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/app.css" rel="stylesheet">
</head>
<body class="landing-page">
<nav class="navbar app-navbar px-3 px-lg-5">
    <a class="navbar-brand d-flex align-items-center" href="index.php"><span class="brand-mark">RS</span>RuangSuara</a>
    <div class="d-flex align-items-center gap-2">
        <a href="auth/login.php" class="btn btn-light px-3">Masuk</a>
        <a href="auth/login.php" class="btn btn-primary px-3">Buat pengaduan</a>
    </div>
</nav>
<main>
    <section class="landing-hero">
        <div class="landing-hero-inner">
            <div class="landing-copy">
                <span class="eyebrow">Ruang aspirasi warga sekolah</span>
                <h1>Sampaikan masalah.<br><span>Kami tindak lanjuti.</span></h1>
                <p>Laporkan kendala atau sampaikan masukan tentang lingkungan sekolah dengan mudah. Pantau prosesnya sampai selesai.</p>
                <div class="d-flex flex-wrap gap-2 mt-4">
                    <a href="auth/login.php" class="btn btn-primary btn-lg px-4">Sampaikan pengaduan <span aria-hidden="true">→</span></a>
                    <a href="#cara-kerja" class="btn btn-light btn-lg px-4">Pelajari caranya</a>
                </div>
                <div class="landing-trust"><span class="trust-dot"></span>Ditangani oleh petugas sekolah</div>
            </div>
            <div class="landing-visual" aria-hidden="true">
                <div class="visual-orbit orbit-one"></div>
                <div class="visual-orbit orbit-two"></div>
                <div class="visual-card">
                    <div class="visual-card-top"><span class="visual-icon">PS</span><span class="visual-live">LAYANAN AKTIF</span></div>
                    <p class="visual-caption">Laporan kamu</p>
                    <strong class="visual-title">Didengar dan<br>ditindaklanjuti.</strong>
                    <div class="visual-progress"><span></span></div>
                    <div class="visual-status"><span>Proses penanganan</span><b>Transparan</b></div>
                </div>
                <span class="floating-note note-top">✓ Mudah disampaikan</span>
                <span class="floating-note note-bottom">↗ Pantau status laporan</span>
            </div>
        </div>
    </section>
    <section class="landing-stats app-content" aria-label="Statistik pengaduan">
        <div class="landing-stat"><span class="landing-stat-icon">▤</span><span><strong><?= (int) $stats['total'] ?></strong><small>Total pengaduan</small></span></div>
        <div class="landing-stat"><span class="landing-stat-icon">✓</span><span><strong><?= (int) $stats['selesai'] ?></strong><small>Telah diselesaikan</small></span></div>
        <div class="landing-stat"><span class="landing-stat-icon">↗</span><span><strong><?= (int) $stats['ditangani'] ?></strong><small>Dalam penanganan</small></span></div>
    </section>
    <section id="cara-kerja" class="app-content landing-how">
        <div class="text-center mb-4"><span class="eyebrow">Mudah dan transparan</span><h2 class="section-heading">Cara menyampaikan pengaduan</h2><p class="muted-copy">Tiga langkah sederhana untuk menyampaikan aspirasi.</p></div>
        <div class="row g-3">
            <div class="col-md-4"><article class="how-card"><span class="how-number">01</span><h3>Buat laporan</h3><p>Masuk ke akun dan tulis pengaduan dengan kategori serta detail yang jelas.</p></article></div>
            <div class="col-md-4"><article class="how-card"><span class="how-number">02</span><h3>Petugas meninjau</h3><p>Petugas sekolah memeriksa laporan dan memperbarui status penanganan.</p></article></div>
            <div class="col-md-4"><article class="how-card"><span class="how-number">03</span><h3>Pantau hasilnya</h3><p>Lihat perkembangan dan hasil penanganan dari halaman pengaduanmu.</p></article></div>
        </div>
    </section>
    <section class="landing-cta app-content">
        <div><span class="eyebrow">Suaramu berarti</span><h2>Yuk, bantu buat sekolah lebih baik.</h2><p>Setiap masukan membantu sekolah menjadi lingkungan yang lebih nyaman.</p></div>
        <a href="auth/login.php" class="btn btn-primary btn-lg px-4">Mulai sekarang <span aria-hidden="true">→</span></a>
    </section>
</main>
<footer class="landing-footer"><span>© <?= date('Y') ?> RuangSuara</span><span>Layanan aspirasi warga sekolah</span></footer>
</body>
</html>
