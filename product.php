<?php
/*
Created by DARRYIELL KARLLEN (103793) 
Fixed with the help of Gemini
*/

session_start();
require_once 'db_connect.php';

$product_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$product = null;
$category_name = 'Artisanal Fragrances';
$vendor_name = '';
$error_message = '';

$is_logged_in = !empty($_SESSION['user_id']);
$comment_error = '';
$comments = [];
$avg_rating = 0;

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

if ($product_id > 0) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM product WHERE product_id = ?");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch();

        if (!$product) {
            $error_message = "Sorry, that product could not be found.";
        } else {
            // Look up category name
            if (!empty($product['category_id'])) {
                $catStmt = $pdo->prepare("SELECT * FROM category WHERE category_id = ?");
                $catStmt->execute([(int) $product['category_id']]);
                if ($cat = $catStmt->fetch()) {
                    $category_name = $cat['name'] ?? $cat['category_name'] ?? $category_name;
                }
            }

            // Look up vendor/partner name
            if (!empty($product['vendor_id'])) {
                $venStmt = $pdo->prepare("SELECT * FROM vendor WHERE vendor_id = ?");
                $venStmt->execute([(int) $product['vendor_id']]);
                if ($ven = $venStmt->fetch()) {
                    $vendor_name = $ven['name'] ?? $ven['vendor_name'] ?? $ven['business_name'] ?? $ven['shop_name'] ?? '';
                }
            }
        }
    } catch (PDOException $e) {
        error_log("Product lookup failed: " . $e->getMessage());
        $error_message = "The product could not be loaded. Please try again later.";
    }
} else {
    $error_message = "No product selected. Please return to the marketplace.";
}

// Handle review submission & fetch reviews
if ($product) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_comment'])) {
        if (!$is_logged_in) {
            $comment_error = 'Please log in to post a review.';
        } else {
            $user_id = (int) $_SESSION['user_id'];
            $author_name = trim($_SESSION['full_name'] ?? $_SESSION['username'] ?? $_SESSION['name'] ?? 'Customer');
            $rating = isset($_POST['rating']) ? (int) $_POST['rating'] : 0;
            $comment_text = trim($_POST['comment'] ?? '');

            if ($rating < 1 || $rating > 5) {
                $comment_error = 'Please select a rating between 1 and 5 stars.';
            } elseif ($comment_text === '') {
                $comment_error = 'Please write a comment before submitting.';
            } else {
                try {
                    $insert = $pdo->prepare(
                        "INSERT INTO product_comment (product_id, user_id, author_name, rating, comment)
                         VALUES (?, ?, ?, ?, ?)"
                    );
                    if ($insert->execute([$product_id, $user_id, $author_name, $rating, $comment_text])) {
                        header("Location: product.php?id=" . $product_id . "#comments");
                        exit;
                    }
                    $comment_error = 'Could not save your review. Please try again.';
                } catch (PDOException $e) {
                    error_log("Review submission failed: " . $e->getMessage());
                    $comment_error = 'Reviews are temporarily unavailable.';
                }
            }
        }
    }

    try {
        $c_stmt = $pdo->prepare(
            "SELECT author_name, rating, comment, created_at
             FROM product_comment
             WHERE product_id = ?
             ORDER BY created_at DESC"
        );
        $c_stmt->execute([$product_id]);
        $comments = $c_stmt->fetchAll();

        if (!empty($comments)) {
            $total_stars = array_sum(array_column($comments, 'rating'));
            $avg_rating = round($total_stars / count($comments), 1);
        }
    } catch (PDOException $e) {
        error_log("Review fetch failed: " . $e->getMessage());
        $comments = [];
    }
}

