<!--
Contributed By: Rayme Ryan Anak Roxy (106122)
--!>
<?php
require_once 'db_connect.php';
require_once 'admin_auth.php';

require_admin($pdo);

if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: login.php?redirect=admin-products.php');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function h($val): string {
    return htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8');
}

$message = '';
$error = '';

$categories = $pdo->query(
    "SELECT category_id, category_name FROM category ORDER BY category_name"
)->fetchAll();

$vendors = $pdo->query(
    "SELECT vendor_id, vendor_name FROM vendor ORDER BY vendor_name"
)->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $error = 'Invalid security token. Please refresh and try again.';
    } else {
        $action = $_POST['action'] ?? '';
        $uploadedFilePath = null;

        try {
            // ADD PRODUCT
            if ($action === 'add_product') {
                $name = trim($_POST['name'] ?? '');
                $categoryId = (int)($_POST['category_id'] ?? 0);
                $vendorId = (int)($_POST['vendor_id'] ?? 0);
                $price = (float)($_POST['price'] ?? 0);
                $stock = (int)($_POST['stock'] ?? 0);
                $description = trim($_POST['description'] ?? '');

                $imageUrl = 'images/placeholder.jpg';
                $isAvailable = isset($_POST['is_available']) ? 1 : 0;
                $requiresAge = isset($_POST['requires_age_verification']) ? 1 : 0;

                // Validate product details
                if (
                    $name === '' ||
                    strlen($name) < 3 ||
                    strlen($name) > 100 ||
                    $categoryId <= 0 ||
                    $vendorId <= 0 ||
                    $price <= 0 ||
                    $price > 99999.99 ||
                    $stock < 0 ||
                    $stock > 9999 ||
                    strlen($description) < 20 ||
                    strlen($description) > 1000
                ) {
                    $error = 'Please check your product details. Name must contain 3–100 characters, and description must contain 20–1000 characters.';
                }

                // Validate and upload product image
                if (
                    $error === '' &&
                    isset($_FILES['product_image']) &&
                    $_FILES['product_image']['error'] !== UPLOAD_ERR_NO_FILE
                ) {
                    $file = $_FILES['product_image'];
                    $maxBytes = 5 * 1024 * 1024;

                    $allowedTypes = [
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png'
                    ];

                    if ($file['error'] !== UPLOAD_ERR_OK) {
                        if (
                            $file['error'] === UPLOAD_ERR_INI_SIZE ||
                            $file['error'] === UPLOAD_ERR_FORM_SIZE
                        ) {
                            $error = 'Image is too large. Please upload an image under 5 MB.';
                        } elseif ($file['error'] === UPLOAD_ERR_PARTIAL) {
                            $error = 'Image upload was interrupted. Please try again.';
                        } else {
                            $error = 'Image upload failed. Please try again.';
                        }
                    } elseif ($file['size'] > $maxBytes) {
                        $error = 'Image must be 5 MB or smaller.';
                    } else {
                        $finfo = new finfo(FILEINFO_MIME_TYPE);
                        $mimeType = $finfo->file($file['tmp_name']);

                        if (!isset($allowedTypes[$mimeType])) {
                            $error = 'Only JPG and PNG images are allowed.';
                        } else {
                            $uploadDir = __DIR__ . '/images/products';

                            if (
                                !is_dir($uploadDir) &&
                                !mkdir($uploadDir, 0755, true)
                            ) {
                                $error = 'Could not create the product images folder.';
                            } else {
                                $filename = bin2hex(random_bytes(16)) .
                                    '.' . $allowedTypes[$mimeType];

                                $targetPath = $uploadDir . '/' . $filename;

                                if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
                                    $error = 'Failed to save the uploaded image.';
                                } else {
                                    $uploadedFilePath = $targetPath;
                                    $imageUrl = 'images/products/' . $filename;
                                }
                            }
                        }
                    }
                }

                // Insert product into database
                if ($error === '') {
                    $stmt = $pdo->prepare("
                        INSERT INTO product (
                            category_id,
                            vendor_id,
                            name,
                            description,
                            price,
                            stock,
                            image_filename,
                            is_available,
                            requires_age_verification
                        ) VALUES (
                            :category_id,
                            :vendor_id,
                            :name,
                            :description,
                            :price,
                            :stock,
                            :image_filename,
                            :is_available,
                            :requires_age_verification
                        )
                    ");

                    $stmt->execute([
                        ':category_id' => $categoryId,
                        ':vendor_id' => $vendorId,
                        ':name' => $name,
                        ':description' => $description,
                        ':price' => $price,
                        ':stock' => $stock,
                        ':image_filename' => $imageUrl,
                        ':is_available' => $isAvailable,
                        ':requires_age_verification' => $requiresAge
                    ]);

                    $message = 'Product added successfully.';
                    $uploadedFilePath = null;
                }

            // UPDATE PRODUCT STOCK AND AVAILABILITY
            } elseif ($action === 'update_stock') {
                $productId = (int)($_POST['product_id'] ?? 0);
                $stock = (int)($_POST['stock'] ?? 0);
                $isAvailable = isset($_POST['is_available']) ? 1 : 0;

                if ($productId <= 0 || $stock < 0 || $stock > 9999) {
                    $error = 'Invalid product or stock quantity.';
                } else {
                    $stmt = $pdo->prepare("
                        UPDATE product
                        SET stock = :stock,
                            is_available = :is_available
                        WHERE product_id = :product_id
                    ");

                    $stmt->execute([
                        ':stock' => $stock,
                        ':is_available' => $isAvailable,
                        ':product_id' => $productId
                    ]);

                    $message = 'Product updated successfully.';
                }

            // DELETE PRODUCT
            } elseif ($action === 'delete_product') {
                $productId = (int)($_POST['product_id'] ?? 0);

                if ($productId <= 0) {
                    $error = 'Invalid product selected.';
                } else {
                    $stmt = $pdo->prepare("
                        DELETE FROM product
                        WHERE product_id = :product_id
                    ");

                    $stmt->execute([
                        ':product_id' => $productId
                    ]);

                    $message = $stmt->rowCount() > 0
                        ? 'Product deleted successfully.'
                        : 'Product was not found.';
                }
            }

        } catch (PDOException $e) {
            if ($uploadedFilePath !== null && is_file($uploadedFilePath)) {
                unlink($uploadedFilePath);
            }

            error_log('Admin products error: ' . $e->getMessage());

            $error = 'Database operation failed. Please check the product details and try again.';
        }
    }
}

// Retrieve all products
$products = $pdo->query("
    SELECT
        p.*,
        c.category_name,
        v.vendor_name
    FROM product p
    LEFT JOIN category c ON c.category_id = p.category_id
    LEFT JOIN vendor v ON v.vendor_id = p.vendor_id
    ORDER BY p.product_id ASC
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Products — Borneo Elixir</title>

    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/admin.css">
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
            <a href="admin-products.php" class="active">Products</a>
            <a href="admin-orders.php">Orders</a>
            <a href="admin-members.php">Members</a>
            <a href="logout.php" class="logout-btn">Logout</a>
        </nav>

    </div>
</header>

<main class="container admin-container">

    <section class="admin-heading">
        <p class="eyebrow">Inventory Management</p>
        <h1>Products</h1>
    </section>

    <?php if ($message !== ''): ?>
        <p class="status-message" style="color: #4ade80;">
            <?= h($message) ?>
        </p>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <p class="status-message" style="color: #f87171;">
            <?= h($error) ?>
        </p>
    <?php endif; ?>

    <!-- ADD PRODUCT FORM -->
    <section class="dashboard-section" style="margin-bottom: 2rem;">

        <h2>Add New Product</h2>

        <form
            method="POST"
            action="admin-products.php"
            enctype="multipart/form-data"
            style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem;"
        >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= h($_SESSION['csrf_token']) ?>"
            >

            <input type="hidden" name="action" value="add_product">

            <div class="form-group">
                <label for="name">Product Name *</label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    minlength="3"
                    maxlength="100"
                    required
                >
            </div>

            <div class="form-group">
                <label for="category_id">Category *</label>

                <select id="category_id" name="category_id" required>
                    <option value="">-- Select --</option>

                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int)$c['category_id'] ?>">
                            <?= h($c['category_name']) ?>
                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

            <div class="form-group">
                <label for="vendor_id">Vendor *</label>

                <select id="vendor_id" name="vendor_id" required>
                    <option value="">-- Select --</option>

                    <?php foreach ($vendors as $v): ?>
                        <option value="<?= (int)$v['vendor_id'] ?>">
                            <?= h($v['vendor_name']) ?>
                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

            <div class="form-group">
                <label for="price">Price (RM) *</label>

                <input
                    type="number"
                    step="0.01"
                    min="0.01"
                    max="99999.99"
                    id="price"
                    name="price"
                    required
                >
            </div>

            <div class="form-group">
                <label for="stock">Stock *</label>

                <input
                    type="number"
                    min="0"
                    max="9999"
                    id="stock"
                    name="stock"
                    value="10"
                    required
                >
            </div>

            <div class="form-group">
                <label for="product_image">Product Image</label>

                <input
                    type="file"
                    id="product_image"
                    name="product_image"
                    accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                >

                <small style="color: var(--text-muted);">
                    Optional — JPG or PNG only (max 5 MB).
                </small>
            </div>

            <div class="form-group" style="grid-column: 1 / -1;">
                <label for="description">Description *</label>

                <textarea
                    id="description"
                    name="description"
                    rows="2"
                    minlength="20"
                    maxlength="1000"
                    required
                ></textarea>
            </div>

            <div style="display: flex; gap: 1.5rem; align-items: center; grid-column: 1 / -1;">

                <label>
                    <input
                        type="checkbox"
                        name="is_available"
                        value="1"
                        checked
                    >
                    Available
                </label>

                <label>
                    <input
                        type="checkbox"
                        name="requires_age_verification"
                        value="1"
                    >
                    Requires 21+ Verification
                </label>

                <button type="submit" class="btn btn-primary">
                    Add Product
                </button>

            </div>

        </form>

    </section>

    <!-- PRODUCT LIST -->
    <section class="dashboard-section">

        <h2>All Products (<?= count($products) ?>)</h2>

        <div class="table-wrapper">

            <table class="data-table">

                <thead>
                    <tr>
                        <th class="col-id">ID</th>
                        <th class="col-name">Name</th>
                        <th>Category</th>
                        <th>Vendor</th>
                        <th class="col-price">Price (RM)</th>
                        <th class="col-stock">Stock</th>
                        <th class="col-available">Available</th>
                        <th class="col-actions">Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($products as $p): ?>

                        <?php
                            $pid = (int)$p['product_id'];
                            $isActive = (int)$p['is_available'] === 1;
                        ?>

                        <tr class="<?= $isActive ? '' : 'is-inactive' ?>">

                            <td class="col-id">
                                <?= $pid ?>
                            </td>

                            <td class="col-name">
                                <?= h($p['name']) ?>
                            </td>

                            <td>
                                <?= h($p['category_name'] ?? '-') ?>
                            </td>

                            <td>
                                <?= h($p['vendor_name'] ?? '-') ?>
                            </td>

                            <td class="col-price">
                                <?= number_format((float)$p['price'], 2) ?>
                            </td>

                            <td class="col-stock">

                                <form
                                    id="update-product-<?= $pid ?>"
                                    method="POST"
                                    action="admin-products.php"
                                >
                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= h($_SESSION['csrf_token']) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="update_stock"
                                    >

                                    <input
                                        type="hidden"
                                        name="product_id"
                                        value="<?= $pid ?>"
                                    >
                                </form>

                                <input
                                    type="number"
                                    name="stock"
                                    form="update-product-<?= $pid ?>"
                                    value="<?= (int)$p['stock'] ?>"
                                    min="0"
                                    max="9999"
                                    class="table-stock-input"
                                    aria-label="Stock for <?= h($p['name']) ?>"
                                >

                            </td>

                            <td class="col-available">

                                <label
                                    class="availability-toggle"
                                    title="Toggle product availability"
                                >
                                    <input
                                        type="checkbox"
                                        name="is_available"
                                        value="1"
                                        form="update-product-<?= $pid ?>"
                                        <?= $isActive ? 'checked' : '' ?>
                                    >

                                    <span>Active</span>
                                </label>

                            </td>

                            <td class="col-actions">

                                <div class="row-actions">

                                    <button
                                        type="submit"
                                        form="update-product-<?= $pid ?>"
                                        class="btn table-btn table-btn-save"
                                    >
                                        Save
                                    </button>

                                    <form
                                        method="POST"
                                        action="admin-products.php"
                                        onsubmit="return confirm('Delete this product?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= h($_SESSION['csrf_token']) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="delete_product"
                                        >

                                        <input
                                            type="hidden"
                                            name="product_id"
                                            value="<?= $pid ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="btn table-btn table-btn-delete"
                                        >
                                            Delete
                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (empty($products)): ?>
                        <tr>
                            <td colspan="8" style="text-align: center;">
                                No products found.
                            </td>
                        </tr>
                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

<script>
    const imageInput = document.getElementById('product_image');

    if (imageInput) {
        imageInput.addEventListener('change', () => {
            const file = imageInput.files[0];

            if (!file) {
                return;
            }

            const parts = file.name.split('.');
            const ext = parts.length > 1
                ? parts.pop().toLowerCase()
                : '';

            const allowedExt = ['jpg', 'jpeg', 'png'];
            const allowedMime = ['image/jpeg', 'image/png'];

            if (
                !allowedExt.includes(ext) ||
                (file.type && !allowedMime.includes(file.type))
            ) {
                alert('Only JPG (.jpg, .jpeg) and PNG (.png) images are allowed.');
                imageInput.value = '';
            }
        });
    }
</script>

</body>
</html>
