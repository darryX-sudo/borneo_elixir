<?php

/*
Created by MUHAMMAD MARWAN HAKIM BIN ABDUL MALIK (105252)
Edited by DARRYIELL KARLLEN (103793)
*/

require_once 'db_connect.php';
require_once 'admin_auth.php';
require_admin($pdo);

if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: login.php?redirect=admin.php');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function h(string $val): string {
    return htmlspecialchars($val, ENT_QUOTES, 'UTF-8');
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $error = 'Invalid security token.';
    } elseif (($_POST['action'] ?? '') === 'toggle_active') {
        $userId = (int)($_POST['user_id'] ?? 0);
        $isActive = (int)($_POST['is_active'] ?? 1) === 1 ? 1 : 0;
        if ($userId === (int)$_SESSION['user_id'] && $isActive === 0) {
            $error = 'You cannot deactivate your own admin account.';
        } else {
            $stmt = $pdo->prepare("UPDATE user SET is_active = :is_active WHERE user_id = :user_id");
            $stmt->execute([':is_active' => $isActive, ':user_id' => $userId]);
            $message = 'Account status updated.';
        }
    }
}

$allUsers = $pdo->query("
    SELECT user_id, role, full_name, email, contact_number, city, state, is_active
    FROM user
    ORDER BY user_id DESC
")->fetchAll();

$admins = [];
$members = [];

foreach ($allUsers as $u) {
    if (strtolower(trim($u['role'] ?? '')) === 'admin') {
        $admins[] = $u;
    } else {
        $members[] = $u;
    }
}

$tableGroups = [
    [
        'title' => 'Administrators',
        'users' => $admins,
        'empty' => 'No administrators found.',
    ],
    [
        'title' => 'Members',
        'users' => $members,
        'empty' => 'No members found.',
    ],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin Members — Borneo Elixir</title>
  <link rel="stylesheet" href="css/style.css" />
  <link rel="stylesheet" href="css/admin.css" />
</head>
<body class="admin-page">
  <header class="site-header">
    <div class="container header-inner">
      <a href="index.php" class="brand">
        <span class="brand-name">BORNEO ELIXIR</span>
        <span class="brand-tagline">Administrator Panel</span>
      </a>
      <nav class="primary-nav" id="adminNav">
        <a href="admin.php">Dashboard</a>
        <a href="admin-products.php">Products</a>
        <a href="admin-orders.php">Orders</a>
        <a href="admin-members.php" class="active">Members</a>
        <a href="logout.php" class="logout-btn">Logout</a>
      </nav>
    </div>
  </header>

  <main class="container admin-container">
    <section class="admin-heading">
      <p class="eyebrow">User Directory</p>
      <h1>Members</h1>
    </section>

    <?php if ($message !== ''): ?>
      <p class="status-message" style="color: #4ade80;"><?= h($message) ?></p>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
      <p class="status-message" style="color: #f87171;"><?= h($error) ?></p>
    <?php endif; ?>

    <?php foreach ($tableGroups as $group): ?>
      <section class="dashboard-section">
        <h2><?= h($group['title']) ?> (<?= count($group['users']) ?>)</h2>
        <div class="table-wrapper">
          <table class="data-table">
            <thead>
              <tr>
                <th class="col-id">ID</th>
                <th class="col-name">Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Location</th>
                <th class="col-available">Status</th>
                <th class="col-actions">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($group['users'])): ?>
                <tr>
                  <td colspan="7" style="text-align: center; color: var(--text-muted);">
                    <?= h($group['empty']) ?>
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($group['users'] as $u): ?>
                  <?php
                    $uid = (int)$u['user_id'];
                    $isActive = (int)$u['is_active'] === 1;
                    $isCurrentUser = $uid === (int)$_SESSION['user_id'];
                    $phone = trim((string)($u['contact_number'] ?? ''));
                    $location = implode(', ', array_filter([
                        trim((string)($u['city'] ?? '')),
                        trim((string)($u['state'] ?? '')),
                    ]));
                  ?>
                  <tr class="<?= $isActive ? '' : 'is-inactive' ?>">
                    <td class="col-id"><?= $uid ?></td>
                    <td class="col-name"><?= h($u['full_name']) ?></td>
                    <td><?= h($u['email']) ?></td>
                    <td><?= h($phone !== '' ? $phone : '-') ?></td>
                    <td><?= h($location !== '' ? $location : '-') ?></td>
                    <td class="col-available"><?= $isActive ? 'Active' : 'Inactive' ?></td>
                    <td class="col-actions">
                      <?php if ($isCurrentUser): ?>
                        <span style="font-size: 0.82rem; color: var(--text-muted);">Current account</span>
                      <?php else: ?>
                        <form method="POST" action="admin-members.php" style="display: inline;">
                          <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>" />
                          <input type="hidden" name="action" value="toggle_active" />
                          <input type="hidden" name="user_id" value="<?= $uid ?>" />
                          <input type="hidden" name="is_active" value="<?= $isActive ? 0 : 1 ?>" />
                          <button type="submit" class="btn table-btn table-btn-save">
                            <?= $isActive ? 'Deactivate' : 'Activate' ?>
                          </button>
                        </form>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>
    <?php endforeach; ?>
  </main>
</body>
</html>
