
<?php
require_once __DIR__ . '/../config/koneksi.php';

// Memulai session jika belum aktif
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Pastikan data dikirim melalui form POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}

// Mengambil data dari form
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

// Validasi input
if ($username === '' || $password === '') {
    $_SESSION['error'] = 'Username dan password wajib diisi!';
    header('Location: login.php');
    exit;
}

// Mencari akun berdasarkan username
$stmt = mysqli_prepare(
    $conn,
    "SELECT id, nama, username, password, role FROM users WHERE username = ? LIMIT 1"
);

if (!$stmt) {
    $_SESSION['error'] = 'Terjadi kesalahan pada sistem login.';
    header('Location: login.php');
    exit;
}

mysqli_stmt_bind_param($stmt, 's', $username);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

// Memeriksa password
if ($user && password_verify($password, $user['password'])) {

    // Pastikan role akun valid
    $role = strtolower(trim($user['role']));

    if (!in_array($role, ['admin', 'petugas', 'pelapor'], true)) {
        $_SESSION['error'] = 'Role akun tidak dikenali!';
        header('Location: login.php');
        exit;
    }

    // Regenerasi session untuk keamanan
    session_regenerate_id(true);

    // Menyimpan data pengguna ke session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['nama'] = $user['nama'];
    $_SESSION['role'] = $role;

    // Mengarahkan pengguna sesuai role
    if ($role === 'admin') {
        header('Location: ../admin/dashboard.php');
    } elseif ($role === 'petugas') {
        header('Location: ../petugas/dashboard.php');
    } else {
        header('Location: ../pelapor/dashboard.php');
    }

    exit;

} else {
    $_SESSION['error'] = 'Username atau password salah!';
    header('Location: login.php');
    exit;
}
