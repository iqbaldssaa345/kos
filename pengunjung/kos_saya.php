<?php
include '../koneksi.php';
session_start();

$id_user = $_SESSION['id_user'];
$error = '';
$success = '';

// Check if user has an approved active rent
$rent_query = mysqli_query($conn, "
    SELECT p.id_daftar, k.nama_kos, k.alamat, k.harga, k.tipe, k.gambar
    FROM pendaftaran p
    JOIN kos k ON p.id_kos = k.id_kos
    WHERE p.id_user = $id_user AND p.status = 'Disetujui'
    LIMIT 1
");
$rent = mysqli_fetch_assoc($rent_query);

// Handle Payment Submission
if (isset($_POST['pay_bill']) && $rent) {
    $id_daftar = $rent['id_daftar'];
    $jumlah_bayar = floatval($_POST['jumlah_bayar']);
    $tgl_bayar = date('Y-m-d');
    
    // File Upload
    $upload_dir = '../assets/uploads/';
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $filename = '';
    if (isset($_FILES['bukti_bayar']) && $_FILES['bukti_bayar']['error'] == UPLOAD_ERR_OK) {
        $file_tmp = $_FILES['bukti_bayar']['tmp_name'];
        $file_name = $_FILES['bukti_bayar']['name'];
        $ext = pathinfo($file_name, PATHINFO_EXTENSION);
        $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];
        
        if (in_array(strtolower($ext), $allowed_ext)) {
            $filename = 'bukti_' . time() . '_' . uniqid() . '.' . $ext;
            if (move_uploaded_file($file_tmp, $upload_dir . $filename)) {
                // Insert into pembayaran
                $pay_query = "INSERT INTO pembayaran (id_daftar, tgl_bayar, jumlah_bayar, bukti_bayar, status) 
                               VALUES ($id_daftar, '$tgl_bayar', $jumlah_bayar, '$filename', 'Pending')";
                
                if (mysqli_query($conn, $pay_query)) {
                    $success = 'Bukti pembayaran berhasil diunggah! Petugas akan segera memverifikasinya.';
                } else {
                    $error = 'Gagal menyimpan pembayaran ke database: ' . mysqli_error($conn);
                }
            } else {
                $error = 'Gagal memindahkan file bukti pembayaran ke server!';
            }
        } else {
            $error = 'Format file tidak diizinkan! (Hanya JPG, PNG, atau WEBP)';
        }
    } else {
        $error = 'Mohon unggah file bukti transfer yang valid!';
    }
}

