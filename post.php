<?php
// ============================================================
// post.php - Single Blog Post View
// ============================================================
// Captures the 'slug' parameter from the clean URL (via .htaccess
// rewrite: /blog/some-slug -> post.php?slug=some-slug).
// Queries the database for the matching post using a prepared
// statement. If found, displays the full content. If not found,
// shows a friendly 404 message.
// ============================================================

require_once __DIR__ . '/config.php';

// --- Capture and validate the slug ---
// The slug comes from the URL query string after .htaccess rewrites
// /blog/some-slug to post.php?slug=some-slug
$slug = isset($_GET['slug']) ? trim($_GET['slug']) : '';

// If no slug provided, show 404
if ($slug === '') {
    $notFound = true;
} else {
    // --- Query for the post using a prepared statement ---
    // Using a named placeholder :slug prevents SQL injection
    $stmt = $pdo->prepare("
        SELECT id, title, slug, content, image, created_at
        FROM posts
        WHERE slug = :slug
        LIMIT 1
    ");
    $stmt->execute([':slug' => $slug]);
    $post = $stmt->fetch();

    $notFound = ($post === false);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        <?php if ($notFound): ?>
            Page Not Found — <?= e(SITE_NAME) ?>
        <?php else: ?>
            <?= e($post['title']) ?> — <?= e(SITE_NAME) ?>
        <?php endif; ?>
    </title>
    <link rel="stylesheet" href="<?= BASE_PATH ?>style.css">
</head>
<body>

    <!-- Site Header -->
    <header class="site-header">
        <div class="container">
            <a href="<?= BASE_PATH ?>" class="logo"><?= e(SITE_NAME) ?></a>
            <nav>
                <a href="<?= BASE_PATH ?>">Home</a>
                <a href="<?= BASE_PATH ?>login.php">Admin</a>
            </nav>
        </div>
    </header>

    <!-- Main Content -->
    <main>
        <div class="container">

            <?php if ($notFound): ?>
                <!-- 404 - Post Not Found -->
                <div class="error-message">
                    <h1>404</h1>
                    <p>Sorry, the page you are looking for could not be found.</p>
                    <p><a href="<?= BASE_PATH ?>">&larr; Back to Home</a></p>
                </div>
            <?php else: ?>
                <!-- Display the full post -->
                <article class="single-post">
                    <h1><?= e($post['title']) ?></h1>
                    <div class="post-date">
                        Published on <?= date('F j, Y', strtotime($post['created_at'])) ?>
                    </div>

                    <?php if (!empty($post['image'])): ?>
                        <div class="post-featured-image">
                            <img
                                src="<?= e(image_url($post['image'])) ?>"
                                alt="<?= e($post['title']) ?>"
                            >
                        </div>
                    <?php endif; ?>

                    <div class="post-content">
                        <!-- Content may contain HTML (e.g. from a rich text editor).
                             We output it raw but trust the admin who wrote it.
                             If you want to allow only safe HTML, use a library like HTMLPurifier.
                             For this procedural blog, we assume the admin is trusted. -->
                        <?= $post['content'] ?>
                    </div>
                    <p style="margin-top: 24px;">
                        <a href="<?= BASE_PATH ?>">&larr; Back to all posts</a>
                    </p>
                </article>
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