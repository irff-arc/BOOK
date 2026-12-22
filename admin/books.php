<?php
// admin/books.php - Manage all books with Edit and Delete links
require_once __DIR__ . '/../includes/db.php';

// Check admin session
if (empty($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit;
}

// Fetch all books using a prepared statement
$stmt = $conn->prepare("SELECT `ISBN`, `title`, `author`, `price`, `category`, `image` FROM `book` ORDER BY `ISBN` ASC");
$stmt->execute();
$result = $stmt->get_result();

$books = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $books[] = $row;
    }
}
$stmt->close();

$pageTitle = "Manage Books";
require_once __DIR__ . '/header.php';
?>

<div class="page-header">
    <div>
        <span class="page-tag">Catalog</span>
        <h1 class="page-title">Manage Books</h1>
        <p class="page-subtitle">Showing <?php echo count($books); ?> book(s) in the database.</p>
    </div>
    <a href="add_book.php" class="btn btn-primary">+ Add New Book</a>
</div>

<?php if (!empty($books)): ?>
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
                <?php foreach ($books as $book): ?>
                    <tr>
                        <td>
                            <img
                                src="<?php echo htmlspecialchars(admin_image_src($book['image'])); ?>"
                                alt="<?php echo htmlspecialchars($book['title']); ?>"
                                class="book-thumb"
                            >
                        </td>
                        <td><strong><?php echo htmlspecialchars((string)$book['ISBN']); ?></strong></td>
                        <td><?php echo htmlspecialchars($book['title']); ?></td>
                        <td><?php echo htmlspecialchars($book['author']); ?></td>
                        <td><span class="badge"><?php echo htmlspecialchars($book['category']); ?></span></td>
                        <td><strong>₹<?php echo number_format((float)$book['price'], 2); ?></strong></td>
                        <td>
                            <div class="action-group">
                                <a href="edit_book.php?isbn=<?php echo urlencode((string)$book['ISBN']); ?>" class="btn btn-primary btn-sm">Edit</a>
                                <a href="delete_book.php?isbn=<?php echo urlencode((string)$book['ISBN']); ?>" class="btn btn-danger btn-sm">Delete</a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <div class="alert alert-info">
        No books found in the database. <a href="add_book.php" style="font-weight: 600;">Add your first book</a>.
    </div>
<?php endif; ?>

        </div>
    </main>
    <footer class="admin-footer">
        <div class="container">NovelHaven Admin Panel &copy; <?php echo date('Y'); ?></div>
    </footer>
</body>
</html>
