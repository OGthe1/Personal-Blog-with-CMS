<?php
// ============================================================
// admin/delete.php - Delete a Blog Post
// ============================================================
// Accepts a post ID via POST (for security — prevents accidental
// deletion via GET), verifies the user is authenticated, and
// removes the post from the database using a prepared statement.
// Redirects back to the dashboard with a flash message.
// ============================================================

require_once __DIR__ . '/../config.php';

// --- Restrict access ---
if (!is_logged_in()) {
    redirect(BASE_PATH . 'login.php');
}

// --- Only allow POST requests (prevents accidental GET deletion) ---
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['flash_message'] = 'Invalid request method.';
    $_SESSION['flash_type']    = 'error';
    redirect('dashboard.php');
}

// --- Get and validate the post ID ---
$postId = isset($_POST['id']) ? (int) $_POST['id'] : 0;

if ($postId <= 0) {
    $_SESSION['flash_message'] = 'Invalid post ID.';
    $_SESSION['flash_type']    = 'error';
    redirect('dashboard.php');
}

// --- Fetch the post info (title + image filename) before deleting ---
$stmt = $pdo->prepare("SELECT title, image FROM posts WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $postId]);
$post = $stmt->fetch();

if (!$post) {
    $_SESSION['flash_message'] = 'Post not found.';
    $_SESSION['flash_type']    = 'error';
    redirect('dashboard.php');
}

// --- Delete the associated image file if it exists ---
// This prevents orphaned files from accumulating on the server
delete_image($post['image']);

// --- Delete the post using a prepared statement ---
// Parameterized query prevents SQL injection
$deleteStmt = $pdo->prepare("DELETE FROM posts WHERE id = :id");
$deleteStmt->execute([':id' => $postId]);

// --- Set success flash message and redirect ---
$_SESSION['flash_message'] = 'Post "' . $post['title'] . '" deleted successfully.';
$_SESSION['flash_type']    = 'success';
redirect('dashboard.php');
