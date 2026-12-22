<?php
// Created by Leong Wei Jie (104744)
// Fixed with the help of Gemini

// Start an existing session in order to access and destroy it
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

//Clear all $_SESSION memory variables 
$_SESSION = [];

//Completely destroy the session cookie in the client's browser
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

// Accessing session storage files on the server side
session_destroy();

// If the logout request originates from the frontend (via Fetch/AJAX), return a JSON response.
$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
    && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

$acceptsJson = isset($_SERVER['HTTP_ACCEPT'])
    && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false;

if ($isAjax || $acceptsJson) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success'  => true,
        'message'  => 'Logged out successfully.',
        'redirect' => 'login.php'
    ]);
    exit;
}

//Accessing via a standard link: redirects directly to the login page or the home page
header('Location: login.php?logged_out=1');
exit;
