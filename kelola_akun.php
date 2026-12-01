<?php
require_once __DIR__ . '/../auth/cek_role.php';
cek_role('admin');

// ==========================================
// 1. RESET PASSWORD SATU AKUN
// ==========================================
if (isset($_POST['reset_password'])) {

    $id = (int) ($_POST['id'] ?? 0);
    $password = $_POST['password_baru'] ?? '';

    if ($id < 1 || strlen($password) < 8) {

        $_SESSION['error'] = 'Password baru minimal 8 karakter.';

    } else {

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE users SET password = ? WHERE id = ?"
        );

        if ($stmt) {

            mysqli_stmt_bind_param($stmt, 'si', $passwordHash, $id);

            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['success'] = 'Password akun berhasil diperbarui.';
            } else {
                $_SESSION['error'] = 'Password akun gagal diperbarui.';
            }

            mysqli_stmt_close($stmt);

        } else {
            $_SESSION['error'] = 'Terjadi kesalahan database.';
        }
    }

    header('Location: kelola_akun.php');
    exit;
}


// ==========================================
// 2. TAMBAH AKUN BARU
// ==========================================
if (isset($_POST['tambah'])) {

    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $passwordInput = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? '';

    $roleValid = ['admin', 'petugas', 'pelapor'];

    if (
        $nama === '' ||
        $username === '' ||
        strlen($passwordInput) < 8 ||
        !in_array($role, $roleValid, true)
    ) {

        $_SESSION['error'] = 'Lengkapi data dengan benar. Password minimal 8 karakter.';

    } else {

        // Cek username agar tidak duplikat
        $cek = mysqli_prepare(
            $conn,
            "SELECT id FROM users WHERE username = ?"
        );

        mysqli_stmt_bind_param($cek, 's', $username);
        mysqli_stmt_execute($cek);
        mysqli_stmt_store_result($cek);

        if (mysqli_stmt_num_rows($cek) > 0) {

            $_SESSION['error'] = 'Username sudah digunakan.';

        } else {

            // Hash password akun baru
            $passwordHash = password_hash(
                $passwordInput,
                PASSWORD_DEFAULT
            );

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO users (nama, username, password, role)
                 VALUES (?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt,
                'ssss',
                $nama,
                $username,
                $passwordHash,
                $role
            );

            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['success'] = 'Akun berhasil ditambahkan.';
            } else {
                $_SESSION['error'] = 'Akun gagal ditambahkan.';
            }

            mysqli_stmt_close($stmt);
        }

        mysqli_stmt_close($cek);
    }

    header('Location: kelola_akun.php');
    exit;
}


// ==========================================
// 3. HAPUS AKUN
// ==========================================
if (isset($_GET['hapus'])) {

    $id = (int) $_GET['hapus'];

    if ($id > 0 && $id != $_SESSION['user_id']) {

        $stmt = mysqli_prepare(
            $conn,
            "DELETE FROM users WHERE id = ?"
        );

        mysqli_stmt_bind_param($stmt, 'i', $id);

        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['success'] = 'Akun berhasil dihapus.';
        } else {
            $_SESSION['error'] = 'Akun gagal dihapus.';
        }

        mysqli_stmt_close($stmt);

    } else {
        $_SESSION['error'] = 'Akun yang sedang digunakan tidak dapat dihapus.';
    }

    header('Location: kelola_akun.php');
    exit;
}


// ==========================================
// 4. AMBIL DATA PENGGUNA
// ==========================================
$users = mysqli_query(
    $conn,
    "SELECT id, nama, username, role FROM users ORDER BY id ASC"
);

