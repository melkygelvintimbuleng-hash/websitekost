<?php
/**
 * KostReficy - Configuration File
 * Database Connection & Global Settings
 */

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// =============================================
// DATABASE CONFIGURATION
// =============================================
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');          // Kosongkan jika tidak ada password
define('DB_NAME', 'kostreficy');
define('DB_CHARSET', 'utf8mb4');

// =============================================
// SITE CONFIGURATION
// =============================================
define('SITE_NAME', 'KostReficy');
define('SITE_URL', 'http://localhost/KostReficy');
define('SITE_EMAIL', 'info@kostreficy.com');

// =============================================
// PATH CONFIGURATION
// =============================================
define('BASE_PATH', dirname(__DIR__));
define('UPLOAD_PATH', BASE_PATH . '/images/');
define('UPLOAD_URL', SITE_URL . '/images/');

// =============================================
// UPLOAD LIMITS
// =============================================
define('MAX_FILE_SIZE', 5 * 1024 * 1024);  // 5MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/jpg', 'image/png']);

// =============================================
// PAGINATION
// =============================================
define('ITEMS_PER_PAGE', 9);

// =============================================
// UPLOAD LIMITS
// =============================================
define('MAX_FILE_SIZE', 5 * 1024 * 1024);  // 5MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/jpg', 'image/png']);

// =============================================
// PAGINATION
// =============================================
define('ITEMS_PER_PAGE', 9);

// =============================================
// DATABASE CONNECTION USING MYSQLI
// =============================================
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("❌ Koneksi database gagal: " . $conn->connect_error);
}

// Set charset
$conn->set_charset(DB_CHARSET);

// =============================================
// ERROR REPORTING (Development Mode)
// =============================================
// Set to E_ALL for development, 0 for production
error_reporting(E_ALL);
ini_set('display_errors', 1);

// =============================================
// TIMEZONE SETTING
// =============================================
date_default_timezone_set('Asia/Jakarta');

// =============================================
// HELPER FUNCTIONS
// =============================================

/**
 * Sanitize input data
 */
function clean_input($data) {
    global $conn;
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    $data = $conn->real_escape_string($data);
    return $data;
}

/**
 * Check if user is logged in
 */
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

/**
 * Check if pemilik is logged in
 */
function is_pemilik_logged_in() {
    return isset($_SESSION['pemilik_id']);
}

/**
 * Redirect to another page
 */
function redirect($url) {
    header("Location: " . $url);
    exit();
}

/**
 * Flash message system
 */
function set_flash($type, $message) {
    $_SESSION['flash_type'] = $type;
    $_SESSION['flash_message'] = $message;
}

function get_flash() {
    if (isset($_SESSION['flash_message'])) {
        $type = $_SESSION['flash_type'];
        $message = $_SESSION['flash_message'];
        unset($_SESSION['flash_type']);
        unset($_SESSION['flash_message']);
        return ['type' => $type, 'message' => $message];
    }
    return null;
}

/**
 * Format currency to Rupiah
 */
function rupiah($angka) {
    return "Rp " . number_format($angka, 0, ',', '.');
}

/**
 * Format date to Indonesian format
 */
function tanggal_indo($tanggal) {
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    
    $split = explode('-', date('Y-m-d', strtotime($tanggal)));
    return $split[2] . ' ' . $bulan[(int)$split[1]] . ' ' . $split[0];
}

/**
 * Time ago function
 */
function time_ago($datetime) {
    $timestamp = strtotime($datetime);
    $difference = time() - $timestamp;
    
    if ($difference < 60) {
        return $difference . ' detik yang lalu';
    } elseif ($difference < 3600) {
        return floor($difference / 60) . ' menit yang lalu';
    } elseif ($difference < 86400) {
        return floor($difference / 3600) . ' jam yang lalu';
    } elseif ($difference < 604800) {
        return floor($difference / 86400) . ' hari yang lalu';
    } else {
        return tanggal_indo($datetime);
    }
}

/**
 * Generate unique booking code
 */
function generate_booking_code() {
    return 'BK' . date('Ymd') . strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 6));
}

/**
 * Upload image file
 */
