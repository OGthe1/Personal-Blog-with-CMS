<?php
// ============================================================
// admin/create.php - Create New Blog Post
// ============================================================
// Displays a form to create a new blog post. On submission,
// validates required fields, auto-generates a URL-safe slug
// from the title, and inserts the post into the database using
// a prepared statement. Redirects to dashboard on success.
// ============================================================

require_once __DIR__ . '/../config.php';

// --- Restrict access ---
if (!is_logged_in()) {
    redirect(BASE_PATH . 'login.php');
}

$errors = [];

// --- Handle form submission ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize all inputs
    $title   = sanitize_input($_POST['title'] ?? '');
    $excerpt = sanitize_input($_POST['excerpt'] ?? '');
    $content = $_POST['content'] ?? ''; // Content may contain HTML, so we don't strip tags
    $slug    = sanitize_input($_POST['slug'] ?? '');

    // --- Validation ---
    if ($title === '') {
        $errors[] = 'Title is required.';
    }

    if ($content === '') {
        $errors[] = 'Content is required.';
    }

    // Auto-generate slug from title if slug field is empty
    if ($slug === '') {
        $slug = slugify($title);
    } else {
        $slug = slugify($slug); // Ensure the provided slug is URL-safe
    }

    // Check for duplicate slug
    if ($slug !== '') {
        $checkStmt = $pdo->prepare("SELECT id FROM posts WHERE slug = :slug LIMIT 1");
        $checkStmt->execute([':slug' => $slug]);
        if ($checkStmt->fetch()) {
            $errors[] = 'A post with this slug already exists. Please change the slug or title.';
        }
    }

    // --- Handle image upload ---
    // Only process if a file was actually uploaded without errors
    $imageFilename = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $uploaded = upload_image($_FILES['image']);
        if ($uploaded === false) {
            $errors[] = 'Image upload failed. Allowed types: JPG, PNG, GIF, WebP. Max size: 5MB.';
        } else {
            $imageFilename = $uploaded;
        }
    }

    // --- If no errors, insert into database ---
    if (empty($errors)) {
        // Using a prepared statement with named placeholders prevents SQL injection
        $stmt = $pdo->prepare("
            INSERT INTO posts (title, slug, excerpt, content, image, created_at)
            VALUES (:title, :slug, :excerpt, :content, :image, NOW())
        ");
        $stmt->execute([
            ':title'   => $title,
            ':slug'    => $slug,
            ':excerpt' => $excerpt,
            ':content' => $content,
            ':image'   => $imageFilename ?: null,
        ]);

        // Set flash message and redirect to dashboard
        $_SESSION['flash_message'] = 'Post "' . $title . '" created successfully!';
        $_SESSION['flash_type']    = 'success';
        redirect('dashboard.php');
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Post — <?= e(SITE_NAME) ?></title>
    <link rel="stylesheet" href="<?= BASE_PATH ?>style.css">
</head>
<body>

    <!-- Site Header -->
    <header class="site-header">
        <div class="container">
            <a href="<?= BASE_PATH ?>" class="logo"><?= e(SITE_NAME) ?></a>
            <nav>
                <a href="<?= BASE_PATH ?>admin/dashboard.php">Dashboard</a>
                <a href="<?= BASE_PATH ?>logout.php">Logout</a>
            </nav>
        </div>
    </header>

    <!-- Main Content -->
    <main>
        <div class="container">

            <div class="admin-form-wrapper">
                <h1>Create New Post</h1>

                <!-- Display validation errors -->
                <?php if (!empty($errors)): ?>
                    <div class="flash-message error">
                        <?php foreach ($errors as $error): ?>
                            <p><?= e($error) ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="post" action="<?= BASE_PATH ?>admin/create.php" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="title">Title *</label>
                        <input
                            type="text"
                            id="title"
                            name="title"
                            value="<?= e($_POST['title'] ?? '') ?>"
                            required
                            placeholder="Enter post title"
                        >
                    </div>

                    <div class="form-group">
                        <label for="slug">Slug (URL)</label>
                        <input
                            type="text"
                            id="slug"
                            name="slug"
                            value="<?= e($_POST['slug'] ?? '') ?>"
                            placeholder="Auto-generated from title if left blank"
                        >
                        <small style="color: #6b7280;">Leave blank to auto-generate from title. Use only letters, numbers, and hyphens.</small>
                    </div>

                    <div class="form-group">
                        <label for="excerpt">Excerpt</label>
                        <textarea
                            id="excerpt"
                            name="excerpt"
                            placeholder="Brief summary of the post (optional)"
                        ><?= e($_POST['excerpt'] ?? '') ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="image">Featured Image</label>
                        <input
                            type="file"
                            id="image"
                            name="image"
                            accept="image/jpeg,image/png,image/gif,image/webp"
                        >
                        <small style="color: #6b7280; display: block; margin-top: 4px;">Allowed: JPG, PNG, GIF, WebP. Max size: 5MB.</small>
                    </div>

                    <div class="form-group">
                        <label for="content">Content *</label>
                        <textarea
                            id="content"
                            name="content"
                            class="content-textarea"
                            required
                            placeholder="Write your post content here. HTML is allowed."
                        ><?= e($_POST['content'] ?? '') ?></textarea>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-success">Publish Post</button>
                        <a href="<?= BASE_PATH ?>admin/dashboard.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>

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