<?php
session_start();

// Restrict access to owners only
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'owner') {
    header("Location: login.php");
    exit();
}

include 'php/connect.php';
include 'config.php';

// Get data FIRST before any export functions are called
$startDate = $_GET['start_date'] ?? '';
$endDate = $_GET['end_date'] ?? '';

// Validate dates if both are provided
if ($startDate && $endDate) {
    // Check if dates are valid
    if (!strtotime($startDate) || !strtotime($endDate)) {
        $startDate = '';
        $endDate = '';
        $dateError = "Invalid date format provided.";
    } elseif (strtotime($startDate) > strtotime($endDate)) {
        $startDate = '';
        $endDate = '';
        $dateError = "Start date cannot be after end date.";
    }
}

// Initialize variables
$totalProducts = 0;
$totalStock = 0;
$totalStockValue = 0;
$totalPurchases = 0;
$totalPurchaseValue = 0;
$totalSales = 0;
$totalSalesValue = 0;
$totalProfit = 0;

// Get product count
$productResult = $conn->query("SELECT COUNT(*) as count FROM products");
if ($productResult) {
    $totalProducts = $productResult->fetch_assoc()['count'];
} else {
    error_log("Failed to get product count: " . $conn->error);
}

// Get stock quantity
$stockResult = $conn->query("SELECT SUM(quantity) as total FROM products WHERE quantity IS NOT NULL");
if ($stockResult) {
    $stockData = $stockResult->fetch_assoc();
    $totalStock = $stockData['total'] ?? 0;
} else {
    error_log("Failed to get stock total: " . $conn->error);
}

// Get stock value
$valueResult = $conn->query("SELECT SUM(price * quantity) as value FROM products WHERE price IS NOT NULL AND quantity IS NOT NULL");
if ($valueResult) {
    $valueData = $valueResult->fetch_assoc();
    $totalStockValue = $valueData['value'] ?? 0;
} else {
    error_log("Failed to get stock value: " . $conn->error);
}

// Get purchase data with date filter
$purchaseQuery = "SELECT COUNT(*) as count, SUM(total_amount) as total FROM purchases";
if ($startDate && $endDate) {
    $purchaseQuery .= " WHERE purchase_date BETWEEN ? AND ?";
    $purchaseStmt = $conn->prepare($purchaseQuery);
    if ($purchaseStmt) {
        $purchaseStmt->bind_param("ss", $startDate, $endDate);
        $purchaseStmt->execute();
        $purchaseResult = $purchaseStmt->get_result();
        if ($purchaseResult) {
            $purchaseData = $purchaseResult->fetch_assoc();
            $totalPurchases = $purchaseData['count'] ?? 0;
            $totalPurchaseValue = $purchaseData['total'] ?? 0;
        }
        $purchaseStmt->close();
    } else {
        error_log("Failed to prepare purchase statement: " . $conn->error);
    }
} else {
    $purchaseResult = $conn->query($purchaseQuery);
    if ($purchaseResult) {
        $purchaseData = $purchaseResult->fetch_assoc();
        $totalPurchases = $purchaseData['count'] ?? 0;
        $totalPurchaseValue = $purchaseData['total'] ?? 0;
    } else {
        error_log("Failed to get purchase data: " . $conn->error);
    }
}

// Get sales data with date filter
$salesQuery = "SELECT COUNT(*) as count, SUM(selling_price * quantity_sold) as total FROM sales";
if ($startDate && $endDate) {
    $salesQuery .= " WHERE sale_date BETWEEN ? AND ?";
    $salesStmt = $conn->prepare($salesQuery);
    if ($salesStmt) {
        $salesStmt->bind_param("ss", $startDate, $endDate);
        $salesStmt->execute();
        $salesResult = $salesStmt->get_result();
        if ($salesResult) {
            $salesData = $salesResult->fetch_assoc();
            $totalSales = $salesData['count'] ?? 0;
            $totalSalesValue = $salesData['total'] ?? 0;
        }
        $salesStmt->close();
    } else {
        error_log("Failed to prepare sales statement: " . $conn->error);
    }
} else {
    $salesResult = $conn->query($salesQuery);
    if ($salesResult) {
        $salesData = $salesResult->fetch_assoc();
        $totalSales = $salesData['count'] ?? 0;
        $totalSalesValue = $salesData['total'] ?? 0;
    } else {
        error_log("Failed to get sales data: " . $conn->error);
    }
}

