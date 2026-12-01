<?php
require_once __DIR__ . '/auth/cek_role.php';
cek_login();

if (!in_array($_SESSION['role'] ?? '', ['admin', 'petugas'], true)) {
    header('Location: index.php');
    exit;
}

$startDate = trim($_GET['mulai'] ?? '');
$endDate = trim($_GET['sampai'] ?? '');
$status = $_GET['status'] ?? '';
$allowedStatuses = ['Baru', 'Diproses', 'Selesai'];
$error = '';

foreach (['mulai' => $startDate, 'sampai' => $endDate] as $label => $date) {
    if ($date !== '') {
        $parsed = DateTime::createFromFormat('!Y-m-d', $date);
        if (!$parsed || $parsed->format('Y-m-d') !== $date) {
            $error = 'Format tanggal tidak valid.';
            break;
        }
    }
}
if ($startDate !== '' && $endDate !== '' && $startDate > $endDate) {
    $error = 'Tanggal mulai tidak boleh lebih besar dari tanggal akhir.';
}
if (!in_array($status, $allowedStatuses, true)) {
    $status = '';
}

$reports = [];
$statusCounts = ['Baru' => 0, 'Diproses' => 0, 'Selesai' => 0];
$categoryCounts = [];
if ($error === '') {
    $stmt = mysqli_prepare(
        $conn,
        "SELECT c.nomor_pengaduan, c.judul, c.isi, c.tanggal, c.status,
                u.nama AS pelapor, cat.nama_kategori
         FROM complaints c
         JOIN users u ON c.user_id = u.id
         JOIN categories cat ON c.category_id = cat.id
         WHERE (? = '' OR DATE(c.tanggal) >= ?)
           AND (? = '' OR DATE(c.tanggal) <= ?)
           AND (? = '' OR c.status = ?)
         ORDER BY c.tanggal DESC, c.id DESC"
    );
    if (!$stmt) {
        die('Gagal menyiapkan laporan: ' . mysqli_error($conn));
    }
    mysqli_stmt_bind_param($stmt, 'ssssss', $startDate, $startDate, $endDate, $endDate, $status, $status);
    if (!mysqli_stmt_execute($stmt)) {
        die('Gagal mengambil data laporan: ' . mysqli_stmt_error($stmt));
    }
    $result = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($result)) {
        $reports[] = $row;
        if (isset($statusCounts[$row['status']])) {
            $statusCounts[$row['status']]++;
        }
        $categoryCounts[$row['nama_kategori']] = ($categoryCounts[$row['nama_kategori']] ?? 0) + 1;
    }
    mysqli_stmt_close($stmt);
}

if (isset($_GET['unduh']) && $_GET['unduh'] === 'csv' && $error === '') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan-pengaduan-' . date('Y-m-d') . '.csv"');
    $output = fopen('php://output', 'w');
    if ($output === false) {
        die('Gagal menyiapkan file laporan.');
    }
    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, ['Nomor Pengaduan', 'Tanggal', 'Pelapor', 'Kategori', 'Judul', 'Isi Pengaduan', 'Status']);
    foreach ($reports as $row) {
        $values = [
            $row['nomor_pengaduan'], $row['tanggal'], $row['pelapor'],
            $row['nama_kategori'], $row['judul'], $row['isi'], $row['status'],
        ];
        foreach ($values as &$value) {
            $value = (string) $value;
            if (preg_match('/^[\s]*[=+\-@]/u', $value)) {
                $value = "'" . $value;
            }
        }
        unset($value);
        fputcsv($output, $values);
    }
    fclose($output);
    exit;
}

$total = count($reports);
$maxCategory = $categoryCounts ? max($categoryCounts) : 0;
$role = $_SESSION['role'];
$dashboardUrl = $role === 'admin' ? 'admin/dashboard.php' : 'petugas/dashboard.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Pengaduan — RuangSuara</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/app.css" rel="stylesheet">
</head>
<body>
<nav class="navbar app-navbar px-3 px-lg-4">
    <a class="navbar-brand d-flex align-items-center" href="<?= $dashboardUrl ?>"><span class="brand-mark">RS</span>RuangSuara</a>
    <div class="d-flex align-items-center gap-3"><span class="navbar-text"><?= htmlspecialchars(ucfirst($role)) ?> · <?= htmlspecialchars($_SESSION['nama']) ?></span><a href="auth/logout.php" class="btn btn-light btn-sm px-3">Keluar</a></div>
