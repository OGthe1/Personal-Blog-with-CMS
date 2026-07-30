<?php
// ============================================================
// admin/edit.php - Edit Existing Blog Post
// ============================================================
// Loads an existing post by ID from the database, displays a
// pre-filled form, and updates the record on submission.
// Uses prepared statements to prevent SQL injection.
// ============================================================

require_once __DIR__ . '/../config.php';

// --- Restrict access ---
if (!is_logged_in()) {
    redirect(BASE_PATH . 'login.php');
}

// --- Get the post ID from the URL ---
$postId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($postId <= 0) {
    $_SESSION['flash_message'] = 'Invalid post ID.';
    $_SESSION['flash_type']    = 'error';
    redirect('dashboard.php');
}

// --- Fetch the existing post ---
$stmt = $pdo->prepare("SELECT * FROM posts WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $postId]);
$post = $stmt->fetch();

if (!$post) {
    $_SESSION['flash_message'] = 'Post not found.';
    $_SESSION['flash_type']    = 'error';
    redirect('dashboard.php');
}

$errors = [];

// --- Handle form submission ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize all inputs
    $title   = sanitize_input($_POST['title'] ?? '');
    $excerpt = sanitize_input($_POST['excerpt'] ?? '');
    $content = $_POST['content'] ?? ''; // Content may contain HTML
    $slug    = sanitize_input($_POST['slug'] ?? '');
    $removeImage = isset($_POST['remove_image']) ? true : false;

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
        $slug = slugify($slug);
    }

    // Check for duplicate slug (excluding the current post)
    if ($slug !== '') {
        $checkStmt = $pdo->prepare("SELECT id FROM posts WHERE slug = :slug AND id != :id LIMIT 1");
        $checkStmt->execute([':slug' => $slug, ':id' => $postId]);
        if ($checkStmt->fetch()) {
            $errors[] = 'A post with this slug already exists. Please change the slug or title.';
        }
    }

    // --- Handle image upload ---
    $imageFilename = $post['image']; // Keep existing image by default
    if ($removeImage) {
        // User wants to remove the current image
        delete_image($post['image']);
        $imageFilename = null;
    } elseif (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        // New image uploaded — delete old one and save new one
        $uploaded = upload_image($_FILES['image']);
        if ($uploaded === false) {
            $errors[] = 'Image upload failed. Allowed types: JPG, PNG, GIF, WebP. Max size: 5MB.';
        } else {
            // Delete the old image file if it exists
            delete_image($post['image']);
            $imageFilename = $uploaded;
        }
    }

    // --- If no errors, update the database ---
    if (empty($errors)) {
        // Using a prepared statement prevents SQL injection
        $stmt = $pdo->prepare("
            UPDATE posts
            SET title = :title, slug = :slug, excerpt = :excerpt, content = :content, image = :image
            WHERE id = :id
        ");
        $stmt->execute([
            ':title'   => $title,
            ':slug'    => $slug,
            ':excerpt' => $excerpt,
            ':content' => $content,
            ':image'   => $imageFilename,
            ':id'      => $postId,
        ]);

        // Set flash message and redirect to dashboard
        $_SESSION['flash_message'] = 'Post "' . $title . '" updated successfully!';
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
    <title>Edit Post — <?= e(SITE_NAME) ?></title>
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
                <h1>Edit Post</h1>

                <!-- Display validation errors -->
                <?php if (!empty($errors)): ?>
                    <div class="flash-message error">
                        <?php foreach ($errors as $error): ?>
                            <p><?= e($error) ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Use POST for the form, pass the ID as a hidden field for reference -->
                <form method="post" action="<?= BASE_PATH ?>admin/edit.php?id=<?= (int) $post['id'] ?>" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="title">Title *</label>
                        <input
                            type="text"
                            id="title"
                            name="title"
                            value="<?= e($_POST['title'] ?? $post['title']) ?>"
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
                            value="<?= e($_POST['slug'] ?? $post['slug']) ?>"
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
                        ><?= e($_POST['excerpt'] ?? $post['excerpt']) ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="image">Featured Image</label>
                        <?php if (!empty($post['image'])): ?>
                            <div class="current-image-preview">
                                <img
                                    src="<?= e(image_url($post['image'])) ?>"
                                    alt="Current featured image"
                                    style="max-width: 160px; max-height: 100px;"
                                >
                            </div>
                            <label class="remove-image-label">
                                <input type="checkbox" name="remove_image" value="1">
                                Remove current image
                            </label>
                        <?php endif; ?>
                        <input
                            type="file"
                            id="image"
                            name="image"
                            accept="image/jpeg,image/png,image/gif,image/webp"
                        >
                        <small style="color: #6b7280; display: block; margin-top: 4px;">Allowed: JPG, PNG, GIF, WebP. Max size: 5MB. Uploading a new image replaces the current one.</small>
                    </div>

                    <div class="form-group">
                        <label for="content">Content *</label>
                        <textarea
                            id="content"
                            name="content"
                            class="content-textarea"
                            required
                            placeholder="Write your post content here. HTML is allowed."
                        ><?= e($_POST['content'] ?? $post['content']) ?></textarea>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Update Post</button>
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