<?php
require_once __DIR__ . '/../auth/cek_role.php';
cek_role('petugas');

// Update status
if (isset($_POST['ubah_status'])) {
    $id     = (int)$_POST['id'];
    $status = $_POST['status'];
    if (in_array($status, ['Baru','Diproses','Selesai'])) {
        $stmt = mysqli_prepare($conn, "UPDATE complaints SET status=? WHERE id=?");
        mysqli_stmt_bind_param($stmt, 'si', $status, $id);
        mysqli_stmt_execute($stmt);
    }
    header('Location: daftar_pengaduan.php');
    exit;
}

$data = mysqli_query($conn,
    "SELECT c.*, u.nama AS pelapor, cat.nama_kategori
     FROM complaints c
     JOIN users u ON c.user_id = u.id
     JOIN categories cat ON c.category_id = cat.id
     ORDER BY c.id DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kelola Pengaduan — RuangSuara</title>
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
        <a class="sidebar-link" href="dashboard.php"><span class="sidebar-icon">⌂</span>Dashboard</a>
        <a class="sidebar-link active" href="daftar_pengaduan.php"><span class="sidebar-icon">▤</span>Data pengaduan</a>
        <a class="sidebar-link" href="../laporan.php"><span class="sidebar-icon">▥</span>Laporan</a>
    </aside>
<main class="app-content">
    <header class="page-heading">
        <div>
            <span class="eyebrow">Area petugas</span>
            <h1>Kelola pengaduan</h1>
            <p>Tinjau laporan yang masuk dan perbarui status tindak lanjutnya.</p>
        </div>
    </header>
    <section class="surface-card p-0">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>No.</th><th>Nomor</th><th>Pelapor</th><th>Kategori</th><th>Judul</th><th>Tanggal</th><th>Status</th><th>Perbarui</th></tr>
                </thead>
                <tbody>
                <?php $no=1; $hasRows=false; while($row = mysqli_fetch_assoc($data)): $hasRows=true; ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td class="fw-semibold"><?= htmlspecialchars($row['nomor_pengaduan']) ?></td>
                        <td><?= htmlspecialchars($row['pelapor']) ?></td>
                        <td><?= htmlspecialchars($row['nama_kategori']) ?></td>
                        <td><?= htmlspecialchars($row['judul']) ?></td>
                        <td><?= htmlspecialchars($row['tanggal']) ?></td>
                        <td>
                            <?php $statusClass = $row['status'] === 'Baru' ? 'status-baru' : ($row['status'] === 'Diproses' ? 'status-diproses' : 'status-selesai'); ?>
                            <span class="badge <?= $statusClass ?>"><?= htmlspecialchars($row['status']) ?></span>
                        </td>
                        <td>
                            <form method="POST" class="d-flex gap-2">
                                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                <select aria-label="Status pengaduan <?= htmlspecialchars($row['nomor_pengaduan']) ?>" name="status" class="form-select form-select-sm">
                                    <?php foreach (['Baru','Diproses','Selesai'] as $s): ?>
                                        <option value="<?= $s ?>" <?= $row['status']===$s?'selected':'' ?>><?= $s ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button name="ubah_status" class="btn btn-sm btn-primary">Simpan</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
            <?php if (!$hasRows): ?>
                <div class="empty-state"><strong>Belum ada pengaduan masuk</strong>Laporan baru akan muncul di tabel ini.</div>
            <?php endif; ?>
        </div>
    </section>
</main>
</div>
</body>
</html>