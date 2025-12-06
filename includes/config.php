<?php
/**
 * KostReficy - Configuration File
 * Enhanced with Authentication System & Facility Icons
 */

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'kostreficy');
define('DB_CHARSET', 'utf8mb4');

// Site Configuration
define('SITE_NAME', 'KostReficy');
define('SITE_URL', 'http://localhost/kostreficy');
define('SITE_EMAIL', 'info@kostreficy.com');

// Database Connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die("Koneksi database gagal: " . $conn->connect_error);
}

$conn->set_charset(DB_CHARSET);

// Error Reporting (Development Mode)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Timezone
date_default_timezone_set('Asia/Jakarta');

// ============================================================================
// HELPER FUNCTIONS (Original)
// ============================================================================

function clean_input($data) {
    global $conn;
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    $data = $conn->real_escape_string($data);
    return $data;
}

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function is_pemilik_logged_in() {
    return isset($_SESSION['pemilik_id']);
}

function redirect($url) {
    header("Location: " . $url);
    exit();
}

function rupiah($angka) {
    return "Rp " . number_format($angka, 0, ',', '.');
}

function tanggal_indo($tanggal) {
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $split = explode('-', date('Y-m-d', strtotime($tanggal)));
    return $split[2] . ' ' . $bulan[(int)$split[1]] . ' ' . $split[0];
}

function generate_booking_code() {
    return 'BK' . date('Ymd') . strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 6));
}

function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// ============================================================================
// AUTHENTICATION FUNCTIONS (Enhanced)
// ============================================================================

function is_anyone_logged_in() {
    return isset($_SESSION['user_id']) || isset($_SESSION['pemilik_id']);
}

function is_user() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'user';
}

function is_pemilik() {
    return isset($_SESSION['pemilik_id']) && isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'pemilik';
}

function get_user_id() {
    if (is_user()) {
        return $_SESSION['user_id'];
    } elseif (is_pemilik()) {
        return $_SESSION['pemilik_id'];
    }
    return null;
}

function get_user_name() {
    return $_SESSION['user_name'] ?? 'Guest';
}

function get_user_type() {
    return $_SESSION['user_type'] ?? null;
}

function get_user_email() {
    return $_SESSION['user_email'] ?? null;
}

function require_login($redirect_back = null) {
    if (!is_anyone_logged_in()) {
        if ($redirect_back === null) {
            $redirect_back = $_SERVER['REQUEST_URI'];
        }
        $_SESSION['redirect_after_login'] = $redirect_back;
        $_SESSION['error_message'] = 'Silakan login terlebih dahulu untuk mengakses halaman ini.';
        header('Location: ' . SITE_URL . '/login.php');
        exit();
    }
}

function require_user() {
    require_login();
    if (!is_user()) {
        $_SESSION['error_message'] = 'Halaman ini hanya untuk penyewa kost.';
        header('Location: ' . SITE_URL . '/index.html');
        exit();
    }
}

function require_pemilik() {
    require_login();
    if (!is_pemilik()) {
        $_SESSION['error_message'] = 'Halaman ini hanya untuk pemilik kost.';
        header('Location: ' . SITE_URL . '/index.html');
        exit();
    }
}

function set_user_session($user_id, $user_name, $user_email, $user_type, $additional_data = []) {
    session_regenerate_id(true);
    
    if ($user_type === 'user') {
        $_SESSION['user_id'] = $user_id;
    } else {
        $_SESSION['pemilik_id'] = $user_id;
    }
    
    $_SESSION['user_name'] = $user_name;
    $_SESSION['user_email'] = $user_email;
    $_SESSION['user_type'] = $user_type;
    $_SESSION['login_time'] = time();
    $_SESSION['last_activity'] = time();
    
    foreach ($additional_data as $key => $value) {
        $_SESSION[$key] = $value;
    }
}

function logout_user() {
    $_SESSION = array();
    
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time()-3600, '/');
    }
    
    session_destroy();
    header('Location: ' . SITE_URL . '/index.html');
    exit();
}

