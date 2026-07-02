<?php
include '../koneksi.php';
session_start();

$id_user = $_SESSION['id_user'];
$error = '';
$success = '';

// Handle Booking Form Submission
if (isset($_POST['book_kos'])) {
    $id_kos = intval($_POST['id_kos']);
    $tgl_masuk = mysqli_real_escape_string($conn, $_POST['tgl_masuk']);
    $tgl_daftar = date('Y-m-d');

    // Check if user already has an active or pending booking
    $active_check = mysqli_query($conn, "SELECT * FROM pendaftaran WHERE id_user = $id_user AND status IN ('Pending', 'Disetujui')");
    if (mysqli_num_rows($active_check) > 0) {
        $old_booking = mysqli_fetch_assoc($active_check);
        $id_daftar_old = $old_booking['id_daftar'];
        
        // Remove payment receipt image files from folder
        $receipts = mysqli_query($conn, "SELECT bukti_bayar FROM pembayaran WHERE id_daftar = $id_daftar_old");
        while ($rc = mysqli_fetch_assoc($receipts)) {
            $file_path = '../assets/uploads/' . $rc['bukti_bayar'];
            if (!empty($rc['bukti_bayar']) && file_exists($file_path)) {
                unlink($file_path);
            }
        }
        
        // Delete old booking (cascades automatically to biaya and pembayaran tables)
        mysqli_query($conn, "DELETE FROM pendaftaran WHERE id_daftar = $id_daftar_old");
    }
    
    // Create new booking
    $book_query = "INSERT INTO pendaftaran (id_user, id_kos, tgl_daftar, tgl_masuk, status) 
                   VALUES ($id_user, $id_kos, '$tgl_daftar', '$tgl_masuk', 'Pending')";
    
    if (mysqli_query($conn, $book_query)) {
        $success = 'Pendaftaran sewa kos berhasil diajukan/diperbarui! Menunggu persetujuan petugas.';
        // Refresh check variables
        header("Location: pilih_kos.php?msg_success=" . urlencode($success));
        exit;
    } else {
        $error = 'Gagal mengajukan pendaftaran: ' . mysqli_error($conn);
    }
}

// Handle Messages from Redirect
if (isset($_GET['msg_success'])) {
    $success = urldecode($_GET['msg_success']);
}


// Search & Filter parameters
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$tipe = isset($_GET['tipe']) ? mysqli_real_escape_string($conn, $_GET['tipe']) : '';

// Build Query
$query = "SELECT * FROM kos WHERE status = 'Tersedia'";
if ($search != '') {
    $query .= " AND (nama_kos LIKE '%$search%' OR alamat LIKE '%$search%')";
}
if ($tipe != '') {
    $query .= " AND tipe = '$tipe'";
}
$query .= " ORDER BY id_kos DESC";
$kos_list = mysqli_query($conn, $query);

// Check if user has active rentals to disable booking
$user_has_booking = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM pendaftaran WHERE id_user = $id_user AND status IN ('Pending', 'Disetujui')")) > 0;