function upload_image($file, $folder = 'kamar') {
    $target_dir = UPLOAD_PATH . $folder . '/';
    
    // Create folder if not exists
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    // Check file size
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'message' => 'Ukuran file terlalu besar (max 5MB)'];
    }
    
    // Check file type
    $file_type = mime_content_type($file['tmp_name']);
    if (!in_array($file_type, ALLOWED_IMAGE_TYPES)) {
        return ['success' => false, 'message' => 'Tipe file tidak diizinkan (hanya JPG, JPEG, PNG)'];
    }
    
    // Generate unique filename
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $new_filename = uniqid('img_', true) . '.' . $file_extension;
    $target_file = $target_dir . $new_filename;
    
    // Upload file
    if (move_uploaded_file($file['tmp_name'], $target_file)) {
        return ['success' => true, 'filename' => $new_filename];
    }
    
    return ['success' => false, 'message' => 'Gagal mengupload file'];
}

/**
 * Delete image file
 */
function delete_image($filename, $folder = 'kamar') {
    $file_path = UPLOAD_PATH . $folder . '/' . $filename;
    if (file_exists($file_path) && $filename != 'default-room.jpg') {
        unlink($file_path);
        return true;
    }
    return false;
}

/**
 * Get user data
 */
function get_user_data($user_id) {
    global $conn;
    $stmt = $conn->prepare("SELECT * FROM users WHERE id_user = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

/**
 * Get pemilik data
 */
function get_pemilik_data($pemilik_id) {
    global $conn;
    $stmt = $conn->prepare("SELECT * FROM pemilik WHERE id_pemilik = ?");
    $stmt->bind_param("i", $pemilik_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

/**
 * Check if email exists
 */
function email_exists($email, $table = 'users') {
    global $conn;
    $stmt = $conn->prepare("SELECT id_user FROM $table WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->num_rows > 0;
}

/**
 * Validate email format
 */
function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Generate random password
 */
function generate_password($length = 8) {
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $password = '';
    for ($i = 0; $i < $length; $i++) {
        $password .= $chars[rand(0, strlen($chars) - 1)];
    }
    return $password;
}

/**
 * Send email (Simple mail function)
 */
function send_email($to, $subject, $message) {
    $headers = "From: " . SITE_EMAIL . "\r\n";
    $headers .= "Reply-To: " . SITE_EMAIL . "\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    
    return mail($to, $subject, $message, $headers);
}

/**
 * Get kamar by ID
 */
function get_kamar($id_kamar) {
    global $conn;
    $stmt = $conn->prepare("
        SELECT k.*, p.nama as nama_pemilik, p.telepon as telepon_pemilik, 
               p.whatsapp, p.email as email_pemilik
        FROM kamar k
        JOIN pemilik p ON k.id_pemilik = p.id_pemilik
        WHERE k.id_kamar = ?
    ");
    $stmt->bind_param("i", $id_kamar);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

/**
 * Update kamar views
 */
function update_kamar_views($id_kamar) {
    global $conn;
    $stmt = $conn->prepare("UPDATE kamar SET views = views + 1 WHERE id_kamar = ?");
    $stmt->bind_param("i", $id_kamar);
    return $stmt->execute();
}

// =============================================
// SECURITY FUNCTIONS
// =============================================

/**
 * Prevent SQL Injection using prepared statements
 * Always use prepared statements when querying database
 */

/**
 * Prevent XSS
 */
function xss_clean($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

/**
 * Generate CSRF Token
 */
function generate_csrf_token() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF Token
 */
function verify_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// =============================================
// AUTO LOGOUT AFTER 30 MINUTES INACTIVE
// =============================================
$inactive_timeout = 1800; // 30 minutes

if (isset($_SESSION['last_activity'])) {
    $elapsed_time = time() - $_SESSION['last_activity'];
    
    if ($elapsed_time > $inactive_timeout) {
        session_unset();
        session_destroy();
        redirect('login.php?timeout=1');
    }
}

$_SESSION['last_activity'] = time();

// =============================================
// DEBUG MODE (Set to false in production)
// =============================================
define('DEBUG_MODE', true);

if (DEBUG_MODE) {
    // Show all errors in development
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    // Hide errors in production
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', BASE_PATH . '/logs/error.log');
}

// =============================================
// SUCCESS MESSAGE
// =============================================
if (DEBUG_MODE && $conn->ping()) {
    // Connection successful
    // echo "✅ Database connected successfully!";
}
?>