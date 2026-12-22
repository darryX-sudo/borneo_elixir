<?php
// Contributed By: Teoh Yi Jie (106545)
// Load the shared database connection and administrator authentication functions.
require_once 'db_connect.php';
require_once 'admin_auth.php';

// Identify requests that ask this file for dashboard data
$isDashboardApi = isset($_GET['action']) && $_GET['action'] === 'dashboard';
// Protect the dashboard and only an authorised administrator may continue.
require_admin($pdo, $isDashboardApi);

try {
    // Create database connection using PDO
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );

    // Enable error reporting
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Fetch results as associative arrays
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);


} catch (PDOException $e) {
    error_log("Database connection failed: " . $e->getMessage());
    die("Database connection failed. Please try again later.");
}

// Handle dashboard AJAX requests before displaying HTML page.
if (isset($_GET['action']) && $_GET['action'] === 'dashboard') {

    header('Content-Type: application/json; charset=utf-8');

    try {
        // Read the filters sent by JavaScript. Empty dates mean no date restriction and 'all' means every category.
        $startDate = $_GET['start_date'] ?? '';
        $endDate = $_GET['end_date'] ?? '';
        $categoryId = $_GET['category_id'] ?? 'all';

        // Validate date inputs.
        // The required input format is YYYY-MM-DD.
        foreach (['start_date' => $startDate, 'end_date' => $endDate] as $field => $date) {
            if ($date !== '') {
                // Parse the input using the expected date format.
                $parsedDate = DateTime::createFromFormat('!Y-m-d', $date);
                // Reject dates that cannot be parsed or do not round-trip to the original date.
                if (!$parsedDate || $parsedDate->format('Y-m-d') !== $date) {
                    http_response_code(400);
                    echo json_encode([
                        'success' => false,
                        'message' => 'Invalid date filter.'
                    ]);
                    exit;
                }
            }
        }

        // Make sure the start date is not later than the end date.
        if ($startDate !== '' && $endDate !== '' && $startDate > $endDate) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Start date cannot be later than end date.'
            ]);
            exit;
        }

        // A specific category must be a positive integer
        // 'all' is the special option.
        if ($categoryId !== 'all' &&
            (!ctype_digit((string)$categoryId) || (int)$categoryId < 1)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Invalid category filter.'
            ]);
            exit;
        }

        // Return common filters for queries involving orders.
        $buildOrderFilters = function () use ($startDate, $endDate, $categoryId) {
            $conditions = [];
            $params = [];

            // If a start date was provided, keep orders with a paid_at date on/after it.
            if ($startDate !== '') {
                $conditions[] = "
                    EXISTS (
                        SELECT 1
                        FROM payment pf
                        WHERE pf.order_id = o.order_id
                          AND pf.paid_at IS NOT NULL
                          AND DATE(pf.paid_at) >= :start_date
                    )
                ";
                $params[':start_date'] = $startDate;
            }

            // If an end date was provided, keep orders with a paid_at date on/before it.
            if ($endDate !== '') {
                $conditions[] = "
                    EXISTS (
                        SELECT 1
                        FROM payment pf2
                        WHERE pf2.order_id = o.order_id
                          AND pf2.paid_at IS NOT NULL
                          AND DATE(pf2.paid_at) <= :end_date
                    )
                ";
                $params[':end_date'] = $endDate;
            }

            // If one category is selected, keep orders containing a product from that category.
            if ($categoryId !== 'all') {
                $conditions[] = "
                    EXISTS (
                        SELECT 1
                        FROM order_item oi_filter
                        JOIN product pr_filter
                          ON pr_filter.product_id = oi_filter.product_id
                        WHERE oi_filter.order_id = o.order_id
                          AND pr_filter.category_id = :category_id
                    )
                ";
                $params[':category_id'] = (int)$categoryId;
            }

            // Join all active conditions with AND
            // Use an empty string when no filters are selected.
            $where = count($conditions) > 0
                ? ' AND ' . implode(' AND ', $conditions)
                : '';

            return [$where, $params];
        };

        // 1. Category options.
        $categoryStmt = $pdo->query("
            SELECT category_id AS id, category_name AS name
            FROM category
            ORDER BY category_name
        ");
        $categories = $categoryStmt->fetchAll();

        // 2. Total sales from successful payments.
        // SUM adds payment amounts
        // COALESCE returns 0 when there are no matching payments.
        [$where, $params] = $buildOrderFilters();

        $salesStmt = $pdo->prepare("
            SELECT COALESCE(SUM(pay.amount), 0) AS total_sales
            FROM payment pay
            JOIN `order` o ON o.order_id = pay.order_id
            WHERE pay.payment_status = 'Paid'
              AND pay.paid_at IS NOT NULL
              $where
        ");
        $salesStmt->execute($params);
        $totalSales = (float)$salesStmt->fetchColumn();

        // 3. Total transactions.
        [$where, $params] = $buildOrderFilters();

        $transactionStmt = $pdo->prepare("
            SELECT COUNT(DISTINCT o.order_id)
            FROM `order` o
            WHERE 1 = 1 $where
        ");
        $transactionStmt->execute($params);
        $totalTransactions = (int)$transactionStmt->fetchColumn();

        // 4. Active members.
        $memberStmt = $pdo->query("
            SELECT COUNT(*)
            FROM user
            WHERE role = 'member'
              AND is_active = 1
        ");
        $totalMembers = (int)$memberStmt->fetchColumn();

        // 5. Products, optionally filtered by category.
        if ($categoryId === 'all') {
            $productStmt = $pdo->query("
                SELECT COUNT(*)
                FROM product
            ");
            $lowStockStmt = $pdo->query("
                SELECT name, stock
                FROM product
                WHERE stock <= 5
                ORDER BY stock ASC, name ASC
            ");
        } else {
            $productStmt = $pdo->prepare("
                SELECT COUNT(*)
                FROM product
                WHERE category_id = :category_id
            ");
            $productStmt->execute([':category_id' => (int)$categoryId]);

            $lowStockStmt = $pdo->prepare("
                SELECT name, stock
                FROM product
                WHERE category_id = :category_id
                  AND stock <= 5
                ORDER BY stock ASC, name ASC
            ");
            $lowStockStmt->execute([':category_id' => (int)$categoryId]);
        }

        $totalProducts = (int)$productStmt->fetchColumn();
        $lowStockProducts = $lowStockStmt->fetchAll();
        $lowStockCount = count($lowStockProducts);

        // 6. Sales by category.
        [$where, $params] = $buildOrderFilters();

        $categorySalesStmt = $pdo->prepare("
            SELECT
                c.category_name AS category,
                COALESCE(SUM(oi.line_total), 0) AS sales
            FROM `order` o
            JOIN order_item oi ON oi.order_id = o.order_id
            JOIN product p ON p.product_id = oi.product_id
            JOIN category c ON c.category_id = p.category_id
            WHERE EXISTS (
                SELECT 1
                FROM payment pay
                WHERE pay.order_id = o.order_id
                  AND pay.payment_status = 'Paid'
                  AND pay.paid_at IS NOT NULL
            )
            $where
            GROUP BY c.category_id, c.category_name
            ORDER BY sales DESC
        ");
        $categorySalesStmt->execute($params);
        $salesByCategory = $categorySalesStmt->fetchAll();

        // 7. Sales over time, based on successful payment dates.
        [$where, $params] = $buildOrderFilters();

        $salesTimeStmt = $pdo->prepare("
            SELECT
                DATE(pay.paid_at) AS date,
                SUM(pay.amount) AS sales
            FROM payment pay
            JOIN `order` o ON o.order_id = pay.order_id
            WHERE pay.payment_status = 'Paid'
              AND pay.paid_at IS NOT NULL
              $where
            GROUP BY DATE(pay.paid_at)
            ORDER BY DATE(pay.paid_at) ASC
        ");
        $salesTimeStmt->execute($params);
        $salesOverTime = $salesTimeStmt->fetchAll();

        // 8. Transaction overview by order status.
        [$where, $params] = $buildOrderFilters();

        $statusStmt = $pdo->prepare("
            SELECT
                o.status,
                COUNT(DISTINCT o.order_id) AS count
            FROM `order` o
            WHERE 1 = 1 $where
            GROUP BY o.status
            ORDER BY o.status
        ");
        $statusStmt->execute($params);
        $transactionsByStatus = $statusStmt->fetchAll();

        // Return JSON for admin.js.
        echo json_encode([
            'success' => true,
            'message' => 'Dashboard data loaded successfully.',
            'summary' => [
                'total_sales' => $totalSales,
                'transactions' => $totalTransactions,
                'members' => $totalMembers,
                'products' => $totalProducts,
                'low_stock' => $lowStockCount
            ],
            'categories' => $categories,
            'sales_by_category' => $salesByCategory,
            'sales_over_time' => $salesOverTime,
            'transactions_by_status' => $transactionsByStatus,
            'low_stock_products' => $lowStockProducts
        ]);

    } catch (Throwable $e) {
        error_log("Dashboard error: " . $e->getMessage());

        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Unable to load dashboard data.'
        ]);
    }

    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Borneo Elixir | Admin Dashboard</title>

    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/admin.css">
</head>

<body class="admin-page">

    <!-- Shared Header -->
    <header class="site-header">
        <div class="container header-inner">

            <a href="index.html" class="brand">
                <span class="brand-name">BORNEO ELIXIR</span>
                <span class="brand-tagline">
                    Administrator Panel
                </span>
            </a>

            <button
                type="button"
                class="nav-toggle"
                id="navToggle"
                aria-expanded="false"
                aria-controls="adminNav"
                aria-label="Toggle navigation">
                ☰
            </button>

            <nav class="primary-nav"
                 id="adminNav"
                 aria-label="Admin Navigation">

                <a href="admin.html">Dashboard</a>
                <a href="admin-products.php">Products</a>
                <a href="admin-orders.php">Orders</a>
                <a href="admin-members.php">Members</a>
                <a href="logout.php" id="logoutBtn" class="logout-btn">
                    Logout
                </a>

            </nav>
        </div>
    </header>

    <main class="container admin-container">

        <section class="admin-heading">
            <p class="eyebrow">Management System</p>
            <h1>Admin Dashboard</h1>
            <p>Monitor Borneo Elixir marketplace performance.</p>
        </section>

        <!-- Dashboard Filters -->
        <section class="dashboard-filters">

            <div class="control-group">
                <label for="startDate">Start Date</label>
                <input type="date" id="startDate">
            </div>

            <div class="control-group">
                <label for="endDate">End Date</label>
                <input type="date" id="endDate">
            </div>

            <div class="control-group">
                <label for="dashboardCategory">Category</label>
                <select id="dashboardCategory">
                    <option value="all">All Categories</option>
                </select>
            </div>

            <button type="button"
                    class="btn btn-primary"
                    id="applyFiltersBtn">
                Apply Filters
            </button>

        </section>

        <!-- Summary Statistics -->
        <!-- KPI cards: JavaScript fills these elements with values from the JSON summary object. -->
        <section class="dashboard-stats" id="dashboardStats">

            <article class="stat-card">
                <h3>Total Sales</h3>
                <p id="totalSales">RM 0.00</p>
            </article>

            <article class="stat-card">
                <h3>Transactions</h3>
                <p id="totalTransactions">0</p>
            </article>

            <article class="stat-card">
                <h3>Members</h3>
                <p id="totalMembers">0</p>
            </article>

            <article class="stat-card">
                <h3>Products</h3>
                <p id="totalProducts">0</p>
            </article>

            <article class="stat-card">
                <h3>Low Stock</h3>
                <p id="lowStock">0</p>
            </article>

        </section>

        <!-- Charts -->
        <section class="dashboard-charts">

            <article class="chart-card">
                <h2>Sales by Category</h2>
                <canvas id="categoryChart"></canvas>
            </article>

            <article class="chart-card">
                <h2>Sales Over Time</h2>
                <canvas id="salesChart"></canvas>
            </article>

            <article class="chart-card">
                <h2>Transaction Overview</h2>
                <canvas id="transactionChart"></canvas>
            </article>

        </section>

        <!-- Low Stock Products -->
        <!-- JavaScript inserts the names and stock quantities of products that need restocking. -->
        <section class="dashboard-section">
            <h2>Low Stock Products</h2>

            <ul id="lowStockList">
                Loading low-stock products...
            </ul>
        </section>

        <!-- API feedback -->
        <!-- Displays loading, success or error feedback for the dashboard data request. -->
        <p id="dashboardStatus"
           class="status-message"
           aria-live="polite">
            Loading dashboard data...
        </p>

    </main>

    <footer class="site-footer">
        <div class="container">
            <p>Borneo Elixir - Administrator Panel</p>
        </div>
    </footer>

    <!-- Chart.js library -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- Shared scripts -->
    <script src="js/mock-products.js" defer></script>
    <script src="js/api.js" defer></script>
    <script src="js/main.js" defer></script>

    <!-- dashboard script -->
    <script src="js/admin.js" defer></script>

</body>
</html>
