<?php
/**
 * KostReficy - Logout
 * Handle user logout
 */

session_start();

// Clear all session variables
$_SESSION = array();

// Destroy the session cookie
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time()-3600, '/');
}

// Delete remember me cookies
if (isset($_COOKIE['user_id'])) {
    setcookie('user_id', '', time()-3600, '/');
}
if (isset($_COOKIE['pemilik_id'])) {
    setcookie('pemilik_id', '', time()-3600, '/');
}

// Destroy the session
session_destroy();

// Redirect to login page
header("Location: login.php");
exit();
?>