<?php
session_start();
require_once 'db_connect.php';

$is_logged_in = !empty($_SESSION['user_id']);

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

function resolveProductImage(?string $filename, string $productName = ''): string {
    static $availableFiles = null;
    $imgDir = __DIR__ . '/images';

    $filename = trim((string) $filename);
    if ($filename !== '') {
        if (is_file($imgDir . '/' . $filename)) {
            return 'images/' . $filename;
        }
        if (is_file(__DIR__ . '/' . ltrim($filename, '/'))) {
            return ltrim($filename, '/');
        }
    }

    if ($availableFiles === null) {
        $availableFiles = is_dir($imgDir)
            ? array_values(array_diff(scandir($imgDir), ['.', '..']))
            : [];
    }

    $haystack = strtolower(preg_replace('/[^a-z0-9]/i', '', $filename . $productName));
    $bestMatch = '';
    $bestScore = 0;

    foreach ($availableFiles as $file) {
        if (!is_file($imgDir . '/' . $file)) {
            continue;
        }
        $stem = strtolower(pathinfo($file, PATHINFO_FILENAME));
        $parts = array_filter(explode('-', str_replace('_', '-', $stem)));
        if (empty($parts)) {
            continue;
        }

        $matchedParts = 0;
        foreach ($parts as $part) {
            if (strlen($part) >= 3 && strpos($haystack, $part) !== false) {
                $matchedParts++;
            }
        }

        if ($matchedParts > 0) {
            $score = $matchedParts * 10 + ($matchedParts === count($parts) ? 5 : 0);
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestMatch = 'images/' . $file;
            }
        }
    }

    return $bestMatch !== '' ? $bestMatch : 'images/rafflesia.jpeg';
}

// 1. Handle Add / Update / Remove / Clear actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $product_id = isset($_POST['product_id']) ? (int) $_POST['product_id'] : 0;

    try {
        if ($action === 'add' && $product_id > 0) {
            $qty = max(1, (int) ($_POST['quantity'] ?? 1));

            $stmt = $pdo->prepare("SELECT product_id, name, stock FROM product WHERE product_id = ? AND is_available = 1");
            $stmt->execute([$product_id]);
            $product = $stmt->fetch();

            if ($product && (int) $product['stock'] > 0) {
                $current_qty = (int) ($_SESSION['cart'][$product_id] ?? 0);
                $_SESSION['cart'][$product_id] = min((int) $product['stock'], $current_qty + $qty);
                $_SESSION['cart_flash'] = $product['name'] . ' was added to your cart.';
            } else {
                $_SESSION['cart_flash'] = 'Sorry, that product is currently out of stock.';
            }
        } elseif ($action === 'update' && $product_id > 0) {
            $qty = (int) ($_POST['quantity'] ?? 0);

            if ($qty <= 0) {
                unset($_SESSION['cart'][$product_id]);
                $_SESSION['cart_flash'] = 'Item removed from your cart.';
            } else {
                $stmt = $pdo->prepare("SELECT stock FROM product WHERE product_id = ?");
                $stmt->execute([$product_id]);
                $stock = (int) $stmt->fetchColumn();

                if ($stock > 0) {
                    $_SESSION['cart'][$product_id] = min($stock, $qty);
                } else {
                    unset($_SESSION['cart'][$product_id]);
                }
            }
        } elseif ($action === 'remove' && $product_id > 0) {
            unset($_SESSION['cart'][$product_id]);
            $_SESSION['cart_flash'] = 'Item removed from your cart.';
        } elseif ($action === 'clear') {
            $_SESSION['cart'] = [];
            $_SESSION['cart_flash'] = 'Your cart has been cleared.';
        }
    } catch (PDOException $e) {
        error_log("Cart action failed: " . $e->getMessage());
        $_SESSION['cart_flash'] = 'Unable to update your cart right now.';
    }

    // Redirect after POST to prevent duplicate submissions on page refresh
    header('Location: cart.php');
    exit;
}

$cart_flash = $_SESSION['cart_flash'] ?? '';
unset($_SESSION['cart_flash']);

// 2. Fetch product details for items currently in $_SESSION['cart']
$cart_items = [];
$subtotal = 0.0;

if (!empty($_SESSION['cart'])) {
    try {
        $ids = array_map('intval', array_keys($_SESSION['cart']));
        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        $stmt = $pdo->prepare("SELECT * FROM product WHERE product_id IN ($placeholders)");
        $stmt->execute($ids);
        $rows = $stmt->fetchAll();

        $found_ids = [];
        foreach ($rows as $row) {
            $pid = (int) $row['product_id'];
            $found_ids[] = $pid;

            $stock = (int) ($row['stock'] ?? 0);
            $qty = (int) ($_SESSION['cart'][$pid] ?? 0);

            if ($qty <= 0 || $stock <= 0) {
                unset($_SESSION['cart'][$pid]);
                continue;
            }

            if ($qty > $stock) {
                $qty = $stock;
                $_SESSION['cart'][$pid] = $qty;
            }

            $price = (float) $row['price'];
            $line_total = $price * $qty;
            $subtotal += $line_total;

            $cart_items[] = [
                'product_id' => $pid,
                'name'       => $row['name'],
                'price'      => $price,
                'stock'      => $stock,
                'quantity'   => $qty,
                'line_total' => $line_total,
                'image'      => resolveProductImage($row['image_filename'] ?? '', $row['name'] ?? ''),
            ];
        }

        foreach ($ids as $id) {
            if (!in_array($id, $found_ids, true)) {
                unset($_SESSION['cart'][$id]);
            }
        }
    } catch (PDOException $e) {
        error_log("Cart fetch failed: " . $e->getMessage());
    }
}