// Calculate profit
$totalProfit = $totalSalesValue - $totalPurchaseValue;

// Debug: Log the values retrieved
error_log("Data Retrieved - Products: $totalProducts, Stock: $totalStock, StockValue: $totalStockValue");

// Handle export requests FIRST - before including nav.php
if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    exportToExcel();
    exit();
}

if (isset($_GET['export']) && $_GET['export'] === 'pdf') {
    exportToPDF();
    exit();
}

// Only include navigation for the main page display, not for exports
$hasSidebar = true;
include 'nav.php';

// Simple date filter
$dateFilter = "";
if ($startDate && $endDate) {
    $dateFilter = "WHERE purchase_date BETWEEN '$startDate' AND '$endDate'";
    $salesDateFilter = "WHERE sale_date BETWEEN '$startDate' AND '$endDate'";
} else {
    $salesDateFilter = "";
}

// Get detailed data for export with date filters
$productsData = $conn->query("SELECT p.name, c.category_name, p.quantity, p.price, p.buying_price, (p.price - p.buying_price) as profit_margin FROM products p LEFT JOIN categories c ON p.category_id = c.category_id ORDER BY p.name");

// Get sales data with date filter
$salesQuery = "SELECT s.sale_date, p.name, s.quantity_sold, s.selling_price, (s.selling_price * s.quantity_sold) as total_amount FROM sales s JOIN products p ON s.product_id = p.id";
if ($startDate && $endDate) {
    $salesQuery .= " WHERE s.sale_date BETWEEN '$startDate' AND '$endDate'";
}
$salesQuery .= " ORDER BY s.sale_date DESC";
$salesData = $conn->query($salesQuery);

