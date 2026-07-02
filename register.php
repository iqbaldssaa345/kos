<?php
include 'koneksi.php';
session_start();

// If already logged in, redirect to respective dashboard
if (isset($_SESSION['role'])) {
    if ($_SESSION['role'] == 'admin') header('Location: admin/index.php');
    elseif ($_SESSION['role'] == 'petugas') header('Location: petugas/index.php');
    elseif ($_SESSION['role'] == 'pengunjung') header('Location: pengunjung/index.php');
    exit;
}

$error = '';

if (isset($_POST['register'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $nama = mysqli_real_escape_string($conn, $_POST['nama']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $telp = mysqli_real_escape_string($conn, $_POST['telp']);
    $password = md5($_POST['password']); // Using md5 as password standard in this school project
    $role = 'pengunjung';

    // Check if username already exists
    $check_query = "SELECT * FROM users WHERE username = '$username'";
    $check_result = mysqli_query($conn, $check_query);

    if (mysqli_num_rows($check_result) > 0) {
        $error = 'Username sudah terdaftar! Pilih username lain.';
    } else {
        // Insert new user
        $insert_query = "INSERT INTO users (username, password, nama, role, telp, email) 
                         VALUES ('$username', '$password', '$nama', '$role', '$telp', '$email')";
        if (mysqli_query($conn, $insert_query)) {
            header('Location: login.php?registered=true');
            exit;
        } else {
            $error = 'Terjadi kesalahan saat mendaftar: ' . mysqli_error($conn);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=device-width, initial-scale=1.0">
    <title>Pendaftaran Akun - Kos Bogor</title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

    <div class="auth-wrapper">
        <div class="auth-card" style="max-width: 500px;">
            <div class="auth-header">
                <a href="index.php" class="logo" style="justify-content: center; margin-bottom: 20px;">
                    <i class="fa-solid fa-house-chimney"></i> Kos<span>Bogor</span>
                </a>
                <h2>Daftar Akun Baru</h2>
                <p>Buat akun pengunjung untuk mulai menyewa kos</p>
            </div>

            <?php if ($error != ''): ?>
                <div class="alert alert-danger">
                    <i class="fa-solid fa-triangle-exclamation"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form action="" method="POST">
                <div class="form-group mb-3">
                    <label for="nama">Nama Lengkap</label>
                    <input type="text" name="nama" id="nama" class="form-control" placeholder="Masukkan nama lengkap Anda" required autocomplete="off">
                </div>

                <div class="form-row">
                    <div class="form-group mb-3">
                        <label for="username">Username</label>
                        <input type="text" name="username" id="username" class="form-control" placeholder="Pilih username" required autocomplete="off">
                    </div>
                    <div class="form-group mb-3">
                        <label for="telp">No. Telepon / WhatsApp</label>
                        <input type="text" name="telp" id="telp" class="form-control" placeholder="Contoh: 081234567890" required autocomplete="off">
                    </div>
                </div>

                <div class="form-group mb-3">
                    <label for="email">Alamat Email</label>
                    <input type="email" name="email" id="email" class="form-control" placeholder="Masukkan alamat email aktif" required autocomplete="off">
                </div>
                
                <div class="form-group mb-3">
                    <label for="password">Password</label>
                    <input type="password" name="password" id="password" class="form-control" placeholder="Buat password minimal 6 karakter" required>
                </div>

                <button type="submit" name="register" class="btn btn-primary w-100 mt-3" style="width: 100%;">
                    Daftar Akun
                </button>
            </form>

            <div style="text-align: center; margin-top: 25px; font-size: 14px; color: var(--gray);">
                Sudah punya akun? <a href="login.php" style="color: var(--primary); font-weight: 600;">Login di sini</a>
            </div>
            
            <div style="text-align: center; margin-top: 15px;">
                <a href="index.php" style="font-size: 14px; color: var(--gray);"><i class="fa-solid fa-arrow-left"></i> Kembali ke Beranda</a>
            </div>
        </div>
    </div>

</body>
</html>
