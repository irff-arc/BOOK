<?php
// admin/add_book.php - Form to add a new book with validation and duplicate ISBN check
require_once __DIR__ . '/../includes/db.php';

// Check admin session
if (empty($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit;
}

$error = "";
$success = "";

// Default form values (preserved when validation fails)
$isbn = "";
$title = "";
$author = "";
$description = "";
$price = "";
$category = "";
$image = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $isbn = trim($_POST['isbn'] ?? '');
    $title = trim($_POST['title'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = trim($_POST['price'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $image = trim($_POST['image'] ?? '');

    // Validate required fields
    if ($isbn === '' || $title === '' || $author === '' || $description === '' || $price === '' || $category === '' || $image === '') {
        $error = "Please fill in all required fields.";
    } elseif (!ctype_digit($isbn) || (int)$isbn <= 0) {
        $error = "ISBN must be a valid positive number.";
    } elseif (!is_numeric($price) || (float)$price < 0) {
        $error = "Price must be a valid non-negative number.";
    } else {
        $isbnInt = (int)$isbn;
        $priceFloat = (float)$price;

        // Check if ISBN already exists
        $checkStmt = $conn->prepare("SELECT `ISBN` FROM `book` WHERE `ISBN` = ? LIMIT 1");
        $checkStmt->bind_param("i", $isbnInt);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();

        if ($checkResult && $checkResult->num_rows > 0) {
            $error = "A book with ISBN " . $isbnInt . " already exists. Please use a different ISBN.";
        } else {
            // Insert new book using a prepared statement
            $insertStmt = $conn->prepare(
                "INSERT INTO `book` (`ISBN`, `title`, `author`, `description`, `price`, `category`, `image`)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            $insertStmt->bind_param("isssdss", $isbnInt, $title, $author, $description, $priceFloat, $category, $image);

            if ($insertStmt->execute()) {
                $success = "Book \"" . $title . "\" (ISBN: " . $isbnInt . ") has been added successfully.";
                // Reset form inputs after success
                $isbn = $title = $author = $description = $price = $category = $image = "";
            } else {
                $error = "Failed to add book. Please try again.";
            }
            $insertStmt->close();
        }
        $checkStmt->close();
    }
}

$pageTitle = "Add Book";
require_once __DIR__ . '/header.php';
?>

<div class="page-header">
    <div>
        <span class="page-tag">Catalog</span>
        <h1 class="page-title">Add New Book</h1>
        <p class="page-subtitle">Enter the book details below to add it to the bookstore.</p>
    </div>
    <a href="books.php" class="btn btn-outline">View All Books</a>
</div>

<div class="card form-card">
    <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if ($success !== ''): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <form method="POST" action="add_book.php">
        <div class="form-grid">
            <div class="form-group">
                <label for="isbn" class="form-label">ISBN *</label>
                <input
                    type="text"
                    id="isbn"
                    name="isbn"
                    class="form-control"
                    placeholder="e.g. 100009"
                    value="<?php echo htmlspecialchars($isbn); ?>"
                    required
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
                    placeholder="e.g. 1299.00"
                    value="<?php echo htmlspecialchars($price); ?>"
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
                    placeholder="e.g. Fairy Tale"
                    value="<?php echo htmlspecialchars($title); ?>"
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
                    placeholder="e.g. Stephen King"
                    value="<?php echo htmlspecialchars($author); ?>"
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
                    placeholder="e.g. Fantasy, Thriller, Horror"
                    value="<?php echo htmlspecialchars($category); ?>"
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
                    placeholder="assets/images/fairy-tale.jpg"
                    value="<?php echo htmlspecialchars($image); ?>"
                    required
                >
                <p class="form-hint">Relative path stored in database, e.g. <code>assets/images/fairy-tale.jpg</code></p>
            </div>

            <div class="form-group full-width">
                <label for="description" class="form-label">Description *</label>
                <textarea
                    id="description"
                    name="description"
                    class="form-control"
                    placeholder="Enter a short synopsis of the book..."
                    required
                ><?php echo htmlspecialchars($description); ?></textarea>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary btn-lg">Add Book</button>
            <a href="dashboard.php" class="btn btn-outline btn-lg">Cancel</a>
        </div>
    </form>
</div>

        </div>
    </main>
    <footer class="admin-footer">
        <div class="container">NovelHaven Admin Panel &copy; <?php echo date('Y'); ?></div>
    </footer>
</body>
</html>
