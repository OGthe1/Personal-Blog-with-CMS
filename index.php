<?php
// ============================================================
// index.php - Blog Homepage
// ============================================================
// Displays all published posts in reverse chronological order.
// Includes a search bar that filters posts by title or content.
// ============================================================

require_once __DIR__ . '/config.php';

// --- Handle Search Query ---
// The search term is passed via GET parameter 'q'.
// We use a prepared statement to safely search title and content.
$searchTerm = isset($_GET['q']) ? trim($_GET['q']) : '';

if ($searchTerm !== '') {
    // Use LIKE with wildcards for partial matching
    // Note: PDO with emulated prepares off requires unique named placeholders
    $stmt = $pdo->prepare("
        SELECT id, title, slug, excerpt, image, created_at
        FROM posts
        WHERE title LIKE :term1 OR content LIKE :term2
        ORDER BY created_at DESC
    ");
    $stmt->execute([
        ':term1' => '%' . $searchTerm . '%',
        ':term2' => '%' . $searchTerm . '%',
    ]);
} else {
    // No search — fetch all posts ordered by date descending
    $stmt = $pdo->query("
        SELECT id, title, slug, excerpt, image, created_at
        FROM posts
        ORDER BY created_at DESC
    ");
}

$posts = $stmt->fetchAll();

// --- Determine page heading ---
$pageHeading = ($searchTerm !== '')
    ? 'Search Results for "' . e($searchTerm) . '"'
    : 'Latest Posts';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(SITE_NAME) ?> — Home</title>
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

            <h1 class="page-title"><?= e($pageHeading) ?></h1>

            <!-- Search Form -->
            <form class="search-form" method="get" action="<?= BASE_PATH ?>index.php">
                <input
                    type="text"
                    name="q"
                    placeholder="Search posts..."
                    value="<?= e($searchTerm) ?>"
                    aria-label="Search posts"
                >
                <button type="submit">Search</button>
            </form>

            <?php if (count($posts) > 0): ?>
                <?php foreach ($posts as $post): ?>
                    <article class="post-card">
                        <?php if (!empty($post['image'])): ?>
                            <div class="post-card-image">
                                <a href="<?= BASE_PATH ?>blog/<?= e($post['slug']) ?>">
                                    <img
                                        src="<?= e(image_url($post['image'])) ?>"
                                        alt="<?= e($post['title']) ?>"
                                    >
                                </a>
                            </div>
                        <?php endif; ?>
                        <div class="post-card-body">
                            <h2>
                                <a href="<?= BASE_PATH ?>blog/<?= e($post['slug']) ?>">
                                    <?= e($post['title']) ?>
                                </a>
                            </h2>
                            <div class="post-date">
                                <?= date('F j, Y', strtotime($post['created_at'])) ?>
                            </div>
                            <?php if (!empty($post['excerpt'])): ?>
                                <p class="post-excerpt"><?= e($post['excerpt']) ?></p>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-posts">
                    <?php if ($searchTerm !== ''): ?>
                        <p>No posts found matching your search. Try a different keyword.</p>
                    <?php else: ?>
                        <p>No blog posts yet. Check back soon!</p>
                    <?php endif; ?>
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