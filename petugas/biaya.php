<?php
include '../koneksi.php';
session_start();

$error = '';
$success = '';

// Handle Status Change (Mark as Lunas / Belum Lunas)
if (isset($_GET['toggle_status'])) {
    $id_biaya = intval($_GET['toggle_status']);
    $current_status = mysqli_real_escape_string($conn, $_GET['current']);
    $new_status = ($current_status == 'Lunas') ? 'Belum Lunas' : 'Lunas';
    
    $query = "UPDATE biaya SET status_bayar = '$new_status' WHERE id_biaya = $id_biaya";
    if (mysqli_query($conn, $query)) {
        $success = 'Status pembayaran tagihan berhasil diperbarui!';
    } else {
        $error = 'Gagal memperbarui status tagihan: ' . mysqli_error($conn);
    }
}

// Handle Delete Bill
if (isset($_GET['delete'])) {
    $id_biaya = intval($_GET['delete']);
    $query = "DELETE FROM biaya WHERE id_biaya = $id_biaya";
    if (mysqli_query($conn, $query)) {
        $success = 'Tagihan biaya berhasil dihapus!';
    } else {
        $error = 'Gagal menghapus tagihan: ' . mysqli_error($conn);
    }
}

// Handle Add Bill Form Submission
if (isset($_POST['add_biaya'])) {
    $id_daftar = intval($_POST['id_daftar']);
    $nama_biaya = mysqli_real_escape_string($conn, $_POST['nama_biaya']);
    $nominal = floatval($_POST['nominal']);
    $tgl_tagihan = mysqli_real_escape_string($conn, $_POST['tgl_tagihan']);
    $status_bayar = mysqli_real_escape_string($conn, $_POST['status_bayar']);

    $insert_query = "INSERT INTO biaya (id_daftar, nama_biaya, nominal, tgl_tagihan, status_bayar) 
                     VALUES ($id_daftar, '$nama_biaya', $nominal, '$tgl_tagihan', '$status_bayar')";
    
    if (mysqli_query($conn, $insert_query)) {
        $success = 'Tagihan baru berhasil didaftarkan!';
    } else {
        $error = 'Gagal menambahkan tagihan baru: ' . mysqli_error($conn);
    }
}

// Fetch all bill records
$bills = mysqli_query($conn, "
    SELECT b.*, u.nama as nama_user, k.nama_kos 
    FROM biaya b
    JOIN pendaftaran p ON b.id_daftar = p.id_daftar
    JOIN users u ON p.id_user = u.id_user
    JOIN kos k ON p.id_kos = k.id_kos
    ORDER BY b.id_biaya DESC
");

// Fetch active residents (approved bookings) for dropdown select
$residents = mysqli_query($conn, "
    SELECT p.id_daftar, u.nama, k.nama_kos 
    FROM pendaftaran p
    JOIN users u ON p.id_user = u.id_user
    JOIN kos k ON p.id_kos = k.id_kos
    WHERE p.status = 'Disetujui'
    ORDER BY u.nama ASC
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=device-width, initial-scale=1.0">
    <title>Input Biaya & Tagihan - Petugas Kos Bogor</title>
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
                    <h1 style="font-weight: 800; font-size: 32px; color: var(--dark);">Input Biaya & Tagihan Kos</h1>
                    <p style="color: var(--gray);">Buat tagihan sebulanan (uang kos, iuran listrik, air, dsb) untuk para penghuni.</p>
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
                        <div class="panel-title"><i class="fa-solid fa-file-invoice-dollar"></i> Riwayat Tagihan Biaya</div>
                    </div>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Penghuni / Kos</th>
                                    <th>Keterangan Biaya</th>
                                    <th>Nominal</th>
                                    <th>Tgl Tagihan</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($bills) > 0): ?>
                                    <?php while ($row = mysqli_fetch_assoc($bills)): ?>
                                        <tr>
                                            <td>
                                                <strong style="color: var(--dark);"><?php echo $row['nama_user']; ?></strong>
                                                <div style="font-size: 12px; color: var(--gray);"><?php echo $row['nama_kos']; ?></div>
                                            </td>
                                            <td><?php echo $row['nama_biaya']; ?></td>
                                            <td style="font-weight: 600; color: var(--primary);">Rp <?php echo number_format($row['nominal'], 0, ',', '.'); ?></td>
                                            <td><?php echo date('d-m-Y', strtotime($row['tgl_tagihan'])); ?></td>
                                            <td>
                                                <span class="status-badge <?php echo $row['status_bayar'] == 'Lunas' ? 'approved' : 'belum-lunas'; ?>">
                                                    <?php echo $row['status_bayar']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <a href="biaya.php?toggle_status=<?php echo $row['id_biaya']; ?>&current=<?php echo $row['status_bayar']; ?>" class="btn btn-outline btn-sm" style="padding: 4px 8px;" title="Ubah Status Lunas">
                                                    <i class="fa-solid fa-rotate"></i>
                                                </a>
                                                <a href="biaya.php?delete=<?php echo $row['id_biaya']; ?>" class="btn btn-danger btn-sm" style="padding: 4px 8px;" onclick="return confirm('Apakah Anda yakin ingin menghapus tagihan biaya ini?')" title="Hapus">
                                                    <i class="fa-solid fa-trash"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" style="text-align: center; color: var(--gray); padding: 30px;">Belum ada tagihan biaya yang diinput.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Form Section (Create Bill) -->
                <div class="panel">
                    <div class="panel-header">
                        <div class="panel-title"><i class="fa-solid fa-plus"></i> Buat Tagihan Baru</div>
                    </div>
                    <div style="padding: 24px;">
                        <form action="biaya.php" method="POST">
                            <div class="form-group mb-3">
                                <label for="id_daftar">Pilih Penghuni Aktif</label>
                                <select name="id_daftar" id="id_daftar" class="form-control" required>
                                    <option value="">-- Pilih Penghuni --</option>
                                    <?php while ($res = mysqli_fetch_assoc($residents)): ?>
                                        <option value="<?php echo $res['id_daftar']; ?>">
                                            <?php echo $res['nama']; ?> (<?php echo $res['nama_kos']; ?>)
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>

                            <div class="form-group mb-3">
                                <label for="nama_biaya">Nama Tagihan / Biaya</label>
                                <input type="text" name="nama_biaya" id="nama_biaya" class="form-control" placeholder="Contoh: Listrik Kamar 12 (Juni), Uang Kos Bulanan" required autocomplete="off">
                            </div>

                            <div class="form-group mb-3">
                                <label for="nominal">Nominal Tagihan (Rp)</label>
                                <input type="number" name="nominal" id="nominal" class="form-control" placeholder="Nominal" required>
                            </div>

                            <div class="form-group mb-3">
                                <label for="status_bayar">Status Awal</label>
                                <select name="status_bayar" id="status_bayar" class="form-control" required>
                                    <option value="Belum Lunas">Belum Lunas</option>
                                    <option value="Lunas">Lunas</option>
                                </select>
                            </div>

                            <div class="form-group mb-3">
                                <label for="tgl_tagihan">Tanggal Jatuh Tempo/Tagihan</label>
                                <input type="date" name="tgl_tagihan" id="tgl_tagihan" class="form-control" required value="<?php echo date('Y-m-d'); ?>">
                            </div>

                            <button type="submit" name="add_biaya" class="btn btn-primary w-100" style="width: 100%;">
                                <i class="fa-solid fa-floppy-disk"></i> Buat Tagihan
                            </button>
                        </form>
                    </div>
                </div>

            </div>

        </main>

    </div>

</body>
</html>
