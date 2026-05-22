<?php
require_once '../includes/config.php';

// Destroy all session data
session_unset();
session_destroy();

// Clear any admin-specific cookies
if (isset($_COOKIE['admin_session'])) {
    setcookie('admin_session', '', time() - 3600, '/');
}

// Redirect to login page
header('Location: ../login.php');
exit();
?>