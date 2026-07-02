<?php
include '../koneksi.php';
session_start();

$error = '';
$success = '';

// Handle Approve Request
if (isset($_GET['approve'])) {
    $id_daftar = intval($_GET['approve']);
    
    // Set status to approved
    $query = "UPDATE pendaftaran SET status = 'Disetujui' WHERE id_daftar = $id_daftar";
    if (mysqli_query($conn, $query)) {
        // Automatically create a monthly rent bill (nominal equal to kos price) for the resident
        $reg_details = mysqli_fetch_assoc(mysqli_query($conn, "
            SELECT p.*, k.harga 
            FROM pendaftaran p 
            JOIN kos k ON p.id_kos = k.id_kos 
            WHERE p.id_daftar = $id_daftar
        "));
        
        $harga_kos = $reg_details['harga'];
        $tgl_masuk = $reg_details['tgl_masuk'];
        
        // Add monthly bill
        $bill_query = "INSERT INTO biaya (id_daftar, nama_biaya, nominal, tgl_tagihan, status_bayar) 
                       VALUES ($id_daftar, 'Biaya Sewa Bulan Pertama', $harga_kos, '$tgl_masuk', 'Belum Lunas')";
        mysqli_query($conn, $bill_query);
        
        $success = 'Pendaftaran berhasil disetujui dan tagihan awal otomatis dibuat!';
    } else {
        $error = 'Gagal menyetujui pendaftaran: ' . mysqli_error($conn);
    }
}

// Handle Reject Request
if (isset($_GET['reject'])) {
    $id_daftar = intval($_GET['reject']);
    $query = "UPDATE pendaftaran SET status = 'Ditolak' WHERE id_daftar = $id_daftar";
    if (mysqli_query($conn, $query)) {
        $success = 'Pendaftaran berhasil ditolak.';
    } else {
        $error = 'Gagal menolak pendaftaran: ' . mysqli_error($conn);
    }
}

// Handle Manual Registration Form
if (isset($_POST['register_user'])) {
    $id_user = intval($_POST['id_user']);
    $id_kos = intval($_POST['id_kos']);
    $tgl_masuk = mysqli_real_escape_string($conn, $_POST['tgl_masuk']);
    $tgl_daftar = date('Y-m-d');

    // Check if the user is already registered in an active/pending room
    $check_query = mysqli_query($conn, "SELECT * FROM pendaftaran WHERE id_user = $id_user AND status IN ('Pending', 'Disetujui')");
    if (mysqli_num_rows($check_query) > 0) {
        $error = 'Pengunjung ini sudah memiliki pendaftaran sewa aktif!';
    } else {
        // Insert booking
        $insert_query = "INSERT INTO pendaftaran (id_user, id_kos, tgl_daftar, tgl_masuk, status) 
                         VALUES ($id_user, $id_kos, '$tgl_daftar', '$tgl_masuk', 'Disetujui')";
        
        if (mysqli_query($conn, $insert_query)) {
            $new_id_daftar = mysqli_insert_id($conn);
            
            // Generate initial rent bill
            $kos_price = mysqli_fetch_assoc(mysqli_query($conn, "SELECT harga FROM kos WHERE id_kos = $id_kos"))['harga'];
            $bill_query = "INSERT INTO biaya (id_daftar, nama_biaya, nominal, tgl_tagihan, status_bayar) 
                           VALUES ($new_id_daftar, 'Biaya Sewa Bulan Pertama', $kos_price, '$tgl_masuk', 'Belum Lunas')";
            mysqli_query($conn, $bill_query);

            $success = 'Pengunjung berhasil didaftarkan langsung ke kos!';
        } else {
            $error = 'Gagal melakukan pendaftaran: ' . mysqli_error($conn);
        }
    }
}

// Fetch all registrations
$registrations = mysqli_query($conn, "
    SELECT p.*, u.nama as nama_user, u.telp, k.nama_kos, k.harga
    FROM pendaftaran p
    JOIN users u ON p.id_user = u.id_user
    JOIN kos k ON p.id_kos = k.id_kos
    ORDER BY p.id_daftar DESC
");

// Fetch active visitor users for dropdown (role = pengunjung)
$pengunjung_list = mysqli_query($conn, "SELECT id_user, nama, username FROM users WHERE role = 'pengunjung' ORDER BY nama ASC");

// Fetch active boarding houses for dropdown
$kos_list = mysqli_query($conn, "SELECT id_kos, nama_kos, tipe, harga FROM kos WHERE status = 'Tersedia' ORDER BY nama_kos ASC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=device-width, initial-scale=1.0">
    <title>Kelola Pendaftaran - Petugas Kos Bogor</title>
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
                    <h1 style="font-weight: 800; font-size: 32px; color: var(--dark);">Pendaftaran Sewa Kos</h1>
                    <p style="color: var(--gray);">Konfirmasi permintaan sewa dari pengunjung atau daftarkan pengunjung langsung.</p>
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

            <div class="detail-grid">
                
                <!-- Table Section -->
                <div class="panel">
                    <div class="panel-header">
                        <div class="panel-title"><i class="fa-solid fa-clipboard-list"></i> Riwayat & Pengajuan Sewa</div>
                    </div>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Pengunjung</th>
                                    <th>Kos Pilihan</th>
                                    <th>Tgl Masuk</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($registrations) > 0): ?>
                                    <?php while ($row = mysqli_fetch_assoc($registrations)): ?>
                                        <tr>
                                            <td>
                                                <strong style="color: var(--dark);"><?php echo $row['nama_user']; ?></strong>
                                                <div style="font-size: 12px; color: var(--gray);"><i class="fa-solid fa-phone"></i> <?php echo $row['telp']; ?></div>
                                            </td>
                                            <td>
                                                <strong><?php echo $row['nama_kos']; ?></strong>
                                                <div style="font-size: 12px; color: var(--primary);">Rp <?php echo number_format($row['harga'], 0, ',', '.'); ?> / bln</div>
                                            </td>
                                            <td><?php echo date('d-m-Y', strtotime($row['tgl_masuk'])); ?></td>
                                            <td>
                                                <?php 
                                                $status_class = strtolower($row['status']);
                                                if ($status_class == 'disetujui') $status_class = 'approved';
                                                if ($status_class == 'ditolak') $status_class = 'rejected';
                                                ?>
                                                <span class="status-badge <?php echo $status_class; ?>">
                                                    <?php echo $row['status']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($row['status'] == 'Pending'): ?>
                                                    <a href="pendaftaran.php?approve=<?php echo $row['id_daftar']; ?>" class="btn btn-primary btn-sm" style="padding: 4px 8px;" onclick="return confirm('Apakah Anda yakin ingin menyetujui pendaftaran ini?')" title="Setujui">
                                                        <i class="fa-solid fa-circle-check"></i>
                                                    </a>
                                                    <a href="pendaftaran.php?reject=<?php echo $row['id_daftar']; ?>" class="btn btn-danger btn-sm" style="padding: 4px 8px;" onclick="return confirm('Apakah Anda yakin ingin menolak pendaftaran ini?')" title="Tolak">
                                                        <i class="fa-solid fa-circle-xmark"></i>
                                                    </a>
                                                <?php else: ?>
                                                    <span style="color: var(--gray); font-size: 13px;">Tidak ada aksi</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" style="text-align: center; color: var(--gray); padding: 30px;">Belum ada pendaftaran sewa.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Form Section (Direct/Manual Check-in) -->
                <div class="panel">
                    <div class="panel-header">
                        <div class="panel-title"><i class="fa-solid fa-user-plus"></i> Input Pendaftaran Langsung</div>
                    </div>
                    <div style="padding: 24px;">
                        <form action="pendaftaran.php" method="POST">
                            <div class="form-group mb-3">
                                <label for="id_user">Pilih Pengunjung (User)</label>
                                <select name="id_user" id="id_user" class="form-control" required>
                                    <option value="">-- Pilih Pengunjung --</option>
                                    <?php while ($pengunjung = mysqli_fetch_assoc($pengunjung_list)): ?>
                                        <option value="<?php echo $pengunjung['id_user']; ?>">
                                            <?php echo $pengunjung['nama']; ?> (<?php echo $pengunjung['username']; ?>)
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>

                            <div class="form-group mb-3">
                                <label for="id_kos">Pilih Kos Kamar</label>
                                <select name="id_kos" id="id_kos" class="form-control" required>
                                    <option value="">-- Pilih Kos Tersedia --</option>
                                    <?php while ($kos = mysqli_fetch_assoc($kos_list)): ?>
                                        <option value="<?php echo $kos['id_kos']; ?>">
                                            <?php echo $kos['nama_kos']; ?> [<?php echo $kos['tipe']; ?>] - Rp <?php echo number_format($kos['harga'], 0, ',', '.'); ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>

                            <div class="form-group mb-3">
                                <label for="tgl_masuk">Tanggal Mulai Masuk</label>
                                <input type="date" name="tgl_masuk" id="tgl_masuk" class="form-control" required value="<?php echo date('Y-m-d'); ?>">
                            </div>

                            <button type="submit" name="register_user" class="btn btn-primary w-100" style="width: 100%;">
                                <i class="fa-solid fa-floppy-disk"></i> Daftarkan Sekarang
                            </button>
                        </form>
                    </div>
                </div>

            </div>

        </main>

    </div>

</body>
</html>
