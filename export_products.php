<?php
session_start();
include 'php/connect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Get export format and search term
$format = $_GET['format'] ?? 'excel';
$search = $_GET['search'] ?? '';

// Build the SQL query
$sql = "
    SELECT p.id, p.name, p.price as selling_price, p.quantity, p.description, p.image, p.category_id, c.category_name,
           COALESCE(p.buying_price, p.price * 0.7) as buying_price,
           (p.price - COALESCE(p.buying_price, p.price * 0.7)) as profit_margin
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.category_id
";

if ($search !== '') {
    $searchTerm = "%{$search}%";
    $stmt = $conn->prepare($sql . " WHERE p.name LIKE ? OR c.category_name LIKE ? ORDER BY p.name ASC");
    $stmt->bind_param("ss", $searchTerm, $searchTerm);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query($sql . " ORDER BY p.name ASC");
}

if ($format === 'excel') {
    exportToExcel($result, $search);
} elseif ($format === 'pdf') {
    exportToPDF($result, $search);
} else {
    header("Location: product.php");
    exit();
}

function exportToExcel($result, $search) {
    // Set headers for Excel download
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="Sifa_Products_' . date('Y-m-d') . '.xls"');
    
    // Start Excel content - COMPLETELY STANDALONE
    echo "<table border='1'>";
    
    // Company Header
    echo "<tr><td colspan='7' style='text-align: center; font-size: 18px; font-weight: bold;'>SIFA VARIETIES PRODUCT INVENTORY</td></tr>";
    echo "<tr><td colspan='7' style='text-align: center;'>Generated on: " . date('Y-m-d H:i:s') . "</td></tr>";
    if ($search) {
        echo "<tr><td colspan='7' style='text-align: center;'>Search Filter: " . htmlspecialchars($search) . "</td></tr>";
    }
    echo "<tr><td colspan='7'></td></tr>";
    
    // Table Headers
    echo "<tr style='background-color: #f0f0f0; font-weight: bold;'>";
    echo "<td>Product Name</td>";
    echo "<td>Category</td>";
    echo "<td>Quantity</td>";
    echo "<td>Buying Price (KES)</td>";
    echo "<td>Selling Price (KES)</td>";
    echo "<td>Profit Margin (KES)</td>";
    echo "<td>Description</td>";
    echo "</tr>";
    
    // Product Data
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['name']) . "</td>";
        echo "<td>" . htmlspecialchars($row['category_name'] ?? 'Uncategorized') . "</td>";
        echo "<td>" . $row['quantity'] . "</td>";
        echo "<td>" . number_format($row['buying_price'], 2) . "</td>";
        echo "<td>" . number_format($row['selling_price'], 2) . "</td>";
        echo "<td>" . number_format($row['profit_margin'], 2) . "</td>";
        echo "<td>" . htmlspecialchars($row['description'] ?? '') . "</td>";
        echo "</tr>";
    }
    
    echo "</table>";
    exit();
}

function exportToPDF($result, $search) {
    // Set headers for HTML download (can be converted to PDF)
    header('Content-Type: text/html');
    header('Content-Disposition: attachment; filename="Sifa_Products_' . date('Y-m-d') . '.html"');
    
    // COMPLETELY STANDALONE HTML - NO NAVIGATION, NO SIDEBAR, NO BLACK BOX
    echo "<!DOCTYPE html>";
    echo "<html lang='en'>";
    echo "<head>";
    echo "<meta charset='UTF-8'>";
    echo "<meta name='viewport' content='width=device-width, initial-scale=1.0'>";
    echo "<title>Sifa Products Inventory - NO NAVIGATION</title>";
    echo "<style>";
    echo "* { margin: 0; padding: 0; box-sizing: border-box; }";
    echo "body { font-family: Arial, sans-serif; background: white; color: #333; line-height: 1.6; }";
    echo ".container { max-width: 1200px; margin: 0 auto; padding: 20px; }";
    echo ".header { text-align: center; margin-bottom: 30px; padding: 20px; border-bottom: 3px solid #333; }";
    echo ".header h1 { font-size: 28px; color: #333; margin-bottom: 10px; }";
    echo ".header p { font-size: 16px; color: #666; }";
    echo "table { width: 100%; border-collapse: collapse; margin: 20px 0; }";
    echo "th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }";
    echo "th { background-color: #f8f9fa; font-weight: bold; color: #333; }";
    echo "tr:nth-child(even) { background-color: #f8f9fa; }";
    echo "tr:hover { background-color: #e9ecef; }";
    echo ".profit-positive { color: #28a745; font-weight: bold; }";
    echo ".profit-negative { color: #dc3545; font-weight: bold; }";
    echo "@media print {";
    echo "  body { margin: 15px; }";
    echo "  .header { border-bottom-color: #000; }";
    echo "  table { font-size: 12px; }";
    echo "}";
    echo "</style>";
    echo "</head>";
    echo "<body>";
    
    // Content Container - NO NAVIGATION
    echo "<div class='container'>";
    
    // Company Header
    echo "<div class='header'>";
    echo "<h1>SIFA VARIETIES PRODUCT INVENTORY</h1>";
    echo "<p>Generated on: " . date('Y-m-d H:i:s') . "</p>";
    if ($search) {
        echo "<p>Search Filter: " . htmlspecialchars($search) . "</p>";
    }
    echo "</div>";
    
    // Products Table
    echo "<table>";
    echo "<thead>";
    echo "<tr>";
    echo "<th>Product Name</th>";
    echo "<th>Category</th>";
    echo "<th>Quantity</th>";
    echo "<th>Buying Price (KES)</th>";
    echo "<th>Selling Price (KES)</th>";
    echo "<th>Profit Margin (KES)</th>";
    echo "<th>Description</th>";
    echo "</tr>";
    echo "</thead>";
    echo "<tbody>";
    
    while ($row = $result->fetch_assoc()) {
        $profitClass = $row['profit_margin'] >= 0 ? 'profit-positive' : 'profit-negative';
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['name']) . "</td>";
        echo "<td>" . htmlspecialchars($row['category_name'] ?? 'Uncategorized') . "</td>";
        echo "<td>" . $row['quantity'] . "</td>";
        echo "<td>" . number_format($row['buying_price'], 2) . "</td>";
        echo "<td>" . number_format($row['selling_price'], 2) . "</td>";
        echo "<td class='$profitClass'>" . number_format($row['profit_margin'], 2) . "</td>";
        echo "<td>" . htmlspecialchars($row['description'] ?? '') . "</td>";
        echo "</tr>";
    }
    
    echo "</tbody>";
    echo "</table>";
    
    echo "</div>"; // Close container
    
    echo "</body>";
    echo "</html>";
    exit();
}
?>
