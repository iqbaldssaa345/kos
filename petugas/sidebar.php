<?php
// Ensure session is started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Security Check: Only petugas can access
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'petugas') {
    header('Location: ../login.php');
    exit;
}

// Function to check active page
function is_active_petugas($page_name) {
    $current_page = basename($_SERVER['PHP_SELF']);
    return ($current_page == $page_name) ? 'active' : '';
}

// Generate Name Initials for Avatar
$nama_lengkap = $_SESSION['nama'] ?? 'Petugas';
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
        <i class="fa-solid fa-user-gear"></i> Portal Petugas
    </div>

    <div class="sidebar-user">
        <div class="sidebar-user-avatar petugas">
            <?php echo $inisial; ?>
        </div>
        <div class="sidebar-user-info">
            <div class="sidebar-user-name" title="<?php echo htmlspecialchars($nama_lengkap); ?>">
                <?php echo htmlspecialchars($nama_lengkap); ?>
            </div>
            <div class="sidebar-user-role">Petugas Kos</div>
        </div>
    </div>

    <ul class="sidebar-menu">
        <li class="sidebar-item <?php echo is_active_petugas('index.php'); ?>">
            <a href="index.php"><i class="fa-solid fa-chart-pie"></i> Dashboard</a>
        </li>
        <li class="sidebar-item <?php echo is_active_petugas('pendaftaran.php'); ?>">
            <a href="pendaftaran.php"><i class="fa-solid fa-clipboard-list"></i> Pendaftaran Kos</a>
        </li>
        <li class="sidebar-item <?php echo is_active_petugas('biaya.php'); ?>">
            <a href="biaya.php"><i class="fa-solid fa-receipt"></i> Tagihan Biaya</a>
        </li>
        <li class="sidebar-item <?php echo is_active_petugas('pembayaran.php'); ?>">
            <a href="pembayaran.php"><i class="fa-solid fa-money-bill-transfer"></i> Verifikasi Bayar</a>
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