</nav>
<div class="app-shell">
    <aside class="app-sidebar">
        <span class="sidebar-label">MENU UTAMA</span>
        <a class="sidebar-link" href="<?= $dashboardUrl ?>"><span class="sidebar-icon">⌂</span>Dashboard</a>
        <?php if ($role === 'admin'): ?>
            <a class="sidebar-link" href="admin/daftar_pengaduan.php"><span class="sidebar-icon">▤</span>Data pengaduan</a>
        <?php else: ?>
            <a class="sidebar-link" href="petugas/daftar_pengaduan.php"><span class="sidebar-icon">▤</span>Data pengaduan</a>
        <?php endif; ?>
        <a class="sidebar-link active" href="laporan.php"><span class="sidebar-icon">▥</span>Laporan</a>
        <?php if ($role === 'admin'): ?><a class="sidebar-link" href="admin/kelola_akun.php"><span class="sidebar-icon">♙</span>Kelola akun</a><?php endif; ?>
    </aside>
    <main class="app-content">
        <header class="page-heading">
            <div><span class="eyebrow">Analisis layanan</span><h1>Laporan pengaduan</h1><p>Rekap laporan berdasarkan rentang tanggal dan status.</p></div>
            <a href="?<?= htmlspecialchars(http_build_query(['mulai' => $startDate, 'sampai' => $endDate, 'status' => $status, 'unduh' => 'csv'])) ?>" class="btn btn-primary px-4 py-2">↓ Unduh CSV</a>
        </header>
        <?php if ($error !== ''): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <section class="surface-card mb-4">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-12 col-md-4"><label for="mulai" class="form-label">Dari tanggal</label><input id="mulai" type="date" name="mulai" class="form-control" value="<?= htmlspecialchars($startDate) ?>"></div>
                <div class="col-12 col-md-4"><label for="sampai" class="form-label">Sampai tanggal</label><input id="sampai" type="date" name="sampai" class="form-control" value="<?= htmlspecialchars($endDate) ?>"></div>
                <div class="col-12 col-md-3"><label for="status" class="form-label">Status</label><select id="status" name="status" class="form-select"><option value="">Semua status</option><?php foreach ($allowedStatuses as $item): ?><option value="<?= $item ?>" <?= $status === $item ? 'selected' : '' ?>><?= $item ?></option><?php endforeach; ?></select></div>
                <div class="col-12 col-md-1"><button class="btn btn-primary w-100">Filter</button></div>
            </form>
        </section>
        <section class="row g-3 mb-4" aria-label="Ringkasan laporan">
            <div class="col-6 col-xl-3"><article class="stat-card"><span class="stat-icon">Σ</span><span class="stat-label d-block mt-3">Total sesuai filter</span><strong class="stat-value"><?= $total ?></strong></article></div>
            <?php foreach (['Baru', 'Diproses', 'Selesai'] as $label): ?>
                <div class="col-6 col-xl-3"><article class="stat-card"><span class="stat-icon"><?= $label === 'Baru' ? 'B' : ($label === 'Diproses' ? 'P' : 'S') ?></span><span class="stat-label d-block mt-3"><?= $label ?></span><strong class="stat-value"><?= $statusCounts[$label] ?></strong></article></div>
            <?php endforeach; ?>
        </section>
        <section class="row g-3 mb-4">
            <div class="col-lg-5">
                <div class="surface-card h-100">
                    <h2 class="h5 fw-bold mb-1">Pengaduan per kategori</h2>
                    <p class="muted-copy small mb-4">Distribusi laporan pada hasil filter.</p>
                    <?php if (!$categoryCounts): ?><div class="empty-state py-4"><strong>Belum ada data</strong>Belum ada pengaduan pada filter ini.</div><?php else: ?>
                        <?php arsort($categoryCounts); foreach ($categoryCounts as $category => $count): ?>
                            <div class="category-meter">
                                <div class="d-flex justify-content-between gap-2 mb-2"><span><?= htmlspecialchars($category) ?></span><strong><?= $count ?></strong></div>
                                <div class="progress" role="progressbar" aria-label="<?= htmlspecialchars($category) ?>" aria-valuenow="<?= (int) round($count / $maxCategory * 100) ?>" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar" style="width: <?= (int) round($count / $maxCategory * 100) ?>%"></div></div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="surface-card h-100 p-0">
                    <div class="section-title-row"><div><h2 class="h5 fw-bold mb-1">Rincian pengaduan</h2><p class="muted-copy small">Data laporan sesuai filter yang dipilih.</p></div></div>
                    <div class="table-wrap">
                        <table class="table">
                            <thead><tr><th>Nomor</th><th>Tanggal</th><th>Kategori</th><th>Judul</th><th>Status</th></tr></thead>
                            <tbody>
                            <?php foreach ($reports as $row): ?>
                                <?php $statusClass = $row['status'] === 'Baru' ? 'status-baru' : ($row['status'] === 'Diproses' ? 'status-diproses' : 'status-selesai'); ?>
                                <tr><td class="fw-semibold"><?= htmlspecialchars($row['nomor_pengaduan']) ?></td><td><?= htmlspecialchars($row['tanggal']) ?></td><td><?= htmlspecialchars($row['nama_kategori']) ?></td><td><?= htmlspecialchars($row['judul']) ?></td><td><span class="badge <?= $statusClass ?>"><?= htmlspecialchars($row['status']) ?></span></td></tr>
                            <?php endforeach; ?>
                            <?php if (!$reports): ?><tr><td colspan="5"><div class="empty-state"><strong>Tidak ada laporan</strong>Coba sesuaikan tanggal atau status filter.</div></td></tr><?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>
    </main>
</div>
</body>
</html>
