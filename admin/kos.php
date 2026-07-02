<?php
include '../koneksi.php';
session_start();

// Ensure upload directory exists
$upload_dir = '../assets/uploads/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

$error = '';
$success = '';

// Handle Delete Request
if (isset($_GET['delete'])) {
    $id_kos = intval($_GET['delete']);
    
    // Get image filename first to delete it from disk
    $img_query = mysqli_query($conn, "SELECT gambar FROM kos WHERE id_kos = $id_kos");
    if ($img_row = mysqli_fetch_assoc($img_query)) {
        $file_to_delete = $upload_dir . $img_row['gambar'];
        if (!empty($img_row['gambar']) && file_exists($file_to_delete)) {
            unlink($file_to_delete);
        }
    }
    
    // Delete query (cascade foreign key takes care of kos_fasilitas in database.sql)
    $delete_query = "DELETE FROM kos WHERE id_kos = $id_kos";
    if (mysqli_query($conn, $delete_query)) {
        $success = 'Data kos berhasil dihapus!';
    } else {
        $error = 'Gagal menghapus data kos: ' . mysqli_error($conn);
    }
}

// Handle Add / Edit Form Submission
if (isset($_POST['save_kos'])) {
    $id_kos = isset($_POST['id_kos']) ? intval($_POST['id_kos']) : 0;
    $nama_kos = mysqli_real_escape_string($conn, $_POST['nama_kos']);
    $alamat = mysqli_real_escape_string($conn, $_POST['alamat']);
    $harga = floatval($_POST['harga']);
    $tipe = mysqli_real_escape_string($conn, $_POST['tipe']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    $selected_facilities = isset($_POST['facilities']) ? $_POST['facilities'] : [];

    // Image Upload logic
    $filename = '';
    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] == UPLOAD_ERR_OK) {
        $file_tmp = $_FILES['gambar']['tmp_name'];
        $file_name = $_FILES['gambar']['name'];
        $ext = pathinfo($file_name, PATHINFO_EXTENSION);
        $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];
        
        if (in_array(strtolower($ext), $allowed_ext)) {
            $filename = time() . '_' . uniqid() . '.' . $ext;
            move_uploaded_file($file_tmp, $upload_dir . $filename);
            
            // Delete old image if editing
            if ($id_kos > 0) {
                $old_img_query = mysqli_query($conn, "SELECT gambar FROM kos WHERE id_kos = $id_kos");
                if ($old_img_row = mysqli_fetch_assoc($old_img_query)) {
                    $old_file = $upload_dir . $old_img_row['gambar'];
                    if (!empty($old_img_row['gambar']) && file_exists($old_file)) {
                        unlink($old_file);
                    }
                }
            }
        } else {
            $error = 'Format gambar tidak diizinkan! (Hanya JPG, PNG, WEBP)';
        }
    }

    if ($error == '') {
        if ($id_kos > 0) {
            // Edit Operation
            $update_sql = "UPDATE kos SET 
                            nama_kos = '$nama_kos', 
                            alamat = '$alamat', 
                            harga = $harga, 
                            tipe = '$tipe', 
                            status = '$status', 
                            deskripsi = '$deskripsi'";
            if ($filename != '') {
                $update_sql .= ", gambar = '$filename'";
            }
            $update_sql .= " WHERE id_kos = $id_kos";

            if (mysqli_query($conn, $update_sql)) {
                // Update facilities (delete old relations first)
                mysqli_query($conn, "DELETE FROM kos_fasilitas WHERE id_kos = $id_kos");
                foreach ($selected_facilities as $id_fac) {
                    $id_fac = intval($id_fac);
                    mysqli_query($conn, "INSERT INTO kos_fasilitas (id_kos, id_fasilitas) VALUES ($id_kos, $id_fac)");
                }
                $success = 'Data kos berhasil diperbarui!';
            } else {
                $error = 'Gagal memperbarui data kos: ' . mysqli_error($conn);
            }
        } else {
            // Add Operation
            $insert_sql = "INSERT INTO kos (nama_kos, alamat, harga, tipe, status, deskripsi, gambar) 
                           VALUES ('$nama_kos', '$alamat', $harga, '$tipe', '$status', '$deskripsi', '$filename')";
            
            if (mysqli_query($conn, $insert_sql)) {
                $new_id = mysqli_insert_id($conn);
                // Insert facilities mappings
                foreach ($selected_facilities as $id_fac) {
                    $id_fac = intval($id_fac);
                    mysqli_query($conn, "INSERT INTO kos_fasilitas (id_kos, id_fasilitas) VALUES ($new_id, $id_fac)");
                }
                $success = 'Kos baru berhasil ditambahkan!';
            } else {
                $error = 'Gagal menambahkan kos baru: ' . mysqli_error($conn);
            }
        }
    }
}

