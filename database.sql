
CREATE DATABASE IF NOT EXISTS pengaduan_sekolah;

USE pengaduan_sekolah;

-- Tabel users
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'petugas', 'pelapor') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel categories
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(100) NOT NULL
);

-- Tabel complaints
CREATE TABLE IF NOT EXISTS complaints (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nomor_pengaduan VARCHAR(30) NOT NULL UNIQUE,
    user_id INT NOT NULL,
    category_id INT NOT NULL,
    judul VARCHAR(150) NOT NULL,
    isi TEXT NOT NULL,
    tanggal DATETIME DEFAULT CURRENT_TIMESTAMP,
    status ENUM('Baru', 'Diproses', 'Selesai') DEFAULT 'Baru',

    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (category_id) REFERENCES categories(id)
);

INSERT INTO categories (nama_kategori)
SELECT nama_kategori
FROM (
    SELECT 'Fasilitas' AS nama_kategori
    UNION ALL SELECT 'Kebersihan'
    UNION ALL SELECT 'Keamanan'
    UNION ALL SELECT 'Kegiatan Belajar'
    UNION ALL SELECT 'Pelayanan'
    UNION ALL SELECT 'Lainnya'
) AS kategori_awal
WHERE NOT EXISTS (
    SELECT 1
    FROM categories
    WHERE categories.nama_kategori = kategori_awal.nama_kategori
);
