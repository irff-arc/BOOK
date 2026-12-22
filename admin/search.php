<?php
// admin/search.php - Unified search for Books, Users (no password), and Orders
require_once __DIR__ . '/../includes/db.php';

// Check admin session
if (empty($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit;
}

// Allowed search categories
$allowedTypes = ['book', 'user', 'order'];
$type = strtolower(trim($_GET['type'] ?? 'book'));
if (!in_array($type, $allowedTypes, true)) {
    $type = 'book';
}

$query = trim($_GET['q'] ?? '');
$hasSearched = isset($_GET['q']) && $query !== '';
$results = [];
$searchError = "";

if ($hasSearched) {
    if ($type === 'book') {
        // Search books by ISBN, title, or author
        $like = "%" . $query . "%";
        $stmt = $conn->prepare(
            "SELECT `ISBN`, `title`, `author`, `price`, `category`, `image`
             FROM `book`
             WHERE CAST(`ISBN` AS CHAR) LIKE ? OR `title` LIKE ? OR `author` LIKE ?
             ORDER BY `ISBN` ASC"
        );
        $stmt->bind_param("sss", $like, $like, $like);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($res && ($row = $res->fetch_assoc())) {
            $results[] = $row;
        }
        $stmt->close();

    } elseif ($type === 'user') {
        // Search users by user_id, name, or email (NEVER select password column)
        $like = "%" . $query . "%";
        $stmt = $conn->prepare(
            "SELECT `user_id`, `name`, `email`
             FROM `user`
             WHERE CAST(`user_id` AS CHAR) LIKE ? OR `name` LIKE ? OR `email` LIKE ?
             ORDER BY `user_id` ASC"
        );
        $stmt->bind_param("sss", $like, $like, $like);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($res && ($row = $res->fetch_assoc())) {
            $results[] = $row;
        }
        $stmt->close();

    } elseif ($type === 'order') {
        // Search orders by exact order_id or user_id; join user and book tables
        if (!ctype_digit($query)) {
            $searchError = "Please enter a numeric Order ID or User ID to search orders.";
        } else {
            $idInt = (int)$query;
            $stmt = $conn->prepare(
                "SELECT o.`order_id`, o.`user_id`, u.`name` AS customer_name,
                        o.`ISBN`, b.`title` AS book_title, o.`order_date`, o.`total_price`, o.`status`
                 FROM `orders` o
                 JOIN `user` u ON o.`user_id` = u.`user_id`
                 JOIN `book` b ON o.`ISBN` = b.`ISBN`
                 WHERE o.`order_id` = ? OR o.`user_id` = ?
                 ORDER BY o.`order_date` DESC, o.`order_id` DESC"
            );
            $stmt->bind_param("ii", $idInt, $idInt);
            $stmt->execute();
            $res = $stmt->get_result();
            while ($res && ($row = $res->fetch_assoc())) {
                $results[] = $row;
            }
            $stmt->close();
        }
    }
}

$pageTitle = "Search";
require_once __DIR__ . '/header.php';
?>

<div class="page-header">
    <div>
        <span class="page-tag">Lookup</span>
        <h1 class="page-title">Search Records</h1>
        <p class="page-subtitle">Search books (ISBN, title, author), users (ID, name, email), or orders (Order ID, User ID).</p>
    </div>
</div>

<!-- Search Form -->
<div class="card">
    <form method="GET" action="search.php">
        <div class="search-row">
            <select name="type" class="form-control search-select" aria-label="Search category">
                <option value="book" <?php echo ($type === 'book') ? 'selected' : ''; ?>>Book</option>
                <option value="user" <?php echo ($type === 'user') ? 'selected' : ''; ?>>User</option>
                <option value="order" <?php echo ($type === 'order') ? 'selected' : ''; ?>>Order</option>
            </select>

            <input
                type="text"
                name="q"
                class="form-control search-input"
                placeholder="Enter search term..."
                value="<?php echo htmlspecialchars($query); ?>"
                required
            >

            <button type="submit" class="btn btn-primary">Search</button>

            <?php if ($hasSearched): ?>
                <a href="search.php" class="btn btn-outline">Clear</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<?php if ($searchError !== ''): ?>
    <div class="alert alert-error"><?php echo htmlspecialchars($searchError); ?></div>

<?php elseif ($hasSearched): ?>
    <p style="margin-bottom: 1rem; font-size: 0.9rem; color: var(--text-muted);">
        Showing <strong><?php echo count($results); ?></strong>
        <?php echo htmlspecialchars($type); ?> result(s) for
        &ldquo;<strong><?php echo htmlspecialchars($query); ?></strong>&rdquo;.
    </p>

    <?php if (empty($results)): ?>
        <div class="alert alert-info">No matching records found. Try a different search term.</div>

    <?php elseif ($type === 'book'): ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Cover</th>
                        <th>ISBN</th>
                        <th>Title</th>
                        <th>Author</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($results as $row): ?>
                        <tr>
                            <td>
                                <img
                                    src="<?php echo htmlspecialchars(admin_image_src($row['image'])); ?>"
                                    alt="<?php echo htmlspecialchars($row['title']); ?>"
                                    class="book-thumb"
                                >
                            </td>
                            <td><strong><?php echo htmlspecialchars((string)$row['ISBN']); ?></strong></td>
                            <td><?php echo htmlspecialchars($row['title']); ?></td>
                            <td><?php echo htmlspecialchars($row['author']); ?></td>
                            <td><span class="badge"><?php echo htmlspecialchars($row['category']); ?></span></td>
                            <td><strong>₹<?php echo number_format((float)$row['price'], 2); ?></strong></td>
                            <td>
                                <div class="action-group">
                                    <a href="edit_book.php?isbn=<?php echo urlencode((string)$row['ISBN']); ?>" class="btn btn-primary btn-sm">Edit</a>
                                    <a href="delete_book.php?isbn=<?php echo urlencode((string)$row['ISBN']); ?>" class="btn btn-danger btn-sm">Delete</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php elseif ($type === 'user'): ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>User ID</th>
                        <th>Name</th>
                        <th>Email</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($results as $row): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars((string)$row['user_id']); ?></strong></td>
                            <td><?php echo htmlspecialchars($row['name']); ?></td>
                            <td><?php echo htmlspecialchars($row['email']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php elseif ($type === 'order'): ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>User ID</th>
                        <th>Customer Name</th>
                        <th>ISBN</th>
                        <th>Book Title</th>
                        <th>Order Date</th>
                        <th>Total Price</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($results as $row): ?>
                        <tr>
                            <td><strong>#<?php echo htmlspecialchars((string)$row['order_id']); ?></strong></td>
                            <td><?php echo htmlspecialchars((string)$row['user_id']); ?></td>
                            <td><?php echo htmlspecialchars($row['customer_name']); ?></td>
                            <td><?php echo htmlspecialchars((string)$row['ISBN']); ?></td>
                            <td><?php echo htmlspecialchars($row['book_title']); ?></td>
                            <td><?php echo htmlspecialchars(date('M d, Y h:i A', strtotime($row['order_date']))); ?></td>
                            <td><strong>₹<?php echo number_format((float)$row['total_price'], 2); ?></strong></td>
                            <td><span class="badge badge-success"><?php echo htmlspecialchars($row['status']); ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
<?php endif; ?>

        </div>
    </main>
    <footer class="admin-footer">
        <div class="container">NovelHaven Admin Panel &copy; <?php echo date('Y'); ?></div>
    </footer>
</body>
</html>
