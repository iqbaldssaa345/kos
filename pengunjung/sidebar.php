<?php
// Ensure session is started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Security Check: Only pengunjung can access
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'pengunjung') {
    header('Location: ../login.php');
    exit;
}

// Function to check active page
function is_active_pengunjung($page_name) {
    $current_page = basename($_SERVER['PHP_SELF']);
    return ($current_page == $page_name) ? 'active' : '';
}

// Generate Name Initials for Avatar
$nama_lengkap = $_SESSION['nama'] ?? 'Pengunjung';
$inisial = '';
$words = explode(" ", $nama_lengkap);
if (count($words) >= 2) {
    $inisial = strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1));
} else {
    $inisial = strtoupper(substr($nama_lengkap, 0, 2));
}
?>
<div class="sidebar">
    <div class="sidebar-brand">
        <i class="fa-solid fa-house-user"></i> Portal Kosan
    </div>

    <div class="sidebar-user">
        <div class="sidebar-user-avatar">
            <?php echo $inisial; ?>
        </div>
        <div class="sidebar-user-info">
            <div class="sidebar-user-name" title="<?php echo htmlspecialchars($nama_lengkap); ?>">
                <?php echo htmlspecialchars($nama_lengkap); ?>
            </div>
            <div class="sidebar-user-role">Pengunjung</div>
        </div>
    </div>

    <ul class="sidebar-menu">
        <li class="sidebar-item <?php echo is_active_pengunjung('index.php'); ?>">
            <a href="index.php"><i class="fa-solid fa-house"></i> Beranda Saya</a>
        </li>
        <li class="sidebar-item <?php echo is_active_pengunjung('pilih_kos.php'); ?>">
            <a href="pilih_kos.php"><i class="fa-solid fa-magnifying-glass-location"></i> Cari & Pilih Kos</a>
        </li>
        <li class="sidebar-item <?php echo is_active_pengunjung('kos_saya.php'); ?>">
            <a href="kos_saya.php"><i class="fa-solid fa-bed"></i> Kos Saya & Tagihan</a>
        </li>
        <li class="sidebar-item <?php echo is_active_pengunjung('pembayaran.php'); ?>">
            <a href="pembayaran.php"><i class="fa-solid fa-money-bill-transfer"></i> Pembayaran & Bukti</a>
        </li>
    </ul>
    <div class="sidebar-logout">
        <ul class="sidebar-menu">
            <li class="sidebar-item">
                <a href="../logout.php" style="color: #ef4444;"><i class="fa-solid fa-right-from-bracket"></i> Keluar</a>
            </li>
        </ul>
    </div>
</div>
