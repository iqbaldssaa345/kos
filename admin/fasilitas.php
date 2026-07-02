<?php
include '../koneksi.php';
session_start();

$error = '';
$success = '';

// Handle Delete Request
if (isset($_GET['delete'])) {
    $id_fac = intval($_GET['delete']);
    $delete_query = "DELETE FROM fasilitas WHERE id_fasilitas = $id_fac";
    if (mysqli_query($conn, $delete_query)) {
        $success = 'Fasilitas berhasil dihapus!';
    } else {
        $error = 'Gagal menghapus fasilitas: ' . mysqli_error($conn);
    }
}

// Handle Add / Edit Submission
if (isset($_POST['save_fasilitas'])) {
    $id_fac = isset($_POST['id_fasilitas']) ? intval($_POST['id_fasilitas']) : 0;
    $nama_fasilitas = mysqli_real_escape_string($conn, $_POST['nama_fasilitas']);
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);

    if ($id_fac > 0) {
        // Edit
        $update_query = "UPDATE fasilitas SET nama_fasilitas = '$nama_fasilitas', deskripsi = '$deskripsi' WHERE id_fasilitas = $id_fac";
        if (mysqli_query($conn, $update_query)) {
            $success = 'Fasilitas berhasil diperbarui!';
        } else {
            $error = 'Gagal memperbarui fasilitas: ' . mysqli_error($conn);
        }
    } else {
        // Add
        $insert_query = "INSERT INTO fasilitas (nama_fasilitas, deskripsi) VALUES ('$nama_fasilitas', '$deskripsi')";
        if (mysqli_query($conn, $insert_query)) {
            $success = 'Fasilitas baru berhasil ditambahkan!';
        } else {
            $error = 'Gagal menambahkan fasilitas: ' . mysqli_error($conn);
        }
    }
}

// Fetch all facilities
$facilities = mysqli_query($conn, "SELECT * FROM fasilitas ORDER BY id_fasilitas DESC");

// Fetch single facility for editing
$edit_data = null;
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $edit_query = mysqli_query($conn, "SELECT * FROM fasilitas WHERE id_fasilitas = $edit_id");
    $edit_data = mysqli_fetch_assoc($edit_query);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=device-width, initial-scale=1.0">
    <title>Kelola Fasilitas - Admin Kos Bogor</title>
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
                    <h1 style="font-weight: 800; font-size: 32px; color: var(--dark);">Kelola Data Fasilitas</h1>
                    <p style="color: var(--gray);">Atur daftar fasilitas yang ditawarkan oleh rumah-rumah kos.</p>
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
                        <div class="panel-title"><i class="fa-solid fa-list-check"></i> Daftar Fasilitas Kos</div>
                    </div>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th style="width: 80px;">No</th>
                                    <th>Fasilitas</th>
                                    <th>Deskripsi</th>
                                    <th style="width: 150px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($facilities) > 0): ?>
                                    <?php 
                                    $no = 1;
                                    while ($row = mysqli_fetch_assoc($facilities)): 
                                    ?>
                                        <tr>
                                            <td><?php echo $no++; ?></td>
                                            <td style="font-weight: 600; color: var(--dark);"><?php echo $row['nama_fasilitas']; ?></td>
                                            <td style="color: var(--gray); font-size: 14px;"><?php echo $row['deskripsi']; ?></td>
                                            <td>
                                                <a href="fasilitas.php?edit=<?php echo $row['id_fasilitas']; ?>" class="btn btn-outline btn-sm" style="padding: 4px 8px;" title="Edit">
                                                    <i class="fa-solid fa-pen-to-square"></i>
                                                </a>
                                                <a href="fasilitas.php?delete=<?php echo $row['id_fasilitas']; ?>" class="btn btn-danger btn-sm" style="padding: 4px 8px;" onclick="return confirm('Apakah Anda yakin ingin menghapus fasilitas ini? Pemetaan fasilitas pada data kos akan otomatis dihapus.')" title="Hapus">
                                                    <i class="fa-solid fa-trash"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" style="text-align: center; color: var(--gray); padding: 30px;">Belum ada data fasilitas yang dibuat.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Form Section -->
                <div class="panel">
                    <div class="panel-header">
                        <div class="panel-title">
                            <i class="fa-solid fa-file-signature"></i> 
                            <?php echo $edit_data ? 'Edit Data Fasilitas' : 'Tambah Fasilitas Baru'; ?>
                        </div>
                        <?php if ($edit_data): ?>
                            <a href="fasilitas.php" class="btn btn-outline btn-sm" style="padding: 4px 8px;"><i class="fa-solid fa-xmark"></i> Batal</a>
                        <?php endif; ?>
                    </div>
                    <div style="padding: 24px;">
                        <form action="fasilitas.php" method="POST">
                            <?php if ($edit_data): ?>
                                <input type="hidden" name="id_fasilitas" value="<?php echo $edit_data['id_fasilitas']; ?>">
                            <?php endif; ?>

                            <div class="form-group mb-3">
                                <label for="nama_fasilitas">Nama Fasilitas</label>
                                <input type="text" name="nama_fasilitas" id="nama_fasilitas" class="form-control" placeholder="Contoh: Free Wi-Fi, AC" required value="<?php echo $edit_data ? htmlspecialchars($edit_data['nama_fasilitas']) : ''; ?>">
                            </div>

                            <div class="form-group mb-3">
                                <label for="deskripsi">Deskripsi Singkat</label>
                                <textarea name="deskripsi" id="deskripsi" class="form-control" placeholder="Tulis deskripsi kegunaan atau kelengkapan fasilitas..." rows="4"><?php echo $edit_data ? htmlspecialchars($edit_data['deskripsi']) : ''; ?></textarea>
                            </div>

                            <button type="submit" name="save_fasilitas" class="btn btn-primary w-100" style="width: 100%;">
                                <i class="fa-solid fa-floppy-disk"></i> <?php echo $edit_data ? 'Simpan Perubahan' : 'Tambah Fasilitas'; ?>
                            </button>
                        </form>
                    </div>
                </div>

            </div>

        </main>

    </div>

</body>
</html>