if (!$users) {
    die('Gagal mengambil data pengguna: ' . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Kelola Akun — RuangSuara</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/app.css" rel="stylesheet">
</head>

<body>

<!-- NAVBAR -->
<nav class="navbar app-navbar px-3 px-lg-4">

    <a class="navbar-brand d-flex align-items-center" href="dashboard.php">
        <span class="brand-mark">RS</span>
        RuangSuara
    </a>

    <div class="d-flex align-items-center gap-3">

        <span class="navbar-text">
            Admin · <?= htmlspecialchars($_SESSION['nama']) ?>
        </span>

        <a href="../auth/logout.php" class="btn btn-light btn-sm px-3">
            Keluar
        </a>

    </div>

</nav>

<div class="app-shell">
    <aside class="app-sidebar">
        <span class="sidebar-label">MENU UTAMA</span>
        <a class="sidebar-link" href="dashboard.php"><span class="sidebar-icon">⌂</span>Dashboard</a>
        <a class="sidebar-link" href="daftar_pengaduan.php"><span class="sidebar-icon">▤</span>Data pengaduan</a>
        <a class="sidebar-link" href="../laporan.php"><span class="sidebar-icon">▥</span>Laporan</a>
        <a class="sidebar-link active" href="kelola_akun.php"><span class="sidebar-icon">♙</span>Kelola akun</a>
    </aside>
<main class="app-content">

    <!-- JUDUL -->
    <header class="page-heading">
        <div>
            <span class="eyebrow">Area administrator</span>
            <h1>Kelola akun pengguna</h1>
            <p>Tambahkan akun baru dan atur akses warga sekolah.</p>
        </div>
    </header>


    <!-- NOTIFIKASI -->
    <?php if (isset($_SESSION['success'])): ?>

        <div class="alert alert-success">
            <?= htmlspecialchars($_SESSION['success']) ?>
        </div>

        <?php unset($_SESSION['success']); ?>

    <?php endif; ?>


    <?php if (isset($_SESSION['error'])): ?>

        <div class="alert alert-danger">
            <?= htmlspecialchars($_SESSION['error']) ?>
        </div>

        <?php unset($_SESSION['error']); ?>

    <?php endif; ?>


    <!-- TAMBAH AKUN -->
    <section class="surface-card mb-4">

        <h2 class="h5 fw-bold mb-1">Tambah akun</h2>

        <p class="muted-copy mb-4">
            Isi data pengguna dan pilih peran yang sesuai.
        </p>

        <form method="POST" class="row g-3 align-items-end">

            <div class="col-12 col-md-6 col-lg-3">
                <label for="nama" class="form-label">Nama lengkap</label>
                <input
                    id="nama"
                    name="nama"
                    class="form-control"
                    placeholder="Nama pengguna"
                    required>
            </div>

            <div class="col-12 col-md-6 col-lg-3">
                <label for="username" class="form-label">Username</label>
                <input
                    id="username"
                    name="username"
                    class="form-control"
                    placeholder="Nama untuk masuk"
                    required>
            </div>

            <div class="col-12 col-md-6 col-lg-2">
                <label for="password" class="form-label">Password</label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    class="form-control"
                    minlength="8"
                    placeholder="Minimal 8 karakter"
                    autocomplete="new-password"
                    required>
            </div>

            <div class="col-12 col-md-6 col-lg-2">
                <label for="role" class="form-label">Peran</label>
                <select
                    id="role"
                    name="role"
                    class="form-select"
                    required>

                    <option value="pelapor">Pelapor</option>
                    <option value="petugas">Petugas</option>
                    <option value="admin">Admin</option>

                </select>
            </div>

            <div class="col-12 col-lg-2">
                <button
                    type="submit"
                    name="tambah"
                    class="btn btn-primary w-100">

                    Tambah akun

                </button>
            </div>

        </form>

    </section>


    <!-- DAFTAR PENGGUNA -->
    <section class="surface-card p-0">

        <div class="p-4 pb-3">
            <h2 class="h5 fw-bold mb-1">Daftar pengguna</h2>
            <p class="muted-copy small">
                Kelola akses akun yang terdaftar.
            </p>
        </div>

        <div class="table-wrap">

            <table class="table">

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama</th>
                        <th>Username</th>
                        <th>Peran</th>
                        <th>Atur password</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    <?php
                    $no = 1;
                    $hasRows = false;

                    while ($u = mysqli_fetch_assoc($users)):
                        $hasRows = true;
                    ?>

                    <tr>

                        <td><?= $no++ ?></td>

                        <td class="fw-semibold">
                            <?= htmlspecialchars($u['nama']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($u['username']) ?>
                        </td>

                        <td>
                            <span class="badge status-baru">
                                <?= htmlspecialchars(ucfirst($u['role'])) ?>
                            </span>
                        </td>

                        <!-- RESET PASSWORD -->
                        <td>
                            <form method="POST" class="d-flex gap-2">

                                <input
                                    type="hidden"
                                    name="id"
                                    value="<?= (int) $u['id'] ?>">

                                <input
                                    type="password"
                                    name="password_baru"
                                    class="form-control form-control-sm"
                                    minlength="8"
                                    autocomplete="new-password"
                                    placeholder="Password baru"
                                    required>

                                <button
                                    type="submit"
                                    name="reset_password"
                                    class="btn btn-sm btn-outline-primary">

                                    Simpan

                                </button>

                            </form>
                        </td>

                        <!-- HAPUS AKUN -->
                        <td>

                            <?php if ($u['id'] != $_SESSION['user_id']): ?>

                                <a
                                    href="?hapus=<?= (int) $u['id'] ?>"
                                    class="btn btn-sm btn-outline-danger"
                                    onclick="return confirm('Yakin ingin menghapus akun ini?')">

                                    Hapus

                                </a>

                            <?php else: ?>

                                <span class="text-secondary small">
                                    Akun Anda
                                </span>

                            <?php endif; ?>

                        </td>

                    </tr>

                    <?php endwhile; ?>

                    <?php if (!$hasRows): ?>

                        <tr>
                            <td colspan="6" class="text-center py-4">
                                Belum ada akun pengguna.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>
</div>

</body>
</html>