<?php
// admin/delete_book.php - Delete a book by ISBN with a separate confirmation step (no JS)
require_once __DIR__ . '/../includes/db.php';

// Check admin session
if (empty($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit;
}

$error = "";
$success = "";
$blockedMessage = "";
$book = null;
$orderCount = 0;

// Helper to count orders linked to a specific ISBN
function count_orders_for_book($conn, $isbnInt) {
    $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM `orders` WHERE `ISBN` = ?");
    $stmt->bind_param("i", $isbnInt);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();
    return $row ? (int)$row['total'] : 0;
}

$isbnParam = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? trim($_POST['isbn'] ?? '')
    : trim($_GET['isbn'] ?? '');

if ($isbnParam === '' || !ctype_digit($isbnParam)) {
    $error = "Invalid or missing ISBN.";
} else {
    $isbnInt = (int)$isbnParam;

    // Fetch book details
    $selectStmt = $conn->prepare("SELECT `ISBN`, `title`, `author`, `price`, `category`, `image` FROM `book` WHERE `ISBN` = ? LIMIT 1");
    $selectStmt->bind_param("i", $isbnInt);
    $selectStmt->execute();
    $result = $selectStmt->get_result();
    $book = $result ? $result->fetch_assoc() : null;
    $selectStmt->close();

    if (!$book) {
        $error = "Book with ISBN " . $isbnInt . " was not found.";
    } else {
        // Check whether any orders reference this book
        $orderCount = count_orders_for_book($conn, $isbnInt);

        if ($orderCount > 0) {
            $blockedMessage = "Cannot delete \"" . $book['title'] . "\" (ISBN: " . $book['ISBN'] . ") because it is linked to "
                . $orderCount . " existing order(s).";
        } elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_delete'])) {
            // Safe to delete because no orders exist for this book
            $deleteStmt = $conn->prepare("DELETE FROM `book` WHERE `ISBN` = ? LIMIT 1");
            $deleteStmt->bind_param("i", $isbnInt);

            if ($deleteStmt->execute()) {
                $success = "Book \"" . $book['title'] . "\" (ISBN: " . $book['ISBN'] . ") has been deleted.";
                $book = null; // Hide confirmation form after deletion
            } else {
                $error = "Failed to delete book. Please try again.";
            }
            $deleteStmt->close();
        }
    }
}

$pageTitle = "Delete Book";
require_once __DIR__ . '/header.php';
?>

<div class="page-header">
    <div>
        <span class="page-tag">Catalog</span>
        <h1 class="page-title">Delete Book</h1>
        <p class="page-subtitle">Confirm book removal below. Books with existing orders cannot be deleted.</p>
    </div>
    <a href="books.php" class="btn btn-outline">&larr; Back to Books</a>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
    <a href="books.php" class="btn btn-primary">Return to Manage Books</a>

<?php elseif ($success !== ''): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <a href="books.php" class="btn btn-primary">Return to Manage Books</a>

<?php elseif ($blockedMessage !== ''): ?>
    <div class="alert alert-warning"><?php echo htmlspecialchars($blockedMessage); ?></div>
    <a href="books.php" class="btn btn-primary">Return to Manage Books</a>

<?php elseif ($book): ?>
    <div class="card">
        <div class="confirm-box">
            <img
                src="<?php echo htmlspecialchars(admin_image_src($book['image'])); ?>"
                alt="<?php echo htmlspecialchars($book['title']); ?>"
                class="confirm-cover"
            >
            <div class="confirm-details">
                <h2 style="font-family: var(--font-heading); font-size: 1.35rem; color: var(--dark); margin-bottom: 0.5rem;">
                    Are you sure you want to delete this book?
                </h2>
                <p><strong>ISBN:</strong> <?php echo htmlspecialchars((string)$book['ISBN']); ?></p>
                <p><strong>Title:</strong> <?php echo htmlspecialchars($book['title']); ?></p>
                <p><strong>Author:</strong> <?php echo htmlspecialchars($book['author']); ?></p>
                <p><strong>Category:</strong> <?php echo htmlspecialchars($book['category']); ?></p>
                <p><strong>Price:</strong> ₹<?php echo number_format((float)$book['price'], 2); ?></p>
                <p style="color: var(--danger); font-weight: 600; margin-top: 0.75rem;">
                    This action cannot be undone.
                </p>
            </div>
        </div>

        <form method="POST" action="delete_book.php">
            <input type="hidden" name="isbn" value="<?php echo htmlspecialchars((string)$book['ISBN']); ?>">
            <div class="form-actions">
                <button type="submit" name="confirm_delete" value="1" class="btn btn-danger btn-lg">
                    Yes, Delete Book
                </button>
                <a href="books.php" class="btn btn-outline btn-lg">Cancel</a>
            </div>
        </form>
    </div>
<?php endif; ?>

        </div>
    </main>
    <footer class="admin-footer">
        <div class="container">NovelHaven Admin Panel &copy; <?php echo date('Y'); ?></div>
    </footer>
</body>
</html>
