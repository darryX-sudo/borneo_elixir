<?php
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
    } elseif (($_POST['action'] ?? '') === 'update_status') {
        $orderId = (int)($_POST['order_id'] ?? 0);
        $status = $_POST['status'] ?? '';
        $allowedStatuses = ['Pending', 'Processing', 'Shipped', 'Completed', 'Cancelled'];
        if ($orderId > 0 && in_array($status, $allowedStatuses, true)) {
            $stmt = $pdo->prepare("UPDATE `order` SET status = :status WHERE order_id = :order_id");
            $stmt->execute([':status' => $status, ':order_id' => $orderId]);
            $message = 'Order status updated.';
        } else {
            $error = 'Invalid order status.';
        }
    }
}

$selectedOrderId = isset($_GET['order_id']) && ctype_digit($_GET['order_id']) ? (int)$_GET['order_id'] : 0;

$orders = $pdo->query("
    SELECT
        o.order_id,
        o.order_number,
        o.status,
        o.total_amount,
        o.shipping_fee,
        o.discount_amount,
        o.voucher_code,
        o.shipping_address_snapshot,
        u.full_name AS customer_name,
        u.email AS customer_email,
        pay.payment_status,
        pay.payment_method,
        pay.paid_at
    FROM `order` o
    JOIN user u ON u.user_id = o.user_id
    LEFT JOIN payment pay ON pay.order_id = o.order_id
    ORDER BY o.order_id DESC
")->fetchAll();

$orderDetails = null;
$orderItems = [];
if ($selectedOrderId > 0) {
    $stmt = $pdo->prepare("
        SELECT o.*, u.full_name, u.email, u.contact_number, pay.payment_status, pay.payment_method, pay.amount AS paid_amount, pay.paid_at
        FROM `order` o
        JOIN user u ON u.user_id = o.user_id
        LEFT JOIN payment pay ON pay.order_id = o.order_id
        WHERE o.order_id = :order_id
    ");
    $stmt->execute([':order_id' => $selectedOrderId]);
    $orderDetails = $stmt->fetch();

    if ($orderDetails) {
        $itemStmt = $pdo->prepare("
            SELECT oi.*, p.name AS product_name
            FROM order_item oi
            JOIN product p ON p.product_id = oi.product_id
            WHERE oi.order_id = :order_id
        ");
        $itemStmt->execute([':order_id' => $selectedOrderId]);
        $orderItems = $itemStmt->fetchAll();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin Orders — Borneo Elixir</title>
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
        <a href="admin-orders.php" class="active">Orders</a>
        <a href="admin-members.php">Members</a>
        <a href="logout.php" class="logout-btn">Logout</a>
      </nav>
    </div>
  </header>

  <main class="container admin-container">
    <section class="admin-heading">
      <p class="eyebrow">Order Fulfillment</p>
      <h1>Orders</h1>
    </section>

    <?php if ($message !== ''): ?>
      <p class="status-message" style="color: #4ade80;"><?= h($message) ?></p>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
      <p class="status-message" style="color: #f87171;"><?= h($error) ?></p>
    <?php endif; ?>

    <?php if ($orderDetails): ?>
      <section class="dashboard-section" style="margin-bottom: 2rem;">
        <h2>Order Details: <?= h($orderDetails['order_number'] ?? ('#' . $orderDetails['order_id'])) ?></h2>
        <p><strong>Customer:</strong> <?= h($orderDetails['full_name']) ?> (<?= h($orderDetails['email']) ?> | <?= h($orderDetails['contact_number'] ?? '-') ?>)</p>
        <p><strong>Shipping Address:</strong> <?= h($orderDetails['shipping_address_snapshot'] ?? '-') ?></p>
        <p><strong>Payment:</strong> <?= h($orderDetails['payment_status'] ?? 'Unpaid') ?> via <?= h($orderDetails['payment_method'] ?? '-') ?> (RM <?= number_format((float)($orderDetails['paid_amount'] ?? 0), 2) ?>)</p>

        <table class="data-table" style="width: 100%; border-collapse: collapse; margin-top: 1rem;">
          <thead>
            <tr>
              <th>Product</th>
              <th>Qty</th>
              <th>Unit Price (RM)</th>
              <th>Line Total (RM)</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($orderItems as $item): ?>
              <tr>
                <td><?= h($item['product_name']) ?></td>
                <td><?= (int)$item['quantity'] ?></td>
                <td><?= number_format((float)$item['unit_price'], 2) ?></td>
                <td><?= number_format((float)$item['line_total'], 2) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <p style="margin-top: 1rem;"><a href="admin-orders.php" class="btn btn-secondary">Back to All Orders</a></p>
      </section>
    <?php endif; ?>

    <section class="dashboard-section">
      <h2>All Orders (<?= count($orders) ?>)</h2>
      <div style="overflow-x: auto;">
        <table class="data-table" style="width: 100%; border-collapse: collapse;">
          <thead>
            <tr>
              <th>Order #</th>
              <th>Customer</th>
              <th>Total (RM)</th>
              <th>Payment</th>
              <th>Paid At</th>
              <th>Status</th>
              <th>Details</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($orders as $o): ?>
              <tr>
                <td><?= h($o['order_number'] ?? ('#' . $o['order_id'])) ?></td>
                <td><?= h($o['customer_name']) ?><br><small><?= h($o['customer_email']) ?></small></td>
                <td><?= number_format((float)$o['total_amount'], 2) ?></td>
                <td><?= h($o['payment_status'] ?? 'Pending') ?></td>
                <td><?= h($o['paid_at'] ?? '-') ?></td>
                <td>
                  <form method="POST" action="admin-orders.php" style="display: inline-flex; gap: 0.4rem;">
                    <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>" />
                    <input type="hidden" name="action" value="update_status" />
                    <input type="hidden" name="order_id" value="<?= (int)$o['order_id'] ?>" />
                    <select name="status">
                      <?php foreach (['Pending', 'Processing', 'Shipped', 'Completed', 'Cancelled'] as $st): ?>
                        <option value="<?= $st ?>" <?= $o['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                      <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-secondary">Update</button>
                  </form>
                </td>
                <td><a href="admin-orders.php?order_id=<?= (int)$o['order_id'] ?>" class="btn btn-primary">View</a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
  </main>
</body>
</html>
