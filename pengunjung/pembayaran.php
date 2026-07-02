<?php
include '../koneksi.php';
session_start();

// Security Check: Only pengunjung can access
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'pengunjung') {
    header('Location: ../login.php');
    exit;
}

$id_user = $_SESSION['id_user'];
$error = '';
$success = '';

// Handle Messages from Redirect
if (isset($_GET['msg_success'])) {
    $success = urldecode($_GET['msg_success']);
}
if (isset($_GET['msg_error'])) {
    $error = urldecode($_GET['msg_error']);
}

// Check if user has an approved active rent
$rent_query = mysqli_query($conn, "
    SELECT p.id_daftar, k.nama_kos, k.alamat, k.harga, k.tipe, k.gambar
    FROM pendaftaran p
    JOIN kos k ON p.id_kos = k.id_kos
    WHERE p.id_user = $id_user AND p.status = 'Disetujui'
    LIMIT 1
");
$rent = mysqli_fetch_assoc($rent_query);

// Handle Delete Request
if (isset($_GET['delete_pay']) && $rent) {
    $id_bayar = intval($_GET['delete_pay']);
    
    // Validate ownership and status
    $check = mysqli_query($conn, "
        SELECT p.* FROM pembayaran p
        JOIN pendaftaran d ON p.id_daftar = d.id_daftar
        WHERE p.id_bayar = $id_bayar AND d.id_user = $id_user AND p.status != 'Diterima'
    ");
    
    if (mysqli_num_rows($check) > 0) {
        $pay_data = mysqli_fetch_assoc($check);
        $upload_dir = '../assets/uploads/';
        $file_path = $upload_dir . $pay_data['bukti_bayar'];
        
        // Remove file
        if (!empty($pay_data['bukti_bayar']) && file_exists($file_path)) {
            unlink($file_path);
        }
        
        // Remove record
        if (mysqli_query($conn, "DELETE FROM pembayaran WHERE id_bayar = $id_bayar")) {
            $success = 'Bukti pembayaran berhasil dihapus!';
            header("Location: pembayaran.php?msg_success=" . urlencode($success));
            exit;
        } else {
            $error = 'Gagal menghapus pembayaran dari database: ' . mysqli_error($conn);
            header("Location: pembayaran.php?msg_error=" . urlencode($error));
            exit;
        }
    } else {
        $error = 'Akses ditolak atau pembayaran sudah diverifikasi!';
        header("Location: pembayaran.php?msg_error=" . urlencode($error));
        exit;
    }
}

// Handle Add / Edit Submission
if ($rent) {
    // Add
    if (isset($_POST['pay_bill'])) {
        $id_daftar = $rent['id_daftar'];
        $jumlah_bayar = floatval($_POST['jumlah_bayar']);
        $tgl_bayar = date('Y-m-d');
        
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
                    $pay_query = "INSERT INTO pembayaran (id_daftar, tgl_bayar, jumlah_bayar, bukti_bayar, status) 
                                   VALUES ($id_daftar, '$tgl_bayar', $jumlah_bayar, '$filename', 'Pending')";
                    
                    if (mysqli_query($conn, $pay_query)) {
                        $success = 'Bukti pembayaran berhasil dikirim! Petugas akan segera memverifikasinya.';
                        header("Location: pembayaran.php?msg_success=" . urlencode($success));
                        exit;
                    } else {
                        $error = 'Gagal menyimpan pembayaran: ' . mysqli_error($conn);
                    }
                } else {
                    $error = 'Gagal mengunggah file bukti pembayaran!';
                }
            } else {
                $error = 'Format file tidak valid! (Gunakan JPG, PNG, atau WEBP)';
            }
        } else {
            $error = 'Harap sertakan file bukti transfer!';
        }
    }
    
    // Edit
    if (isset($_POST['update_pay'])) {
        $id_bayar = intval($_POST['id_bayar']);
        $jumlah_bayar = floatval($_POST['jumlah_bayar']);
        
        // Check ownership and status
        $check = mysqli_query($conn, "
            SELECT p.* FROM pembayaran p
            JOIN pendaftaran d ON p.id_daftar = d.id_daftar
            WHERE p.id_bayar = $id_bayar AND d.id_user = $id_user AND p.status != 'Diterima'
        ");
        
        if (mysqli_num_rows($check) > 0) {
            $old_pay = mysqli_fetch_assoc($check);
            $filename = $old_pay['bukti_bayar']; // Keep old filename
            
            $upload_dir = '../assets/uploads/';
            // Check if user uploaded a new receipt file
            if (isset($_FILES['bukti_bayar']) && $_FILES['bukti_bayar']['error'] == UPLOAD_ERR_OK) {
                $file_tmp = $_FILES['bukti_bayar']['tmp_name'];
                $file_name = $_FILES['bukti_bayar']['name'];
                $ext = pathinfo($file_name, PATHINFO_EXTENSION);
                $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];
                
                if (in_array(strtolower($ext), $allowed_ext)) {
                    $new_filename = 'bukti_' . time() . '_' . uniqid() . '.' . $ext;
                    if (move_uploaded_file($file_tmp, $upload_dir . $new_filename)) {
                        // Delete old file
                        $old_file = $upload_dir . $old_pay['bukti_bayar'];
                        if (!empty($old_pay['bukti_bayar']) && file_exists($old_file)) {
                            unlink($old_file);
                        }
                        $filename = $new_filename;
                    } else {
                        $error = 'Gagal mengunggah file baru!';
                    }
                } else {
                    $error = 'Format file baru tidak valid! (Gunakan JPG, PNG, atau WEBP)';
                }
            }
            
            if (empty($error)) {
                // Update and reset status to Pending
                $update_query = "UPDATE pembayaran SET 
                                 jumlah_bayar = $jumlah_bayar, 
                                 bukti_bayar = '$filename', 
                                 status = 'Pending' 
                                 WHERE id_bayar = $id_bayar";
                
                if (mysqli_query($conn, $update_query)) {
                    $success = 'Bukti pembayaran berhasil diperbarui!';
                    header("Location: pembayaran.php?msg_success=" . urlencode($success));
                    exit;
                } else {
                    $error = 'Gagal memperbarui database: ' . mysqli_error($conn);
                }
            }
        } else {
            $error = 'Akses ditolak atau pembayaran sudah disetujui!';
        }
    }
}

