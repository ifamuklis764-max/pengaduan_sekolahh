
<?php
require_once __DIR__ . '/../config/koneksi.php';

// Jika sudah login, arahkan sesuai role
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: ../admin/dashboard.php");
        exit;
    } elseif ($_SESSION['role'] === 'petugas') {
        header("Location: ../petugas/dashboard.php");
        exit;
    } elseif ($_SESSION['role'] === 'pelapor') {
        header("Location: ../pelapor/dashboard.php");
        exit;
    }
}

// Ambil pesan error
$error = $_SESSION['error'] ?? '';
unset($_SESSION['error']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk — RuangSuara</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/app.css" rel="stylesheet">
</head>

<body class="login-page">
    <main class="login-layout">
        <section class="login-form-panel">
            <a class="login-brand" href="../index.php"><span class="brand-mark">RS</span><span>RuangSuara</span></a>
            <div class="login-form-content">
                <span class="eyebrow">Akun warga sekolah</span>
                <h1>Masuk ke akun</h1>
                <p class="login-intro">Lanjutkan untuk membuat pengaduan atau memantau tindak lanjut laporanmu.</p>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger" role="alert">
                        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                <?php endif; ?>

                <form action="proses_login.php" method="POST">
                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input id="username" type="text" name="username" class="form-control" placeholder="Masukkan username" autocomplete="username" required>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input id="password" type="password" name="password" class="form-control" placeholder="Masukkan password" autocomplete="current-password" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 mt-2">Masuk ke RuangSuara</button>
                </form>
                <p class="login-help">Gunakan akun yang diberikan oleh administrator sekolah.</p>
            </div>
        </section>
        <aside class="login-welcome-panel">
            <span class="welcome-orb welcome-orb-one"></span>
            <span class="welcome-orb welcome-orb-two"></span>
            <div class="welcome-content">
                <span class="welcome-badge">RUANG ASPIRASI SEKOLAH</span>
                <h2>Halo,<br>warga sekolah!</h2>
                <p>Sampaikan kendala dan masukanmu. Setiap suara membantu menciptakan lingkungan sekolah yang lebih baik.</p>
                <a href="../index.php" class="welcome-link">Jelajahi RuangSuara <span aria-hidden="true">→</span></a>
            </div>
            <span class="welcome-footer">Didengar · Ditindaklanjuti · Dipantau</span>
        </aside>
    </main>
</body>
</html>
