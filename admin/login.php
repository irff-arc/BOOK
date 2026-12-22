<?php
// admin/login.php - Admin Login Page (credentials hardcoded in PHP, no admin table)
require_once __DIR__ . '/../includes/db.php';

// Hardcoded admin credentials (as required, no database table used)
define('ADMIN_USERNAME', 'sahidirfan');
define('ADMIN_PASSWORD', 'admin18');

// Redirect straight to dashboard if already logged in as admin
if (!empty($_SESSION['admin_logged_in'])) {
    header("Location: dashboard.php");
    exit;
}

$error = "";
$notice = "";

// Show confirmation message after logging out
if (isset($_GET['logout']) && $_GET['logout'] === '1') {
    $notice = "You have been logged out successfully.";
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = "Please enter both username and password.";
    } elseif ($username === ADMIN_USERNAME && $password === ADMIN_PASSWORD) {
        // Regenerate session ID to prevent session fixation
        session_regenerate_id(true);
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_username'] = ADMIN_USERNAME;

        header("Location: dashboard.php");
        exit;
    } else {
        $error = "Invalid username or password. Please try again.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - NovelHaven</title>
    <link rel="stylesheet" href="style.css?v=1">
</head>
<body>
    <div class="login-page">
        <div class="login-card">
            <div class="login-header">
                <span style="font-size: 2rem;">🔐</span>
                <h1>Admin Login</h1>
                <p>Sign in to manage NovelHaven books, users, and orders.</p>
            </div>

            <?php if ($notice !== ''): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($notice); ?></div>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST" action="login.php">
                <div class="form-group">
                    <label for="username" class="form-label">Username</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        class="form-control"
                        placeholder="Enter admin username"
                        value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Password</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-control"
                        placeholder="Enter admin password"
                        required
                    >
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-lg">
                    Login to Admin Panel
                </button>
            </form>

            <div class="login-back">
                <a href="../index.php">&larr; Back to Bookstore</a>
            </div>
        </div>
    </div>
</body>
</html>