$cart_count = 0;
if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    $cart_count = array_sum($_SESSION['cart']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= $product ? htmlspecialchars($product['name']) . ' — Borneo Elixir' : 'Product — Borneo Elixir' ?></title>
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
          <a href="logout.php">Logout</a>
        <?php else: ?>
          <a href="login.php">Login</a>
        <?php endif; ?>
      </nav>
    </div>
  </header>

  <main class="container" style="padding: 2rem 0;">
    <?php if ($error_message): ?>
      <p id="statusMessage" class="status-message" aria-live="polite">
        <?= htmlspecialchars($error_message) ?>
      </p>
      <p><a href="index.php">&larr; Back to Marketplace</a></p>
    <?php else: ?>
      <?php $product_image = resolveProductImage($product['image_filename'] ?? '', $product['name'] ?? ''); ?>

      <!-- Dynamic Breadcrumb -->
      <nav class="breadcrumb" id="breadcrumb">
        <a href="index.php">Marketplace</a> &rsaquo;
        <span><?= htmlspecialchars($category_name) ?></span> &rsaquo;
        <span><?= htmlspecialchars($product['name']) ?></span>
      </nav>

      <!-- Dynamic Product Detail -->
      <div id="productDetail" class="product-detail-grid">
        <div class="product-detail-image">
          <img
            src="<?= htmlspecialchars($product_image) ?>"
            alt="<?= htmlspecialchars($product['name']) ?>"
          />
        </div>

        <div class="product-detail-info">
          <p class="product-category"><?= htmlspecialchars($category_name) ?></p>

          <h1><?= htmlspecialchars($product['name']) ?></h1>

          <?php if ($vendor_name !== ''): ?>
            <p class="product-partner">Partner: <?= htmlspecialchars($vendor_name) ?></p>
          <?php endif; ?>

          <p class="product-price">
            RM <?= number_format((float) $product['price'], 2) ?>
          </p>

          <p class="product-description">
            <?= nl2br(htmlspecialchars($product['description'] ?? '')) ?>
          </p>

          <?php if ((int) ($product['stock'] ?? 0) > 0): ?>
            <p class="muted">In stock: <?= (int) $product['stock'] ?> available</p>

            <form method="POST" action="cart.php" class="add-to-cart-form">
              <input type="hidden" name="action" value="add" />
              <input type="hidden" name="product_id" value="<?= (int) $product['product_id'] ?>" />

              <label for="quantity">Quantity</label>
              <input
                type="number"
                id="quantity"
                name="quantity"
                value="1"
                min="1"
                max="<?= (int) $product['stock'] ?>"
                required
              />

              <button type="submit" class="btn btn-primary">Add to Cart</button>
            </form>
          <?php else: ?>
            <p class="comment-error">Currently out of stock.</p>
          <?php endif; ?>
        </div>
      </div>

      <!-- Reviews & Ratings Section -->
      <section id="comments" class="comments-section">
        <div class="comments-header">
          <h2>Customer Reviews (<?= count($comments) ?>)</h2>
          <?php if ($avg_rating > 0): ?>
            <p class="average-rating">
              <span class="stars-display" aria-label="<?= $avg_rating ?> out of 5 stars">
                <?= str_repeat('★', (int) round($avg_rating)) . str_repeat('☆', 5 - (int) round($avg_rating)) ?>
              </span>
              <strong><?= number_format($avg_rating, 1) ?></strong> / 5.0
            </p>
          <?php endif; ?>
        </div>

        <?php if ($comment_error): ?>
          <p class="comment-error"><?= htmlspecialchars($comment_error) ?></p>
        <?php endif; ?>

        <?php if ($is_logged_in): ?>
          <form method="POST" action="product.php?id=<?= (int) $product['product_id'] ?>#comments" class="comment-form">
            <p class="muted">
              Posting as <strong><?= htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username'] ?? $_SESSION['name'] ?? 'Customer') ?></strong>
            </p>

            <div class="form-group">
              <span class="form-label">Your Rating</span>
              <div class="star-rating" role="radiogroup" aria-label="Star rating">
                <?php for ($i = 5; $i >= 1; $i--): ?>
                  <input
                    type="radio"
                    id="star<?= $i ?>"
                    name="rating"
                    value="<?= $i ?>"
                    <?= (isset($_POST['rating']) && (int) $_POST['rating'] === $i) ? 'checked' : '' ?>
                    required
                  />
                  <label for="star<?= $i ?>" title="<?= $i ?> star<?= $i > 1 ? 's' : '' ?>">★</label>
                <?php endfor; ?>
              </div>
            </div>

            <div class="form-group">
              <label for="comment">Your Review</label>
              <textarea
                id="comment"
                name="comment"
                rows="4"
                placeholder="Share your thoughts on this product..."
                required
              ><?= htmlspecialchars($_POST['comment'] ?? '') ?></textarea>
            </div>

            <button type="submit" name="submit_comment" class="btn btn-primary">
              Post Review
            </button>
          </form>
        <?php else: ?>
          <div class="login-prompt">
            <p>
              Please <a href="login.php">log in</a> to rate and review this product.
            </p>
          </div>
        <?php endif; ?>

        <div class="comment-list">
          <?php if (empty($comments)): ?>
            <p class="muted">No reviews yet. Be the first to rate this product.</p>
          <?php else: ?>
            <?php foreach ($comments as $c): ?>
              <?php $stars = max(1, min(5, (int) $c['rating'])); ?>
              <article class="comment-item">
                <div class="comment-header">
                  <div>
                    <strong><?= htmlspecialchars($c['author_name']) ?></strong>
                    <span class="stars-display" aria-label="<?= $stars ?> out of 5 stars">
                      <?= str_repeat('★', $stars) . str_repeat('☆', 5 - $stars) ?>
                    </span>
                  </div>
                  <time datetime="<?= htmlspecialchars($c['created_at']) ?>">
                    <?= date('d M Y, g:i A', strtotime($c['created_at'])) ?>
                  </time>
                </div>
                <p><?= nl2br(htmlspecialchars($c['comment'])) ?></p>
              </article>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </section>
    <?php endif; ?>
  </main>

  <script src="js/cart.js" defer></script>
  <script src="js/validation.js" defer></script>
</body>
</html>