function display_flash_message($type = 'error') {
    $messages = [
        'error' => $_SESSION['error_message'] ?? null,
        'success' => $_SESSION['success_message'] ?? null,
        'warning' => $_SESSION['warning_message'] ?? null,
        'info' => $_SESSION['info_message'] ?? null,
    ];
    
    $message = $messages[$type];
    
    if ($message) {
        unset($_SESSION[$type . '_message']);
        
        $colors = [
            'error' => ['bg' => '#fee', 'border' => '#f88', 'text' => '#c33', 'icon' => '❌'],
            'success' => ['bg' => '#dfd', 'border' => '#8d8', 'text' => '#373', 'icon' => '✅'],
            'warning' => ['bg' => '#ffe', 'border' => '#fb8', 'text' => '#963', 'icon' => '⚠️'],
            'info' => ['bg' => '#def', 'border' => '#8bf', 'text' => '#369', 'icon' => 'ℹ️'],
        ];
        
        $color = $colors[$type];
        
        return '
        <div style="
            background: ' . $color['bg'] . ';
            border: 2px solid ' . $color['border'] . ';
            color: ' . $color['text'] . ';
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 500;
            animation: slideDown 0.3s ease;
            display: flex;
            align-items: center;
            gap: 10px;
        ">
            <span style="font-size: 1.2rem;">' . $color['icon'] . '</span>
            <span>' . htmlspecialchars($message) . '</span>
        </div>
        <style>
        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        </style>
        ';
    }
    
    return '';
}

function set_flash_message($message, $type = 'success') {
    $_SESSION[$type . '_message'] = $message;
}

function check_session_timeout($timeout_minutes = 120) {
    if (is_anyone_logged_in()) {
        $last_activity = $_SESSION['last_activity'] ?? $_SESSION['login_time'] ?? time();
        
        if (time() - $last_activity > ($timeout_minutes * 60)) {
            logout_user();
        }
        
        $_SESSION['last_activity'] = time();
    }
}

function redirect_with_message($url, $message = '', $type = 'success') {
    if ($message) {
        set_flash_message($message, $type);
    }
    header('Location: ' . $url);
    exit();
}

