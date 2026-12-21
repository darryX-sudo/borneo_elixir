<?php
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function clear_auth_session(): void {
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
}

function require_admin(PDO $pdo, bool $json = false): array {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');

    $redirectTarget = urlencode(basename($_SERVER['SCRIPT_NAME'] ?? 'admin.php'));

    // 1. Must be logged in
    if (empty($_SESSION['user_id'])) {
        if ($json) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'message' => 'Authentication required.',
            ]);
        } else {
            header('Location: login.php?redirect=' . $redirectTarget);
        }
        exit;
    }

    // 2. Re-verify role & active status from the database
    $stmt = $pdo->prepare("
        SELECT user_id, role, is_active
        FROM user
        WHERE user_id = :user_id
        LIMIT 1
    ");
    $stmt->execute([':user_id' => (int)$_SESSION['user_id']]);
    $currentUser = $stmt->fetch();

    if (!$currentUser || (int)$currentUser['is_active'] !== 1) {
        clear_auth_session();
        if ($json) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'message' => 'Account is inactive or no longer exists.',
            ]);
        } else {
            header('Location: login.php?error=inactive');
        }
        exit;
    }

    // Keep session role synced with DB in case the user was demoted
    $_SESSION['role'] = $currentUser['role'];

    if (strtolower(trim((string)$currentUser['role'])) !== 'admin') {
        http_response_code(403);
        if ($json) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'message' => 'Access denied. Administrators only.',
            ]);
        } else {
            echo 'Access denied. Administrators only. <a href="index.php">Return home</a>';
        }
        exit;
    }

    return $currentUser;
}