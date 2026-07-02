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
$success = '';

if (isset($_GET['registered'])) {
    $success = 'Pendaftaran berhasil! Silakan masuk dengan akun Anda.';
}

if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = md5($_POST['password']); // matching seeded passwords using md5

    $query = "SELECT * FROM users WHERE username = '$username' AND password = '$password'";
    $result = mysqli_query($conn, $query);

    if (mysqli_num_rows($result) == 1) {
        $user = mysqli_fetch_assoc($result);
        
        // Set sessions
        $_SESSION['id_user'] = $user['id_user'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['nama'] = $user['nama'];
        $_SESSION['role'] = $user['role'];

        // Redirect based on role
        if ($user['role'] == 'admin') {
            header('Location: admin/index.php');
        } elseif ($user['role'] == 'petugas') {
            header('Location: petugas/index.php');
        } else {
            // Check if there was a redirect request (e.g. from rental booking link)
            if (isset($_GET['redirect']) && $_GET['redirect'] == 'booking' && isset($_GET['kos'])) {
                header('Location: pengunjung/pilih_kos.php?id_kos=' . $_GET['kos']);
            } else {
                header('Location: pengunjung/index.php');
            }
        }
        exit;
    } else {
        $error = 'Username atau password salah!';
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=device-width, initial-scale=1.0">
    <title>Login - Kos Bogor</title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

    <div class="auth-wrapper">
        <div class="auth-card">
            <div class="auth-header">
                <a href="index.php" class="logo" style="justify-content: center; margin-bottom: 20px;">
                    <i class="fa-solid fa-house-chimney"></i> Kos<span>Bogor</span>
                </a>
                <h2>Selamat Datang</h2>
                <p>Silakan masuk ke akun Anda</p>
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

            <form action="" method="POST">
                <div class="form-group mb-3">
                    <label for="username">Username</label>
                    <input type="text" name="username" id="username" class="form-control" placeholder="Masukkan username" required autocomplete="off">
                </div>
                
                <div class="form-group mb-3">
                    <label for="password">Password</label>
                    <input type="password" name="password" id="password" class="form-control" placeholder="Masukkan password" required>
                </div>

                <button type="submit" name="login" class="btn btn-primary w-100 mt-3" style="width: 100%;">
                    Masuk Sekarang
                </button>
            </form>

            <div style="text-align: center; margin-top: 25px; font-size: 14px; color: var(--gray);">
                Belum punya akun? <a href="register.php" style="color: var(--primary); font-weight: 600;">Daftar di sini</a>
            </div>
            
            <div style="text-align: center; margin-top: 15px;">
                <a href="index.php" style="font-size: 14px; color: var(--gray);"><i class="fa-solid fa-arrow-left"></i> Kembali ke Beranda</a>
            </div>
        </div>
    </div>

</body>
</html>
