<?php
// admin/edit_book.php - Update an existing book (ISBN is read-only)
require_once __DIR__ . '/../includes/db.php';

// Check admin session
if (empty($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit;
}

$error = "";
$success = "";
$book = null;

// Read ISBN from URL query string (or POST body on submit)
$isbnParam = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? trim($_POST['isbn'] ?? '')
    : trim($_GET['isbn'] ?? '');

if ($isbnParam === '' || !ctype_digit($isbnParam)) {
    $error = "Invalid or missing ISBN.";
} else {
    $isbnInt = (int)$isbnParam;

    // Handle update form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $title = trim($_POST['title'] ?? '');
        $author = trim($_POST['author'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price = trim($_POST['price'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $image = trim($_POST['image'] ?? '');

        if ($title === '' || $author === '' || $description === '' || $price === '' || $category === '' || $image === '') {
            $error = "Please fill in all required fields.";
        } elseif (!is_numeric($price) || (float)$price < 0) {
            $error = "Price must be a valid non-negative number.";
        } else {
            $priceFloat = (float)$price;

            // Update book record using prepared statement
            $updateStmt = $conn->prepare(
                "UPDATE `book`
                 SET `title` = ?, `author` = ?, `description` = ?, `price` = ?, `category` = ?, `image` = ?
                 WHERE `ISBN` = ?"
            );
            $updateStmt->bind_param("sssdssi", $title, $author, $description, $priceFloat, $category, $image, $isbnInt);

            if ($updateStmt->execute()) {
                $success = "Book updated successfully.";
            } else {
                $error = "Failed to update book. Please try again.";
            }
            $updateStmt->close();
        }
    }

    // Fetch current book data from DB using prepared statement
    $selectStmt = $conn->prepare("SELECT `ISBN`, `title`, `author`, `description`, `price`, `category`, `image` FROM `book` WHERE `ISBN` = ? LIMIT 1");
    $selectStmt->bind_param("i", $isbnInt);
    $selectStmt->execute();
    $result = $selectStmt->get_result();
    $book = $result ? $result->fetch_assoc() : null;
    $selectStmt->close();

    if (!$book) {
        $error = "Book with ISBN " . $isbnInt . " was not found.";
    }
}

$pageTitle = "Edit Book";
require_once __DIR__ . '/header.php';
?>

<div class="page-header">
    <div>
        <span class="page-tag">Catalog</span>
        <h1 class="page-title">Edit Book</h1>
        <p class="page-subtitle">Update book information. ISBN cannot be changed.</p>
    </div>
    <a href="books.php" class="btn btn-outline">&larr; Back to Books</a>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<?php if ($success !== ''): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
<?php endif; ?>

<?php if ($book): ?>
    <?php
    // Show submitted values if validation failed, otherwise show database values
    $usePost = ($_SERVER['REQUEST_METHOD'] === 'POST' && $error !== '');
    $titleVal = $usePost ? ($_POST['title'] ?? '') : $book['title'];
    $authorVal = $usePost ? ($_POST['author'] ?? '') : $book['author'];
    $descVal = $usePost ? ($_POST['description'] ?? '') : $book['description'];
    $priceVal = $usePost ? ($_POST['price'] ?? '') : $book['price'];
    $catVal = $usePost ? ($_POST['category'] ?? '') : $book['category'];
    $imgVal = $usePost ? ($_POST['image'] ?? '') : $book['image'];
    ?>
    <div class="card form-card">
        <form method="POST" action="edit_book.php?isbn=<?php echo urlencode((string)$book['ISBN']); ?>">
            <div class="form-grid">
                <div class="form-group">
                    <label for="isbn" class="form-label">ISBN (Read-only)</label>
                    <input
                        type="text"
                        id="isbn"
                        name="isbn"
                        class="form-control"
                        value="<?php echo htmlspecialchars((string)$book['ISBN']); ?>"
                        readonly
                    >
                </div>

                <div class="form-group">
                    <label for="price" class="form-label">Price (₹) *</label>
                    <input
                        type="number"
                        id="price"
                        name="price"
                        class="form-control"
                        step="0.01"
                        min="0"
                        value="<?php echo htmlspecialchars((string)$priceVal); ?>"
                        required
                    >
                </div>

                <div class="form-group full-width">
                    <label for="title" class="form-label">Book Title *</label>
                    <input
                        type="text"
                        id="title"
                        name="title"
                        class="form-control"
                        value="<?php echo htmlspecialchars($titleVal); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="author" class="form-label">Author *</label>
                    <input
                        type="text"
                        id="author"
                        name="author"
                        class="form-control"
                        value="<?php echo htmlspecialchars($authorVal); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="category" class="form-label">Category *</label>
                    <input
                        type="text"
                        id="category"
                        name="category"
                        class="form-control"
                        value="<?php echo htmlspecialchars($catVal); ?>"
                        required
                    >
                </div>

                <div class="form-group full-width">
                    <label for="image" class="form-label">Image Path *</label>
                    <input
                        type="text"
                        id="image"
                        name="image"
                        class="form-control"
                        value="<?php echo htmlspecialchars($imgVal); ?>"
                        required
                    >
                    <div style="margin-top: 0.65rem; display: flex; align-items: center; gap: 0.75rem;">
                        <img
                            src="<?php echo htmlspecialchars(admin_image_src($book['image'])); ?>"
                            alt="Current cover"
                            class="book-thumb"
                        >
                        <span class="form-hint" style="margin: 0;">Current cover preview</span>
                    </div>
                </div>

                <div class="form-group full-width">
                    <label for="description" class="form-label">Description *</label>
                    <textarea
                        id="description"
                        name="description"
                        class="form-control"
                        required
                    ><?php echo htmlspecialchars($descVal); ?></textarea>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-lg">Save Changes</button>
                <a href="books.php" class="btn btn-outline btn-lg">Cancel</a>
            </div>
        </form>
    </div>
<?php else: ?>
    <a href="books.php" class="btn btn-primary">Return to Manage Books</a>
<?php endif; ?>

        </div>
    </main>
    <footer class="admin-footer">
        <div class="container">NovelHaven Admin Panel &copy; <?php echo date('Y'); ?></div>
    </footer>
</body>
</html>