// Fetch all bills for this resident
$bills = [];
$unpaid_bills = [];
if ($rent) {
    $id_daftar = $rent['id_daftar'];
    // All bills
    $bills_query = mysqli_query($conn, "SELECT * FROM biaya WHERE id_daftar = $id_daftar ORDER BY tgl_tagihan DESC");
    while ($bill = mysqli_fetch_assoc($bills_query)) {
        $bills[] = $bill;
        if ($bill['status_bayar'] == 'Belum Lunas') {
            $unpaid_bills[] = $bill;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=device-width, initial-scale=1.0">
    <title>Kos Saya & Tagihan - Kos Bogor</title>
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
                    <h1 style="font-weight: 800; font-size: 32px; color: var(--dark);">Kos Saya & Tagihan</h1>
                    <p style="color: var(--gray);">Informasi kamar kos yang Anda sewa serta daftar tagihan aktif Anda.</p>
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

            <?php if ($rent): ?>
                <div class="detail-grid">
                    
                    <!-- Left: Bills List -->
                    <div class="panel">
                        <div class="panel-header">
                            <div class="panel-title"><i class="fa-solid fa-file-invoice"></i> Daftar Tagihan Anda</div>
                        </div>
                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Nama Tagihan</th>
                                        <th>Jatuh Tempo</th>
                                        <th>Nominal</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($bills) > 0): ?>
                                        <?php foreach ($bills as $bill): ?>
                                            <tr>
                                                <td style="font-weight: 600;"><?php echo $bill['nama_biaya']; ?></td>
                                                <td><?php echo date('d-m-Y', strtotime($bill['tgl_tagihan'])); ?></td>
                                                <td style="font-weight: 600; color: var(--primary);">
                                                    Rp <?php echo number_format($bill['nominal'], 0, ',', '.'); ?>
                                                </td>
                                                <td>
                                                    <span class="status-badge <?php echo $bill['status_bayar'] == 'Lunas' ? 'approved' : 'belum-lunas'; ?>">
                                                        <?php echo $bill['status_bayar']; ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="4" style="text-align: center; color: var(--gray); padding: 30px;">Belum ada tagihan biaya yang dibebankan.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Right: Room info & Payment Form -->
                    <div>
                        <!-- Room Details -->
                        <div class="panel" style="margin-bottom: 30px;">
                            <div class="panel-header">
                                <div class="panel-title"><i class="fa-solid fa-bed"></i> Info Kamar Kos</div>
                            </div>
                            <div style="padding: 24px;">
                                <div style="width: 100%; height: 150px; overflow: hidden; border-radius: 8px; margin-bottom: 15px;">
                                    <?php 
                                    $img_path = '../assets/uploads/' . $rent['gambar'];
                                    if (!empty($rent['gambar']) && file_exists($img_path)) {
                                        $display_img = $img_path;
                                    } else {
                                        $display_img = 'https://images.unsplash.com/photo-1522771739844-6a9f6d5f14af?auto=format&fit=crop&w=600&q=80';
                                    }
                                    ?>
                                    <img src="<?php echo $display_img; ?>" alt="" style="width: 100%; height: 100%; object-fit: cover;">
                                </div>
                                <h3 style="font-weight: 800; font-size: 20px; color: var(--dark);"><?php echo $rent['nama_kos']; ?></h3>
                                <p style="color: var(--gray); font-size: 13px; margin-bottom: 10px;"><i class="fa-solid fa-location-dot"></i> <?php echo $rent['alamat']; ?></p>
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <span class="badge badge-<?php echo strtolower($rent['tipe']); ?>" style="position: static;"><?php echo $rent['tipe']; ?></span>
                                    <strong style="color: var(--primary); font-size: 18px;">Rp <?php echo number_format($rent['harga'], 0, ',', '.'); ?> / bln</strong>
                                </div>
                            </div>
                        </div>

                        <!-- Pay Form Box Redirect -->
                        <div class="panel">
                            <div class="panel-header">
                                <div class="panel-title"><i class="fa-solid fa-wallet"></i> Pembayaran Tagihan</div>
                            </div>
                            <div style="padding: 24px; text-align: center;">
                                <?php if (count($unpaid_bills) > 0): ?>
                                    <div style="color: var(--danger); margin-bottom: 15px;">
                                        <i class="fa-solid fa-circle-exclamation" style="font-size: 40px; margin-bottom: 10px; color: var(--danger);"></i>
                                        <h4 style="font-weight: 700; color: var(--dark); font-size: 16px;">Anda memiliki <?php echo count($unpaid_bills); ?> tagihan aktif</h4>
                                        <p style="font-size: 13px; color: var(--gray); margin-top: 4px;">Silakan selesaikan pembayaran Anda melalui halaman Pembayaran khusus.</p>
                                    </div>
                                    <a href="pembayaran.php" class="btn btn-primary w-100" style="width: 100%;">
                                        <i class="fa-solid fa-file-invoice-dollar"></i> Bayar & Upload Bukti Sekarang
                                    </a>
                                <?php else: ?>
                                    <div style="text-align: center; color: var(--success); padding: 10px 0;">
                                        <i class="fa-solid fa-circle-check" style="font-size: 40px; margin-bottom: 10px; color: var(--success);"></i>
                                        <p style="font-weight: 700; color: var(--dark); font-size: 16px;">Semua tagihan Anda lunas!</p>
                                        <p style="font-size: 12px; color: var(--gray); margin-top: 4px;">Terima kasih atas kedisiplinan Anda membayar tepat waktu.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                </div>

            <?php else: ?>
                <div class="panel" style="text-align: center; padding: 60px 20px;">
                    <i class="fa-solid fa-receipt" style="font-size: 48px; color: var(--gray); margin-bottom: 15px;"></i>
                    <h3 style="font-weight: 700; color: var(--dark);">Tidak Ada Tagihan Aktif</h3>
                    <p style="color: var(--gray); max-width: 400px; margin: 10px auto 20px auto;">Anda tidak memiliki tagihan karena belum memiliki kamar kos terdaftar yang disetujui oleh petugas.</p>
                    <a href="pilih_kos.php" class="btn btn-primary btn-sm">Cari Kos Sekarang</a>
                </div>
            <?php endif; ?>

        </main>

    </div>

</body>
</html>