// Export to Excel function
function exportToExcel() {
    global $conn, $startDate, $endDate, $totalProducts, $totalStock, $totalStockValue, $totalPurchases, $totalPurchaseValue, $totalSales, $totalSalesValue, $totalProfit;
    
    // Debug: Log the values being used
    error_log("Excel Export - Products: $totalProducts, Stock: $totalStock, StockValue: $totalStockValue");
    
    // Set headers for Excel download
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="Sifa_Inventory_Report_' . date('Y-m-d') . '.xls"');
    
    // Start Excel content - COMPLETELY STANDALONE
    echo "<table border='1'>";
    
    // Company Header
    echo "<tr><td colspan='4' style='text-align: center; font-size: 18px; font-weight: bold;'>SIFA VARIETIES INVENTORY REPORT</td></tr>";
    echo "<tr><td colspan='4' style='text-align: center;'>Generated on: " . date('Y-m-d H:i:s') . "</td></tr>";
    if ($startDate && $endDate) {
        echo "<tr><td colspan='4' style='text-align: center;'>Period: $startDate to $endDate</td></tr>";
    }
    echo "<tr><td colspan='4'></td></tr>";
    
    // Summary Statistics
    echo "<tr><td colspan='4' style='font-weight: bold; background-color: #f0f0f0;'>SUMMARY STATISTICS</td></tr>";
    echo "<tr><td><strong>Metric</strong></td><td><strong>Value</strong></td><td><strong>Metric</strong></td><td><strong>Value</strong></td></tr>";
    echo "<tr><td>Total Products</td><td>$totalProducts</td><td>Total Stock</td><td>$totalStock</td></tr>";
    echo "<tr><td>Stock Value</td><td>KES " . number_format($totalStockValue, 2) . "</td><td>Total Purchases</td><td>$totalPurchases</td></tr>";
    echo "<tr><td>Purchase Value</td><td>KES " . number_format($totalPurchaseValue, 2) . "</td><td>Total Sales</td><td>$totalSales</td></tr>";
    echo "<tr><td>Sales Value</td><td>KES " . number_format($totalSalesValue, 2) . "</td><td>Total Profit</td><td>KES " . number_format($totalProfit, 2) . "</td></tr>";
    echo "<tr><td colspan='4'></td></tr>";
    
    // Products Detail
    echo "<tr><td colspan='4' style='font-weight: bold; background-color: #f0f0f0;'>PRODUCT INVENTORY DETAIL</td></tr>";
    echo "<tr><td><strong>Product Name</strong></td><td><strong>Category</strong></td><td><strong>Quantity</strong></td><td><strong>Price (KES)</strong></td></tr>";
    
    $productsResult = $conn->query("SELECT p.name, c.category_name, p.quantity, p.price FROM products p LEFT JOIN categories c ON p.category_id = c.category_id ORDER BY p.name");
    while ($row = $productsResult->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['name']) . "</td>";
        echo "<td>" . htmlspecialchars($row['category_name'] ?? 'Uncategorized') . "</td>";
        echo "<td>" . $row['quantity'] . "</td>";
        echo "<td>" . number_format($row['price'], 2) . "</td>";
        echo "</tr>";
    }
    
    // Add filtered sales data if date range is specified
    if ($startDate && $endDate) {
        echo "<tr><td colspan='4'></td></tr>";
        echo "<tr><td colspan='4' style='font-weight: bold; background-color: #f0f0f0;'>SALES DATA FOR PERIOD: $startDate to $endDate</td></tr>";
        echo "<tr><td><strong>Date</strong></td><td><strong>Product</strong></td><td><strong>Quantity Sold</strong></td><td><strong>Total Amount (KES)</strong></td></tr>";
        
        $filteredSalesQuery = "SELECT s.sale_date, p.name, s.quantity_sold, (s.selling_price * s.quantity_sold) as total_amount FROM sales s JOIN products p ON s.product_id = p.id WHERE s.sale_date BETWEEN '$startDate' AND '$endDate' ORDER BY s.sale_date DESC";
        $filteredSalesResult = $conn->query($filteredSalesQuery);
        while ($row = $filteredSalesResult->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($row['sale_date']) . "</td>";
            echo "<td>" . htmlspecialchars($row['name']) . "</td>";
            echo "<td>" . $row['quantity_sold'] . "</td>";
            echo "<td>" . number_format($row['total_amount'], 2) . "</td>";
            echo "</tr>";
        }
    }
    
    echo "</table>";
    exit();
}