$cart_count = !empty($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0;
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Cart — Borneo Elixir</title>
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
          <a href="index.php#categories">Categories</a>
          <a href="cart.php">Cart (<span id="cartCount"><?= $cart_count ?></span>)</a>
          <?php if ($is_logged_in): ?>
            <a href="logout.php" class="nav-logout">Logout</a>
          <?php else: ?>
            <a href="login.php">Login</a>
          <?php endif; ?>
        </nav>
      </div>
    </header>

    <main class="container" style="padding: 2rem 0;">
      <nav class="breadcrumb">
        <a href="index.php">Marketplace</a> &rsaquo;
        <span>Cart</span>
      </nav>

      <h1>Your Cart</h1>

      <?php if ($cart_flash !== ''): ?>
        <p class="status-message" style="margin-bottom: 1.25rem; color: var(--accent); font-weight: 600;">
          <?= htmlspecialchars($cart_flash) ?>
        </p>
      <?php endif; ?>

      <div id="cartItems">
        <?php if (empty($cart_items)): ?>
          <div class="cart-box">
            <p class="empty-cart" style="margin: 0 0 1rem;">Your cart is currently empty.</p>
            <a href="index.php#marketplace" class="btn btn-primary">Continue Shopping</a>
          </div>
        <?php else: ?>
          <?php foreach ($cart_items as $item): ?>
            <article class="cart-item">
              <a href="product.php?id=<?= $item['product_id'] ?>">
                <img
                  src="<?= htmlspecialchars($item['image']) ?>"
                  alt="<?= htmlspecialchars($item['name']) ?>"
                  class="cart-item-image"
                />
              </a>

              <div class="cart-item-info">
                <h3>
                  <a href="product.php?id=<?= $item['product_id'] ?>" style="text-decoration: none;">
                    <?= htmlspecialchars($item['name']) ?>
                  </a>
                </h3>
                <p class="muted" style="margin: 0;">
                  RM <?= number_format($item['price'], 2) ?> each &middot; In stock: <?= $item['stock'] ?>
                </p>
              </div>

              <div class="cart-qty">
                <form method="POST" action="cart.php" style="display: inline;">
                  <input type="hidden" name="action" value="update" />
                  <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>" />
                  <input type="hidden" name="quantity" value="<?= $item['quantity'] - 1 ?>" />
                  <button type="submit" aria-label="Decrease quantity">&minus;</button>
                </form>

                <span style="min-width: 24px; text-align: center; font-weight: 600;">
                  <?= $item['quantity'] ?>
                </span>

                <form method="POST" action="cart.php" style="display: inline;">
                  <input type="hidden" name="action" value="update" />
                  <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>" />
                  <input type="hidden" name="quantity" value="<?= $item['quantity'] + 1 ?>" />
                  <button
                    type="submit"
                    aria-label="Increase quantity"
                    <?= $item['quantity'] >= $item['stock'] ? 'disabled' : '' ?>
                  >+</button>
                </form>
              </div>

              <div style="display: flex; align-items: center; gap: 14px;">
                <span class="cart-line-total">
                  RM <?= number_format($item['line_total'], 2) ?>
                </span>

                <form method="POST" action="cart.php" style="margin: 0;">
                  <input type="hidden" name="action" value="remove" />
                  <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>" />
                  <button type="submit" class="btn btn-secondary">Remove</button>
                </form>
              </div>
            </article>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <?php if (!empty($cart_items)): ?>
        <div class="cart-summary" id="cartSummary">
          <div style="display: flex; justify-content: space-between; align-items: center; font-size: 1.15rem;">
            <span>Subtotal (<?= $cart_count ?> item<?= $cart_count === 1 ? '' : 's' ?>)</span>
            <strong style="font-family: 'Playfair Display', Georgia, serif; color: #65472e; font-size: 1.35rem;">
              RM <?= number_format($subtotal, 2) ?>
            </strong>
          </div>

          <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; margin-top: 8px;">
            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
              <a href="index.php#marketplace" class="btn btn-secondary">Continue Shopping</a>

              <form method="POST" action="cart.php" style="margin: 0;">
                <input type="hidden" name="action" value="clear" />
                <button type="submit" class="btn btn-secondary">Clear Cart</button>
              </form>
            </div>

            <a href="checkout.php" class="btn btn-primary">Proceed to Checkout</a>
          </div>
        </div>
      <?php endif; ?>
    </main>
  </body>
</html>