$current_booking_query = mysqli_query($conn, "SELECT id_kos, status FROM pendaftaran WHERE id_user = $id_user AND status IN ('Pending', 'Disetujui')");
$current_booking = mysqli_fetch_assoc($current_booking_query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=device-width, initial-scale=1.0">
    <title>Pilih Kos - Kos Bogor</title>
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
                    <h1 style="font-weight: 800; font-size: 32px; color: var(--dark);">Pilih & Cari Kamar Kos</h1>
                    <p style="color: var(--gray);">Temukan kos Bogor terdekat dengan fasilitas penunjang lengkap.</p>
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

            <!-- Search bar -->
            <div class="panel" style="margin-bottom: 30px;">
                <div style="padding: 20px;">
                    <form action="pilih_kos.php" method="GET" class="filter-form">
                        <div class="form-group">
                            <label for="search">Nama Kos / Lokasi</label>
                            <input type="text" name="search" id="search" class="form-control" placeholder="Cari..." value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <div class="form-group">
                            <label for="tipe">Tipe Kos</label>
                            <select name="tipe" id="tipe" class="form-control">
                                <option value="">Semua Tipe</option>
                                <option value="Putra" <?php if ($tipe == 'Putra') echo 'selected'; ?>>Putra</option>
                                <option value="Putri" <?php if ($tipe == 'Putri') echo 'selected'; ?>>Putri</option>
                                <option value="Campur" <?php if ($tipe == 'Campur') echo 'selected'; ?>>Campur</option>
                            </select>
                        </div>
                        <div>
                            <button type="submit" class="btn btn-primary" style="height: 46px;">
                                Filter Kamar
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Rooms Grid -->
            <h2 style="font-weight: 700; font-size: 22px; margin-bottom: 20px; color: var(--dark);">Kamar Kos Tersedia</h2>
            <div class="grid" style="margin-top: 0;">
                <?php if (mysqli_num_rows($kos_list) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($kos_list)): ?>
                        <div class="card">
                            <div class="card-img-wrapper">
                                <?php 
                                $img_path = '../assets/uploads/' . $row['gambar'];
                                if (!empty($row['gambar']) && file_exists($img_path)) {
                                    $display_img = $img_path;
                                } else {
                                    $display_img = 'https://images.unsplash.com/photo-1522771739844-6a9f6d5f14af?auto=format&fit=crop&w=600&q=80';
                                }
                                ?>
                                <img src="<?php echo $display_img; ?>" alt="" class="card-img">
                                <span class="badge badge-<?php echo strtolower($row['tipe']); ?>">
                                    <?php echo $row['tipe']; ?>
                                </span>
                            </div>
                            <div class="card-body">
                                <h3 class="card-title"><?php echo $row['nama_kos']; ?></h3>
                                <div class="card-location">
                                    <i class="fa-solid fa-location-dot"></i> <?php echo $row['alamat']; ?>
                                </div>
                                <div class="card-price" style="margin-bottom: 10px;">
                                    Rp <?php echo number_format($row['harga'], 0, ',', '.'); ?> <span>/ bln</span>
                                </div>

                                <!-- Facilities list -->
                                <div class="facility-list" style="margin-bottom: 20px;">
                                    <?php
                                    $kos_id = $row['id_kos'];
                                    $fac_query = mysqli_query($conn, "
                                        SELECT f.nama_fasilitas FROM kos_fasilitas kf 
                                        JOIN fasilitas f ON kf.id_fasilitas = f.id_fasilitas 
                                        WHERE kf.id_kos = $kos_id
                                    ");
                                    while ($fac = mysqli_fetch_assoc($fac_query)) {
                                        echo '<span class="facility-tag" style="font-size: 11px; padding: 2px 6px;"><i class="fa-solid fa-check"></i> ' . $fac['nama_fasilitas'] . '</span>';
                                    }
                                    ?>
                                </div>

                                <p style="font-size: 13px; color: var(--gray); margin-bottom: 20px; line-height: 1.4;">
                                    <?php echo htmlspecialchars($row['deskripsi']); ?>
                                </p>

                                <div style="margin-top: auto;">
                                    <?php if ($current_booking && $current_booking['id_kos'] == $row['id_kos']): ?>
                                        <div style="background-color: var(--primary-light); color: var(--primary); padding: 12px; border-radius: 8px; text-align: center; font-weight: 700; font-size: 13px;">
                                            <i class="fa-solid fa-circle-check"></i> Kos Pilihan Anda (<?php echo $current_booking['status'] == 'Disetujui' ? 'Aktif' : 'Menunggu Konfirmasi'; ?>)
                                        </div>
                                    <?php else: ?>
                                        <!-- Form to Book / Change Book -->
                                        <form action="pilih_kos.php" method="POST" onsubmit="return confirm('<?php echo $user_has_booking ? 'Peringatan: Anda sudah memiliki pendaftaran sewa aktif/tertunda. Mengganti pilihan kos akan membatalkan sewa lama Anda beserta seluruh tagihan & bukti transfer terkait. Apakah Anda yakin ingin memproses?' : 'Apakah Anda yakin ingin memesan kos ini?'; ?>')">
                                            <input type="hidden" name="id_kos" value="<?php echo $row['id_kos']; ?>">
                                            <div class="form-group mb-3">
                                                <label for="tgl_masuk" style="font-size: 12px; font-weight: 600;">Tanggal Rencana Masuk:</label>
                                                <input type="date" name="tgl_masuk" class="form-control" style="padding: 6px 10px; font-size: 13px;" required value="<?php echo date('Y-m-d'); ?>">
                                            </div>
                                            <button type="submit" name="book_kos" class="btn <?php echo $user_has_booking ? 'btn-outline' : 'btn-primary'; ?> btn-sm w-100" style="width: 100%;">
                                                <?php if ($user_has_booking): ?>
                                                    <i class="fa-solid fa-arrows-rotate"></i> Ganti Pilihan ke Kos Ini
                                                <?php else: ?>
                                                    <i class="fa-solid fa-file-signature"></i> Pesan Kos Sekarang
                                                <?php endif; ?>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div style="grid-column: 1/-1; text-align: center; background: white; padding: 40px; border-radius: var(--radius); border: 1px solid var(--border);">
                        <p style="color: var(--gray); font-weight: 500;">Belum ada kamar kos lain yang tersedia saat ini.</p>
                    </div>
                <?php endif; ?>
            </div>

        </main>

    </div>

</body>
</html>
