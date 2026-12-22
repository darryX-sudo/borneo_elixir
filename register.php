<!--
Contributed By: Muhammad Marwan Hakim bin Abdul Malik (105252)
-->

<?php
session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
]);

require_once 'db_connect.php';

// Redirect already-logged-in users based on their role
if (isset($_SESSION['user_id'], $_SESSION['role'])) {
    if ($_SESSION['role'] === 'admin') {
        header('Location: admin.php');
    } else {
        header('Location: index.php');
    }
    exit;
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$malaysianStates = [
    'Johor',
    'Kedah',
    'Kelantan',
    'Melaka',
    'Negeri Sembilan',
    'Pahang',
    'Perak',
    'Perlis',
    'Pulau Pinang',
    'Sabah',
    'Sarawak',
    'Selangor',
    'Terengganu',
    'W.P. Kuala Lumpur',
    'W.P. Labuan',
    'W.P. Putrajaya'
];

$errors = [];
$statusMessage = '';
$statusType = '';

$values = [
    'fullName' => '',
    'email'    => '',
    'phone'    => '',
    'address'  => '',
    'postcode' => '',
    'city'     => '',
    'state'    => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';

    $values['fullName'] = trim($_POST['fullName'] ?? '');
    $values['email']    = strtolower(trim($_POST['email'] ?? ''));
    $values['phone']    = trim($_POST['phone'] ?? '');
    $values['address']  = trim($_POST['address'] ?? '');
    $values['postcode'] = trim($_POST['postcode'] ?? '');
    $values['city']     = trim($_POST['city'] ?? '');
    $values['state']    = trim($_POST['state'] ?? '');
    $password           = $_POST['password'] ?? '';
    $confirmPassword    = $_POST['confirmPassword'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        $statusMessage = 'Invalid security token. Please refresh the page and try again.';
        $statusType = 'error';
    } else {
        // Validate Full Name (3-100 chars)
        $nameLen = mb_strlen($values['fullName'], 'UTF-8');
        if ($nameLen < 3 || $nameLen > 100) {
            $errors['fullName'] = 'Full name must be between 3 and 100 characters.';
        }

        // Validate Email
        if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || strlen($values['email']) > 100) {
            $errors['email'] = 'Please enter a valid email address.';
        }

        // Validate Contact Number (8-15 chars)
        $cleanPhone = preg_replace('/[\s\-+]/', '', $values['phone']);
        if ($values['phone'] === '' || !ctype_digit($cleanPhone) || strlen($cleanPhone) < 8 || strlen($values['phone']) > 15) {
            $errors['phone'] = 'Please enter a valid contact number (8–15 characters).';
        }

        // Validate Delivery Address (10-200 chars)
        $addrLen = mb_strlen($values['address'], 'UTF-8');
        if ($addrLen < 10 || $addrLen > 200) {
            $errors['address'] = 'Delivery address must be between 10 and 200 characters.';
        }

        // Validate Postcode (5 digits)
        if (!preg_match('/^\d{5}$/', $values['postcode'])) {
            $errors['postcode'] = 'Postcode must be a 5-digit number.';
        }

        // Validate City
        if ($values['city'] === '' || mb_strlen($values['city'], 'UTF-8') > 100) {
            $errors['city'] = 'Please enter your city.';
        }

        // Validate State against SQL ENUM
        if (!in_array($values['state'], $malaysianStates, true)) {
            $errors['state'] = 'Please select a valid state.';
        }

        // Validate Password & Confirmation
        if (strlen($password) < 10) {
            $errors['password'] = 'Password must be at least 10 characters long.';
        }
        if ($confirmPassword === '' || $password !== $confirmPassword) {
            $errors['confirmPassword'] = 'Passwords do not match.';
        }

        // Check duplicate email in `user` table
        if (!isset($errors['email'])) {
            try {
                $checkStmt = $pdo->prepare('SELECT user_id FROM `user` WHERE email = :email LIMIT 1');
                $checkStmt->execute([':email' => $values['email']]);
                if ($checkStmt->fetch()) {
                    $errors['email'] = 'This email address is already registered.';
                }
            } catch (PDOException $e) {
                error_log('Register email check error: ' . $e->getMessage());
                $statusMessage = 'Unable to verify email right now. Please try again.';
                $statusType = 'error';
            }
        }

        // Insert new member account
        if (empty($errors) && $statusMessage === '') {
            try {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);

                $insertStmt = $pdo->prepare('
                    INSERT INTO `user` (
                        role, full_name, email, contact_number, address_line,
                        postcode, city, state, password_hash, is_active
                    ) VALUES (
                        :role, :full_name, :email, :contact_number, :address_line,
                        :postcode, :city, :state, :password_hash, :is_active
                    )
                ');

                $insertStmt->execute([
                    ':role'           => 'member',
                    ':full_name'      => $values['fullName'],
                    ':email'          => $values['email'],
                    ':contact_number' => $values['phone'],
                    ':address_line'   => $values['address'],
                    ':postcode'       => $values['postcode'],
                    ':city'           => $values['city'],
                    ':state'          => $values['state'],
                    ':password_hash'  => $passwordHash,
                    ':is_active'      => 1,
                ]);

                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                header('Location: login.php?registered=1');
                exit;
            } catch (PDOException $e) {
                error_log('Register insert error: ' . $e->getMessage());
                $statusMessage = 'Registration failed. Please check your details and try again.';
                $statusType = 'error';
            }
        } elseif (!empty($errors) && $statusMessage === '') {
            $statusMessage = 'Please fix the highlighted fields below.';
            $statusType = 'error';
        }
    }
}

