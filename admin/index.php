<?php
// admin/index.php - Entry point for http://localhost/BOOK/admin
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect to dashboard if already logged in, otherwise to login page
if (!empty($_SESSION['admin_logged_in'])) {
    header("Location: dashboard.php");
} else {
    header("Location: login.php");
}
exit;
