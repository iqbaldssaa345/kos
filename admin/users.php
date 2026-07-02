<?php
include '../koneksi.php';
session_start();

$error = '';
$success = '';

// Handle Delete Request
if (isset($_GET['delete'])) {
    $id_user = intval($_GET['delete']);
    
    // Prevent admin from deleting their own logged-in account
    if ($id_user == $_SESSION['id_user']) {
        $error = 'Anda tidak dapat menghapus akun Anda sendiri!';
    } else {
        $delete_query = "DELETE FROM users WHERE id_user = $id_user";
        if (mysqli_query($conn, $delete_query)) {
            $success = 'Pengguna berhasil dihapus!';
        } else {
            $error = 'Gagal menghapus pengguna: ' . mysqli_error($conn);
        }
    }
}

// Handle Add / Edit Submission
if (isset($_POST['save_user'])) {
    $id_user = isset($_POST['id_user']) ? intval($_POST['id_user']) : 0;
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $nama = mysqli_real_escape_string($conn, $_POST['nama']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $telp = mysqli_real_escape_string($conn, $_POST['telp']);
    $role = mysqli_real_escape_string($conn, $_POST['role']);
    $password_input = $_POST['password'];

    // Check username uniqueness
    $check_query = mysqli_query($conn, "SELECT * FROM users WHERE username = '$username' AND id_user != $id_user");
    if (mysqli_num_rows($check_query) > 0) {
        $error = 'Username sudah digunakan oleh pengguna lain!';
    } else {
        if ($id_user > 0) {
            // Edit
            $update_sql = "UPDATE users SET 
                            username = '$username', 
                            nama = '$nama', 
                            email = '$email', 
                            telp = '$telp', 
                            role = '$role'";
            if (!empty($password_input)) {
                $hashed_pass = md5($password_input);
                $update_sql .= ", password = '$hashed_pass'";
            }
            $update_sql .= " WHERE id_user = $id_user";
            
            if (mysqli_query($conn, $update_sql)) {
                $success = 'Data pengguna berhasil diperbarui!';
            } else {
                $error = 'Gagal memperbarui data pengguna: ' . mysqli_error($conn);
            }
        } else {
            // Add
            if (empty($password_input)) {
                $error = 'Password wajib diisi untuk pengguna baru!';
            } else {
                $hashed_pass = md5($password_input);
                $insert_sql = "INSERT INTO users (username, password, nama, role, telp, email) 
                               VALUES ('$username', '$hashed_pass', '$nama', '$role', '$telp', '$email')";
                if (mysqli_query($conn, $insert_sql)) {
                    $success = 'Pengguna baru berhasil ditambahkan!';
                } else {
                    $error = 'Gagal menambahkan pengguna: ' . mysqli_error($conn);
                }
            }
        }
    }
}

// Fetch all users
$users = mysqli_query($conn, "SELECT * FROM users ORDER BY id_user DESC");

// Fetch counts for stats
$stat_petugas = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE role = 'petugas'"))['count'];
$stat_pengunjung = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE role = 'pengunjung'"))['count'];
$stat_admin = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE role = 'admin'"))['count'];

// Fetch single user for editing
$edit_data = null;
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $edit_query = mysqli_query($conn, "SELECT * FROM users WHERE id_user = $edit_id");
    $edit_data = mysqli_fetch_assoc($edit_query);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=device-width, initial-scale=1.0">
    <title>Kelola Pengguna - Admin Kos Bogor</title>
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
                    <h1 style="font-weight: 800; font-size: 32px; color: var(--dark);">Kelola Pengguna</h1>
                    <p style="color: var(--gray);">Atur hak akses pengguna (Admin, Petugas, dan Pengunjung) dengan mudah.</p>
                </div>
            </div>

            <!-- Stats Grid for Users -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>Petugas (Staff)</h3>
                        <p><?php echo $stat_petugas; ?></p>
                    </div>
                    <div class="stat-icon success">
                        <i class="fa-solid fa-user-tie"></i>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>Pengunjung (Sewa)</h3>
                        <p><?php echo $stat_pengunjung; ?></p>
                    </div>
                    <div class="stat-icon">
                        <i class="fa-solid fa-house-chimney-user"></i>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>Administrator</h3>
                        <p><?php echo $stat_admin; ?></p>
                    </div>
                    <div class="stat-icon danger">
                        <i class="fa-solid fa-user-shield"></i>
                    </div>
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

            <!-- Tab Filter Navigation -->
            <div class="tab-navigation">
                <button type="button" class="tab-btn active" id="tab-all" onclick="switchTab('all')">
                    <i class="fa-solid fa-globe"></i> Semua Pengguna (<?php echo ($stat_petugas + $stat_pengunjung + $stat_admin); ?>)
                </button>
                <button type="button" class="tab-btn" id="tab-petugas" onclick="switchTab('petugas')">
                    <i class="fa-solid fa-user-tie"></i> Petugas (<?php echo $stat_petugas; ?>)
                </button>
                <button type="button" class="tab-btn" id="tab-pengunjung" onclick="switchTab('pengunjung')">
                    <i class="fa-solid fa-house-chimney-user"></i> Pengunjung (<?php echo $stat_pengunjung; ?>)
                </button>
                <button type="button" class="tab-btn" id="tab-admin" onclick="switchTab('admin')">
                    <i class="fa-solid fa-user-shield"></i> Admin (<?php echo $stat_admin; ?>)
                </button>
            </div>

            <div class="detail-grid">
                
                <!-- Table Section -->
                <div class="panel">
                    <div class="panel-header">
                        <div class="panel-title"><i class="fa-solid fa-users"></i> Daftar Akun Pengguna</div>
                    </div>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Nama Lengkap</th>
                                    <th>Username</th>
                                    <th>Email & Telp</th>
                                    <th>Hak Akses</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($users) > 0): ?>
                                    <?php while ($row = mysqli_fetch_assoc($users)): ?>
                                        <tr class="user-row" data-role="<?php echo $row['role']; ?>">
                                            <td>
                                                <div style="display: flex; align-items: center; gap: 12px;">
                                                    <div class="avatar-circle <?php echo $row['role']; ?>">
                                                        <?php 
                                                        $initials = '';
                                                        $words = explode(' ', $row['nama']);
                                                        $initials .= strtoupper(substr($words[0], 0, 1));
                                                        if (count($words) > 1 && !empty($words[1])) {
                                                            $initials .= strtoupper(substr($words[1], 0, 1));
                                                        }
                                                        echo $initials;
                                                        ?>
                                                    </div>
                                                    <div>
                                                        <strong style="color: var(--dark); font-size: 15px; display: block;"><?php echo $row['nama']; ?></strong>
                                                        <?php if ($row['id_user'] == $_SESSION['id_user']): ?>
                                                            <span style="font-size: 9px; background-color: var(--primary-light); color: var(--primary); padding: 1px 5px; border-radius: 4px; font-weight: 800; text-transform: uppercase;">Saya</span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><code style="font-family: monospace; font-size: 14px; background: var(--light); padding: 2px 6px; border-radius: 4px; border: 1px solid var(--border);"><?php echo $row['username']; ?></code></td>
                                            <td>
                                                <div style="font-size: 13px; font-weight: 500;"><i class="fa-regular fa-envelope" style="color: var(--primary); width: 16px;"></i> <?php echo $row['email']; ?></div>
                                                <div style="font-size: 12px; color: var(--gray); margin-top: 2px;"><i class="fa-solid fa-phone" style="color: var(--secondary); width: 16px;"></i> <?php echo $row['telp']; ?></div>
                                            </td>
                                            <td>
                                                <?php 
                                                $badge_role = 'pending';
                                                if ($row['role'] == 'admin') $badge_role = 'rejected'; // red
                                                if ($row['role'] == 'petugas') $badge_role = 'approved'; // green
                                                if ($row['role'] == 'pengunjung') $badge_role = 'pending'; // yellow
                                                ?>
                                                <span class="status-badge <?php echo $badge_role; ?>" style="text-transform: capitalize; font-size: 11px;">
                                                    <?php echo $row['role']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div style="display: flex; gap: 6px;">
                                                    <a href="users.php?edit=<?php echo $row['id_user']; ?>" class="btn btn-outline btn-sm" style="padding: 6px 10px;" title="Edit Pengguna">
                                                        <i class="fa-solid fa-pen-to-square"></i>
                                                    </a>
                                                    <?php if ($row['id_user'] != $_SESSION['id_user']): ?>
                                                        <a href="users.php?delete=<?php echo $row['id_user']; ?>" class="btn btn-danger btn-sm" style="padding: 6px 10px;" onclick="return confirm('Apakah Anda yakin ingin menghapus pengguna ini? Semua data pendaftaran terkait akan ikut terhapus.')" title="Hapus Pengguna">
                                                            <i class="fa-solid fa-trash"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" style="text-align: center; color: var(--gray); padding: 40px;"><i class="fa-regular fa-folder-open" style="font-size: 24px; display: block; margin-bottom: 10px;"></i> Belum ada data pengguna.</td>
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
                            <i class="fa-solid <?php echo $edit_data ? 'fa-user-gear' : 'fa-user-plus'; ?>"></i> 
                            <?php echo $edit_data ? 'Edit Akun Pengguna' : 'Tambah Pengguna Baru'; ?>
                        </div>
                        <?php if ($edit_data): ?>
                            <a href="users.php" class="btn btn-outline btn-sm" style="padding: 6px 12px; font-size: 12px;"><i class="fa-solid fa-xmark"></i> Batal</a>
                        <?php endif; ?>
                    </div>
                    <div style="padding: 24px;">
                        <form action="users.php" method="POST">
                            <?php if ($edit_data): ?>
                                <input type="hidden" name="id_user" value="<?php echo $edit_data['id_user']; ?>">
                            <?php endif; ?>

                            <div class="form-group mb-3">
                                <label for="nama">Nama Lengkap</label>
                                <input type="text" name="nama" id="nama" class="form-control" placeholder="Nama Lengkap" required value="<?php echo $edit_data ? htmlspecialchars($edit_data['nama']) : ''; ?>">
                            </div>

                            <div class="form-group mb-3">
                                <label for="username">Username</label>
                                <input type="text" name="username" id="username" class="form-control" placeholder="Username" required value="<?php echo $edit_data ? htmlspecialchars($edit_data['username']) : ''; ?>">
                            </div>
                            
                            <div class="form-group mb-3">
                                <label for="role">Hak Akses</label>
                                <select name="role" id="role" class="form-control" required>
                                    <option value="pengunjung" <?php echo ($edit_data && $edit_data['role'] == 'pengunjung') ? 'selected' : ''; ?>>Pengunjung (Penyewa)</option>
                                    <option value="petugas" <?php echo ($edit_data && $edit_data['role'] == 'petugas') ? 'selected' : ''; ?>>Petugas (Staff)</option>
                                    <option value="admin" <?php echo ($edit_data && $edit_data['role'] == 'admin') ? 'selected' : ''; ?>>Administrator</option>
                                </select>
                            </div>

                            <div class="form-group mb-3">
                                <label for="email">Alamat Email</label>
                                <input type="email" name="email" id="email" class="form-control" placeholder="email@gmail.com" required value="<?php echo $edit_data ? htmlspecialchars($edit_data['email']) : ''; ?>">
                            </div>
                            
                            <div class="form-group mb-3">
                                <label for="telp">No. Telepon / WA</label>
                                <input type="text" name="telp" id="telp" class="form-control" placeholder="081xxx" required value="<?php echo $edit_data ? htmlspecialchars($edit_data['telp']) : ''; ?>">
                            </div>

                            <div class="form-group mb-3">
                                <label for="password">Password</label>
                                <input type="password" name="password" id="password" class="form-control" placeholder="<?php echo $edit_data ? 'Biarkan kosong jika tidak diubah' : 'Password Akun'; ?>" <?php echo $edit_data ? '' : 'required'; ?>>
                            </div>

                            <button type="submit" name="save_user" class="btn btn-primary w-100" style="width: 100%; margin-top: 10px;">
                                <i class="fa-solid fa-floppy-disk"></i> <?php echo $edit_data ? 'Simpan Perubahan' : 'Tambah Pengguna'; ?>
                            </button>
                        </form>
                    </div>
                </div>

            </div>

        </main>

    </div>

    <!-- JS for Filtering Tab -->
    <script>
        function switchTab(role) {
            // Update active state in navigation
            const buttons = document.querySelectorAll('.tab-btn');
            buttons.forEach(btn => btn.classList.remove('active'));
            
            const activeTabButton = document.getElementById('tab-' + role);
            if (activeTabButton) {
                activeTabButton.classList.add('active');
            }
            
            // Filter rows
            const rows = document.querySelectorAll('.user-row');
            let countVisible = 0;
            
            rows.forEach(row => {
                const userRole = row.getAttribute('data-role');
                if (role === 'all' || userRole === role) {
                    row.style.display = '';
                    countVisible++;
                } else {
                    row.style.display = 'none';
                }
            });
            
            // Handle Empty State
            let emptyRow = document.getElementById('empty-row');
            if (countVisible === 0) {
                if (!emptyRow) {
                    const tbody = document.querySelector('table tbody');
                    emptyRow = document.createElement('tr');
                    emptyRow.id = 'empty-row';
                    emptyRow.innerHTML = `<td colspan="5" style="text-align: center; color: var(--gray); padding: 40px;"><i class="fa-regular fa-folder-open" style="font-size: 24px; display: block; margin-bottom: 10px;"></i> Belum ada data pengguna untuk kategori "${role}".</td>`;
                    tbody.appendChild(emptyRow);
                } else {
                    emptyRow.style.display = '';
                    emptyRow.querySelector('td').innerHTML = `<i class="fa-regular fa-folder-open" style="font-size: 24px; display: block; margin-bottom: 10px;"></i> Belum ada data pengguna untuk kategori "${role}".`;
                }
            } else {
                if (emptyRow) {
                    emptyRow.style.display = 'none';
                }
            }
        }

        <?php if ($edit_data): ?>
        // Auto-select tab of the user being edited on load
        document.addEventListener('DOMContentLoaded', () => {
            switchTab('<?php echo $edit_data['role']; ?>');
        });
        <?php endif; ?>
    </script>

</body>
</html>
