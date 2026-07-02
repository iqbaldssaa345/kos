<?php
// Ensure session is started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Security Check: Only admin can access
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header('Location: ../login.php');
    exit;
}

// Function to check active page
function is_active($page_name) {
    $current_page = basename($_SERVER['PHP_SELF']);
    return ($current_page == $page_name) ? 'active' : '';
}

// Generate Name Initials for Avatar
$nama_lengkap = $_SESSION['nama'] ?? 'Admin';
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
        <i class="fa-solid fa-user-shield"></i> Portal Admin
    </div>
    
    <div class="sidebar-user">
        <div class="sidebar-user-avatar admin">
            <?php echo $inisial; ?>
        </div>
        <div class="sidebar-user-info">
            <div class="sidebar-user-name" title="<?php echo htmlspecialchars($nama_lengkap); ?>">
                <?php echo htmlspecialchars($nama_lengkap); ?>
            </div>
            <div class="sidebar-user-role">Super Admin</div>
        </div>
    </div>

    <ul class="sidebar-menu">
        <li class="sidebar-item <?php echo is_active('index.php'); ?>">
            <a href="index.php"><i class="fa-solid fa-chart-line"></i> Dashboard</a>
        </li>
        <li class="sidebar-item <?php echo is_active('kos.php'); ?>">
            <a href="kos.php"><i class="fa-solid fa-house-user"></i> Data Kos</a>
        </li>
        <li class="sidebar-item <?php echo is_active('fasilitas.php'); ?>">
            <a href="fasilitas.php"><i class="fa-solid fa-list-check"></i> Data Fasilitas</a>
        </li>
        <li class="sidebar-item <?php echo is_active('users.php'); ?>">
            <a href="users.php"><i class="fa-solid fa-users"></i> Data Pengguna</a>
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
