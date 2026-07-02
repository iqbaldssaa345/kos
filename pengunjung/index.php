<?php
include '../koneksi.php';
session_start();

$id_user = $_SESSION['id_user'];

// Fetch user's latest rental request
$booking_query = mysqli_query($conn, "
    SELECT p.*, k.nama_kos, k.alamat, k.harga, k.gambar, k.tipe
    FROM pendaftaran p
    JOIN kos k ON p.id_kos = k.id_kos
    WHERE p.id_user = $id_user
    ORDER BY p.id_daftar DESC LIMIT 1
");
$booking = mysqli_fetch_assoc($booking_query);

// Fetch unpaid bills count
$unpaid_bills_count = 0;
if ($booking && $booking['status'] == 'Disetujui') {
    $id_daftar = $booking['id_daftar'];
    $bill_query = mysqli_query($conn, "SELECT COUNT(*) as count FROM biaya WHERE id_daftar = $id_daftar AND status_bayar = 'Belum Lunas'");
    $unpaid_bills_count = mysqli_fetch_assoc($bill_query)['count'];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=device-width, initial-scale=1.0">
    <title>Portal Pengunjung - Kos Bogor</title>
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
                    <h1 style="font-weight: 800; font-size: 32px; color: var(--dark);">Selamat Datang, <?php echo $_SESSION['nama']; ?>!</h1>
                    <p style="color: var(--gray);">Melalui portal ini, Anda bisa menyewa kamar kos, mengunggah bukti pembayaran, dan memantau status tagihan bulanan.</p>
                </div>
            </div>

            <!-- Booking Status Card -->
            <div class="panel" style="margin-top: 20px;">
                <div class="panel-header">
                    <div class="panel-title"><i class="fa-solid fa-hotel"></i> Status Hunian & Sewa Anda</div>
                </div>
                <div style="padding: 24px;">
                    <?php if ($booking): ?>
                        <div style="display: flex; gap: 30px; flex-wrap: wrap; align-items: center;">
                            <div style="width: 150px; height: 110px; overflow: hidden; border-radius: 8px;">
                                <?php 
                                $img_path = '../assets/uploads/' . $booking['gambar'];
                                if (!empty($booking['gambar']) && file_exists($img_path)) {
                                    $display_img = $img_path;
                                } else {
                                    $display_img = 'https://images.unsplash.com/photo-1522771739844-6a9f6d5f14af?auto=format&fit=crop&w=300&q=80';
                                }
                                ?>
                                <img src="<?php echo $display_img; ?>" alt="" style="width: 100%; height: 100%; object-fit: cover;">
                            </div>
                            <div style="flex: 1; min-width: 250px;">
                                <h3 style="font-size: 22px; font-weight: 800; color: var(--dark);"><?php echo $booking['nama_kos']; ?></h3>
                                <p style="color: var(--gray); font-size: 14px; margin-bottom: 8px;"><i class="fa-solid fa-location-dot"></i> <?php echo $booking['alamat']; ?></p>
                                
                                <div style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap; margin-top: 10px;">
                                    <span class="badge badge-<?php echo strtolower($booking['tipe']); ?>" style="position: static; font-size: 11px;">
                                        <?php echo $booking['tipe']; ?>
                                    </span>
                                    <span class="status-badge <?php 
                                        if($booking['status'] == 'Pending') echo 'pending';
                                        elseif($booking['status'] == 'Disetujui') echo 'approved';
                                        else echo 'rejected';
                                    ?>">
                                        <?php 
                                        if($booking['status'] == 'Pending') echo 'Menunggu Konfirmasi Petugas';
                                        elseif($booking['status'] == 'Disetujui') echo 'Pendaftaran Disetujui (Aktif)';
                                        else echo 'Permintaan Ditolak';
                                        ?>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <hr style="border: 0; border-top: 1px solid var(--border); margin: 24px 0;">

                        <?php if ($booking['status'] == 'Pending'): ?>
                            <div class="alert alert-success" style="margin-bottom: 0;">
                                <i class="fa-solid fa-circle-info"></i> Petugas kos sedang memproses pendaftaran Anda. Mohon ditunggu beberapa saat.
                            </div>
                        <?php elseif ($booking['status'] == 'Disetujui'): ?>
                            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                                <div>
                                    <p style="font-weight: 600; color: var(--dark);"><i class="fa-solid fa-receipt"></i> Tagihan Belum Dibayar: <span style="color: var(--danger);"><?php echo $unpaid_bills_count; ?> Tagihan</span></p>
                                    <p style="font-size: 13px; color: var(--gray);">Segera selesaikan tagihan bulanan Anda untuk menghindari keterlambatan.</p>
                                </div>
                                <a href="pembayaran.php" class="btn btn-primary">
                                    <i class="fa-solid fa-file-invoice-dollar"></i> Bayar Tagihan Sekarang
                                </a>
                            </div>
                        <?php else: ?>
                            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                                <div>
                                    <p style="font-weight: 600; color: var(--danger);"><i class="fa-solid fa-circle-xmark"></i> Mohon maaf, permohonan sewa kos Anda ditolak oleh petugas.</p>
                                    <p style="font-size: 13px; color: var(--gray);">Silakan daftarkan diri kembali pada unit kos lain yang tersedia.</p>
                                </div>
                                <a href="pilih_kos.php" class="btn btn-primary">
                                    Cari Kos Lain
                                </a>
                            </div>
                        <?php endif; ?>

                    <?php else: ?>
                        <div style="text-align: center; padding: 40px 20px;">
                            <i class="fa-solid fa-circle-info" style="font-size: 48px; color: var(--primary); margin-bottom: 15px;"></i>
                            <h3 style="font-size: 20px; font-weight: 700; color: var(--dark); margin-bottom: 8px;">Anda Belum Terdaftar</h3>
                            <p style="color: var(--gray); max-width: 400px; margin: 0 auto 20px auto;">Silakan cari dan pilih kamar kos impian Anda di area Bogor melalui halaman katalog kami.</p>
                            <a href="pilih_kos.php" class="btn btn-primary">
                                <i class="fa-solid fa-magnifying-glass-location"></i> Cari & Pilih Kos Sekarang
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </main>

    </div>

</body>
</html>
