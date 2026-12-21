<?php
//--- start session and connect to database ---
session_start();

// loads db_connect.php so we can use the $pdo database connection.
require_once 'db_connect.php';

// --- blocks public users from accessing checkout.php without logging in first ---
// If 'user_id' is NOT saved in $_SESSION, redirect them to login.php.
if (empty($_SESSION['user_id'])) {
    header("Location: login.php?redirect=checkout.php");
    exit(); // code execution stops
}

// Save the logged-in user's ID
$user_id = (int) $_SESSION['user_id'];

// empty list to store any validation error messages.
$errors = [];

// stays null until the order succeeds,then it holds the receipt data.
$receipt = null;

// CSRF protection ensures the checkout form was actually submitted from our own website not others
if (empty($_SESSION['csrf_token'])) {
    // random_bytes(32) creates a secret random string & bin2hex turns it into readable text.
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ---fetch logged-in user's profile from the database---

$user_sql = "SELECT full_name, email, contact_number, address_line, postcode, city, state 
             FROM `user` 
             WHERE user_id = ? AND is_active = 1";
//safely fetch the user's profile from the `user` table.
$user_stmt = $pdo->prepare($user_sql);
$user_stmt->execute([$user_id]);
$user = $user_stmt->fetch(); // fetch() returns false if no row is found, or an associative array if found.

// --- fetch cart items from session and validate against database ---

// cart.php stores items in $_SESSION['cart'] as [product_id => quantity].
$session_cart = $_SESSION['cart'] ?? [];
$cart_items = [];       // details (name, price, stock) of each cart item.
$subtotal = 0.00;       // Total price of items before discount and shipping.
$total_qty = 0;         // Total number of items in the cart.
$has_tuak = false;      // Tracks if the user is buying Tuak 

if (!empty($session_cart) && is_array($session_cart)) {
    // Loop through each item in the user's session cart one by one.
    $prod_stmt = $pdo->prepare("SELECT product_id, name, price, stock, is_available, requires_age_verification 
                                FROM `product` 
                                WHERE product_id = ?");

    foreach ($session_cart as $product_id => $qty) {
        $product_id = (int) $product_id;
        $qty = (int) $qty;

        // Fetch the latest price and stock directly from MySQL.
        $prod_stmt->execute([$product_id]);
        $product = $prod_stmt->fetch();

        // Skip and remove the item if it doesn't exist or is out of stock.
        if (!$product || (int)$product['is_available'] !== 1 || (int)$product['stock'] <= 0 || $qty <= 0) {
            unset($_SESSION['cart'][$product_id]);
            continue;
        }

        // Prevent cart quantity from exceeding available stock.
        if ($qty > (int)$product['stock']) {
            $qty = (int)$product['stock'];
            $_SESSION['cart'][$product_id] = $qty;
        }

        // Calculate line total (price x quantity) and add to subtotal.
        $price = (float) $product['price'];
        $line_total = $price * $qty;
        $subtotal = $subtotal + $line_total;
        $total_qty = $total_qty + $qty;

        // Check if this product requires 21+ non-Muslim verification (Tuak category).
        if ((int)$product['requires_age_verification'] === 1) {
            $has_tuak = true;
        }

        // Add this validated item to our $cart_items list for display & checkout.
        $cart_items[] = [
            'product_id' => $product_id,
            'name'       => $product['name'],
            'price'      => $price,
            'stock'      => (int) $product['stock'],
            'quantity'   => $qty,
            'line_total' => $line_total
        ];
    }
}

// If the cart is empty and the user didn't just submit an order, send them back to cart.php.
if (empty($cart_items) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: cart.php");
    exit();
}

// --- submits order when the user clicks "Place Order" button ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Verify CSRF Token (security measure to prevent cross-site request forgery attacks)
    $posted_token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $posted_token)) {
        $errors[] = "Security token mismatch (duplicate submission blocked). Please refresh the page and try again.";
    }

    // Check if cart is now empty (for example, after refreshing a completed order)
    if (empty($cart_items)) {
        $errors[] = "Your cart is currently empty. Please return to the Marketplace to shop again.";
    }

    // Read form inputs and using trim() to removes accidental spaces
    $address        = trim($_POST['address'] ?? '');
    $postcode       = trim($_POST['postcode'] ?? '');
    $city           = trim($_POST['city'] ?? '');
    $state          = trim($_POST['state'] ?? '');
    $voucher_code   = strtoupper(trim($_POST['voucher_code'] ?? '')); // Convert to UPPERCASE
    $gateway        = $_POST['gateway'] ?? '';
    $payment_method = $_POST['payment_method'] ?? '';
    $age_verified   = isset($_POST['age_verified']) ? 1 : 0;

    // -- Server-Side Input Validation --

    // adress must be between 10 and 200 characters
    if (strlen($address) < 10 || strlen($address) > 200) {
        $errors[] = "Delivery address must be between 10 and 200 characters.";
    }

    // Postcode must exactly 5 digits (0-9)
    if (!preg_match('/^[0-9]{5}$/', $postcode)) {
        $errors[] = "Postcode must be exactly 5 digits (e.g., 94300).";
    }

    // City cannot be empty
    if (empty($city) || strlen($city) > 100) {
        $errors[] = "Please enter a valid city name.";
    }

    // State match SQL database ENUM
    $valid_states = [
        'Johor','Kedah','Kelantan','Melaka','Negeri Sembilan','Pahang','Perak','Perlis',
        'Pulau Pinang','Sabah','Sarawak','Selangor','Terengganu','W.P. Kuala Lumpur',
        'W.P. Labuan','W.P. Putrajaya'
    ];
    if (!in_array($state, $valid_states, true)) {
        $errors[] = "Please select a valid Malaysian state.";
    }

    // Payment gateway & method match SQL ENUM
    $valid_gateways = ['SenangPay', 'iPay88'];
    $valid_methods  = ['FPX', 'DuitNow QR', 'TnG eWallet', 'GrabPay', 'Card'];
    if (!in_array($gateway, $valid_gateways, true) || !in_array($payment_method, $valid_methods, true)) {
        $errors[] = "Please choose a valid payment gateway and method.";
    }

    // Tuak 21+ non-Muslim confirmation checkbox
    if ($has_tuak && $age_verified !== 1) {
        $errors[] = "You must tick the 21+ non-Muslim confirmation box to buy Tuak.";
    }

    // If there are no errors, save the order in a database transaction
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();  // ensures everything inside try { } succeeds together

            $final_subtotal = 0.00;
            $verified_items = [];

            // Prepare SQL with "FOR UPDATE" to LOCK product rows during checkout.
            // bcs if 2 users buy the last 1 bottle at the exact same second, User 2 waits until User 1 finishes, preventing overselling
            $lock_stmt = $pdo->prepare("SELECT name, price, stock, is_available 
                                        FROM `product` 
                                        WHERE product_id = ? FOR UPDATE");  

            foreach ($cart_items as $item) {  
                $pid = $item['product_id'];
                $qty = $item['quantity'];

                $lock_stmt->execute([$pid]);
                $db_product = $lock_stmt->fetch();

                // Recheck stock on the server right before deducting
                if (!$db_product || (int)$db_product['is_available'] !== 1) {
                    throw new Exception("Sorry, '" . $item['name'] . "' is no longer available.");
                }
                if ($qty > (int)$db_product['stock']) {
                    throw new Exception("Insufficient stock for '" . $item['name'] . "'. Only " . $db_product['stock'] . " left.");
                }

                $line_total = round((float)$db_product['price'] * $qty, 2);
                $final_subtotal += $line_total;

                $verified_items[] = [
                    'product_id' => $pid,
                    'name'       => $db_product['name'],
                    'quantity'   => $qty,
                    'unit_price' => (float)$db_product['price'],
                    'line_total' => $line_total
                ];
            }

            // Voucher 'ELIXIR10' gives 10% discount
            $discount = 0.00;
            $used_voucher = null;
            if ($voucher_code === 'ELIXIR10') {
                $discount = round($final_subtotal * 0.10, 2);
                $used_voucher = 'ELIXIR10';
            }

            // Orders above RM 150 get a Free LAB13 Sample Vial
            $free_sample = ($final_subtotal > 150.00) ? 1 : 0;

            //Shipping Fee (RM 12 for East Malaysia, RM 18 for Peninsular)
            $east_malaysia = ['Sarawak', 'Sabah', 'W.P. Labuan'];
            $shipping_fee = in_array($state, $east_malaysia, true) ? 12.00 : 18.00;

            // Calculate final amount to pay
            $total_amount = round($final_subtotal - $discount + $shipping_fee, 2);

            // Combine address fields for order history
            $address_snapshot = $address . ", " . $postcode . " " . $city . ", " . $state;

            // Generate a unique order number
            $order_number = "BE-" . date("Ymd") . "-" . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));

            // Insert main order record into `order` table
            $insert_order = $pdo->prepare("
                INSERT INTO `order` 
                (order_number, user_id, status, subtotal, voucher_code, discount_amount, shipping_fee, total_amount, free_sample_included, age_verified, shipping_address_snapshot)
                VALUES (?, ?, 'Confirmed', ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $insert_order->execute([
                $order_number, $user_id, $final_subtotal, $used_voucher,
                $discount, $shipping_fee, $total_amount, $free_sample,
                $age_verified, $address_snapshot
            ]);

            // Get the auto-incremented order_id just created by MySQL
            $new_order_id = (int) $pdo->lastInsertId();

            // Insert each purchased item into `order_item` & deduct stock in `product`
            $insert_item = $pdo->prepare("
                INSERT INTO `order_item` (order_id, product_id, quantity, unit_price, line_total)
                VALUES (?, ?, ?, ?, ?)
            ");
            $update_stock = $pdo->prepare("
                UPDATE `product` 
                SET stock = stock - ?, 
                    is_available = IF(stock - ? <= 0, 0, 1) 
                WHERE product_id = ?
            ");

            foreach ($verified_items as $v_item) {
                $insert_item->execute([
                    $new_order_id, $v_item['product_id'], $v_item['quantity'],
                    $v_item['unit_price'], $v_item['line_total']
                ]);

                $update_stock->execute([
                    $v_item['quantity'], $v_item['quantity'], $v_item['product_id']
                ]);
            }

            // Record the dummy payment into `payment` table
            $tx_ref = strtoupper(substr($gateway, 0, 2)) . "-" . date("YmdHis") . "-" . $new_order_id;
            $paid_at = date("Y-m-d H:i:s");

            $insert_payment = $pdo->prepare("
                INSERT INTO `payment` (order_id, gateway, payment_method, amount, payment_status, transaction_ref, paid_at)
                VALUES (?, ?, ?, ?, 'Paid', ?, ?)
            ");
            $insert_payment->execute([
                $new_order_id, $gateway, $payment_method, $total_amount, $tx_ref, $paid_at
            ]);

            // Save all 3 tables (`order`, `order_item`, `payment`) and stock updates permanently in the database
            $pdo->commit();

            // Clear the shopping cart in $_SESSION and generate a fresh CSRF token
            $_SESSION['cart'] = [];
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            // Store receipt details for display after successful order
            $receipt = [
                'customer_name'   => $user['full_name'] ?? 'Valued Customer',
                'customer_email'  => $user['email'] ?? '',
                'order_number'    => $order_number,
                'subtotal'        => $final_subtotal,
                'discount'        => $discount,
                'shipping'        => $shipping_fee,
                'total_amount'    => $total_amount,
                'free_sample'     => $free_sample,
                'transaction_ref' => $tx_ref,
                'gateway'         => $gateway,
                'payment_method'  => $payment_method,
                'address'         => $address_snapshot,
                'items'           => $verified_items
            ];

        } catch (Exception $e) {
            // ROLLBACK: If any error happened, undo all SQL queries so no partial order exists.
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Checkout — Borneo Elixir</title>
  <link rel="stylesheet" href="css/style.css" />
  <link rel="stylesheet" href="css/storefront.css" />
</head>
<body>
  <!-- TOP NAVIGATION BAR -->
  <header class="site-header">
    <div class="container header-inner">
      <a href="index.php" class="brand">
        <span class="brand-name">BORNEO ELIXIR</span>
        <span class="brand-tagline">Luxury Perfumery &amp; Artisanal Heritage</span>
      </a>
      <nav class="primary-nav" id="primaryNav">
        <a href="index.php">Marketplace</a>
        <a href="index.php#categories">Categories</a>
        <a href="cart.php">Cart (<span id="cartCount"><?= $receipt ? 0 : $total_qty ?></span>)</a>
        <a href="logout.php" class="nav-logout">Logout</a>
      </nav>
    </div>
  </header>

  <main class="container checkout-grid" style="padding: 2rem 0;">

    <?php if ($receipt !== null): ?>
      <!-- ======================================= -->
      <!-- THANK YOU MESSAGE & RECEIPT  -->
      <!-- ======================================= -->
      <section class="order-receipt" style="grid-column: 1 / -1; background: #fff; padding: 2.5rem; border-radius: 10px; border: 1px solid #e5dccf;">
        <div style="text-align: center; padding-bottom: 1.5rem; border-bottom: 1px solid #eee; margin-bottom: 1.5rem;">
          <p style="text-transform: uppercase; letter-spacing: 2px; color: #8a5a00; font-size: 0.85rem; margin-bottom: 0.4rem;">Order Confirmed</p>
          <!-- htmlspecialchars() prevents XSS attacks when printing user names -->
          <h1 style="margin: 0 0 0.5rem; color: #2c1e12;">Thank You for Your Purchase, <?= htmlspecialchars($receipt['customer_name']) ?>!</h1>
          <p style="color: #555; max-width: 600px; margin: 0 auto;">
            We sincerely appreciate your support for Sarawakian perfumery and local artisans. A confirmation receipt has been sent to <strong><?= htmlspecialchars($receipt['customer_email']) ?></strong>.
          </p>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1rem; background: #faf7f2; padding: 1.25rem; border-radius: 8px; margin-bottom: 1.5rem;">
          <div>
            <p style="margin: 0.25rem 0;"><strong>Order Number:</strong> <?= htmlspecialchars($receipt['order_number']) ?></p>
            <p style="margin: 0.25rem 0;"><strong>Order Status:</strong> <span style="color: green; font-weight: 600;">Confirmed</span></p>
          </div>
          <div>
            <p style="margin: 0.25rem 0;"><strong>Transaction Ref:</strong> <?= htmlspecialchars($receipt['transaction_ref']) ?></p>
            <p style="margin: 0.25rem 0;"><strong>Payment Method:</strong> <?= htmlspecialchars($receipt['gateway']) ?> (<?= htmlspecialchars($receipt['payment_method']) ?>)</p>
          </div>
        </div>

        <p><strong>Delivery Address:</strong> <?= htmlspecialchars($receipt['address']) ?></p>

        <?php if ($receipt['free_sample'] === 1): ?>
          <p style="background: #f3efe6; color: #65472e; padding: 0.75rem 1rem; border-radius: 6px; font-weight: 600;">
            &#10024; Complimentary Gift Included: Free LAB13 Artisanal Sample Vial (Order above RM 150.00)!
          </p>
        <?php endif; ?>

        <h3 style="margin-top: 1.5rem;">Items Purchased</h3>
        <ul style="list-style: none; padding: 0; border-top: 1px solid #eee;">
          <?php foreach ($receipt['items'] as $item): ?>
            <li style="display: flex; justify-content: space-between; padding: 0.65rem 0; border-bottom: 1px solid #eee;">
              <span><?= htmlspecialchars($item['name']) ?> &times; <?= $item['quantity'] ?></span>
              <strong>RM <?= number_format($item['line_total'], 2) ?></strong>
            </li>
          <?php endforeach; ?>
        </ul>

        <div style="max-width: 340px; margin-left: auto; margin-top: 1rem;">
          <p style="display: flex; justify-content: space-between; margin: 0.35rem 0;"><span>Subtotal:</span> <span>RM <?= number_format($receipt['subtotal'], 2) ?></span></p>
          <p style="display: flex; justify-content: space-between; margin: 0.35rem 0;"><span>Discount:</span> <span>-RM <?= number_format($receipt['discount'], 2) ?></span></p>
          <p style="display: flex; justify-content: space-between; margin: 0.35rem 0;"><span>Shipping Fee:</span> <span>RM <?= number_format($receipt['shipping'], 2) ?></span></p>
          <p style="display: flex; justify-content: space-between; font-size: 1.2rem; border-top: 2px solid #2c1e12; padding-top: 0.5rem;">
            <strong>Total Paid:</strong> <strong>RM <?= number_format($receipt['total_amount'], 2) ?></strong>
          </p>
        </div>

        <div style="margin-top: 2rem; text-align: center;">
          <a href="index.php" class="btn btn-primary">Continue Shopping</a>
        </div>
      </section>

    <?php else: ?>
      <!-- =============================== -->
      <!-- CHECKOUT FORM -->
      <!-- =============================== -->
      <?php if (empty($cart_items)): ?>
        <!-- Shown if user refreshes the receipt page -->
        <div style="grid-column: 1 / -1; background: #fff; padding: 2rem; border-radius: 10px; border: 1px solid #e5dccf; text-align: center;">
          <?php if (!empty($errors)): ?>
            <div class="status-message" style="color: #b00020; background: #fdecea; padding: 1rem; border-radius: 6px; margin-bottom: 1.5rem; text-align: left;">
              <strong>Notice:</strong>
              <ul>
                <?php foreach ($errors as $err): ?>
                  <li><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php endif; ?>
          <p style="margin-bottom: 1rem;">No pending items left in your cart.</p>
          <a href="index.php" class="btn btn-primary">Return to Marketplace</a>
        </div>
      
      <?php else: ?>
        <!-- checkout form when cart has items -->
      <form id="checkoutForm" method="POST" action="checkout.php">
        <h1>Checkout</h1>

        <!-- Show any validation or stock error messages safely -->
        <?php if (!empty($errors)): ?>
          <div class="status-message" style="color: #b00020; background: #fdecea; padding: 1rem; border-radius: 6px; margin-bottom: 1rem;">
            <strong>Please fix the following:</strong>
            <ul>
              <?php foreach ($errors as $err): ?>
                <li><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <!-- Hidden CSRF token field -->
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>" />

        <fieldset>
          <legend>Delivery Details</legend>

          <div class="form-group">
            <label for="fullName">Full Name</label>
            <input type="text" id="fullName" readonly value="<?= htmlspecialchars($user['full_name'] ?? '') ?>" />
          </div>

          <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" readonly value="<?= htmlspecialchars($user['email'] ?? '') ?>" />
          </div>

          <div class="form-group">
            <label for="phone">Contact Number</label>
            <input type="tel" id="phone" readonly value="<?= htmlspecialchars($user['contact_number'] ?? '') ?>" />
          </div>

          <div class="form-group">
            <label for="address">Delivery Address (10–200 characters)</label>
            <input type="text" id="address" name="address" required minlength="10" maxlength="200"
                   value="<?= htmlspecialchars($_POST['address'] ?? $user['address_line'] ?? '') ?>" />
          </div>

          <div class="form-group">
            <label for="postcode">Postcode (5 digits)</label>
            <input type="text" id="postcode" name="postcode" required pattern="[0-9]{5}" maxlength="5"
                   value="<?= htmlspecialchars($_POST['postcode'] ?? $user['postcode'] ?? '') ?>" />
          </div>

          <div class="form-group">
            <label for="city">City</label>
            <input type="text" id="city" name="city" required
                   value="<?= htmlspecialchars($_POST['city'] ?? $user['city'] ?? '') ?>" />
          </div>

          <div class="form-group">
            <label for="state">State</label>
            <select id="state" name="state" required>
              <option value="">-- Select State --</option>
              <?php
              $states = ['Johor','Kedah','Kelantan','Melaka','Negeri Sembilan','Pahang','Perak','Perlis','Pulau Pinang','Sabah','Sarawak','Selangor','Terengganu','W.P. Kuala Lumpur','W.P. Labuan','W.P. Putrajaya'];
              $selected_state = $_POST['state'] ?? $user['state'] ?? '';
              foreach ($states as $st):
              ?>
                <option value="<?= $st ?>" <?= $selected_state === $st ? 'selected' : '' ?>><?= $st ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </fieldset>

        <fieldset style="margin-top: 1.5rem;">
          <legend>Payment &amp; Promotions</legend>

          <div class="form-group">
            <label for="voucher_code">Promo Voucher (Optional — Try <code>ELIXIR10</code>)</label>
            <input type="text" id="voucher_code" name="voucher_code" placeholder="ELIXIR10"
                   value="<?= htmlspecialchars($_POST['voucher_code'] ?? '') ?>" />
          </div>

          <div class="form-group">
            <label for="gateway">Payment Gateway</label>
            <select id="gateway" name="gateway" required>
              <option value="SenangPay">SenangPay</option>
              <option value="iPay88">iPay88</option>
            </select>
          </div>

          <div class="form-group">
            <label for="payment_method">Payment Method</label>
            <select id="payment_method" name="payment_method" required>
              <option value="FPX">FPX Online Banking</option>
              <option value="DuitNow QR">DuitNow QR</option>
              <option value="TnG eWallet">Touch 'n Go eWallet</option>
              <option value="GrabPay">GrabPay</option>
              <option value="Card">Visa / Mastercard</option>
            </select>
          </div>

          <!-- Only appears if the user has a Tuak bottle in their cart -->
          <?php if ($has_tuak): ?>
            <div class="form-group" style="background: #fff8e6; padding: 0.75rem; border-left: 4px solid #d97706;">
              <label>
                <input type="checkbox" name="age_verified" value="1" required />
                I confirm that I am 21 years of age or older and non-Muslim (Required for Tuak beverages).
              </label>
            </div>
          <?php endif; ?>
        </fieldset>

        <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 1rem;">Place Order</button>
      </form>

      <!-- ORDER SUMMARY -->
      <aside class="order-summary" id="orderSummary">
        <h2>Order Summary</h2>
        <ul style="list-style: none; padding: 0;">
          <?php foreach ($cart_items as $item): ?>
            <li style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
              <span><?= htmlspecialchars($item['name']) ?> (&times;<?= $item['quantity'] ?>)</span>
              <strong>RM <?= number_format($item['line_total'], 2) ?></strong>
            </li>
          <?php endforeach; ?>
        </ul>
        <hr />
        <p style="display: flex; justify-content: space-between;">
          <span>Items Subtotal:</span>
          <strong>RM <?= number_format($subtotal, 2) ?></strong>
        </p>
        <p style="display: flex; justify-content: space-between; font-size: 0.9rem; color: #555;">
          <span>Shipping (East MY RM12 / West MY RM18):</span>
          <span>Calculated at payment</span>
        </p>
        <?php if ($subtotal > 150.00): ?>
          <p style="color: green; font-size: 0.9rem;">&#10003; Qualifies for Free LAB13 Sample Vial!</p>
        <?php endif; ?>
      </aside>
    <?php endif; ?>

    <?php endif; ?>

  </main>
</body>
</html>