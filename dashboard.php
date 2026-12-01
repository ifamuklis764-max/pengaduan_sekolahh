<?php
require_once __DIR__ . '/../auth/cek_role.php';
cek_role('petugas');

$statsResult = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total,
            COALESCE(SUM(status = 'Baru'), 0) AS baru,
            COALESCE(SUM(status = 'Diproses'), 0) AS diproses,
            COALESCE(SUM(status = 'Selesai'), 0) AS selesai
     FROM complaints"
);
if (!$statsResult) {
    die('Gagal mengambil ringkasan pengaduan: ' . mysqli_error($conn));
}
$stats = mysqli_fetch_assoc($statsResult);

$latest = mysqli_query(
    $conn,
    "SELECT c.id, c.nomor_pengaduan, c.judul, c.tanggal, c.status,
            u.nama AS pelapor, cat.nama_kategori
     FROM complaints c
     JOIN users u ON c.user_id = u.id
     JOIN categories cat ON c.category_id = cat.id
     ORDER BY c.id DESC
     LIMIT 6"
);
if (!$latest) {
    die('Gagal mengambil pengaduan terbaru: ' . mysqli_error($conn));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard Petugas — RuangSuara</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/app.css" rel="stylesheet">
</head>
<body>
<nav class="navbar app-navbar px-3 px-lg-4">
    <a class="navbar-brand d-flex align-items-center" href="dashboard.php"><span class="brand-mark">RS</span>RuangSuara</a>
    <div class="d-flex align-items-center gap-3">
        <span class="navbar-text">Petugas · <?= htmlspecialchars($_SESSION['nama']) ?></span>
        <a href="../auth/logout.php" class="btn btn-light btn-sm px-3">Keluar</a>
    </div>
</nav>
<div class="app-shell">
    <aside class="app-sidebar">
        <span class="sidebar-label">MENU UTAMA</span>
        <a class="sidebar-link active" href="dashboard.php"><span class="sidebar-icon">⌂</span>Dashboard</a>
        <a class="sidebar-link" href="daftar_pengaduan.php"><span class="sidebar-icon">▤</span>Data pengaduan</a>
        <a class="sidebar-link" href="../laporan.php"><span class="sidebar-icon">▥</span>Laporan</a>
    </aside>
    <main class="app-content">
        <header class="page-heading">
            <div>
                <span class="eyebrow">Ringkasan tindak lanjut</span>
                <h1>Dashboard petugas</h1>
                <p>Kelola laporan masuk dan pantau pekerjaan yang perlu ditindaklanjuti.</p>
            </div>
            <a href="daftar_pengaduan.php" class="btn btn-primary px-4 py-2">Kelola pengaduan</a>
        </header>
        <section class="row g-3 mb-4" aria-label="Ringkasan pengaduan">
            <?php foreach ([
                ['Semua pengaduan', $stats['total'], 'T'],
                ['Perlu ditinjau', $stats['baru'], 'B'],
                ['Sedang diproses', $stats['diproses'], 'P'],
                ['Selesai', $stats['selesai'], 'S'],
            ] as [$label, $value, $icon]): ?>
                <div class="col-6 col-xl-3"><article class="stat-card"><span class="stat-icon"><?= $icon ?></span><span class="stat-label d-block mt-3"><?= $label ?></span><strong class="stat-value"><?= (int) $value ?></strong></article></div>
            <?php endforeach; ?>
        </section>
        <section class="surface-card p-0 mb-4">
            <div class="section-title-row">
                <div><h2 class="h5 fw-bold mb-1">Perlu perhatian</h2><p class="muted-copy small">Pengaduan terbaru untuk ditinjau.</p></div>
                <a href="daftar_pengaduan.php" class="btn btn-outline-primary btn-sm">Kelola semua</a>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Nomor</th><th>Pelapor</th><th>Kategori</th><th>Judul</th><th>Tanggal</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php $hasRows = false; while ($row = mysqli_fetch_assoc($latest)): $hasRows = true; ?>
                        <?php $statusClass = $row['status'] === 'Baru' ? 'status-baru' : ($row['status'] === 'Diproses' ? 'status-diproses' : 'status-selesai'); ?>
                        <tr>
                            <td class="fw-semibold"><?= htmlspecialchars($row['nomor_pengaduan']) ?></td>
                            <td><?= htmlspecialchars($row['pelapor']) ?></td>
                            <td><?= htmlspecialchars($row['nama_kategori']) ?></td>
                            <td><?= htmlspecialchars($row['judul']) ?></td>
                            <td><?= htmlspecialchars($row['tanggal']) ?></td>
                            <td><span class="badge <?= $statusClass ?>"><?= htmlspecialchars($row['status']) ?></span></td>
                        </tr>
                    <?php endwhile; ?>
                    <?php if (!$hasRows): ?><tr><td colspan="6"><div class="empty-state"><strong>Belum ada pengaduan masuk</strong>Laporan baru akan ditampilkan di sini.</div></td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
        <section class="row g-3">
            <div class="col-md-6"><a class="quick-link-card" href="daftar_pengaduan.php"><span class="stat-icon">▤</span><span><strong>Data pengaduan</strong><small>Perbarui status tindak lanjut</small></span><b>→</b></a></div>
            <div class="col-md-6"><a class="quick-link-card" href="../laporan.php"><span class="stat-icon">▥</span><span><strong>Laporan</strong><small>Lihat rekap dan unduh CSV</small></span><b>→</b></a></div>
        </section>
    </main>
</div>
</body>
</html>