// Fetch single payment for editing
$edit_pay_data = null;
if (isset($_GET['edit_pay']) && $rent) {
    $edit_pay_id = intval($_GET['edit_pay']);
    $edit_pay_query = mysqli_query($conn, "
        SELECT p.* FROM pembayaran p
        JOIN pendaftaran d ON p.id_daftar = d.id_daftar
        WHERE p.id_bayar = $edit_pay_id AND d.id_user = $id_user AND p.status != 'Diterima'
    ");
    $edit_pay_data = mysqli_fetch_assoc($edit_pay_query);
}

// Fetch unpaid bills
$unpaid_bills = [];
if ($rent) {
    $id_daftar = $rent['id_daftar'];
    $bills_query = mysqli_query($conn, "SELECT * FROM biaya WHERE id_daftar = $id_daftar AND status_bayar = 'Belum Lunas' ORDER BY tgl_tagihan ASC");
    while ($bill = mysqli_fetch_assoc($bills_query)) {
        $unpaid_bills[] = $bill;
    }
}

// Fetch payment history
$history = mysqli_query($conn, "
    SELECT p.*, k.nama_kos
    FROM pembayaran p
    JOIN pendaftaran d ON p.id_daftar = d.id_daftar
    JOIN kos k ON d.id_kos = k.id_kos
    WHERE d.id_user = $id_user
    ORDER BY p.id_bayar DESC
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=device-width, initial-scale=1.0">
    <title>Pembayaran & Bukti - Kos Bogor</title>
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
                    <h1 style="font-weight: 800; font-size: 32px; color: var(--dark);">Pembayaran & Upload Bukti</h1>
                    <p style="color: var(--gray);">Lakukan transfer bank, salin nomor rekening, dan unggah bukti transfer di sini.</p>
                </div>
            </div>

            <?php if ($error != ''): ?>
                <div class="alert alert-danger fade-in">
                    <i class="fa-solid fa-triangle-exclamation"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <?php if ($success != ''): ?>
                <div class="alert alert-success fade-in">
                    <i class="fa-solid fa-circle-check"></i> <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <?php if ($rent): ?>
                <div class="detail-grid" style="grid-template-columns: 1.2fr 0.8fr; margin-bottom: 30px;">
                    
                    <!-- Left: Upload Section & Bank Info -->
                    <div>
                        <!-- Bank Accounts Grid -->
                        <h3 style="font-weight: 700; font-size: 16px; color: var(--dark); margin-bottom: 12px;"><i class="fa-solid fa-credit-card"></i> Pilihan Rekening Pembayaran</h3>
                        <div class="bank-cards-grid">
                            
                            <!-- BCA Card -->
                            <div class="bank-card">
                                <div class="bank-logo">
                                    <span>BCA TRANSFER</span>
                                    <i class="fa-solid fa-piggy-bank"></i>
                                </div>
                                <div class="bank-card-number">
                                    <span>1234567890</span>
                                    <button class="copy-btn" type="button" onclick="copyToClipboard('1234567890', this)" title="Salin Rekening">
                                        <i class="fa-regular fa-copy"></i>
                                    </button>
                                </div>
                                <div class="bank-card-holder">a/n Kos Bogor Indah</div>
                            </div>
                            
                            <!-- Mandiri Card -->
                            <div class="bank-card" style="background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);">
                                <div class="bank-logo">
                                    <span>MANDIRI</span>
                                    <i class="fa-solid fa-landmark"></i>
                                </div>
                                <div class="bank-card-number">
                                    <span>9876543210</span>
                                    <button class="copy-btn" type="button" onclick="copyToClipboard('9876543210', this)" title="Salin Rekening">
                                        <i class="fa-regular fa-copy"></i>
                                    </button>
                                </div>
                                <div class="bank-card-holder">a/n Kos Bogor Indah</div>
                            </div>
                            
                        </div>

                        <!-- Payment Upload Form Panel -->
                        <div class="panel">
                            <div class="panel-header">
                                <div class="panel-title">
                                    <i class="fa-solid <?php echo $edit_pay_data ? 'fa-pen-to-square' : 'fa-upload'; ?>"></i> 
                                    <?php echo $edit_pay_data ? 'Edit Bukti Pembayaran' : 'Kirim Bukti Transfer Baru'; ?>
                                </div>
                                <?php if ($edit_pay_data): ?>
                                    <a href="pembayaran.php" class="btn btn-outline btn-sm" style="padding: 6px 12px; font-size: 12px;"><i class="fa-solid fa-xmark"></i> Batal</a>
                                <?php endif; ?>
                            </div>
                            <div style="padding: 24px;">
                                <?php if (count($unpaid_bills) > 0 || $edit_pay_data): ?>
                                    <form action="pembayaran.php" method="POST" enctype="multipart/form-data">
                                        <?php if ($edit_pay_data): ?>
                                            <input type="hidden" name="id_bayar" value="<?php echo $edit_pay_data['id_bayar']; ?>">
                                        <?php endif; ?>

                                        <?php if (!$edit_pay_data): ?>
                                            <div class="form-group mb-3">
                                                <label for="select_bill">Pilih Tagihan (Pembantu Pengisian)</label>
                                                <select id="select_bill" class="form-control" onchange="updateAmount()">
                                                    <option value="">-- Pilih Tagihan Belum Lunas --</option>
                                                    <?php foreach ($unpaid_bills as $ub): ?>
                                                        <option value="<?php echo $ub['id_biaya']; ?>" data-amount="<?php echo $ub['nominal']; ?>">
                                                            <?php echo $ub['nama_biaya']; ?> (Rp <?php echo number_format($ub['nominal'], 0, ',', '.'); ?>)
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        <?php endif; ?>

                                        <div class="form-group mb-3">
                                            <label for="jumlah_bayar">Jumlah Transfer (Rp)</label>
                                            <input type="number" name="jumlah_bayar" id="jumlah_bayar" class="form-control" placeholder="Nominal transfer" required value="<?php echo $edit_pay_data ? floatval($edit_pay_data['jumlah_bayar']) : ''; ?>">
                                        </div>

                                        <div class="form-group mb-3">
                                            <label for="bukti_bayar">Unggah Bukti Transfer</label>
                                            <div class="upload-dropzone">
                                                <i class="fa-solid fa-cloud-arrow-up upload-icon"></i>
                                                <p id="file_label" style="font-size: 14px; font-weight: 500; color: var(--gray);">
                                                    <?php echo $edit_pay_data ? 'Klik di sini untuk mengganti bukti pembayaran (opsional)' : 'Klik di sini untuk memilih bukti pembayaran (Foto/Screenshot)'; ?>
                                                </p>
                                                <small style="color: var(--gray); font-size: 11px; display: block; margin-top: 4px;">Mendukung format JPG, PNG, atau WEBP.</small>
                                                <input type="file" name="bukti_bayar" id="bukti_bayar" <?php echo $edit_pay_data ? '' : 'required'; ?> onchange="previewFile()">
                                            </div>
                                            
                                            <?php if ($edit_pay_data): ?>
                                                <div style="margin-top: 8px; font-size: 13px; color: var(--gray);">
                                                    File bukti saat ini: <a href="../assets/uploads/<?php echo $edit_pay_data['bukti_bayar']; ?>" target="_blank" style="color: var(--primary); font-weight: 600; text-decoration: underline;"><i class="fa-regular fa-image"></i> Buka Gambar Bukti</a> (Biarkan kosong jika tidak diubah)
                                                </div>
                                            <?php endif; ?>
                                            
                                            <!-- Preview Box -->
                                            <div class="preview-box" id="preview_box">
                                                <img id="preview_img" src="" alt="Pratinjau Bukti Transfer">
                                            </div>
                                        </div>

                                        <button type="submit" name="<?php echo $edit_pay_data ? 'update_pay' : 'pay_bill'; ?>" class="btn btn-primary w-100" style="width: 100%; margin-top: 10px;">
                                            <i class="fa-solid <?php echo $edit_pay_data ? 'fa-floppy-disk' : 'fa-paper-plane'; ?>"></i> 
                                            <?php echo $edit_pay_data ? 'Simpan Perubahan' : 'Kirim Konfirmasi Pembayaran'; ?>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <div style="text-align: center; color: var(--success); padding: 25px 0;">
                                        <i class="fa-solid fa-circle-check" style="font-size: 48px; margin-bottom: 12px; color: var(--success);"></i>
                                        <h3 style="font-weight: 700; color: var(--dark); font-size: 20px;">Tagihan Anda Lunas!</h3>
                                        <p style="font-size: 13px; color: var(--gray); max-width: 320px; margin: 6px auto 0 auto;">Semua tagihan Anda telah terbayar. Terima kasih atas kerja samanya.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Right: Boarding Room Summary -->
                    <div>
                        <div class="panel">
                            <div class="panel-header">
                                <div class="panel-title"><i class="fa-solid fa-bed"></i> Info Kamar Sewa</div>
                            </div>
                            <div style="padding: 24px;">
                                <div style="width: 100%; height: 160px; overflow: hidden; border-radius: 12px; margin-bottom: 15px; border: 1px solid var(--border);">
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
                                <h3 style="font-weight: 800; font-size: 18px; color: var(--dark); line-height: 1.3;"><?php echo $rent['nama_kos']; ?></h3>
                                <p style="color: var(--gray); font-size: 13px; margin-top: 4px; margin-bottom: 12px;"><i class="fa-solid fa-location-dot" style="color: var(--danger);"></i> <?php echo $rent['alamat']; ?></p>
                                <hr style="border: 0; border-top: 1px solid var(--border); margin-bottom: 12px;">
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <span class="badge badge-<?php echo strtolower($rent['tipe']); ?>" style="position: static;"><?php echo $rent['tipe']; ?></span>
                                    <strong style="color: var(--primary); font-size: 16px;">Rp <?php echo number_format($rent['harga'], 0, ',', '.'); ?>/bln</strong>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- Bottom: Payment Upload History -->
                <div class="panel">
                    <div class="panel-header">
                        <div class="panel-title"><i class="fa-solid fa-clock-rotate-left"></i> Riwayat Transaksi Anda</div>
                    </div>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Tanggal Upload</th>
                                    <th>Unit Kos</th>
                                    <th>Jumlah Bayar</th>
                                    <th>File Bukti</th>
                                    <th>Status Verifikasi</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($history) > 0): ?>
                                    <?php 
                                    $no = 1;
                                    while ($row = mysqli_fetch_assoc($history)): 
                                    ?>
                                        <tr>
                                            <td><?php echo $no++; ?></td>
                                            <td><i class="fa-regular fa-calendar-days" style="color: var(--gray); margin-right: 4px;"></i> <?php echo date('d-m-Y', strtotime($row['tgl_bayar'])); ?></td>
                                            <td style="font-weight: 600; color: var(--dark);"><?php echo $row['nama_kos']; ?></td>
                                            <td style="font-weight: 700; color: var(--primary);">
                                                Rp <?php echo number_format($row['jumlah_bayar'], 0, ',', '.'); ?>
                                            </td>
                                            <td>
                                                <?php 
                                                $img_path = '../assets/uploads/' . $row['bukti_bayar'];
                                                if (!empty($row['bukti_bayar']) && file_exists($img_path)): 
                                                ?>
                                                    <a href="<?php echo $img_path; ?>" target="_blank" class="btn btn-outline btn-sm" style="padding: 6px 12px; font-size: 12px;">
                                                        <i class="fa-regular fa-image"></i> Buka Bukti
                                                    </a>
                                                <?php else: ?>
                                                    <span style="color: var(--danger); font-size: 13px; font-weight: 500;">Tidak Ada</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php 
                                                $status_class = strtolower($row['status']);
                                                if ($status_class == 'diterima') $status_class = 'approved';
                                                if ($status_class == 'ditolak') $status_class = 'rejected';
                                                ?>
                                                <span class="status-badge <?php echo $status_class; ?>" style="text-transform: capitalize; font-size: 11px;">
                                                    <?php echo $row['status']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($row['status'] != 'Diterima'): ?>
                                                    <div style="display: flex; gap: 6px;">
                                                        <a href="pembayaran.php?edit_pay=<?php echo $row['id_bayar']; ?>" class="btn btn-outline btn-sm" style="padding: 6px 10px;" title="Edit Bukti Pembayaran">
                                                            <i class="fa-solid fa-pen-to-square"></i>
                                                        </a>
                                                        <a href="pembayaran.php?delete_pay=<?php echo $row['id_bayar']; ?>" class="btn btn-danger btn-sm" style="padding: 6px 10px;" onclick="return confirm('Apakah Anda yakin ingin menghapus bukti pembayaran ini?')" title="Hapus Bukti Pembayaran">
                                                            <i class="fa-solid fa-trash"></i>
                                                        </a>
                                                    </div>
                                                <?php else: ?>
                                                    <span style="color: var(--gray); font-size: 12px; font-weight: 600;" title="Pembayaran telah disetujui petugas dan tidak dapat diubah/dihapus">
                                                        <i class="fa-solid fa-lock" style="margin-right: 4px; color: var(--success);"></i> Terkunci
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" style="text-align: center; color: var(--gray); padding: 40px;"><i class="fa-solid fa-receipt" style="font-size: 24px; display: block; margin-bottom: 10px; color: var(--gray);"></i> Anda belum pernah mengunggah bukti pembayaran.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <?php else: ?>
                <!-- No Approved Rental Room State -->
                <div class="panel" style="text-align: center; padding: 60px 20px;">
                    <i class="fa-solid fa-file-invoice-dollar" style="font-size: 54px; color: var(--gray); margin-bottom: 20px;"></i>
                    <h3 style="font-weight: 800; color: var(--dark); font-size: 22px;">Pembayaran Belum Tersedia</h3>
                    <p style="color: var(--gray); max-width: 440px; margin: 10px auto 25px auto;">Halaman pembayaran ini akan aktif setelah permohonan sewa kos Anda disetujui oleh petugas. Silakan daftarkan diri pada unit kos terlebih dahulu.</p>
                    <a href="pilih_kos.php" class="btn btn-primary">Pilih Unit Kos</a>
                </div>
            <?php endif; ?>

        </main>

    </div>

    <!-- Scripts for Bank Account copy and Uploader functionality -->
    <script>
        function updateAmount() {
            var select = document.getElementById('select_bill');
            var selectedOption = select.options[select.selectedIndex];
            var amount = selectedOption.getAttribute('data-amount');
            if (amount) {
                document.getElementById('jumlah_bayar').value = amount;
            } else {
                document.getElementById('jumlah_bayar').value = '';
            }
        }

        function previewFile() {
            const fileInput = document.getElementById('bukti_bayar');
            const previewBox = document.getElementById('preview_box');
            const previewImg = document.getElementById('preview_img');
            const fileLabel = document.getElementById('file_label');
            
            const file = fileInput.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    previewImg.src = e.target.result;
                    previewBox.style.display = 'block';
                    fileLabel.innerHTML = `<i class="fa-solid fa-file-image" style="color: var(--primary);"></i> <strong>${file.name}</strong> (${(file.size/1024).toFixed(1)} KB)`;
                }
                reader.readAsDataURL(file);
            } else {
                previewBox.style.display = 'none';
                fileLabel.innerHTML = 'Klik di sini untuk memilih bukti pembayaran (Foto/Screenshot)';
            }
        }

        function copyToClipboard(text, btnElement) {
            navigator.clipboard.writeText(text).then(() => {
                const originalContent = btnElement.innerHTML;
                btnElement.innerHTML = '<i class="fa-solid fa-check" style="color: white;"></i>';
                btnElement.style.background = 'var(--success)';
                btnElement.style.color = 'white';
                
                // Show notification toast
                const toast = document.createElement('div');
                toast.style.position = 'fixed';
                toast.style.bottom = '20px';
                toast.style.right = '20px';
                toast.style.background = '#0f172a';
                toast.style.color = 'white';
                toast.style.padding = '12px 24px';
                toast.style.borderRadius = '10px';
                toast.style.boxShadow = 'var(--hover-shadow)';
                toast.style.zIndex = '9999';
                toast.style.fontSize = '14px';
                toast.style.fontWeight = '600';
                toast.style.display = 'flex';
                toast.style.alignItems = 'center';
                toast.style.gap = '8px';
                toast.style.border = '1px solid rgba(255,255,255,0.08)';
                toast.innerHTML = '<i class="fa-solid fa-circle-check" style="color: var(--success); font-size: 16px;"></i> Rekening BCA/Mandiri berhasil disalin!';
                
                document.body.appendChild(toast);
                
                setTimeout(() => {
                    btnElement.innerHTML = originalContent;
                    btnElement.style.background = '';
                    btnElement.style.color = '';
                    toast.remove();
                }, 2000);
            }).catch(err => {
                console.error('Gagal menyalin rekening: ', err);
            });
        }
    </script>

</body>
</html>
