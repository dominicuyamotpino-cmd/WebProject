<?php
session_start();

// Remove the session data and the session cookie itself, so the browser does
// not keep sending a session ID that no longer exists server-side.
$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

session_destroy();

header("Location: login.php");
exit();