// Export to PDF function (basic HTML that can be converted to PDF)
function exportToPDF() {
    global $conn, $startDate, $endDate, $totalProducts, $totalStock, $totalStockValue, $totalPurchases, $totalPurchaseValue, $totalSales, $totalSalesValue, $totalProfit;
    
    // Debug: Log the values being used
    error_log("PDF Export - Products: $totalProducts, Stock: $totalStock, StockValue: $totalStockValue");
    
    // Set headers for PDF download
    header('Content-Type: text/html');
    header('Content-Disposition: attachment; filename="Sifa_Inventory_Report_' . date('Y-m-d') . '.html"');
    
    // COMPLETELY STANDALONE HTML - NO NAVIGATION, NO SIDEBAR, NO BLACK BOX
    echo "<!DOCTYPE html>";
    echo "<html lang='en'>";
    echo "<head>";
    echo "<meta charset='UTF-8'>";
    echo "<meta name='viewport' content='width=device-width, initial-scale=1.0'>";
    echo "<title>Sifa Inventory Report - NO NAVIGATION</title>";
    echo "<style>";
    echo "* { margin: 0; padding: 0; box-sizing: border-box; }";
    echo "body { font-family: Arial, sans-serif; background: white; color: #333; line-height: 1.6; }";
    echo ".container { max-width: 1200px; margin: 0 auto; padding: 20px; }";
    echo ".header { text-align: center; margin-bottom: 30px; padding: 20px; border-bottom: 3px solid #333; }";
    echo ".header h1 { font-size: 28px; color: #333; margin-bottom: 10px; }";
    echo ".header p { font-size: 16px; color: #666; }";
    echo ".summary { margin: 20px 0; }";
    echo ".summary h2 { color: #333; border-bottom: 1px solid #ddd; padding-bottom: 10px; margin-bottom: 15px; }";
    echo "table { width: 100%; border-collapse: collapse; margin: 20px 0; page-break-inside: auto; }";
    echo "th, td { border: 1px solid #ddd; padding: 8px; text-align: left; page-break-inside: avoid; }";
    echo "th { background-color: #f2f2f2; font-weight: bold; color: #333; }";
    echo "tr:nth-child(even) { background-color: #f8f9fa; }";
    echo "tr:hover { background-color: #e9ecef; }";
    echo ".stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin: 20px 0; }";
    echo ".stat-card { background: #f8f9fa; padding: 20px; border-radius: 8px; text-align: center; border: 1px solid #e9ecef; }";
    echo ".stat-card h3 { color: #6b7280; font-size: 14px; margin-bottom: 10px; text-transform: uppercase; }";
    echo ".stat-card .number { font-size: 24px; font-weight: bold; color: #10b981; }";
    echo ".stat-card .unit { font-size: 12px; color: #9ca3af; }";
    echo "@media print {";
    echo "  body { margin: 15px; }";
    echo "  .header { border-bottom-color: #000; }";
    echo "  .summary h2 { border-bottom-color: #000; }";
    echo "  table { font-size: 12px; }";
    echo "  .stats-grid { grid-template-columns: repeat(3, 1fr); }";
    echo "}";
    echo "</style>";
    echo "</head>";
    echo "<body>";
    
    // Content Container - NO NAVIGATION
    echo "<div class='container'>";
    
    // Company Header
    echo "<div class='header'>";
    echo "<h1>SIFA VARIETIES INVENTORY REPORT</h1>";
    echo "<p>Generated on: " . date('Y-m-d H:i:s') . "</p>";
    if ($startDate && $endDate) {
        echo "<p>Period: $startDate to $endDate</p>";
    }
    echo "</div>";
    
    // Summary Statistics in Cards
    echo "<div class='stats-grid'>";
    echo "<div class='stat-card'>";
    echo "<h3>Total Products</h3>";
    echo "<div class='number'>$totalProducts</div>";
    echo "<div class='unit'>items in inventory</div>";
    echo "</div>";
    
    echo "<div class='stat-card'>";
    echo "<h3>Total Stock</h3>";
    echo "<div class='number'>" . number_format($totalStock) . "</div>";
    echo "<div class='unit'>units available</div>";
    echo "</div>";
    
    echo "<div class='stat-card'>";
    echo "<h3>Stock Value</h3>";
    echo "<div class='number'>KES " . number_format($totalStockValue, 0) . "</div>";
    echo "<div class='unit'>at selling price</div>";
    echo "</div>";
    
    echo "<div class='stat-card'>";
    echo "<h3>Total Purchases</h3>";
    echo "<div class='number'>$totalPurchases</div>";
    echo "<div class='unit'>KES " . number_format($totalPurchaseValue, 0) . "</div>";
    echo "</div>";
    
    echo "<div class='stat-card'>";
    echo "<h3>Total Sales</h3>";
    echo "<div class='number'>$totalSales</div>";
    echo "<div class='unit'>KES " . number_format($totalSalesValue, 0) . "</div>";
    echo "</div>";
    
    echo "<div class='stat-card'>";
    echo "<h3>Total Profit</h3>";
    echo "<div class='number' style='color: " . ($totalProfit >= 0 ? '#10b981' : '#ef4444') . "'>";
    echo "KES " . number_format($totalProfit, 0);
    echo "</div>";
    echo "<div class='unit'>" . ($totalProfit >= 0 ? 'profit' : 'loss') . "</div>";
    echo "</div>";
    echo "</div>";
    
    // Products Detail
    echo "<div class='summary'>";
    echo "<h2>Product Inventory Detail</h2>";
    echo "<table>";
    echo "<thead>";
    echo "<tr><th>Product Name</th><th>Category</th><th>Quantity</th><th>Price (KES)</th></tr>";
    echo "</thead>";
    echo "<tbody>";
    
    $productsResult = $conn->query("SELECT p.name, c.category_name, p.quantity, p.price FROM products p LEFT JOIN categories c ON p.category_id = c.category_id ORDER BY p.name");
    while ($row = $productsResult->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['name']) . "</td>";
        echo "<td>" . htmlspecialchars($row['category_name'] ?? 'Uncategorized') . "</td>";
        echo "<td>" . $row['quantity'] . "</td>";
        echo "<td>" . number_format($row['price'], 2) . "</td>";
        echo "</tr>";
    }
    
    echo "</tbody>";
    echo "</table>";
    echo "</div>";
    
    // Add filtered sales data if date range is specified
    if ($startDate && $endDate) {
        echo "<div class='summary'>";
        echo "<h2>Sales Data for Period: $startDate to $endDate</h2>";
        echo "<table>";
        echo "<thead>";
        echo "<tr><th>Date</th><th>Product</th><th>Quantity Sold</th><th>Total Amount (KES)</th></tr>";
        echo "</thead>";
        echo "<tbody>";
        
        $filteredSalesQuery = "SELECT s.sale_date, p.name, s.quantity_sold, (s.selling_price * s.quantity_sold) as total_amount FROM sales s JOIN products p ON s.product_id = p.id WHERE s.sale_date BETWEEN '$startDate' AND '$endDate' ORDER BY s.sale_date DESC";
        $filteredSalesResult = $conn->query($filteredSalesQuery);
        while ($row = $filteredSalesResult->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($row['sale_date']) . "</td>";
            echo "<td>" . htmlspecialchars($row['name']) . "</td>";
            echo "<td>" . $row['quantity_sold'] . "</td>";
            echo "<td>" . number_format($row['total_amount'], 2) . "</td>";
            echo "</tr>";
        }
        
        echo "</tbody>";
        echo "</table>";
        echo "</div>";
    }
    
    echo "</div>"; // Close container
    
    echo "</body>";
    echo "</html>";
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Sifa Inventory Reports | Sifa Varieties</title>
    <link rel="stylesheet" href="css/report.css?v=<?= time() ?>">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
        
