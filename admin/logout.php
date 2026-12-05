<?php
/**
 * Admin Logout Handler
 *
 * Goes through connect.php so the session is opened and torn down with the
 * same hardened cookie settings (HttpOnly, SameSite, strict mode), and so the
 * usual security headers are sent with the redirect.
 */
include '../includes/connect.php';

$sessionName = session_name();
$cookieParams = session_get_cookie_params();

session_unset();
session_destroy();

// Clear the session cookie
if (ini_get("session.use_cookies")) {
    setcookie($sessionName, '', [
        'expires'  => time() - 42000,
        'path'     => $cookieParams["path"],
        'domain'   => $cookieParams["domain"],
        'secure'   => $cookieParams["secure"],
        'httponly' => $cookieParams["httponly"],
        'samesite' => $cookieParams["samesite"] ?? '',
    ]);
}

header("location: sign-in.php");
exit;
