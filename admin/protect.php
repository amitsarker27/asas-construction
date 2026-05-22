<!-- Add to top of all admin pages after require_once -->
<?php 
require_once '../includes/config.php'; 
require_once '../includes/auth.php';
requireAdminLogin();
checkAdminSessionTimeout();
?>

<!-- Admin Header -->
<div class="admin-nav" style="background: #1e3c72; padding: 1rem 0; margin-bottom: 2rem;">
    <div class="container" style="display: flex; justify-content: space-between; align-items: center; color: white;">
        <div style="font-size: 1.5rem; font-weight: bold;">
            🔧 <a href="index.php" style="color: white; text-decoration: none;">Admin Dashboard</a>
        </div>
        <div>
            👋 <?php echo $_SESSION['admin_name']; ?> | 
            <a href="logout.php" style="color: #ff6b35;" onclick="return confirm('Logout?')">
                🚪 Logout
            </a>
        </div>
    </div>
</div>
<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

if (!isAdmin()) {
    // Log failed admin access attempt
    error_log("Unauthorized admin access attempt from: " . $_SERVER['REMOTE_ADDR']);
    
    header('Location: login.php?error=admin_access_denied');
    exit();
}
?>