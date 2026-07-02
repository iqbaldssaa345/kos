<?php
include '../koneksi.php';
session_start();

// Security check is done in sidebar.php, but let's include sidebar.php first.
// We'll write the page HTML content here.

// Fetch Stats
$total_kos = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM kos"))['count'];
$total_penghuni = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM pendaftaran WHERE status = 'Disetujui'"))['count'];
$total_users = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM users"))['count'];
$total_biaya = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(nominal) as sum FROM biaya"))['sum'];
$total_biaya = $total_biaya ? $total_biaya : 0;

// Fetch Recent Bookings/Registrations
$recent_bookings = mysqli_query($conn, "
    SELECT p.*, u.nama, u.telp, k.nama_kos 
    FROM pendaftaran p
    JOIN users u ON p.id_user = u.id_user
    JOIN kos k ON p.id_kos = k.id_kos
    ORDER BY p.id_daftar DESC LIMIT 5
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Kos Bogor</title>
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
                    <h1 style="font-weight: 800; font-size: 32px; color: var(--dark);">Dashboard</h1>
                    <p style="color: var(--gray);">Selamat datang kembali, <?php echo $_SESSION['nama']; ?>! Berikut ringkasan data Kos Bogor.</p>
                </div>
                <div style="font-size: 14px; font-weight: 600; background: white; padding: 10px 20px; border-radius: 8px; border: 1px solid var(--border);">
                    <i class="fa-regular fa-calendar"></i> <?php echo date('d F Y'); ?>
                </div>
            </div>

            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>Total Unit Kos</h3>
                        <p><?php echo $total_kos; ?></p>
                    </div>
                    <div class="stat-icon">
                        <i class="fa-solid fa-house-user"></i>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-info">
                        <h3>Total Penghuni</h3>
                        <p><?php echo $total_penghuni; ?></p>
                    </div>
                    <div class="stat-icon success">
                        <i class="fa-solid fa-user-check"></i>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-info">
                        <h3>Total Pengguna</h3>
                        <p><?php echo $total_users; ?></p>
                    </div>
                    <div class="stat-icon warning">
                        <i class="fa-solid fa-users"></i>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-info">
                        <h3>Total Tagihan</h3>
                        <p>Rp <?php echo number_format($total_biaya, 0, ',', '.'); ?></p>
                    </div>
                    <div class="stat-icon danger">
                        <i class="fa-solid fa-file-invoice-dollar"></i>
                    </div>
                </div>
            </div>

            <!-- Panel Recent Bookings -->
            <div class="panel">
                <div class="panel-header">
                    <div class="panel-title"><i class="fa-solid fa-clock-rotate-left"></i> Pendaftaran Sewa Terbaru</div>
                </div>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Pengunjung</th>
                                <th>Kos Pilihan</th>
                                <th>Tgl Masuk</th>
                                <th>Status</th>
                                <th>No. Telepon</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($recent_bookings) > 0): ?>
                                <?php 
                                $no = 1; 
                                while ($booking = mysqli_fetch_assoc($recent_bookings)): 
                                ?>
                                    <tr>
                                        <td><?php echo $no++; ?></td>
                                        <td style="font-weight: 600;"><?php echo $booking['nama']; ?></td>
                                        <td><?php echo $booking['nama_kos']; ?></td>
                                        <td><?php echo date('d-m-Y', strtotime($booking['tgl_masuk'])); ?></td>
                                        <td>
                                            <?php 
                                            $status_class = strtolower($booking['status']);
                                            if ($status_class == 'disetujui') $status_class = 'approved';
                                            if ($status_class == 'ditolak') $status_class = 'rejected';
                                            ?>
                                            <span class="status-badge <?php echo $status_class; ?>">
                                                <?php echo $booking['status']; ?>
                                            </span>
                                        </td>
                                        <td><?php echo $booking['telp']; ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" style="text-align: center; color: var(--gray); padding: 30px;">Belum ada pendaftaran sewa masuk.</td>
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