$cartCount = 0;
if (!empty($_SESSION['user_id'])) {
    try {
        $cartStmt = $pdo->prepare('SELECT COALESCE(SUM(quantity), 0) FROM cart_item WHERE user_id = :user_id');
        $cartStmt->execute([':user_id' => (int)$_SESSION['user_id']]);
        $cartCount = (int)$cartStmt->fetchColumn();
    } catch (PDOException $e) {
        error_log('Register cart count error: ' . $e->getMessage());
    }
}

function h(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Register — Borneo Elixir</title>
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
        <a href="cart.php">Cart (<span id="cartCount"><?= (int)$cartCount ?></span>)</a>
        <a href="login.php">Login</a>
      </nav>
    </div>
  </header>

  <main class="container" style="padding: 2rem 0; max-width: 600px;">
    <h1>Create an Account</h1>
    <p id="statusMessage" class="status-message<?= $statusType ? ' ' . h($statusType) : '' ?>" aria-live="polite"><?= h($statusMessage) ?></p>

    <form id="registerForm" action="register.php" method="POST" novalidate style="background: var(--bg-surface); padding: 1.5rem; border-radius: var(--radius); border: 1px solid var(--border);">
      <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>" />

      <div class="form-group">
        <label for="fullName">Full Name</label>
        <input type="text" id="fullName" name="fullName" value="<?= h($values['fullName']) ?>" placeholder="Siti Aminah binti Ali" />
        <span class="error-message" id="fullNameError"><?= h($errors['fullName'] ?? '') ?></span>
      </div>
      <div class="form-group">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= h($values['email']) ?>" placeholder="aminah@example.com" />
        <span class="error-message" id="emailError"><?= h($errors['email'] ?? '') ?></span>
      </div>
      <div class="form-group">
        <label for="phone">Contact Number</label>
        <input type="tel" id="phone" name="phone" value="<?= h($values['phone']) ?>" placeholder="0128765432" />
        <span class="error-message" id="phoneError"><?= h($errors['phone'] ?? '') ?></span>
      </div>
      <div class="form-group">
        <label for="address">Delivery Address</label>
        <input type="text" id="address" name="address" value="<?= h($values['address']) ?>" placeholder="Lot 12, Jalan Muara Tuang" />
        <span class="error-message" id="addressError"><?= h($errors['address'] ?? '') ?></span>
      </div>
      <div class="form-group">
        <label for="postcode">Postcode</label>
        <input type="text" id="postcode" name="postcode" maxlength="5" value="<?= h($values['postcode']) ?>" placeholder="94300" />
        <span class="error-message" id="postcodeError"><?= h($errors['postcode'] ?? '') ?></span>
      </div>
      <div class="form-group">
        <label for="city">City</label>
        <input type="text" id="city" name="city" value="<?= h($values['city']) ?>" placeholder="Kota Samarahan" />
        <span class="error-message" id="cityError"><?= h($errors['city'] ?? '') ?></span>
      </div>
      <div class="form-group">
        <label for="state">State</label>
        <select id="state" name="state">
          <option value="">-- Select State --</option>
          <?php foreach ($malaysianStates as $st): ?>
            <option value="<?= h($st) ?>"<?= $values['state'] === $st ? ' selected' : '' ?>><?= h($st) ?></option>
          <?php endforeach; ?>
        </select>
        <span class="error-message" id="stateError"><?= h($errors['state'] ?? '') ?></span>
      </div>
      <div class="form-group">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" placeholder="Kraf@Sarawak2026" />
        <span class="error-message" id="passwordError"><?= h($errors['password'] ?? '') ?></span>
      </div>
      <div class="form-group">
        <label for="confirmPassword">Confirm Password</label>
        <input type="password" id="confirmPassword" name="confirmPassword" />
        <span class="error-message" id="confirmPasswordError"><?= h($errors['confirmPassword'] ?? '') ?></span>
      </div>

      <!-- Show Password Toggle -->
      <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1.5rem;">
        <input type="checkbox" id="showPasswordToggle" style="width: 16px; height: 16px; cursor: pointer; accent-color: var(--accent);" />
        <label for="showPasswordToggle" style="font-size: 0.9rem; color: var(--text-muted); cursor: pointer; margin: 0;">Show Passwords</label>
      </div>

      <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 1rem;">Register</button>
      <p style="text-align: center; margin-top: 1rem; font-size: 0.9rem;">
        Already have an account? <a href="login.php" style="color: var(--accent);">Log in here</a>
      </p>
    </form>
  </main>

  <script src="js/cart.js" defer></script>
  <script>
    (function () {
      const toggle = document.getElementById("showPasswordToggle");
      const pwd = document.getElementById("password");
      const confirmPwd = document.getElementById("confirmPassword");
      if (toggle && pwd && confirmPwd) {
        toggle.addEventListener("change", function () {
          const type = toggle.checked ? "text" : "password";
          pwd.type = type;
          confirmPwd.type = type;
        });
      }
    })();
  </script>
</body>
</html>
