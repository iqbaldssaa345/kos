<?php
include '../koneksi.php';
session_start();

// Fetch Petugas stats
$total_pending_reg = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM pendaftaran WHERE status = 'Pending'"))['count'];
$total_penghuni = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM pendaftaran WHERE status = 'Disetujui'"))['count'];
$total_pending_pay = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM pembayaran WHERE status = 'Pending'"))['count'];
$total_verified_pay = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM pembayaran WHERE status = 'Diterima'"))['count'];

// Fetch Pending Bookings requiring approval
$pending_bookings = mysqli_query($conn, "
    SELECT p.*, u.nama, u.telp, k.nama_kos 
    FROM pendaftaran p
    JOIN users u ON p.id_user = u.id_user
    JOIN kos k ON p.id_kos = k.id_kos
    WHERE p.status = 'Pending'
    ORDER BY p.id_daftar DESC LIMIT 5
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=device-width, initial-scale=1.0">
    <title>Dashboard Petugas - Kos Bogor</title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

    <div class="dashboard-layout">
        
        <!-- Sidebar Navigation -->
        <?php include 'sidebar.php'; ?>

        <!-- Main Workspace -->
        <main class="main-content">
            
            <div class="dash-header">
                <div>
                    <h1 style="font-weight: 800; font-size: 32px; color: var(--dark);">Dashboard Petugas</h1>
                    <p style="color: var(--gray);">Selamat datang, <?php echo $_SESSION['nama']; ?>! Pantau registrasi, pembayaran, dan tagihan kos.</p>
                </div>
                <div style="font-size: 14px; font-weight: 600; background: white; padding: 10px 20px; border-radius: 8px; border: 1px solid var(--border);">
                    <i class="fa-regular fa-calendar"></i> <?php echo date('d F Y'); ?>
                </div>
            </div>

            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>Pendaftaran Pending</h3>
                        <p><?php echo $total_pending_reg; ?></p>
                    </div>
                    <div class="stat-icon warning">
                        <i class="fa-solid fa-hourglass-start"></i>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-info">
                        <h3>Penghuni Aktif</h3>
                        <p><?php echo $total_penghuni; ?></p>
                    </div>
                    <div class="stat-icon">
                        <i class="fa-solid fa-house-user"></i>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-info">
                        <h3>Konfirmasi Bayar</h3>
                        <p><?php echo $total_pending_pay; ?></p>
                    </div>
                    <div class="stat-icon danger">
                        <i class="fa-solid fa-file-invoice-dollar"></i>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-info">
                        <h3>Pembayaran Selesai</h3>
                        <p><?php echo $total_verified_pay; ?></p>
                    </div>
                    <div class="stat-icon success">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>
                </div>
            </div>

            <!-- Panel Pending Bookings -->
            <div class="panel">
                <div class="panel-header">
                    <div class="panel-title"><i class="fa-solid fa-bell"></i> Pendaftaran Sewa Menunggu Verifikasi</div>
                    <a href="pendaftaran.php" class="btn btn-primary btn-sm">Lihat Semua</a>
                </div>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Pengunjung</th>
                                <th>Kos Pilihan</th>
                                <th>Tgl Daftar</th>
                                <th>Tgl Masuk</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($pending_bookings) > 0): ?>
                                <?php 
                                $no = 1; 
                                while ($booking = mysqli_fetch_assoc($pending_bookings)): 
                                ?>
                                    <tr>
                                        <td><?php echo $no++; ?></td>
                                        <td style="font-weight: 600;"><?php echo $booking['nama']; ?></td>
                                        <td><?php echo $booking['nama_kos']; ?></td>
                                        <td><?php echo date('d-m-Y', strtotime($booking['tgl_daftar'])); ?></td>
                                        <td><?php echo date('d-m-Y', strtotime($booking['tgl_masuk'])); ?></td>
                                        <td>
                                            <a href="pendaftaran.php?approve=<?php echo $booking['id_daftar']; ?>" class="btn btn-primary btn-sm" onclick="return confirm('Setujui pendaftaran sewa ini?')">
                                                <i class="fa-solid fa-check"></i> Setujui
                                            </a>
                                            <a href="pendaftaran.php?reject=<?php echo $booking['id_daftar']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Tolak pendaftaran sewa ini?')">
                                                <i class="fa-solid fa-xmark"></i> Tolak
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" style="text-align: center; color: var(--gray); padding: 30px;">Tidak ada pendaftaran pending saat ini.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>

    </div>

</body>
</html>
