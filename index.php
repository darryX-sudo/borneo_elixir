<!--
Contributed By: Rayme Ryan Anak Roxy (106122)
-->

<?php
session_start();
require_once 'db_connect.php';

$isLoggedIn = !empty($_SESSION['user_id']);
$fullName = $_SESSION['full_name'] ?? '';

$products = [];
$categoryMap = [];
$vendorMap = [];
$dbError = '';

/**
 * Resolve product image from images/ folder.
 * Uses exact filename first, then matches existing files in images/ if DB still holds .webp placeholders.
 */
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
            // Prefer files where all filename segments match (e.g., keklapis-cheese over keklapis)
            $score = $matchedParts * 10 + ($matchedParts === count($parts) ? 5 : 0);
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestMatch = 'images/' . $file;
            }
        }
    }

    return $bestMatch !== '' ? $bestMatch : 'images/rafflesia.jpeg';
}

try {
    // Build category lookup map safely regardless of whether the name column is 'name' or 'category_name'
    foreach ($pdo->query("SELECT * FROM category")->fetchAll() as $cat) {
        $cid = $cat['category_id'] ?? $cat['id'] ?? null;
        if ($cid !== null) {
            $categoryMap[$cid] = $cat['name'] ?? $cat['category_name'] ?? 'Uncategorized';
        }
    }

    // Build vendor lookup map safely
    foreach ($pdo->query("SELECT * FROM vendor")->fetchAll() as $ven) {
        $vid = $ven['vendor_id'] ?? $ven['id'] ?? null;
        if ($vid !== null) {
            $vendorMap[$vid] = $ven['name'] ?? $ven['vendor_name'] ?? $ven['business_name'] ?? $ven['shop_name'] ?? '';
        }
    }

    // Fetch available products
    $stmt = $pdo->query("SELECT * FROM product WHERE is_available = 1 ORDER BY product_id ASC");
    $products = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Product list fetch failed: " . $e->getMessage());
    $dbError = 'Unable to load products right now. Please try again later.';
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
  <title>Borneo Elixir — The Essence of Sarawak</title>
  <link rel="stylesheet" href="css/style.css" />
</head>

<body>

  <header class="site-header">
    <div class="container header-inner">

      <a href="index.php" class="brand">
        <span class="brand-name">BORNEO ELIXIR</span>
        <span class="brand-tagline">Luxury Perfumery &amp; Artisanal Heritage</span>
      </a>

      <button
        type="button"
        class="nav-toggle"
        id="navToggle"
        aria-expanded="false"
        aria-controls="primaryNav"
        aria-label="Toggle navigation"
      >
        ☰
      </button>

      <nav class="primary-nav" id="primaryNav" aria-label="Primary Navigation">
        <a href="#marketplace">Marketplace</a>
        <a href="#categories">Categories</a>
        <a href="cart.php" id="cartNavLink">
          Cart (<span id="cartCount"><?= $cart_count ?></span>)
        </a>

        <?php if ($isLoggedIn): ?>
          <a href="logout.php" class="nav-logout">Logout</a>
        <?php else: ?>
          <a href="login.php">Login</a>
          <a href="register.php">Register</a>
        <?php endif; ?>
      </nav>

    </div>
  </header>

  <main id="top">

    <!-- Hero Section -->
    <section class="hero">
      <div class="container">
        <p class="eyebrow">Sarawak Marketplace</p>
        <h1>Curated Sarawakian Perfumery &amp; Heritage Crafts</h1>
        <p class="hero-copy">
          Discover artisanal fragrances alongside traditional delicacies,
          beverages, cultural apparel, and handcrafted accessories.
        </p>
      </div>
    </section>

    <!-- Marketplace Section -->
    <section class="marketplace" id="marketplace">
      <div class="container">

        <!-- Search and Category Filters -->
        <div
          class="controls-bar"
          role="region"
          aria-label="Product search and filter controls"
        >
          <div class="control-group">
            <label for="searchInput">Search Products</label>
            <input
              type="search"
              id="searchInput"
              placeholder="e.g. Extrait, Kek Lapis, Pua Kumbu..."
              autocomplete="off"
            />
          </div>

          <div class="control-group" id="categories">
            <label for="categorySelect">Category</label>
            <select id="categorySelect">
              <option value="all">All Categories</option>
              <?php if (!empty($categoryMap)): ?>
                <?php foreach ($categoryMap as $catName): ?>
                  <option value="<?= htmlspecialchars($catName) ?>">
                    <?= htmlspecialchars($catName) ?>
                  </option>
                <?php endforeach; ?>
              <?php else: ?>
                <option value="Artisanal Fragrances">Artisanal Fragrances</option>
                <option value="Traditional Food and Delicacies">Traditional Food and Delicacies</option>
                <option value="Traditional Beverages">Traditional Beverages</option>
                <option value="Cultural Apparel">Cultural Apparel</option>
                <option value="Handicrafts and Accessories">Handicrafts and Accessories</option>
              <?php endif; ?>
            </select>
          </div>

          <div class="control-group control-actions">
            <button type="button" class="btn btn-secondary" id="resetFiltersBtn">
              Reset
            </button>
          </div>
        </div>

        <!-- Product Loading Status -->
        <div class="status-row">
          <p id="statusMessage" class="status-message" aria-live="polite">
            <?php if ($dbError): ?>
              <?= htmlspecialchars($dbError) ?>
            <?php elseif (empty($products)): ?>
              No products available yet.
            <?php else: ?>
              Showing <?= count($products) ?> product<?= count($products) === 1 ? '' : 's' ?>
            <?php endif; ?>
          </p>
        </div>

        <!-- Product Grid -->
        <div class="product-grid" id="productGrid" aria-live="polite">
          <?php foreach ($products as $item): ?>
            <?php
              $productId = (int) $item['product_id'];
              $productUrl = 'product.php?id=' . $productId;
              $name = $item['name'] ?? 'Untitled Product';
              $category = $categoryMap[$item['category_id'] ?? 0] ?? 'Artisanal Fragrances';
              $vendor = $vendorMap[$item['vendor_id'] ?? 0] ?? '';
              $description = $item['description'] ?? '';
              $shortDesc = strlen($description) > 110
                  ? substr($description, 0, 107) . '...'
                  : $description;
              $image = resolveProductImage($item['image_filename'] ?? '', $name);
            ?>
            <article
              class="product-card"
              data-name="<?= htmlspecialchars(strtolower($name)) ?>"
              data-category="<?= htmlspecialchars(strtolower($category)) ?>"
              data-description="<?= htmlspecialchars(strtolower($description . ' ' . $vendor)) ?>"
            >
              <a href="<?= $productUrl ?>" class="product-image-link">
                <img
                  src="<?= htmlspecialchars($image) ?>"
                  alt="<?= htmlspecialchars($name) ?>"
                  class="product-card-image"
                  loading="lazy"
                />
              </a>

              <div class="product-card-body">
                <p class="product-category"><?= htmlspecialchars($category) ?></p>

                <h3 class="product-title">
                  <a href="<?= $productUrl ?>"><?= htmlspecialchars($name) ?></a>
                </h3>

                <?php if ($vendor !== ''): ?>
                  <p class="product-partner">Partner: <?= htmlspecialchars($vendor) ?></p>
                <?php endif; ?>

                <?php if ($shortDesc !== ''): ?>
                  <p class="product-description"><?= htmlspecialchars($shortDesc) ?></p>
                <?php endif; ?>

                <div class="product-card-footer">
                  <p class="product-price">
                    RM <?= number_format((float) $item['price'], 2) ?>
                  </p>
                  <a href="<?= $productUrl ?>" class="btn btn-primary">
                    View Details
                  </a>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>

      </div>
    </section>

  </main>

  <footer class="site-footer">
    <div class="container">
      <div class="footer-main">
        <div class="footer-brand">
          <h2>BORNEO ELIXIR</h2>
          <p class="footer-tagline">The Essence of Sarawak</p>
          <p>
            Discover the beauty of Sarawak through artisanal
            fragrances, traditional delicacies, cultural apparel,
            and handcrafted heritage.
          </p>
        </div>

        <div class="footer-column">
          <h3>Explore</h3>
          <a href="index.php#marketplace">Marketplace</a>
          <a href="index.php#categories">Categories</a>
          <a href="cart.php">Shopping Cart</a>
        </div>

        <div class="footer-column">
          <h3>My Account</h3>
          <a href="login.php">Login</a>
          <a href="register.php">Create Account</a>
          <a href="cart.php">My Cart</a>
        </div>

        <div class="footer-column">
          <h3>About Us</h3>
          <p>Celebrating Sarawakian craftsmanship and heritage.</p>
        </div>
      </div>

      <div class="footer-bottom">
        <p>&copy; 2026 Borneo Elixir. All rights reserved.</p>
        <p>Luxury Perfumery &amp; Artisanal Heritage</p>
      </div>
    </div>
  </footer>

  <script src="js/cart.js" defer></script>
  <script>
    document.addEventListener("DOMContentLoaded", () => {
      const navToggle = document.getElementById("navToggle");
      const primaryNav = document.getElementById("primaryNav");
      if (navToggle && primaryNav) {
        navToggle.addEventListener("click", () => {
          const expanded = navToggle.getAttribute("aria-expanded") === "true";
          navToggle.setAttribute("aria-expanded", String(!expanded));
          primaryNav.classList.toggle("is-open");
        });
      }

      const searchInput = document.getElementById("searchInput");
      const categorySelect = document.getElementById("categorySelect");
      const resetBtn = document.getElementById("resetFiltersBtn");
      const statusMessage = document.getElementById("statusMessage");
      const cards = Array.from(document.querySelectorAll("#productGrid .product-card"));

      function applyFilters() {
        const query = (searchInput?.value || "").trim().toLowerCase();
        const selectedCategory = (categorySelect?.value || "all").toLowerCase();
        let visibleCount = 0;

        cards.forEach(card => {
          const name = card.dataset.name || "";
          const category = card.dataset.category || "";
          const description = card.dataset.description || "";

          const matchesSearch =
            query === "" ||
            name.includes(query) ||
            category.includes(query) ||
            description.includes(query);

          const matchesCategory =
            selectedCategory === "all" || category === selectedCategory;

          const show = matchesSearch && matchesCategory;
          card.style.display = show ? "" : "none";
          if (show) visibleCount++;
        });

        if (statusMessage && cards.length > 0) {
          statusMessage.textContent =
            visibleCount === 0
              ? "No products match your search or filter."
              : `Showing ${visibleCount} product${visibleCount === 1 ? "" : "s"}`;
        }
      }

      searchInput?.addEventListener("input", applyFilters);
      categorySelect?.addEventListener("change", applyFilters);
      resetBtn?.addEventListener("click", () => {
        if (searchInput) searchInput.value = "";
        if (categorySelect) categorySelect.value = "all";
        applyFilters();
      });
    });
  </script>
</body>
</html>
