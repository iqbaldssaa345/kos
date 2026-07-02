-- Database Creation for Kos Bogor
CREATE DATABASE IF NOT EXISTS db_kos_bogor;
USE db_kos_bogor;

-- Drop Tables in Correct Dependency Order to Avoid Constraint Errors
DROP TABLE IF EXISTS pembayaran;
DROP TABLE IF EXISTS biaya;
DROP TABLE IF EXISTS pendaftaran;
DROP TABLE IF EXISTS kos_fasilitas;
DROP TABLE IF EXISTS fasilitas;
DROP TABLE IF EXISTS kos;
DROP TABLE IF EXISTS users;

-- 1. Users Table
CREATE TABLE IF NOT EXISTS users (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    nama VARCHAR(100) NOT NULL,
    role ENUM('admin', 'petugas', 'pengunjung') NOT NULL,
    telp VARCHAR(20),
    email VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Kos Table
CREATE TABLE IF NOT EXISTS kos (
    id_kos INT AUTO_INCREMENT PRIMARY KEY,
    nama_kos VARCHAR(100) NOT NULL,
    alamat TEXT NOT NULL,
    deskripsi TEXT,
    harga DECIMAL(12,2) NOT NULL,
    tipe ENUM('Putra', 'Putri', 'Campur') NOT NULL,
    status ENUM('Tersedia', 'Penuh') DEFAULT 'Tersedia',
    gambar VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 3. Facilities Table
CREATE TABLE IF NOT EXISTS fasilitas (
    id_fasilitas INT AUTO_INCREMENT PRIMARY KEY,
    nama_fasilitas VARCHAR(100) NOT NULL,
    deskripsi TEXT
) ENGINE=InnoDB;

-- 4. Kos Facilities Table (Junction)
CREATE TABLE IF NOT EXISTS kos_fasilitas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_kos INT NOT NULL,
    id_fasilitas INT NOT NULL,
    FOREIGN KEY (id_kos) REFERENCES kos(id_kos) ON DELETE CASCADE,
    FOREIGN KEY (id_fasilitas) REFERENCES fasilitas(id_fasilitas) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 5. Pendaftaran Table (Booking / Rent Request)
CREATE TABLE IF NOT EXISTS pendaftaran (
    id_daftar INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT NOT NULL,
    id_kos INT NOT NULL,
    tgl_daftar DATE NOT NULL,
    tgl_masuk DATE NOT NULL,
    status ENUM('Pending', 'Disetujui', 'Ditolak', 'Selesai') DEFAULT 'Pending',
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE,
    FOREIGN KEY (id_kos) REFERENCES kos(id_kos) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 6. Pembayaran Table
CREATE TABLE IF NOT EXISTS pembayaran (
    id_bayar INT AUTO_INCREMENT PRIMARY KEY,
    id_daftar INT NOT NULL,
    tgl_bayar DATE NOT NULL,
    jumlah_bayar DECIMAL(12,2) NOT NULL,
    bukti_bayar VARCHAR(255) NOT NULL,
    status ENUM('Pending', 'Diterima', 'Ditolak') DEFAULT 'Pending',
    FOREIGN KEY (id_daftar) REFERENCES pendaftaran(id_daftar) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 7. Biaya Table (Bills assigned to residents)
CREATE TABLE IF NOT EXISTS biaya (
    id_biaya INT AUTO_INCREMENT PRIMARY KEY,
    id_daftar INT NOT NULL,
    nama_biaya VARCHAR(100) NOT NULL,
    nominal DECIMAL(12,2) NOT NULL,
    tgl_tagihan DATE NOT NULL,
    status_bayar ENUM('Belum Lunas', 'Lunas') DEFAULT 'Belum Lunas',
    FOREIGN KEY (id_daftar) REFERENCES pendaftaran(id_daftar) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Insert Seed Data for Users
-- admin: admin (MD5: 21232f297a57a5a743894a0e4a801fc3)
-- petugas: petugas (MD5: afb91ef692fd08c445e8cb1bab2ccf9c)
-- pengunjung: pengunjung (MD5: 3fbe7200a4b9a894e16c9d998314dc80)
-- pengunjung2: pengunjung2 (MD5: e55093db9c1fcfc25152e7ca2c6d3cab)
-- pengunjung3: pengunjung3 (MD5: 7541c563be07e1cfc2ac0bd95b701c1f)
INSERT INTO users (id_user, username, password, nama, role, telp, email) VALUES
(1, 'admin', '21232f297a57a5a743894a0e4a801fc3', 'Super Admin Kos', 'admin', '081234567890', 'admin@kosbogor.com'),
(2, 'petugas', 'afb91ef692fd08c445e8cb1bab2ccf9c', 'Petugas Kos Bogor', 'petugas', '089876543210', 'petugas@kosbogor.com'),
(3, 'pengunjung', '3fbe7200a4b9a894e16c9d998314dc80', 'Budi Pengunjung', 'pengunjung', '085612345678', 'budi@gmail.com'),
(4, 'pengunjung2', 'e55093db9c1fcfc25152e7ca2c6d3cab', 'Rian Hidayat', 'pengunjung', '085622223333', 'rian@gmail.com'),
(5, 'pengunjung3', '7541c563be07e1cfc2ac0bd95b701c1f', 'Amalia Sari', 'pengunjung', '085677778888', 'amalia@gmail.com');

-- Insert Seed Data for Facilities
INSERT INTO fasilitas (id_fasilitas, nama_fasilitas, deskripsi) VALUES
(1, 'Kamar Mandi Dalam', 'Kamar mandi berada di dalam kamar dengan toilet duduk/jongkok dan shower.'),
(2, 'Air Conditioner (AC)', 'Pendingin ruangan AC di setiap kamar untuk kenyamanan maksimal.'),
(3, 'Free Wi-Fi', 'Koneksi internet nirkabel gratis berkecepatan tinggi.'),
(4, 'Kasur & Lemari', 'Kamar sudah dilengkapi tempat tidur, kasur busa/springbed, dan lemari pakaian.'),
(5, 'Parkir Motor', 'Area parkir kendaraan roda dua aman dan luas.');

-- Insert Seed Data for Kos
INSERT INTO kos (id_kos, nama_kos, alamat, deskripsi, harga, tipe, status, gambar) VALUES
(1, 'Kos Baraya Baranangsiang', 'Jl. Baranangsiang No. 12, Bogor Timur, Kota Bogor', 'Kos premium dekat Terminal Baranangsiang dan Botani Square. Fasilitas lengkap dan strategis.', 1200000.00, 'Campur', 'Tersedia', 'kos1.jpg'),
(2, 'Kos Cantika Pakuan', 'Jl. Pakuan Indah No. 5, Bogor Selatan, Kota Bogor', 'Kos putri bersih dan aman dekat Universitas Pakuan. Penjagaan 24 jam.', 950000.00, 'Putri', 'Tersedia', 'kos2.jpg'),
(3, 'Kos Roda Lodaya', 'Jl. Lodaya II No. 4, Bogor Tengah, Kota Bogor', 'Kos putra strategis dekat IPB Baranangsiang, kuliner, dan perkantoran.', 850000.00, 'Putra', 'Tersedia', 'kos3.jpg');

-- Map Facilities to Kos
INSERT INTO kos_fasilitas (id_kos, id_fasilitas) VALUES
(1, 1), (1, 2), (1, 3), (1, 4), (1, 5), -- Kos 1 has all
(2, 1), (2, 3), (2, 4), -- Kos 2 has bathroom, wifi, bed
(3, 3), (3, 4), (3, 5); -- Kos 3 has wifi, bed, parking

-- Insert Seed Data for Pendaftaran
-- id_daftar 1: Budi rented Kos 1, checked in 2026-06-01, status = Disetujui
-- id_daftar 2: Rian rented Kos 2, checked in 2026-06-15, status = Disetujui
-- id_daftar 3: Amalia requested Kos 3, planned check-in 2026-07-01, status = Pending
INSERT INTO pendaftaran (id_daftar, id_user, id_kos, tgl_daftar, tgl_masuk, status) VALUES
(1, 3, 1, '2026-05-25', '2026-06-01', 'Disetujui'),
(2, 4, 2, '2026-06-10', '2026-06-15', 'Disetujui'),
(3, 5, 3, '2026-06-20', '2026-07-01', 'Pending');

-- Insert Seed Data for Biaya
-- Budi: Rent first month (Lunas), electric bill June (Belum Lunas)
-- Rian: Rent first month (Lunas)
INSERT INTO biaya (id_biaya, id_daftar, nama_biaya, nominal, tgl_tagihan, status_bayar) VALUES
(1, 1, 'Biaya Sewa Bulan Pertama', 1200000.00, '2026-06-01', 'Lunas'),
(2, 1, 'Tagihan Listrik & Air (Juni)', 150000.00, '2026-06-25', 'Belum Lunas'),
(3, 2, 'Biaya Sewa Bulan Pertama', 950000.00, '2026-06-15', 'Lunas');

-- Insert Seed Data for Pembayaran
-- Budi paid Rent month 1 (Verified/Diterima)
-- Rian paid Rent month 1 (Verified/Diterima)
-- Budi paid Electric bill June (Pending verification)
INSERT INTO pembayaran (id_bayar, id_daftar, tgl_bayar, jumlah_bayar, bukti_bayar, status) VALUES
(1, 1, '2026-06-01', 1200000.00, 'bukti_budi_sewa.jpg', 'Diterima'),
(2, 2, '2026-06-15', 950000.00, 'bukti_rian_sewa.jpg', 'Diterima'),
(3, 1, '2026-06-26', 150000.00, 'bukti_budi_listrik.jpg', 'Pending');
