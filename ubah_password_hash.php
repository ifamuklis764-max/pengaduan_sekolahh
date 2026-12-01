
<?php
require_once __DIR__ . '/config/koneksi.php';

// Ambil semua akun
$query = mysqli_query($conn, "SELECT id, password FROM users");

if (!$query) {
    die("Gagal mengambil data: " . mysqli_error($conn));
}

$berhasil = 0;

while ($user = mysqli_fetch_assoc($query)) {

    $passwordLama = $user['password'];

    // Periksa apakah password sudah berbentuk hash
    $info = password_get_info($passwordLama);

    if ($info['algo'] !== null && $info['algo'] !== 0) {
        continue;
    }

    // Ubah password menjadi hash
    $passwordHash = password_hash($passwordLama, PASSWORD_DEFAULT);

    // Simpan hash ke database
    $stmt = mysqli_prepare(
        $conn,
        "UPDATE users SET password = ? WHERE id = ?"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "si",
        $passwordHash,
        $user['id']
    );

    if (mysqli_stmt_execute($stmt)) {
        $berhasil++;
    }

    mysqli_stmt_close($stmt);
}

echo "<h2>Proses selesai!</h2>";
echo "<p>Jumlah password yang berhasil di-hash: $berhasil</p>";
echo "<p>Silakan periksa kembali tabel users di phpMyAdmin.</p>";
?>
