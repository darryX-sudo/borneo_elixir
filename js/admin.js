/*
 * BORNEO ELIXIR - ADMIN DASHBOARD
 * Dashboard statistics, charts and filters
 *
 * Backend integration:
 * - API endpoint: api/dashboard.php
 * - Shared Fetch function: fetchData() from api.js
 * - Expected response structure is documented below.
 *
 * IMPORTANT:
 * The PHP backend must apply the date and category filters in SQL.
 * Filtering only in this JavaScript file is not sufficient.
 */

(() => {
    "use strict";

    // =========================================================
    // 1. CONFIGURATION
    // =========================================================

    // BACKEND PLACEHOLDER:
    // Change this if you are using a different endpoint path.
    const DASHBOARD_ENDPOINT = "dashboard.php";

    const CURRENCY_FORMATTER = new Intl.NumberFormat("en-MY", {
        style: "currency",
        currency: "MYR"
    });

    const DEFAULT_EMPTY_MESSAGE = "No data available for the selected filters.";

    // =========================================================
    // 2. GET HTML ELEMENTS
    // =========================================================

    const elements = {
        totalSales: document.getElementById("totalSales"),
        totalTransactions: document.getElementById("totalTransactions"),
        totalMembers: document.getElementById("totalMembers"),
        totalProducts: document.getElementById("totalProducts"),
        lowStock: document.getElementById("lowStock"),

        startDate: document.getElementById("startDate"),
        endDate: document.getElementById("endDate"),
        category: document.getElementById("dashboardCategory"),
        applyButton: document.getElementById("applyFiltersBtn"),

        status: document.getElementById("dashboardStatus"),
        lowStockList: document.getElementById("lowStockList"),

        categoryChart: document.getElementById("categoryChart"),
        salesChart: document.getElementById("salesChart"),
        transactionChart: document.getElementById("transactionChart")
    };

    // =========================================================
    // 3. CHART INSTANCES
    // =========================================================

    // Keep chart references so existing charts can be updated
    // instead of creating duplicate charts after every filter.
    let categoryChartInstance = null;
    let salesChartInstance = null;
    let transactionChartInstance = null;

    // Used to ignore outdated responses if multiple requests overlap.
    let latestRequestId = 0;

    // =========================================================
    // 4. GENERAL HELPER FUNCTIONS
    // =========================================================

    function setDashboardStatus(message, type = "info") {
        if (!elements.status) return;

        elements.status.textContent = message;
        elements.status.dataset.state = type;

        // Optional CSS classes for visual status styling.
        elements.status.classList.remove(
            "status-info",
            "status-success",
            "status-error",
            "status-loading"
        );

        elements.status.classList.add(`status-${type}`);
    }

    function formatCurrency(value) {
        const amount = Number(value);

        if (!Number.isFinite(amount)) {
            return CURRENCY_FORMATTER.format(0);
        }

        return CURRENCY_FORMATTER.format(amount);
    }

    function formatNumber(value) {
        const number = Number(value);

        if (!Number.isFinite(number)) {
            return "0";
        }

        return new Intl.NumberFormat("en-MY").format(number);
    }

    function getArray(value) {
        return Array.isArray(value) ? value : [];
    }

    function setText(element, value) {
        if (!element) return;

        element.textContent = value;
    }

    // =========================================================
    // 5. UPDATE DASHBOARD STATISTICS
    // =========================================================

    function updateStatistics(summary) {
        /*
         * BACKEND PLACEHOLDER:
         * The PHP endpoint must return these five values.
         *
         * summary.total_sales
         * summary.transactions
         * summary.members
         * summary.products
         * summary.low_stock
         */

        setText(
            elements.totalSales,
            formatCurrency(summary.total_sales)
        );

        setText(
            elements.totalTransactions,
            formatNumber(summary.transactions)
        );

        setText(
            elements.totalMembers,
            formatNumber(summary.members)
        );

        setText(
            elements.totalProducts,
            formatNumber(summary.products)
        );

        setText(
            elements.lowStock,
            formatNumber(summary.low_stock)
        );
    }

    // =========================================================
    // 6. UPDATE CATEGORY FILTER OPTIONS
    // =========================================================

    function updateCategoryOptions(categories) {
        if (!elements.category) return;

        const previousSelection = elements.category.value;

        // Keep the "All Categories" option.
        elements.category.innerHTML = "";

        const allOption = document.createElement("option");
        allOption.value = "all";
        allOption.textContent = "All Categories";
        elements.category.appendChild(allOption);

        categories.forEach((category) => {
            if (
                category.id === undefined ||
                category.name === undefined
            ) {
                return;
            }

            const option = document.createElement("option");

            option.value = String(category.id);
            option.textContent = String(category.name);

            elements.category.appendChild(option);
        });

        // Retain the selected category if it still exists.
        const selectionExists = Array.from(
            elements.category.options
        ).some((option) => option.value === previousSelection);

        elements.category.value = selectionExists
            ? previousSelection
            : "all";
    }

    // =========================================================
    // 7. CHART EMPTY-STATE HANDLING
    // =========================================================

    function getEmptyMessageElement(canvas) {
        if (!canvas) return null;

        let messageElement = canvas.parentElement.querySelector(
            ".chart-empty-message"
        );

        if (!messageElement) {
            messageElement = document.createElement("p");
            messageElement.className = "chart-empty-message";
            messageElement.textContent = DEFAULT_EMPTY_MESSAGE;

            canvas.insertAdjacentElement("afterend", messageElement);
        }

        return messageElement;
    }

    function showChartEmptyState(canvas, message = DEFAULT_EMPTY_MESSAGE) {
        if (!canvas) return;

        canvas.hidden = true;

        const messageElement = getEmptyMessageElement(canvas);

        if (messageElement) {
            messageElement.textContent = message;
            messageElement.hidden = false;
        }
    }

    function showChartCanvas(canvas) {
        if (!canvas) return;

        canvas.hidden = false;

        const messageElement = getEmptyMessageElement(canvas);

        if (messageElement) {
            messageElement.hidden = true;
        }
    }

    // =========================================================
    // 8. GENERIC CHART UPDATE FUNCTION
    // =========================================================

    function updateChart({
        canvas,
        existingChart,
        chartType,
        labels,
        values,
        datasetLabel,
        options = {}
    }) {
        if (!canvas) {
            return existingChart;
        }

        // Chart.js must be loaded before admin.js.
        if (typeof Chart === "undefined") {
            showChartEmptyState(
                canvas,
                "Chart library is unavailable. Please check the Chart.js script."
            );

            return existingChart;
        }

        // Remove invalid or missing data.
        const validData = labels
            .map((label, index) => ({
                label: String(label),
                value: Number(values[index])
            }))
            .filter((item) => Number.isFinite(item.value));

        // Do not display a fake chart when the backend returns no data.
        if (validData.length === 0) {
            if (existingChart) {
                existingChart.destroy();
            }

            showChartEmptyState(canvas);

            return null;
        }

        showChartCanvas(canvas);

        const chartLabels = validData.map((item) => item.label);
        const chartValues = validData.map((item) => item.value);

        // Update an existing chart.
        if (existingChart) {
            existingChart.data.labels = chartLabels;
            existingChart.data.datasets[0].data = chartValues;
            existingChart.data.datasets[0].label = datasetLabel;

            existingChart.update();

            return existingChart;
        }

        // Create a chart for the first time.
        return new Chart(canvas.getContext("2d"), {
            type: chartType,

            data: {
                labels: chartLabels,
                datasets: [{
                    label: datasetLabel,
                    data: chartValues,
                    borderWidth: 2,
                    tension: 0.3
                }]
            },

            options: {
                responsive: true,
                maintainAspectRatio: false,

                plugins: {
                    legend: {
                        display: chartType === "doughnut",
                        position: "bottom"
                    }
                },

                ...options
            }
        });
    }

    // =========================================================
    // 9. SALES BY CATEGORY - DOUGHNUT CHART
    // =========================================================

    function updateCategoryChart(data) {
        /*
         * BACKEND PLACEHOLDER:
         * Expected array:
         * [
         *   { "category": "Traditional Textiles", "sales": 6500 },
         *   { "category": "Beadwork and Accessories", "sales": 3000 }
         * ]
         */

        const rows = getArray(data);

        categoryChartInstance = updateChart({
            canvas: elements.categoryChart,
            existingChart: categoryChartInstance,
            chartType: "doughnut",
            labels: rows.map((item) => item.category),
            values: rows.map((item) => item.sales),
            datasetLabel: "Sales by Category"
        });
    }

    // =========================================================
    // 10. SALES OVER TIME - LINE CHART
    // =========================================================

    function updateSalesChart(data) {
        /*
         * BACKEND PLACEHOLDER:
         * Expected array:
         * [
         *   { "date": "2026-12-01", "sales": 1200 },
         *   { "date": "2026-12-02", "sales": 1800 }
         * ]
         */

        const rows = getArray(data);

        salesChartInstance = updateChart({
            canvas: elements.salesChart,
            existingChart: salesChartInstance,
            chartType: "line",
            labels: rows.map((item) => item.date),
            values: rows.map((item) => item.sales),
            datasetLabel: "Sales (RM)",

            options: {
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    }

    // =========================================================
    // 11. TRANSACTIONS BY ORDER STATUS - BAR CHART
    // =========================================================

    function updateTransactionChart(data) {
        /*
         * BACKEND PLACEHOLDER:
         * Expected array:
         * [
         *   { "status": "Pending", "count": 10 },
         *   { "status": "Confirmed", "count": 15 },
         *   { "status": "Completed", "count": 30 },
         *   { "status": "Cancelled", "count": 5 }
         * ]
         */

        const rows = getArray(data);

        transactionChartInstance = updateChart({
            canvas: elements.transactionChart,
            existingChart: transactionChartInstance,
            chartType: "bar",
            labels: rows.map((item) => item.status),
            values: rows.map((item) => item.count),
            datasetLabel: "Number of Transactions",

            options: {
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    }
                }
            }
        });
    }

    // =========================================================
    // 12. LOW-STOCK PRODUCT LIST
    // =========================================================

    function updateLowStockList(products) {
        if (!elements.lowStockList) return;

        elements.lowStockList.innerHTML = "";

        const rows = getArray(products);

        if (rows.length === 0) {
            const emptyItem = document.createElement("li");
            emptyItem.textContent = "No low-stock products.";
            elements.lowStockList.appendChild(emptyItem);

            return;
        }

        rows.forEach((product) => {
            const item = document.createElement("li");

            const productName = document.createElement("span");
            productName.textContent = String(
                product.name ?? "Unnamed product"
            );

            const stockValue = document.createElement("span");
            stockValue.textContent =
                `Stock: ${formatNumber(product.stock)}`;

            item.appendChild(productName);
            item.appendChild(stockValue);

            elements.lowStockList.appendChild(item);
        });
    }

    // =========================================================
    // 13. READ AND VALIDATE FILTERS
    // =========================================================

    function getSelectedFilters() {
        const startDate = elements.startDate
            ? elements.startDate.value
            : "";

        const endDate = elements.endDate
            ? elements.endDate.value
            : "";

        const category = elements.category
            ? elements.category.value
            : "all";

        if (startDate && endDate && startDate > endDate) {
            throw new Error(
                "The start date cannot be later than the end date."
            );
        }

        return {
            start_date: startDate,
            end_date: endDate,
            category_id: category
        };
    }

    // =========================================================
    // 14. LOAD DASHBOARD DATA FROM PHP
    // =========================================================

    async function loadDashboard() {
        const requestId = ++latestRequestId;

        let filters;

        try {
            filters = getSelectedFilters();
        } catch (error) {
            setDashboardStatus(error.message, "error");
            return;
        }

        // Only send filters that have been selected.
        const params = {};

        if (filters.start_date) {
            params.start_date = filters.start_date;
        }

        if (filters.end_date) {
            params.end_date = filters.end_date;
        }

        if (filters.category_id !== "all") {
            params.category_id = filters.category_id;
        }

        if (elements.applyButton) {
            elements.applyButton.disabled = true;
        }

        setDashboardStatus("Loading dashboard data...", "loading");

        try {
            /*
             * BACKEND INTEGRATION:
             * fetchData() must be defined in api.js.
             *
             * Expected usage:
             * fetchData("dashboard.php", {
             *     start_date: "2026-12-01",
             *     end_date: "2026-12-31",
             *     category_id: "1"
             * });
             */

            const response = await fetchData(
                DASHBOARD_ENDPOINT,
                params
            );

            // Ignore an outdated response.
            if (requestId !== latestRequestId) {
                return;
            }

            if (!response || response.success !== true) {
                throw new Error(
                    response?.message || "Unable to load dashboard data."
                );
            }

            // Check that the required response sections exist.
            if (!response.summary) {
                throw new Error(
                    "The dashboard response is missing its summary data."
                );
            }

            /*
             * Update all dashboard sections.
             *
             * The backend should return all categories in "categories",
             * even when a particular category filter is selected.
             */
            updateStatistics(response.summary);

            updateCategoryOptions(
                getArray(response.categories)
            );

            updateCategoryChart(
                response.sales_by_category
            );

            updateSalesChart(
                response.sales_over_time
            );

            updateTransactionChart(
                response.transactions_by_status
            );

            updateLowStockList(
                response.low_stock_products
            );

            setDashboardStatus(
                "Dashboard updated successfully.",
                "success"
            );

        } catch (error) {
            if (requestId !== latestRequestId) {
                return;
            }

            console.error("Dashboard loading error:", error);

            setDashboardStatus(
                error.message || "An error occurred while loading the dashboard.",
                "error"
            );

        } finally {
            if (requestId === latestRequestId && elements.applyButton) {
                elements.applyButton.disabled = false;
            }
        }
    }

    // =========================================================
    // 15. RESET FILTERS (OPTIONAL)
    // =========================================================

    function resetFilters() {
        if (elements.startDate) {
            elements.startDate.value = "";
        }

        if (elements.endDate) {
            elements.endDate.value = "";
        }

        if (elements.category) {
            elements.category.value = "all";
        }

        loadDashboard();
    }

    // =========================================================
    // 16. INITIALIZE DASHBOARD EVENTS
    // =========================================================

    function initializeDashboard() {

        // Stop if this page does not contain the admin dashboard.
        if (!elements.categoryChart && !elements.applyButton) {
            return;
        }

        if (elements.applyButton) {
            elements.applyButton.addEventListener(
                "click",
                loadDashboard
            );
        }

        // Optional reset button.
        const resetButton = document.getElementById("resetFiltersBtn");

        if (resetButton) {
            resetButton.addEventListener("click", resetFilters);
        }

        // Load initial dashboard data without filters.
        loadDashboard();
    }

    // Support scripts loaded in either the <head> or at the end of body.
    if (document.readyState === "loading") {
        document.addEventListener(
            "DOMContentLoaded",
            initializeDashboard
        );
    } else {
        initializeDashboard();
    }

})();

