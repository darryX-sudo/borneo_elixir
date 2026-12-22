<?php
// Created by Leong Wei Jie (104744)
// Fixed with the help of Gemini

// Enable secure session settings
session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
]);

require_once 'db_connect.php';

//If the user is already logged in, redirect them based on their role; no need to log in again.
if (isset($_SESSION['user_id'], $_SESSION['role'])) {
    if ($_SESSION['role'] === 'admin') {
        header('Location: admin.php');
    } else {
        header('Location: index.php');
    }
    exit;
}

//Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$errorMessage = '';
$emailValue = '';

// Whitelist of in-site pages allowed as redirect targets after login
$allowedRedirects = ['index.php', 'cart.php', 'checkout.php', 'product.php'];
$redirectParam = $_GET['redirect'] ?? $_POST['redirect'] ?? '';
$safeRedirect = in_array($redirectParam, $allowedRedirects, true) ? $redirectParam : '';

// Handle POST submission of the login form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    $emailValue = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    // Validating the CSRF Token
    if (!hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        $errorMessage = 'Invalid security token. Please refresh the page and try again.';
    }
    // Server-Side Input Format Validation
    elseif ($emailValue === '' || $password === '') {
        $errorMessage = 'Please enter both email and password.';
    } elseif (!filter_var($emailValue, FILTER_VALIDATE_EMAIL) || strlen($emailValue) > 100) {
        $errorMessage = 'Please enter a valid email address.';
    } else {
        try {
            // Preprocess the user query
            $stmt = $pdo->prepare('
                SELECT user_id, role, full_name, email, password_hash, is_active
                FROM user
                WHERE email = :email
                LIMIT 1
            ');
            $stmt->execute([':email' => $emailValue]);
            $user = $stmt->fetch();

            //Verify password hash
            if ($user && password_verify($password, $user['password_hash'])) {
              if ((int)$user['is_active'] !== 1) {
                    $errorMessage = 'Your account has been deactivated. Please contact the administrator.';
                } else 
                // Regenerate Session ID
                session_regenerate_id(true);

                $_SESSION['user_id']   = (int)$user['user_id'];
                $_SESSION['role']      = $user['role'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['email']     = $user['email'];

                // refresh CSRF Token
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                //Route based on role
                if ($user['role'] === 'admin') {
                    header('Location: admin.php');
                } else {
                    $target = $safeRedirect !== '' ? $safeRedirect : 'index.php';
                    header('Location: ' . $target);
                }
                exit;
            } else {
                $errorMessage = 'Invalid email or password.';
            }
        } catch (PDOException $e) {
            error_log('Login error: ' . $e->getMessage());
            $errorMessage = 'System error occurred. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Login — Borneo Elixir</title>
  <link rel="stylesheet" href="css/style.css" />
  <link rel="stylesheet" href="css/storefront.css" />
</head>
<body>
  <header class="site-header">
    <div class="container header-inner">
      <a href="index.php" class="brand">
        <span class="brand-name">BORNEO ELIXIR</span>
        <span class="brand-tagline">Luxury Perfumery &amp; Artisanal Heritage</span>
      </a>
      <nav class="primary-nav" id="primaryNav">
        <a href="index.php">Marketplace</a>
        <a href="cart.php">Cart (<span id="cartCount">0</span>)</a>
        <a href="register.php">Register</a>
      </nav>
    </div>
  </header>

  <main class="container" style="padding: 2rem 0; max-width: 400px;">
    <h1>Log In</h1>

    <?php if (isset($_GET['registered']) && $_GET['registered'] === '1'): ?>
      <p id="statusMessage" class="status-message" aria-live="polite" style="color: #4ade80;">
        Registration successful! Please log in.
      </p>
    <?php elseif (isset($_GET['logged_out']) && $_GET['logged_out'] === '1'): ?>
      <p id="statusMessage" class="status-message" aria-live="polite" style="color: #4ade80;">
        You have been logged out safely.
      </p>
    <?php elseif ($errorMessage !== ''): ?>
      <p id="statusMessage" class="status-message" aria-live="polite" style="color: #f87171;">
        <?php echo htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'); ?>
      </p>
    <?php else: ?>
      <p id="statusMessage" class="status-message" aria-live="polite"></p>
    <?php endif; ?>

    <form id="loginForm" method="POST" action="login.php<?php echo $safeRedirect !== '' ? '?redirect=' . urlencode($safeRedirect) : ''; ?>" novalidate style="background: var(--bg-surface); padding: 1.5rem; border-radius: var(--radius); border: 1px solid var(--border);">
      <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>" />
      <?php if ($safeRedirect !== ''): ?>
        <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($safeRedirect, ENT_QUOTES, 'UTF-8'); ?>" />
      <?php endif; ?>

      <div class="form-group">
        <label for="loginEmail">Email</label>
        <input
          type="email"
          id="loginEmail"
          name="email"
          placeholder="aminah@example.com"
          value="<?php echo htmlspecialchars($emailValue, ENT_QUOTES, 'UTF-8'); ?>"
          required
        />
        <span class="error-message" id="loginEmailError"></span>
      </div>

      <div class="form-group">
        <label for="loginPassword">Password</label>
        <input type="password" id="loginPassword" name="password" required />
        <span class="error-message" id="loginPasswordError"></span>
      </div>

      <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 1rem;">Log In</button>
      <p style="text-align: center; margin-top: 1rem; font-size: 0.9rem;">
        Don't have an account? <a href="register.php" style="color: var(--accent);">Register here</a>
      </p>
    </form>
  </main>

  <script src="js/cart.js" defer></script>
  <script src="js/validation.js" defer></script>
  <script>
    document.addEventListener("DOMContentLoaded", () => {
      const logForm = document.getElementById("loginForm");
      const emailInput = document.getElementById("loginEmail");
      const pwInput = document.getElementById("loginPassword");
      const emailErr = document.getElementById("loginEmailError");
      const pwErr = document.getElementById("loginPasswordError");

      const checkEmail = bindFieldValidation(emailInput, Validators.email, emailErr);

      logForm.addEventListener("submit", (e) => {
        let valid = true;
        if (!checkEmail()) valid = false;

        if (!pwInput.value) {
          pwErr.textContent = "Password is required.";
          pwInput.style.borderColor = "#f87171";
          valid = false;
        } else {
          pwErr.textContent = "";
          pwInput.style.borderColor = "var(--border)";
        }

        if (!valid) {
          e.preventDefault(); // Only prevent submission if the frontend format is incorrect; if it is correct, proceed with the submission to PHP as usual.
        }
      });
    });
  </script>
</body>
</html>
