<?php
// ============================================================
// config.php - Core Configuration & Global Helpers
// ============================================================
// This file is included at the top of every PHP page.
// It establishes the PDO database connection, starts a secure
// session, and defines reusable helper functions.
// ============================================================

// --- 1. DATABASE CONFIGURATION ---
// Adjust these values to match your XAMPP/MySQL setup.
define('DB_HOST', 'localhost');       // MySQL server (usually localhost)
define('DB_NAME', 'personal_blog');   // Database name
define('DB_USER', 'root');            // MySQL username (default in XAMPP)
define('DB_PASS', '');                // MySQL password (blank in XAMPP by default)
define('DB_CHARSET', 'utf8mb4');

// --- 2. SITE CONFIGURATION ---
define('SITE_NAME', 'My Personal Blog');
define('SITE_URL', 'http://localhost/CodeStuff/php/Personal%20Blog%20with%20CMS');
define('BASE_PATH', '/CodeStuff/php/Personal%20Blog%20with%20CMS/');

// --- 3. IMAGE UPLOAD CONFIGURATION ---
define('UPLOAD_DIR', __DIR__ . '/uploads');
define('UPLOAD_URL', 'uploads');
define('ALLOWED_IMAGE_TYPES', serialize(['image/jpeg', 'image/png', 'image/gif', 'image/webp']));
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB

// --- 4. START SECURE SESSION ---
ini_set('session.use_only_cookies', 1);
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_httponly', 1);
// ini_set('session.cookie_secure', 1); // Uncomment if using HTTPS

session_start();

// --- 5. ESTABLISH PDO DATABASE CONNECTION ---
try {
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    die('Database connection failed. Please check your configuration.');
}

// --- 6. GLOBAL HELPER FUNCTIONS ---

/**
 * sanitize_input()
 * Light sanitization for raw input strings.
 * Always use prepared statements for database queries.
 */
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * e()
 * Shortcut for htmlspecialchars() to prevent XSS in output.
 */
function e($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * slugify()
 * Converts a string to a URL-safe slug.
 */
function slugify($text) {
    $text = mb_strtolower($text, 'UTF-8');
    $text = preg_replace('/[\s_\-]+/', '-', $text);
    $text = preg_replace('/[^a-z0-9\-]/', '', $text);
    $text = preg_replace('/-+/', '-', $text);
    $text = trim($text, '-');
    return $text;
}

/**
 * is_logged_in()
 * Checks if the current admin session is active.
 */
function is_logged_in() {
    return isset($_SESSION['user_id']) && isset($_SESSION['username']);
}

/**
 * upload_image()
 * Validates and saves an uploaded image file to the uploads directory.
 * Returns the unique filename on success, or false on failure.
 *
 * @param array $file  The $_FILES['image'] array
 * @return string|false
 */
function upload_image($file) {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return false;
    }

    // Validate file size
    if ($file['size'] > MAX_FILE_SIZE) {
        return false;
    }

    // Validate MIME type using finfo (checks actual file content, not extension)
    $allowedTypes = unserialize(ALLOWED_IMAGE_TYPES);
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mimeType, $allowedTypes)) {
        return false;
    }

    // Generate a unique filename to prevent overwriting
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $safeExtension = strtolower(preg_replace('/[^a-z0-9]/', '', $extension));
    $uniqueName = uniqid('img_', true) . '.' . $safeExtension;

    // Ensure upload directory exists
    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }

    $destination = UPLOAD_DIR . '/' . $uniqueName;

    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return $uniqueName;
    }

    return false;
}

/**
 * delete_image()
 * Removes an uploaded image file from the filesystem.
 */
function delete_image($filename) {
    if (empty($filename)) {
        return true;
    }
    $path = UPLOAD_DIR . '/' . basename($filename);
    if (file_exists($path)) {
        return unlink($path);
    }
    return true;
}

/**
 * image_url()
 * Returns the public URL path for a given image filename.
 */
function image_url($filename) {
    if (empty($filename)) {
        return '';
    }
    return BASE_PATH . UPLOAD_URL . '/' . basename($filename);
}

/**
 * redirect()
 * Safely redirects the browser to a given URL and exits.
 */
function redirect($url) {
    header('Location: ' . $url);
    exit;
}