</head>
<body>
    <div class="main-content" style="margin-left: 250px; padding: 20px;">
        <!-- Sifa Inventory Reports Header -->
        <div class="reports-container">
            <div class="reports-header">
                <h1><i class="fas fa-chart-bar"></i> Sifa Inventory Reports</h1>
                <p>Overview of your business performance with export capabilities</p>
            </div>
            
            <!-- Simple Date Filter -->
            <div class="filter-section">
                <!-- Quick Preset Filters -->
                <div class="quick-filters">
                    <span>Quick Filters:</span>
                    <a href="?start_date=<?= date('Y-m-d', strtotime('-7 days')) ?>&end_date=<?= date('Y-m-d') ?>" class="quick-filter-btn">Last 7 Days</a>
                    <a href="?start_date=<?= date('Y-m-d', strtotime('-30 days')) ?>&end_date=<?= date('Y-m-d') ?>" class="quick-filter-btn">Last 30 Days</a>
                    <a href="?start_date=<?= date('Y-m-d', strtotime('first day of this month')) ?>&end_date=<?= date('Y-m-d') ?>" class="quick-filter-btn">This Month</a>
                    <a href="?start_date=<?= date('Y-m-d', strtotime('first day of last month')) ?>&end_date=<?= date('Y-m-d', strtotime('last day of last month')) ?>" class="quick-filter-btn">Last Month</a>
                </div>
                
                <form method="GET" class="filter-form">
                    <label>Start Date:</label>
                    <input type="date" name="start_date" value="<?= htmlspecialchars($startDate) ?>">
                    <label>End Date:</label>
                    <input type="date" name="end_date" value="<?= htmlspecialchars($endDate) ?>">
                    <button type="submit">Apply Filter</button>
                    <?php if ($startDate || $endDate): ?>
                    <a href="report.php" class="clear-filter-btn">Clear Filter</a>
                    <?php endif; ?>
                </form>
                
                <!-- Export Buttons -->
                <?php if ($startDate && $endDate): ?>
                <div class="export-buttons">
                    <a href="?start_date=<?= urlencode($startDate) ?>&end_date=<?= urlencode($endDate) ?>&export=excel" class="export-btn excel">
                        <i class="fas fa-file-excel"></i> Export to Excel
                    </a>
                    <a href="?start_date=<?= urlencode($startDate) ?>&end_date=<?= urlencode($endDate) ?>&export=pdf" class="export-btn pdf">
                        <i class="fas fa-file-pdf"></i> Export to PDF
                    </a>
                </div>
                <?php endif; ?>
                
                <!-- Filter Status -->
                <?php if (isset($dateError)): ?>
                <div class="filter-error">
                    <p><i class="fas fa-exclamation-triangle"></i> <?= htmlspecialchars($dateError) ?></p>
                </div>
                <?php elseif ($startDate && $endDate): ?>
                <div class="filter-status">
                    <p><i class="fas fa-filter"></i> Showing data for period: <strong><?= htmlspecialchars($startDate) ?></strong> to <strong><?= htmlspecialchars($endDate) ?></strong></p>
                </div>
                <?php endif; ?>
                
            
            <!-- Simple Statistics -->
            <?php if ($startDate && $endDate): ?>
            <div class="stats-note">
                <p><i class="fas fa-info-circle"></i> <strong>Note:</strong> The statistics below show data for the selected period. Product counts and stock levels show current inventory status, while purchases and sales show activity within the date range.</p>
            </div>
            <?php endif; ?>
            
            <div class="stats-grid">
                <a class="stat-link" href="product.php" title="View all products">
                    <div class="stat-card">
                        <h3>Total Products</h3>
                        <div class="number"><?= number_format($totalProducts) ?></div>
                        <div class="unit">items in inventory</div>
                    </div>
                </a>
                
                <a class="stat-link" href="product.php" title="View current stock levels">
                    <div class="stat-card">
                        <h3>Total Stock</h3>
                        <div class="number"><?= number_format($totalStock) ?></div>
                        <div class="unit">units available</div>
                    </div>
                </a>
                
                <a class="stat-link" href="product.php" title="View stock value by item">
                    <div class="stat-card">
                        <h3>Stock Value</h3>
                        <div class="number">KES <?= number_format($totalStockValue, 0) ?></div>
                        <div class="unit">at selling price</div>
                    </div>
                </a>
                
                <a class="stat-link" href="purchases.php" title="Go to purchases">
                    <div class="stat-card">
                        <h3>Total Purchases</h3>
                        <div class="number"><?= number_format($totalPurchases) ?></div>
                        <div class="unit">KES <?= number_format($totalPurchaseValue, 0) ?></div>
                    </div>
                </a>
                
                <a class="stat-link" href="sales.php" title="Go to sales">
                    <div class="stat-card">
                        <h3>Total Sales</h3>
                        <div class="number"><?= number_format($totalSales) ?></div>
                        <div class="unit">KES <?= number_format($totalSalesValue, 0) ?></div>
                    </div>
                </a>
                
                <a class="stat-link" href="sales.php" title="See details contributing to profit">
                    <div class="stat-card">
                        <h3>Total Profit</h3>
                        <div class="number" style="color: <?= $totalProfit >= 0 ? '#10b981' : '#ef4444' ?>">
                            KES <?= number_format($totalProfit, 0) ?>
                        </div>
                        <div class="unit"><?= $totalProfit >= 0 ? 'profit' : 'loss' ?></div>
                    </div>
                </a>
            </div>
        </div>
        
        <a href="<?= ($_SESSION['role'] === 'owner') ? 'dashboard.php' : 'employeesdashboard.php' ?>" class="back-btn">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
    </div>
</body>
</html>
