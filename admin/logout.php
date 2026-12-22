<?php
// admin/logout.php - Logs out the admin and redirects to login page
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Clear only admin session variables so customer sessions are unaffected
unset($_SESSION['admin_logged_in'], $_SESSION['admin_username']);

// Redirect back to admin login with a logout message flag
header("Location: login.php?logout=1");
exit;
