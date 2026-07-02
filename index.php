<?php
include 'koneksi.php';
session_start();

// Search and Filter parameters
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$tipe = isset($_GET['tipe']) ? mysqli_real_escape_string($conn, $_GET['tipe']) : '';

// Build Query
$query = "SELECT * FROM kos WHERE 1=1";
if ($search != '') {
    $query .= " AND (nama_kos LIKE '%$search%' OR alamat LIKE '%$search%')";
}
if ($tipe != '') {
    $query .= " AND tipe = '$tipe'";
}
$query .= " ORDER BY id_kos DESC";
$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=device-width, initial-scale=1.0">
    <title>Kos Bogor - Portal Cari & Sewa Kos Terbaik di Bogor</title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <!-- FontAwesome icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Classy Inline Overrides for index.php */
        .hero {
            background: linear-gradient(135deg, #1e1b4b 0%, #312e81 40%, #4f46e5 100%);
            padding: 100px 0 120px 0;
            position: relative;
        }
        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-image: radial-gradient(rgba(255, 255, 255, 0.05) 1px, transparent 1px);
            background-size: 24px 24px;
            opacity: 0.8;
        }
        .hero-glow-1 {
            position: absolute;
            top: -10%;
            left: 10%;
            width: 300px;
            height: 300px;
            background: rgba(245, 158, 11, 0.15);
            filter: blur(100px);
            border-radius: 50%;
            pointer-events: none;
        }
        .hero-glow-2 {
            position: absolute;
            bottom: -5%;
            right: 15%;
            width: 400px;
            height: 400px;
            background: rgba(99, 102, 241, 0.2);
            filter: blur(120px);
            border-radius: 50%;
            pointer-events: none;
        }
        .hero h1 {
            font-size: 54px;
            font-weight: 900;
            letter-spacing: -1px;
            margin-bottom: 24px;
        }
        .hero p {
            font-size: 20px;
            max-width: 700px;
            margin: 0 auto 35px auto;
            color: #d9f99d; /* light lime green accent */
            font-weight: 300;
        }
        .search-container {
            border: 1px solid rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            background: rgba(255, 255, 255, 0.95);
            border-radius: 16px;
            margin-top: -60px;
            padding: 30px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.1);
        }
        .features-row {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 30px;
            margin-top: 60px;
        }
        .feature-box {
            background: white;
            padding: 30px;
            border-radius: 12px;
            border: 1px solid var(--border);
            text-align: center;
            transition: all 0.3s ease;
        }
        .feature-box:hover {
            transform: translateY(-5px);
            box-shadow: var(--card-shadow);
        }
        .feature-icon-wrapper {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            background-color: var(--primary-light);
            color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px auto;
            font-size: 24px;
        }
        .feature-box h3 {
            font-size: 18px;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 10px;
        }
        .feature-box p {
            font-size: 14px;
            color: var(--gray);
        }
        .section-tagline {
            text-transform: uppercase;
            letter-spacing: 2px;
            color: var(--primary);
            font-size: 13px;
            font-weight: 700;
            display: block;
            text-align: center;
            margin-top: 70px;
            margin-bottom: 10px;
        }
        .section-title {
            font-size: 36px;
            font-weight: 800;
            text-align: center;
            color: var(--dark);
            margin-bottom: 40px;
        }
        /* Refined Card Improvements */
        .card {
            border: 1px solid rgba(226, 232, 240, 0.8);
            border-radius: 16px;
        }
        .card-img-wrapper {
            height: 220px;
        }
        .badge {
            font-weight: 800;
            letter-spacing: 0.5px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .badge-status {
            font-weight: 600;
            background: rgba(15, 23, 42, 0.85);
            font-size: 11px;
        }
        .card-body {
            padding: 28px;
        }
        .card-price {
            font-size: 24px;
            font-weight: 900;
        }
        .card-price span {
            font-size: 15px;
        }
        .btn-booking {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            padding: 12px;
            font-weight: 700;
            border-radius: 10px;
            background-color: var(--light);
            border: 2px solid var(--primary);
            color: var(--primary);
            transition: all 0.3s ease;
        }
        .btn-booking:hover {
            background-color: var(--primary);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 8px 16px rgba(79, 70, 229, 0.2);
        }
        @media(max-width: 992px) {
            .features-row {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            .hero h1 {
                font-size: 38px;
            }
        }
    </style>
</head>
<body>

    <!-- Header / Navbar -->
    <header>
        <div class="container navbar">
            <a href="index.php" class="logo">
                <i class="fa-solid fa-house-chimney-user"></i> Kos<span>Bogor</span>
            </a>
            <ul class="nav-links">
                <li><a href="index.php"><i class="fa-solid fa-house"></i> Cari Kos</a></li>
                <?php if (isset($_SESSION['role'])): ?>
                    <?php 
                        $dashboard_url = '';
                        if ($_SESSION['role'] == 'admin') $dashboard_url = 'admin/index.php';
                        elseif ($_SESSION['role'] == 'petugas') $dashboard_url = 'petugas/index.php';
                        else $dashboard_url = 'pengunjung/index.php';
                    ?>
                    <li><a href="<?php echo $dashboard_url; ?>" class="btn btn-primary btn-sm"><i class="fa-solid fa-chart-line"></i> Dashboard (<?php echo htmlspecialchars($_SESSION['nama']); ?>)</a></li>
                    <li><a href="logout.php" class="btn btn-outline btn-sm"><i class="fa-solid fa-right-from-bracket"></i> Logout</a></li>
                <?php else: ?>
                    <li><a href="login.php"><i class="fa-solid fa-right-to-bracket"></i> Login</a></li>
                    <li><a href="register.php" class="btn btn-primary btn-sm"><i class="fa-solid fa-user-plus"></i> Daftar Sekarang</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-glow-1"></div>
        <div class="hero-glow-2"></div>
        <div class="container" style="position: relative; z-index: 2;">
            <h1>Temukan Kos Impianmu di Bogor</h1>
            <p>Rekomendasi kos-kosan terbaik di Baranangsiang, Pakuan, Lodaya, dan sekitarnya dengan fasilitas premium & harga terjangkau.</p>
        </div>
    </section>

    <!-- Filter & Search Section -->
    <section class="container">
        <div class="search-container">
            <form action="index.php" method="GET" class="filter-form">
                <div class="form-group" style="flex: 2;">
                    <label for="search" style="font-weight: 700; color: var(--dark);"><i class="fa-solid fa-location-crosshairs" style="color: var(--primary);"></i> Cari Lokasi, Kampus atau Nama Kos</label>
                    <input type="text" name="search" id="search" class="form-control" style="border: 2px solid var(--border);" placeholder="Cari misal: Baranangsiang, Cantika Pakuan, Lodaya..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="form-group">
                    <label for="tipe" style="font-weight: 700; color: var(--dark);"><i class="fa-solid fa-venus-mars" style="color: var(--secondary);"></i> Tipe Kos</label>
                    <select name="tipe" id="tipe" class="form-control" style="border: 2px solid var(--border); height: 46px;">
                        <option value="">Semua Kategori</option>
                        <option value="Putra" <?php if ($tipe == 'Putra') echo 'selected'; ?>>Putra (Khusus Pria)</option>
                        <option value="Putri" <?php if ($tipe == 'Putri') echo 'selected'; ?>>Putri (Khusus Wanita)</option>
                        <option value="Campur" <?php if ($tipe == 'Campur') echo 'selected'; ?>>Campur (Pria/Wanita)</option>
                    </select>
                </div>
                <div>
                    <button type="submit" class="btn btn-primary" style="height: 46px; padding: 0 35px; border-radius: 8px;">
                        <i class="fa-solid fa-magnifying-glass"></i> Cari Kosan
                    </button>
                </div>
            </form>
        </div>
    </section>

    <!-- Mengapa Memilih Kami Section -->
    <section class="container">
        <span class="section-tagline">Keunggulan Kami</span>
        <h2 class="section-title">Layanan Kos Premium & Nyaman</h2>
        <div class="features-row">
            <div class="feature-box">
                <div class="feature-icon-wrapper">
                    <i class="fa-solid fa-location-dot"></i>
                </div>
                <h3>Lokasi Strategis</h3>
                <p>Dekat dengan berbagai universitas terkemuka seperti IPB, Pakuan, pusat kuliner, dan transportasi publik.</p>
            </div>
            <div class="feature-box">
                <div class="feature-icon-wrapper" style="background-color: #fef3c7; color: var(--secondary);">
                    <i class="fa-solid fa-shield-halved"></i>
                </div>
                <h3>Fasilitas Terverifikasi</h3>
                <p>Setiap kamar kos dilengkapi informasi fasilitas riil dan foto yang telah diverifikasi oleh petugas lapangan.</p>
            </div>
            <div class="feature-box">
                <div class="feature-icon-wrapper" style="background-color: var(--success-light); color: var(--success);">
                    <i class="fa-solid fa-bolt"></i>
                </div>
                <h3>Pemesanan Cepat</h3>
                <p>Lakukan pemesanan langsung, upload bukti pembayaran, dan dapatkan konfirmasi sewa secara instan.</p>
            </div>
        </div>
    </section>

    <!-- Kos Catalog Grid -->
    <main class="container" style="margin-bottom: 80px;">
        <span class="section-tagline">Katalog Hunian</span>
        <h2 class="section-title">
            <?php 
            if ($search != '' || $tipe != '') {
                echo 'Hasil Pencarian Kos';
            } else {
                echo 'Rekomendasi Kos Terbaru';
            }
            ?>
        </h2>
        
        <div class="grid" style="margin-top: 20px;">
            <?php if (mysqli_num_rows($result) > 0): ?>
                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                    <div class="card">
                        <div class="card-img-wrapper">
                            <?php 
                            $img_path = 'assets/uploads/' . $row['gambar'];
                            if (!empty($row['gambar']) && file_exists($img_path)) {
                                $display_img = $img_path;
                            } else {
                                $display_img = 'https://images.unsplash.com/photo-1522771739844-6a9f6d5f14af?auto=format&fit=crop&w=600&q=80';
                            }
                            ?>
                            <img src="<?php echo $display_img; ?>" alt="<?php echo htmlspecialchars($row['nama_kos']); ?>" class="card-img">
                            
                            <!-- Badges -->
                            <span class="badge badge-<?php echo strtolower($row['tipe']); ?>">
                                <?php echo $row['tipe']; ?>
                            </span>
                            <span class="badge badge-status">
                                <i class="fa-solid fa-circle-check" style="font-size: 10px; color: var(--success);"></i> <?php echo $row['status']; ?>
                            </span>
                        </div>
                        <div class="card-body">
                            <h3 class="card-title"><?php echo htmlspecialchars($row['nama_kos']); ?></h3>
                            <div class="card-location">
                                <i class="fa-solid fa-location-dot" style="color: var(--danger);"></i> <?php echo htmlspecialchars($row['alamat']); ?>
                            </div>
                            <div class="card-price">
                                Rp <?php echo number_format($row['harga'], 0, ',', '.'); ?> <span>/ bulan</span>
                            </div>
                            
                            <!-- Fetch facilities -->
                            <div class="facility-list" style="margin-bottom: 25px;">
                                <?php
                                $kos_id = $row['id_kos'];
                                $fac_query = "SELECT f.nama_fasilitas FROM kos_fasilitas kf 
                                              JOIN fasilitas f ON kf.id_fasilitas = f.id_fasilitas 
                                              WHERE kf.id_kos = $kos_id LIMIT 3";
                                $fac_result = mysqli_query($conn, $fac_query);
                                while ($fac = mysqli_fetch_assoc($fac_result)) {
                                    echo '<span class="facility-tag"><i class="fa-solid fa-circle-notch" style="font-size: 8px; color: var(--primary);"></i> ' . htmlspecialchars($fac['nama_fasilitas']) . '</span>';
                                }
                                ?>
                            </div>

                            <div style="margin-top: auto;">
                                <a href="login.php?redirect=booking&kos=<?php echo $row['id_kos']; ?>" class="btn-booking">
                                    Detail & Sewa Kos <i class="fa-solid fa-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="grid-column: 1 / -1; text-align: center; padding: 70px 20px; background: white; border-radius: var(--radius); border: 1px solid var(--border);">
                    <i class="fa-regular fa-folder-open" style="font-size: 64px; color: var(--gray); margin-bottom: 20px;"></i>
                    <p style="font-weight: 700; font-size: 18px; color: var(--dark); margin-bottom: 6px;">Kos Tidak Ditemukan</p>
                    <p style="color: var(--gray); margin-bottom: 20px;">Maaf, kos-kosan dengan kriteria tersebut belum tersedia.</p>
                    <a href="index.php" class="btn btn-primary btn-sm"><i class="fa-solid fa-arrows-rotate"></i> Reset Pencarian</a>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Footer -->
    <footer style="background-color: var(--dark); color: #94a3b8; padding: 60px 0; border-top: 4px solid var(--secondary);">
        <div class="container">
            <div style="display: flex; justify-content: space-between; flex-wrap: wrap; gap: 40px; text-align: left; margin-bottom: 40px;">
                <div style="max-width: 400px;">
                    <div class="logo" style="color: white; font-size: 26px; margin-bottom: 15px;">
                        <i class="fa-solid fa-house-chimney-user" style="color: var(--primary);"></i> Kos<span style="color: var(--secondary);">Bogor</span>
                    </div>
                    <p style="font-size: 14px; line-height: 1.7;">Portal terpercaya penyedia kos-kosan di Bogor. Kami menghubungkan pemilik kos, pengurus lapangan, dan pencari kos secara cepat, transparan, dan aman.</p>
                </div>
                <div>
                    <h4 style="color: white; margin-bottom: 15px; font-weight: 700;">Navigasi Cepat</h4>
                    <ul style="list-style: none; padding: 0; line-height: 2;">
                        <li><a href="index.php" style="color: #94a3b8; transition: color 0.3s;">Cari Kos</a></li>
                        <li><a href="login.php" style="color: #94a3b8; transition: color 0.3s;">Login Pengguna</a></li>
                        <li><a href="register.php" style="color: #94a3b8; transition: color 0.3s;">Pendaftaran Akun</a></li>
                    </ul>
                </div>
                <div>
                    <h4 style="color: white; margin-bottom: 15px; font-weight: 700;">Hubungi Kami</h4>
                    <p style="font-size: 14px; line-height: 2;"><i class="fa-solid fa-phone"></i> +62 812-3456-7890<br>
                    <i class="fa-solid fa-envelope"></i> support@kosbogor.com<br>
                    <i class="fa-solid fa-location-dot"></i> Baranangsiang, Kota Bogor, Jawa Barat</p>
                </div>
            </div>
            <hr style="border: 0; border-top: 1px solid rgba(255,255,255,0.1); margin-bottom: 30px;">
            <div style="text-align: center;">
                <p>&copy; 2026 Kos Bogor Management System. All Rights Reserved.</p>
                <p style="font-size: 12px; margin-top: 10px; color: #64748b;">Dibuat dengan cinta untuk kenyamanan tinggal Anda di Kota Hujan.</p>
            </div>
        </div>
    </footer>

</body>
</html>
