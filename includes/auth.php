<?php
/**
 * KostReficy - Authentication Middleware
 * File: includes/auth.php
 * Protect pages from unauthorized access
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Check if user is logged in
 * @return bool
 */
function is_logged_in() {
    return isset($_SESSION['user_id']) || isset($_SESSION['pemilik_id']);
}

/**
 * Check if user is a regular user (penyewa)
 * @return bool
 */
function is_user() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'user';
}

/**
 * Check if user is owner (pemilik)
 * @return bool
 */
function is_pemilik() {
    return isset($_SESSION['pemilik_id']) && isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'pemilik';
}

/**
 * Get logged in user ID
 * @return int|null
 */
function get_user_id() {
    if (is_user()) {
        return $_SESSION['user_id'];
    } elseif (is_pemilik()) {
        return $_SESSION['pemilik_id'];
    }
    return null;
}

/**
 * Get logged in user name
 * @return string|null
 */
function get_user_name() {
    return $_SESSION['user_name'] ?? null;
}

/**
 * Get user type
 * @return string|null (user/pemilik)
 */
function get_user_type() {
    return $_SESSION['user_type'] ?? null;
}

/**
 * Require login - redirect to login if not authenticated
 * @param string $redirect_back Current page URL to return after login
 */
function require_login($redirect_back = null) {
    if (!is_logged_in()) {
        // Store current URL for redirect after login
        if ($redirect_back === null) {
            $redirect_back = $_SERVER['REQUEST_URI'];
        }
        $_SESSION['redirect_after_login'] = $redirect_back;
        
        // Show alert and redirect
        $_SESSION['error_message'] = 'Silakan login terlebih dahulu untuk mengakses halaman ini.';
        header('Location: login.php');
        exit();
    }
}

/**
 * Require user role (not pemilik)
 */
function require_user() {
    require_login();
    if (!is_user()) {
        $_SESSION['error_message'] = 'Halaman ini hanya untuk penyewa kost.';
        header('Location: index.html');
        exit();
    }
}

/**
 * Require pemilik role (not regular user)
 */
function require_pemilik() {
    require_login();
    if (!is_pemilik()) {
        $_SESSION['error_message'] = 'Halaman ini hanya untuk pemilik kost.';
        header('Location: index.html');
        exit();
    }
}

/**
 * Logout user
 */
function logout_user() {
    // Unset all session variables
    $_SESSION = array();
    
    // Destroy the session cookie
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time()-3600, '/');
    }
    
    // Destroy the session
    session_destroy();
    
    // Redirect to home
    header('Location: index.html');
    exit();
}

/**
 * Set user session after successful login
 * @param int $user_id
 * @param string $user_name
 * @param string $user_type (user/pemilik)
 * @param array $additional_data
 */
function set_user_session($user_id, $user_name, $user_type, $additional_data = []) {
    // Regenerate session ID for security
    session_regenerate_id(true);
    
    // Set basic session data
    if ($user_type === 'user') {
        $_SESSION['user_id'] = $user_id;
    } else {
        $_SESSION['pemilik_id'] = $user_id;
    }
    
    $_SESSION['user_name'] = $user_name;
    $_SESSION['user_type'] = $user_type;
    $_SESSION['login_time'] = time();
    
    // Set additional data
    foreach ($additional_data as $key => $value) {
        $_SESSION[$key] = $value;
    }
}

/**
 * Display flash message (error/success)
 * @param string $type (error/success/warning/info)
 * @return string HTML
 */
function display_flash_message($type = 'error') {
    $messages = [
        'error' => $_SESSION['error_message'] ?? null,
        'success' => $_SESSION['success_message'] ?? null,
        'warning' => $_SESSION['warning_message'] ?? null,
        'info' => $_SESSION['info_message'] ?? null,
    ];
    
    $message = $messages[$type];
    
    if ($message) {
        // Clear the message
        unset($_SESSION[$type . '_message']);
        
        // Color scheme
        $colors = [
            'error' => ['bg' => '#fee', 'border' => '#f88', 'text' => '#c33'],
            'success' => ['bg' => '#dfd', 'border' => '#8d8', 'text' => '#373'],
            'warning' => ['bg' => '#ffe', 'border' => '#fb8', 'text' => '#963'],
            'info' => ['bg' => '#def', 'border' => '#8bf', 'text' => '#369'],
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
        ">
            ' . htmlspecialchars($message) . '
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

/**
 * Check session timeout (auto logout after 2 hours of inactivity)
 * @param int $timeout_minutes Default 120 minutes (2 hours)
 */
function check_session_timeout($timeout_minutes = 120) {
    if (is_logged_in()) {
        $last_activity = $_SESSION['last_activity'] ?? $_SESSION['login_time'] ?? time();
        
        if (time() - $last_activity > ($timeout_minutes * 60)) {
            logout_user();
        }
        
        $_SESSION['last_activity'] = time();
    }
}

// Auto-check session timeout on every page load
check_session_timeout();
?>