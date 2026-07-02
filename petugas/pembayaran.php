<?php
include '../koneksi.php';
session_start();

$error = '';
$success = '';

// Handle Approve Payment Request
if (isset($_GET['approve_payment'])) {
    $id_bayar = intval($_GET['approve_payment']);
    
    // Get payment details
    $pay_query = mysqli_query($conn, "SELECT id_daftar, jumlah_bayar FROM pembayaran WHERE id_bayar = $id_bayar");
    if ($pay_row = mysqli_fetch_assoc($pay_query)) {
        $id_daftar = $pay_row['id_daftar'];
        
        // Update payment status to Diterima
        $update_pay = mysqli_query($conn, "UPDATE pembayaran SET status = 'Diterima' WHERE id_bayar = $id_bayar");
        
        if ($update_pay) {
            // Find the oldest unpaid bill for this booking and mark it as Lunas
            $bill_query = mysqli_query($conn, "SELECT id_biaya FROM biaya WHERE id_daftar = $id_daftar AND status_bayar = 'Belum Lunas' ORDER BY tgl_tagihan ASC LIMIT 1");
            if ($bill_row = mysqli_fetch_assoc($bill_query)) {
                $id_biaya = $bill_row['id_biaya'];
                mysqli_query($conn, "UPDATE biaya SET status_bayar = 'Lunas' WHERE id_biaya = $id_biaya");
            }
            $success = 'Bukti pembayaran berhasil diverifikasi dan tagihan ditandai Lunas!';
        } else {
            $error = 'Gagal memverifikasi pembayaran: ' . mysqli_error($conn);
        }
    }
}

// Handle Reject Payment Request
if (isset($_GET['reject_payment'])) {
    $id_bayar = intval($_GET['reject_payment']);
    $query = "UPDATE pembayaran SET status = 'Ditolak' WHERE id_bayar = $id_bayar";
    if (mysqli_query($conn, $query)) {
        $success = 'Pembayaran berhasil ditolak.';
    } else {
        $error = 'Gagal menolak pembayaran: ' . mysqli_error($conn);
    }
}

// Fetch all payment submissions
$payments = mysqli_query($conn, "
    SELECT p.*, d.tgl_masuk, u.nama as nama_user, k.nama_kos
    FROM pembayaran p
    JOIN pendaftaran d ON p.id_daftar = d.id_daftar
    JOIN users u ON d.id_user = u.id_user
    JOIN kos k ON d.id_kos = k.id_kos
    ORDER BY p.id_bayar DESC
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=device-width, initial-scale=1.0">
    <title>Verifikasi Pembayaran - Petugas Kos Bogor</title>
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
                    <h1 style="font-weight: 800; font-size: 32px; color: var(--dark);">Verifikasi Pembayaran</h1>
                    <p style="color: var(--gray);">Tinjau bukti transfer yang dikirimkan oleh pengunjung dan sahkan transaksi pembayaran.</p>
                </div>
            </div>

            <?php if ($error != ''): ?>
                <div class="alert alert-danger">
                    <i class="fa-solid fa-triangle-exclamation"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <?php if ($success != ''): ?>
                <div class="alert alert-success">
                    <i class="fa-solid fa-circle-check"></i> <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <div class="panel">
                <div class="panel-header">
                    <div class="panel-title"><i class="fa-solid fa-money-bill-wave"></i> Daftar Bukti Pembayaran Masuk</div>
                </div>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Pengunjung</th>
                                <th>Kos</th>
                                <th>Tgl Bayar</th>
                                <th>Jumlah Bayar</th>
                                <th>Bukti Transfer</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($payments) > 0): ?>
                                <?php 
                                $no = 1;
                                while ($row = mysqli_fetch_assoc($payments)): 
                                ?>
                                    <tr>
                                        <td><?php echo $no++; ?></td>
                                        <td>
                                            <strong style="color: var(--dark);"><?php echo $row['nama_user']; ?></strong>
                                        </td>
                                        <td><?php echo $row['nama_kos']; ?></td>
                                        <td><?php echo date('d-m-Y', strtotime($row['tgl_bayar'])); ?></td>
                                        <td style="font-weight: 600; color: var(--success);">
                                            Rp <?php echo number_format($row['jumlah_bayar'], 0, ',', '.'); ?>
                                        </td>
                                        <td>
                                            <?php 
                                            $proof_path = '../assets/uploads/' . $row['bukti_bayar'];
                                            if (!empty($row['bukti_bayar']) && file_exists($proof_path)): 
                                            ?>
                                                <a href="<?php echo $proof_path; ?>" target="_blank" class="btn btn-outline btn-sm" style="padding: 4px 8px;">
                                                    <i class="fa-regular fa-image"></i> Lihat Bukti
                                                </a>
                                            <?php else: ?>
                                                <span style="color: var(--danger); font-size: 13px;">Gambar Tidak Ada</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php 
                                            $status_class = strtolower($row['status']);
                                            if ($status_class == 'diterima') $status_class = 'approved';
                                            if ($status_class == 'ditolak') $status_class = 'rejected';
                                            ?>
                                            <span class="status-badge <?php echo $status_class; ?>">
                                                <?php echo $row['status']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($row['status'] == 'Pending'): ?>
                                                <a href="pembayaran.php?approve_payment=<?php echo $row['id_bayar']; ?>" class="btn btn-primary btn-sm" onclick="return confirm('Konfirmasi bahwa bukti transfer valid dan terima pembayaran?')">
                                                    <i class="fa-solid fa-circle-check"></i> Terima
                                                </a>
                                                <a href="pembayaran.php?reject_payment=<?php echo $row['id_bayar']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Apakah Anda yakin ingin menolak pembayaran ini?')">
                                                    <i class="fa-solid fa-circle-xmark"></i> Tolak
                                                </a>
                                            <?php else: ?>
                                                <span style="color: var(--gray); font-size: 13px;">Selesai diproses</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" style="text-align: center; color: var(--gray); padding: 30px;">Belum ada kiriman bukti pembayaran.</td>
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