// Fetch all facilities for checkboxes
$facilities_list = mysqli_query($conn, "SELECT * FROM fasilitas");

// Fetch all kos for tables
$kos_list = mysqli_query($conn, "SELECT * FROM kos ORDER BY id_kos DESC");

// Fetch single kos data for editing
$edit_data = null;
$edit_facilities = [];
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $edit_query = mysqli_query($conn, "SELECT * FROM kos WHERE id_kos = $edit_id");
    if ($edit_data = mysqli_fetch_assoc($edit_query)) {
        // Fetch checked facilities
        $fac_query = mysqli_query($conn, "SELECT id_fasilitas FROM kos_fasilitas WHERE id_kos = $edit_id");
        while ($fac_row = mysqli_fetch_assoc($fac_query)) {
            $edit_facilities[] = $fac_row['id_fasilitas'];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=device-width, initial-scale=1.0">
    <title>Kelola Kos - Admin Kos Bogor</title>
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
                    <h1 style="font-weight: 800; font-size: 32px; color: var(--dark);">Kelola Data Kos</h1>
                    <p style="color: var(--gray);">Tambah, ubah, dan hapus data rumah kos beserta fasilitas pendukungnya.</p>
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
                        <div class="panel-title"><i class="fa-solid fa-list"></i> Daftar Kos Terdaftar</div>
                    </div>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Gambar</th>
                                    <th>Nama Kos</th>
                                    <th>Harga / bln</th>
                                    <th>Tipe</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($kos_list) > 0): ?>
                                    <?php while ($row = mysqli_fetch_assoc($kos_list)): ?>
                                        <tr>
                                            <td>
                                                <?php 
                                                $img_path = '../assets/uploads/' . $row['gambar'];
                                                if (!empty($row['gambar']) && file_exists($img_path)) {
                                                    $display_img = $img_path;
                                                } else {
                                                    $display_img = 'https://images.unsplash.com/photo-1522771739844-6a9f6d5f14af?auto=format&fit=crop&w=100&q=80';
                                                }
                                                ?>
                                                <img src="<?php echo $display_img; ?>" alt="" style="width: 60px; height: 50px; object-fit: cover; border-radius: 6px; border: 1px solid var(--border);">
                                            </td>
                                            <td>
                                                <strong style="font-size: 15px; color: var(--dark);"><?php echo $row['nama_kos']; ?></strong>
                                                <div style="font-size: 12px; color: var(--gray); max-width: 250px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                                    <i class="fa-solid fa-location-dot"></i> <?php echo $row['alamat']; ?>
                                                </div>
                                            </td>
                                            <td style="font-weight: 600; color: var(--primary);">Rp <?php echo number_format($row['harga'], 0, ',', '.'); ?></td>
                                            <td>
                                                <span class="badge badge-<?php echo strtolower($row['tipe']); ?>" style="position: static; font-size: 11px; padding: 4px 8px;">
                                                    <?php echo $row['tipe']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="status-badge <?php echo $row['status'] == 'Tersedia' ? 'approved' : 'rejected'; ?>">
                                                    <?php echo $row['status']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <a href="kos.php?edit=<?php echo $row['id_kos']; ?>" class="btn btn-outline btn-sm" style="padding: 4px 8px;" title="Edit">
                                                    <i class="fa-solid fa-pen-to-square"></i>
                                                </a>
                                                <a href="kos.php?delete=<?php echo $row['id_kos']; ?>" class="btn btn-danger btn-sm" style="padding: 4px 8px;" onclick="return confirm('Apakah Anda yakin ingin menghapus kos ini? Semua data pendaftaran terkait akan ikut terhapus.')" title="Hapus">
                                                    <i class="fa-solid fa-trash"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" style="text-align: center; color: var(--gray); padding: 30px;">Belum ada data kos yang diinput.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Input/Edit Form Section -->
                <div class="panel">
                    <div class="panel-header">
                        <div class="panel-title">
                            <i class="fa-solid fa-file-signature"></i> 
                            <?php echo $edit_data ? 'Edit Data Kos' : 'Tambah Kos Baru'; ?>
                        </div>
                        <?php if ($edit_data): ?>
                            <a href="kos.php" class="btn btn-outline btn-sm" style="padding: 4px 8px;"><i class="fa-solid fa-xmark"></i> Batal</a>
                        <?php endif; ?>
                    </div>
                    <div style="padding: 24px;">
                        <form action="kos.php" method="POST" enctype="multipart/form-data">
                            <?php if ($edit_data): ?>
                                <input type="hidden" name="id_kos" value="<?php echo $edit_data['id_kos']; ?>">
                            <?php endif; ?>

                            <div class="form-group mb-3">
                                <label for="nama_kos">Nama Kos</label>
                                <input type="text" name="nama_kos" id="nama_kos" class="form-control" placeholder="Nama Kos Baru" required value="<?php echo $edit_data ? htmlspecialchars($edit_data['nama_kos']) : ''; ?>">
                            </div>

                            <div class="form-group mb-3">
                                <label for="alamat">Alamat Lengkap</label>
                                <textarea name="alamat" id="alamat" class="form-control" placeholder="Alamat Kos" rows="3" required><?php echo $edit_data ? htmlspecialchars($edit_data['alamat']) : ''; ?></textarea>
                            </div>

                            <div class="form-group mb-3">
                                 <label for="harga">Harga Sewa / Bulan</label>
                                 <input type="number" name="harga" id="harga" class="form-control" placeholder="Nominal Rp" required value="<?php echo $edit_data ? $edit_data['harga'] : ''; ?>">
                             </div>
                             <div class="form-group mb-3">
                                 <label for="tipe">Tipe Kos</label>
                                 <select name="tipe" id="tipe" class="form-control" required>
                                     <option value="Putra" <?php echo ($edit_data && $edit_data['tipe'] == 'Putra') ? 'selected' : ''; ?>>Putra Only</option>
                                     <option value="Putri" <?php echo ($edit_data && $edit_data['tipe'] == 'Putri') ? 'selected' : ''; ?>>Putri Only</option>
                                     <option value="Campur" <?php echo ($edit_data && $edit_data['tipe'] == 'Campur') ? 'selected' : ''; ?>>Campur</option>
                                 </select>
                             </div>

                             <div class="form-group mb-3">
                                 <label for="status">Status Ketersediaan</label>
                                 <select name="status" id="status" class="form-control" required>
                                     <option value="Tersedia" <?php echo ($edit_data && $edit_data['status'] == 'Tersedia') ? 'selected' : ''; ?>>Tersedia</option>
                                     <option value="Penuh" <?php echo ($edit_data && $edit_data['status'] == 'Penuh') ? 'selected' : ''; ?>>Penuh</option>
                                 </select>
                             </div>
                             <div class="form-group mb-3">
                                 <label for="gambar">Upload Gambar Kos</label>
                                 <input type="file" name="gambar" id="gambar" class="form-control" <?php echo $edit_data ? '' : 'required'; ?>>
                                 <small style="color: var(--gray); font-size: 11px;">Hanya JPG/PNG/WEBP.</small>
                             </div>

                            <div class="form-group mb-3">
                                <label for="deskripsi">Deskripsi Detail</label>
                                <textarea name="deskripsi" id="deskripsi" class="form-control" placeholder="Deskripsi mengenai lokasi terdekat, jam malam, dll." rows="4"><?php echo $edit_data ? htmlspecialchars($edit_data['deskripsi']) : ''; ?></textarea>
                            </div>

                            <div class="form-group mb-3">
                                <label style="display: block; margin-bottom: 8px;">Pilih Fasilitas</label>
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; background: var(--light); padding: 12px; border-radius: 8px; border: 1px solid var(--border);">
                                    <?php 
                                    if (mysqli_num_rows($facilities_list) > 0) {
                                        // Reset pointer
                                        mysqli_data_seek($facilities_list, 0);
                                        while ($fac = mysqli_fetch_assoc($facilities_list)) {
                                            $checked = in_array($fac['id_fasilitas'], $edit_facilities) ? 'checked' : '';
                                            echo '<label style="display: flex; align-items: center; gap: 8px; font-weight: 500; font-size: 14px; cursor: pointer;">';
                                            echo '<input type="checkbox" name="facilities[]" value="' . $fac['id_fasilitas'] . '" ' . $checked . '> ';
                                            echo $fac['nama_fasilitas'];
                                            echo '</label>';
                                        }
                                    } else {
                                        echo '<p style="grid-column: 1/-1; font-size: 12px; color: var(--gray);">Belum ada fasilitas di database. Silakan buat fasilitas terlebih dahulu.</p>';
                                    }
                                    ?>
                                </div>
                            </div>

                            <button type="submit" name="save_kos" class="btn btn-primary w-100" style="width: 100%;">
                                <i class="fa-solid fa-floppy-disk"></i> <?php echo $edit_data ? 'Simpan Perubahan' : 'Tambah Kos'; ?>
                            </button>
                        </form>
                    </div>
                </div>

            </div>

        </main>

    </div>

</body>
</html>
