<?php
// admin/header.php - Shared admin navbar and HTML head
// Every protected admin page includes this file after checking the admin session.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Safety net: redirect to login if admin session is missing
if (empty($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit;
}

// Find current filename to highlight the active navigation link
$currentPage = basename($_SERVER['PHP_SELF']);
$pageHeading = isset($pageTitle) ? $pageTitle . " - Admin Panel" : "NovelHaven Admin Panel";

// Helper to resolve stored image paths (e.g. assets/images/...) from inside /admin/
if (!function_exists('admin_image_src')) {
    function admin_image_src($path) {
        $path = trim((string)$path);
        if ($path === '') {
            return '';
        }
        if (strpos($path, 'http://') === 0 || strpos($path, 'https://') === 0 || strpos($path, '/') === 0) {
            return $path;
        }
        return '../' . $path;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageHeading); ?></title>
    <link rel="stylesheet" href="style.css?v=1">
</head>
<body>
    <header class="site-header">
        <div class="container">
            <nav class="navbar">
                <!-- Brand Logo -->
                <a href="dashboard.php" class="brand-logo">
                    <span class="brand-icon">📖</span>
                    <span class="brand-title">Novel<span>Haven</span></span>
                    <span class="admin-pill">Admin</span>
                </a>

                <!-- Mobile Menu Toggle (Pure CSS, no JS) -->
                <input type="checkbox" id="admin-nav-toggle" class="nav-toggle-input" aria-label="Toggle navigation">
                <label for="admin-nav-toggle" class="nav-toggle-label">&#9776;</label>

                <!-- Top Navigation Links -->
                <div class="nav-menu">
                    <a href="dashboard.php" class="nav-link <?php echo ($currentPage === 'dashboard.php') ? 'active' : ''; ?>">Dashboard</a>
                    <a href="add_book.php" class="nav-link <?php echo ($currentPage === 'add_book.php') ? 'active' : ''; ?>">Add Book</a>
                    <a href="books.php" class="nav-link <?php echo ($currentPage === 'books.php' || $currentPage === 'edit_book.php' || $currentPage === 'delete_book.php') ? 'active' : ''; ?>">Manage Books</a>
                    <a href="search.php" class="nav-link <?php echo ($currentPage === 'search.php') ? 'active' : ''; ?>">Search</a>
                    <a href="logout.php" class="btn btn-outline btn-sm">Logout</a>
                </div>
            </nav>
        </div>
    </header>

    <main class="admin-main">
        <div class="container">
