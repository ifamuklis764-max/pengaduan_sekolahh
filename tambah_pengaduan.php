<?php
require_once __DIR__ . '/../auth/cek_role.php';
cek_role('pelapor');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category_id = (int)$_POST['category_id'];
    $judul       = trim($_POST['judul']);
    $isi         = trim($_POST['isi']);
    $user_id     = $_SESSION['user_id'];

    // Nomor pengaduan otomatis: ADU-YYYYMMDD-XXXX
    $tanggal = date('Y-m-d');
    $q = mysqli_query($conn, "SELECT COUNT(*) AS jml FROM complaints WHERE DATE(tanggal)='$tanggal'");
    $jml = mysqli_fetch_assoc($q)['jml'] + 1;
    $nomor = 'ADU-' . date('Ymd') . '-' . str_pad($jml, 4, '0', STR_PAD_LEFT);

    $stmt = mysqli_prepare($conn,
        "INSERT INTO complaints (nomor_pengaduan, user_id, category_id, judul, isi, tanggal, status)
         VALUES (?, ?, ?, ?, ?, ?, 'Baru')");
    mysqli_stmt_bind_param($stmt, 'siisss', $nomor, $user_id, $category_id, $judul, $isi, $tanggal);
    mysqli_stmt_execute($stmt);

    echo "<script>alert('Pengaduan berhasil dikirim! Nomor: $nomor');window.location='daftar_pengaduan.php';</script>";
    exit;
}

$categories = mysqli_query($conn, "SELECT * FROM categories");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Buat Pengaduan — RuangSuara</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/app.css" rel="stylesheet">
</head>
<body>
<nav class="navbar app-navbar px-3 px-lg-4">
    <a class="navbar-brand d-flex align-items-center" href="dashboard.php"><span class="brand-mark">RS</span>RuangSuara</a>
    <div class="d-flex gap-2">
        <a href="daftar_pengaduan.php" class="btn btn-light btn-sm px-3">Pengaduan saya</a>
        <a href="../auth/logout.php" class="btn btn-light btn-sm px-3">Keluar</a>
    </div>
</nav>
<main class="app-content">
    <header class="page-heading">
        <div>
            <span class="eyebrow">Sampaikan aspirasi</span>
            <h1>Buat pengaduan</h1>
            <p>Lengkapi informasi berikut agar pengaduan bisa ditindaklanjuti.</p>
        </div>
        <a href="dashboard.php" class="btn btn-light">← Kembali</a>
    </header>
    <section class="surface-card mx-auto" style="max-width:760px;">
        <form method="POST">
            <div class="mb-4">
                <label for="category_id" class="form-label">Kategori</label>
                <select id="category_id" name="category_id" class="form-select" required>
                    <option value="">Pilih kategori pengaduan</option>
                    <?php while($c = mysqli_fetch_assoc($categories)): ?>
                        <option value="<?= (int) $c['id'] ?>"><?= htmlspecialchars($c['nama_kategori']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="mb-4">
                <label for="judul" class="form-label">Judul pengaduan</label>
                <input id="judul" type="text" name="judul" class="form-control" maxlength="150" placeholder="Ringkas masalah yang ingin disampaikan" required>
            </div>
            <div class="mb-4">
                <label for="isi" class="form-label">Detail pengaduan</label>
                <textarea id="isi" name="isi" class="form-control" rows="6" placeholder="Ceritakan masalah, lokasi, dan informasi lain yang membantu..." required></textarea>
                <div class="form-text">Jelaskan dengan sopan dan sertakan informasi yang relevan.</div>
            </div>
            <div class="d-flex flex-wrap justify-content-end gap-2 border-top pt-3">
                <a href="dashboard.php" class="btn btn-light px-4">Batal</a>
                <button class="btn btn-primary px-4">Kirim pengaduan</button>
            </div>
        </form>
    </section>
</main>
</body>
</html>