<?php
// admin/dashboard.php - Admin Dashboard with counts and quick links
require_once __DIR__ . '/../includes/db.php';

// Check admin session
if (empty($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit;
}

// Helper to count rows using a prepared statement
function get_table_count($conn, $sql) {
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return 0;
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();
    return $row ? (int)$row['total'] : 0;
}

$totalBooks  = get_table_count($conn, "SELECT COUNT(*) AS total FROM `book`");
$totalUsers  = get_table_count($conn, "SELECT COUNT(*) AS total FROM `user`");
$totalOrders = get_table_count($conn, "SELECT COUNT(*) AS total FROM `orders`");

$adminName = $_SESSION['admin_username'] ?? 'Admin';
$pageTitle = "Dashboard";
require_once __DIR__ . '/header.php';
?>

<div class="page-header">
    <div>
        <span class="page-tag">Admin Overview</span>
        <h1 class="page-title">Welcome, <?php echo htmlspecialchars($adminName); ?>!</h1>
        <p class="page-subtitle">Manage your bookstore catalog, customers, and orders from one place.</p>
    </div>
</div>

<!-- Summary Count Cards -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-label">Total Books</div>
        <div class="stat-value"><?php echo htmlspecialchars((string)$totalBooks); ?></div>
    </div>

    <div class="stat-card accent">
        <div class="stat-label">Registered Users</div>
        <div class="stat-value"><?php echo htmlspecialchars((string)$totalUsers); ?></div>
    </div>

    <div class="stat-card success">
        <div class="stat-label">Total Orders</div>
        <div class="stat-value"><?php echo htmlspecialchars((string)$totalOrders); ?></div>
    </div>
</div>

<!-- Quick Action Buttons -->
<div class="card">
    <h2 style="font-family: var(--font-heading); font-size: 1.25rem; color: var(--dark); margin-bottom: 0.35rem;">
        Quick Actions
    </h2>
    <p style="font-size: 0.9rem; color: var(--text-muted);">
        Choose an action below to manage your bookstore.
    </p>
    <div class="quick-actions">
        <a href="add_book.php" class="btn btn-primary">+ Add Book</a>
        <a href="search.php" class="btn btn-accent">Search Records</a>
        <a href="books.php" class="btn btn-outline">Manage Books</a>
        <a href="logout.php" class="btn btn-danger">Logout</a>
    </div>
</div>

        </div>
    </main>
    <footer class="admin-footer">
        <div class="container">NovelHaven Admin Panel &copy; <?php echo date('Y'); ?></div>
    </footer>
</body>
</html>