function upload_file($file, $target_dir = 'images/kamar/', $allowed_types = ['jpg', 'jpeg', 'png'], $max_size = 5242880) {
    $result = ['success' => false, 'filename' => '', 'error' => ''];
    
    if (!isset($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) {
        $result['error'] = 'File upload error';
        return $result;
    }
    
    $file_name = $file['name'];
    $file_size = $file['size'];
    $file_tmp = $file['tmp_name'];
    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
    
    if (!in_array($file_ext, $allowed_types)) {
        $result['error'] = 'Tipe file tidak diizinkan. Hanya: ' . implode(', ', $allowed_types);
        return $result;
    }
    
    if ($file_size > $max_size) {
        $result['error'] = 'File terlalu besar. Maksimal: ' . ($max_size / 1048576) . 'MB';
        return $result;
    }
    
    $new_filename = uniqid() . '_' . time() . '.' . $file_ext;
    $target_file = $target_dir . $new_filename;
    
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    if (move_uploaded_file($file_tmp, $target_file)) {
        $result['success'] = true;
        $result['filename'] = $new_filename;
    } else {
        $result['error'] = 'Gagal memindahkan file';
    }
    
    return $result;
}

function debug($var) {
    echo '<pre style="background: #f5f5f5; padding: 15px; border: 2px solid #ddd; border-radius: 8px; margin: 10px 0;">';
    print_r($var);
    echo '</pre>';
}

// ============================================================================
// FACILITY ICONS FUNCTION (NEW)
// ============================================================================

/**
 * Get facility icon emoji
 * @param string $facility_name
 * @return string emoji icon
 */
function get_facility_icon($facility_name) {
    $icons = [
        // Internet & Technology
        'WiFi' => '📶',
        'Wifi' => '📶',
        'WiFi Unlimited' => '📶',
        'Internet' => '🌐',
        
        // Cooling & Heating
        'AC' => '❄️',
        'Air Conditioner' => '❄️',
        'Kipas Angin' => '🌀',
        'Ventilasi' => '💨',
        
        // Bathroom
        'Kamar Mandi Dalam' => '🚿',
        'Kamar Mandi' => '🚿',
        'Shower' => '🚿',
        'Toilet' => '🚽',
        'Water Heater' => '♨️',
        'Pemanas Air' => '♨️',
        'Wastafel' => '🚰',
        
        // Furniture - Bedroom
        'Kasur' => '🛏️',
        'Kasur King' => '🛏️',
        'Kasur Queen' => '🛏️',
        'Spring Bed' => '🛏️',
        'Tempat Tidur' => '🛏️',
        'Bantal' => '🛌',
        'Selimut' => '🛌',
        
        // Furniture - Storage
        'Lemari' => '🚪',
        'Lemari Pakaian' => '👔',
        'Lemari Sliding' => '🚪',
        'Rak' => '📚',
        'Laci' => '🗄️',
        'Gantungan Baju' => '👗',
        
        // Furniture - Study/Work
        'Meja' => '🪑',
        'Meja Belajar' => '📚',
        'Meja Kerja' => '💼',
        'Meja Rias' => '💄',
        'Kursi' => '🪑',
        'Kursi Belajar' => '🪑',
        
        // Kitchen & Dining
        'Dapur' => '🍳',
        'Dapur Bersama' => '🍳',
        'Kompor' => '🔥',
        'Kulkas' => '🧊',
        'Refrigerator' => '🧊',
        'Dispenser' => '💧',
        'Microwave' => '📻',
        'Rice Cooker' => '🍚',
        'Peralatan Masak' => '🍴',
        'Piring' => '🍽️',
        
        // Living Area
        'Ruang Tamu' => '🛋️',
        'Sofa' => '🛋️',
        'TV' => '📺',
        'Smart TV' => '📺',
        'Televisi' => '📺',
        'TV Kabel' => '📡',
        
        // Outdoor
        'Balkon' => '🏙️',
        'Teras' => '🪴',
        'Rooftop' => '🏢',
        'Rooftop Garden' => '🌿',
        'Taman' => '🌳',
        
        // Parking
        'Parkir' => '🅿️',
        'Parkir Motor' => '🏍️',
        'Parkir Mobil' => '🚗',
        'Garasi' => '🚘',
        
        // Security
        'CCTV' => '📹',
        'Satpam' => '👮',
        'Security' => '🔒',
        'Kunci Pintu' => '🔐',
        'Pagar' => '🚧',
        
        // Services
        'Laundry' => '🧺',
        'Cuci Setrika' => '👔',
        'Cleaning Service' => '🧹',
        'Room Service' => '🛎️',
        
        // Sports & Recreation
        'Gym' => '💪',
        'Fitness' => '🏋️',
        'Kolam Renang' => '🏊',
        'Swimming Pool' => '🏊',
        'Jogging Track' => '🏃',
        
        // Additional Amenities
        'Listrik' => '⚡',
        'Token Listrik' => '🔌',
        'Air' => '💧',
        'PAM' => '💧',
        'Jemuran' => '👕',
        'Setrika' => '🔥',
        'Cermin' => '🪞',
        'Lampu Belajar' => '💡',
        'Stop Kontak' => '🔌',
        'Colokan' => '🔌',
        
        // Miscellaneous
        'Jendela' => '🪟',
        'Karpet' => '🧽',
        'Gordyn' => '🪟',
        'Tirai' => '🪟',
        'Lukisan' => '🖼️',
        'Tanaman Hias' => '🪴',
    ];
    
    return $icons[$facility_name] ?? '✨'; // Default: sparkles emoji
}

// Auto-check session timeout
check_session_timeout();
?>