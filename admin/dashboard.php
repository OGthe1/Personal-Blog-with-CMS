<?php
// ============================================================
// admin/dashboard.php - Admin Dashboard
// ============================================================
// Lists all blog posts in a table with Create, Edit, Delete, and
// Logout actions. Restricted to authenticated users only.
// If the session is not active, the user is redirected to login.
// ============================================================

require_once __DIR__ . '/../config.php';

// --- Restrict access: redirect to login if not authenticated ---
if (!is_logged_in()) {
    redirect(BASE_PATH . 'login.php');
}

// --- Fetch all posts ordered by creation date (newest first) ---
$stmt = $pdo->query("SELECT id, title, slug, created_at FROM posts ORDER BY created_at DESC");
$posts = $stmt->fetchAll();

// --- Capture any flash messages from redirects (e.g. after create/edit/delete) ---
$flashMessage = $_SESSION['flash_message'] ?? '';
$flashType    = $_SESSION['flash_type'] ?? 'success';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — <?= e(SITE_NAME) ?></title>
    <link rel="stylesheet" href="<?= BASE_PATH ?>style.css">
</head>
<body>

    <!-- Site Header -->
    <header class="site-header">
        <div class="container">
            <a href="<?= BASE_PATH ?>" class="logo"><?= e(SITE_NAME) ?></a>
            <nav>
                <a href="<?= BASE_PATH ?>">View Site</a>
                <a href="<?= BASE_PATH ?>logout.php">Logout</a>
            </nav>
        </div>
    </header>

    <!-- Main Content -->
    <main>
        <div class="container">

            <!-- Admin Header with actions -->
            <div class="admin-header">
                <h1>Dashboard</h1>
                <div class="admin-actions">
                    <span>Welcome, <?= e($_SESSION['username']) ?>!</span>
                    <a href="create.php" class="btn btn-success btn-sm">+ Create New Post</a>
                    <a href="<?= BASE_PATH ?>logout.php" class="btn btn-secondary btn-sm">Logout</a>
                </div>
            </div>

            <!-- Flash message after create/edit/delete operations -->
            <?php if ($flashMessage !== ''): ?>
                <div class="flash-message <?= e($flashType) ?>">
                    <?= e($flashMessage) ?>
                </div>
            <?php endif; ?>

            <!-- Posts table -->
            <?php if (count($posts) > 0): ?>
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Slug</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($posts as $post): ?>
                            <tr>
                                <td><?= (int) $post['id'] ?></td>
                                <td><?= e($post['title']) ?></td>
                                <td><?= e($post['slug']) ?></td>
                                <td><?= date('M j, Y', strtotime($post['created_at'])) ?></td>
                                <td class="actions">
                                    <a href="edit.php?id=<?= (int) $post['id'] ?>" class="btn btn-primary btn-sm">Edit</a>
                                    <!-- Delete uses POST via a small form to prevent CSRF-like accidental deletion -->
                                    <form method="post" action="delete.php" style="display: inline;">
                                        <input type="hidden" name="id" value="<?= (int) $post['id'] ?>">
                                        <button
                                            type="submit"
                                            class="btn btn-danger btn-sm"
                                            onclick="return confirm('Are you sure you want to delete this post?');"
                                        >
                                            Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-posts">
                    <p>No posts yet. <a href="create.php">Create your first post</a>!</p>
                </div>
            <?php endif; ?>

        </div>
    </main>

    <!-- Site Footer -->
    <footer class="site-footer">
        <div class="container">
            <p>&copy; <?= date('Y') ?> <?= e(SITE_NAME) ?>. All rights reserved.</p>
        </div>
    </footer>

</body>
</html>