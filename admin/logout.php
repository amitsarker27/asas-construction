<?php
session_start();

// Clear all admin session data
session_unset();
session_destroy();

// Redirect to user home page (frontend)
header('Location: ../index.php');
exit();
?>