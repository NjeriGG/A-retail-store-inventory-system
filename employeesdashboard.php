<?php
// employee_dashboard.php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'employee') {
    header("Location: login.php");
    exit();
}

include 'php/connect.php';

// Get employee name
$employee_name = $_SESSION['username'] ?? 'Employee';

// Optimized queries - only fetch essential data
$today = (new DateTime('now', new DateTimeZone('Africa/Nairobi')))->format('Y-m-d');

// Get today's sales count (simplified)
$today_sales_result = $conn->query("SELECT COUNT(*) as today_sales FROM sales WHERE DATE(sale_date) = '$today'");
$today_sales = $today_sales_result->fetch_assoc()['today_sales'];

// Get total products count
$total_products_result = $conn->query("SELECT COUNT(*) AS total_products FROM products");
$total_products = $total_products_result->fetch_assoc()['total_products'];

// Get total stock units
$total_stock_result = $conn->query("SELECT SUM(quantity) AS total_units FROM products");
$total_stock = $total_stock_result->fetch_assoc()['total_units'] ?? 0;

// Get low stock count only
$low_stock_count = $conn->query("SELECT COUNT(*) as low_stock FROM products WHERE quantity < 5");
$low_stock_count = $low_stock_count->fetch_assoc()['low_stock'];

// Get recent sales (limited to 5 for performance)
$recent_sales = $conn->query("
  SELECT s.sale_date, p.name AS product_name, s.quantity_sold, s.selling_price
  FROM sales s 
  JOIN products p ON s.product_id = p.id 
  ORDER BY s.sale_date DESC 
  LIMIT 5
");

// Get low stock products (limited to 5 for performance)
$low_stock_products = $conn->query("
  SELECT name, quantity 
  FROM products 
  WHERE quantity < 5 
  ORDER BY quantity ASC 
  LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Dashboard | Sifa Varieties</title>
    <link rel="stylesheet" href="css/style.css?v=<?= time() ?>">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        /* Employee Dashboard Specific Styles */
        .employee-welcome {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            margin: 20px;
            border-radius: 15px;
            padding: 30px;
            color: white;
            box-shadow: 0 8px 32px rgba(0,0,0,0.1);
        }
        
        .employee-welcome h1 {
            font-size: 1.8em;
            margin-bottom: 10px;
            font-weight: 600;
            color: #ffffff;
            text-shadow: 0 2px 4px rgba(0,0,0,0.3);
        }
        
        .employee-welcome p {
            font-size: 1em;
            opacity: 0.9;
            margin: 0;
            color: #f8f9fa;
            text-shadow: 0 1px 2px rgba(0,0,0,0.2);
        }
        
        /* Sidebar Styles */
        .sidebar {
            height: 100vh;
            width: 250px;
            background-color: #1a1a1a;
            position: fixed;
            z-index: 1000;
            top: 0;
            left: 0;
            overflow-y: auto;
            overflow-x: visible;
            padding-top: 20px;
        }
        
        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid #333;
            margin-bottom: 20px;
        }
        
        .sidebar-logo {
            display: flex;
            align-items: center;
            gap: 15px;
            color: white;
        }
        
        .logo-icon {
            font-size: 2em;
            color: #10b981;
        }
        
        .logo-text {
            display: flex;
            flex-direction: column;
        }
        
        .logo-main {
            font-size: 1.5em;
            font-weight: bold;
            color: #10b981;
        }
        
        .logo-sub {
            font-size: 0.8em;
            color: #9ca3af;
        }
        
        .sidebar-nav {
            padding: 0 20px;
        }
        
        .nav-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px;
            color: #9ca3af;
            cursor: pointer;
            transition: all 0.3s ease;
            border-radius: 8px;
            margin-bottom: 5px;
        }
        
        .nav-item:hover {
            background-color: #333;
            color: white;
        }
        
        .nav-item.active {
            background-color: #10b981;
            color: white;
        }
        
        .nav-item.active-dropdown {
            background-color: #333;
            color: white;
        }
        
        .nav-item.has-dropdown {
            position: relative;
            cursor: pointer;
        }
        
        .nav-item.has-dropdown::after {
            content: '▼';
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 12px;
            color: #9ca3af;
            transition: transform 0.3s ease;
        }
        
        .nav-item.has-dropdown:hover::after {
            transform: translateY(-50%) rotate(180deg);
        }
        
        .dropdown-menu {
            display: none;
            position: absolute;
            left: 0;
            top: 100%;
            background-color: #2a2a2a;
            border-radius: 8px;
            padding: 8px 0;
            min-width: 200px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.3);
            z-index: 10000;
            animation: fadeIn 0.3s ease;
            width: 100%;
            border: 1px solid #444;
            margin-top: 5px;
        }
        
        /* Ensure the dropdown is visible */
        .dropdown-menu.show {
            display: block !important;
        }
        
        /* Active dropdown state */
        .nav-item.has-dropdown.active-dropdown .dropdown-menu {
            display: block !important;
        }
        
        /* Ensure dropdown is above other elements */
        .nav-item.has-dropdown {
            z-index: 10001;
        }
        
        /* Make sure dropdown items are properly styled */
        .dropdown-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 12px 20px;
            color: #9ca3af;
            cursor: pointer;
            transition: all 0.3s ease;
            border-radius: 8px;
            margin: 2px 8px;
            font-size: 0.9em;
            white-space: nowrap;
        }
        
        .dropdown-item:hover {
            background-color: #333;
            color: white;
            transform: translateX(5px);
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .main-content {
            margin-left: 250px;
            padding: 20px;
            min-height: 100vh;
            background-color: #f8f9fa;
        }
        
        .employee-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin: 20px;
        }
        
        .employee-stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            text-align: center;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .employee-stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 30px rgba(0,0,0,0.12);
        }
        
        .employee-stat-card h3 {
            color: #6b7280;
            font-size: 0.9em;
            margin-bottom: 15px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .employee-stat-card .number {
            font-size: 2.5em;
            font-weight: 700;
            color: #10b981;
            margin-bottom: 5px;
        }
        
        .employee-stat-card .unit {
            font-size: 0.9em;
            color: #9ca3af;
            font-weight: 500;
        }
        
        .employee-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin: 20px;
        }
        
        .employee-action-card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }
        
        .employee-action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 30px rgba(0,0,0,0.15);
            border-color: #10b981;
        }
        
        .employee-action-card i {
            font-size: 3em;
            color: #10b981;
            margin-bottom: 20px;
        }
        
        .employee-action-card h3 {
            color: #1f2937;
            font-size: 1.3em;
            margin-bottom: 10px;
            font-weight: 600;
        }
        
        .employee-action-card p {
            color: #6b7280;
            font-size: 0.95em;
            line-height: 1.5;
        }
        
        .employee-sections {
            margin: 20px;
        }
        
        .employee-section {
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            margin-bottom: 25px;
            overflow: hidden;
        }
        
        .employee-section h3 {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            padding: 20px;
            margin: 0;
            color: #1f2937;
            font-size: 1.2em;
            font-weight: 600;
            border-bottom: 1px solid #e9ecef;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .employee-section h3 i {
            color: #10b981;
        }
        
        .employee-section-content {
            padding: 20px;
        }
        
        .employee-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9em;
        }
        
        .employee-table th {
            background-color: #f8f9fa;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            color: #374151;
            border-bottom: 2px solid #e9ecef;
        }
        
        .employee-table td {
            padding: 12px;
            border-bottom: 1px solid #f0f0f0;
            color: #6b7280;
        }
        
        .employee-table tr:hover {
            background-color: #f8f9fa;
        }
        
        .quantity-badge {
            background: #fef3c7;
            color: #92400e;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.8em;
            font-weight: 600;
        }
        
        .quantity-badge.low {
            background: #fee2e2;
            color: #991b1b;
        }
        
        .no-data {
            text-align: center;
            padding: 40px;
            color: #9ca3af;
            font-style: italic;
        }
        
        .no-data i {
            font-size: 3em;
            margin-bottom: 15px;
            opacity: 0.3;
        }
    </style>
</head>
<body>
    <div class="dashboard-layout">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <div class="sidebar-logo">
                    <div class="logo-icon">
                        <i class="fas fa-store"></i>
                    </div>
                    <div class="logo-text">
                        <span class="logo-main">SIFA</span>
                        <span class="logo-sub">VARIETIES</span>
                    </div>
                </div>
            </div>
            <div class="sidebar-nav">
                <div class="nav-item active" onclick="window.location.href='employeesdashboard.php'">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </div>
                <div class="nav-item has-dropdown" id="products-nav">
                    <i class="fas fa-boxes"></i>
                    <span>Products</span>
                    <div class="dropdown-menu" id="product-dropdown">
                        <div class="dropdown-item" onclick="window.location.href='product.php'">
                            <i class="fas fa-eye"></i>
                            <span>View Products</span>
                        </div>
                        <div class="dropdown-item" onclick="window.location.href='add_product.php'">
                            <i class="fas fa-plus"></i>
                            <span>Add Product</span>
                        </div>
                    </div>
                </div>
                <div class="nav-item" onclick="window.location.href='sales.php'">
                    <i class="fas fa-cash-register"></i>
                    <span>Sales</span>
                </div>
                <div class="nav-item" onclick="window.location.href='help.php'">
                    <i class="fas fa-question-circle"></i>
                    <span>Help</span>
                </div>
                <div class="nav-item" onclick="window.location.href='logout.php'">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Welcome Section -->
            <div class="employee-welcome">
                <div class="welcome-content">
                    <div class="welcome-text">
                        <h1>Welcome, <?= htmlspecialchars($employee_name) ?></h1>
                        <p>Today is <span id="today-date"></span> • Manage your daily sales and inventory</p>
                    </div>
                    <div class="welcome-icon">
                        <i class="fas fa-user-tie"></i>
                    </div>
                </div>
            </div>
            
            <!-- Quick Stats -->
            <div class="employee-stats">
                <div class="employee-stat-card">
                    <h3>Today's Sales</h3>
                    <div class="number"><?= $today_sales ?></div>
                    <div class="unit">transactions</div>
                </div>
                <div class="employee-stat-card">
                    <h3>Total Products</h3>
                    <div class="number"><?= $total_products ?></div>
                    <div class="unit">items</div>
                </div>
                <div class="employee-stat-card">
                    <h3>Total Stock</h3>
                    <div class="number"><?= number_format($total_stock) ?></div>
                    <div class="unit">units</div>
                </div>
                <div class="employee-stat-card">
                    <h3>Low Stock Items</h3>
                    <div class="number"><?= $low_stock_count ?></div>
                    <div class="unit">need attention</div>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <div class="employee-actions">
                <div class="employee-action-card" onclick="window.location.href='sales.php'">
                    <i class="fas fa-cash-register"></i>
                    <h3>Record Sale</h3>
                    <p>Register a new customer sale transaction</p>
                </div>
                <div class="employee-action-card" onclick="window.location.href='product.php'">
                    <i class="fas fa-search"></i>
                    <h3>View Products</h3>
                    <p>Browse inventory and check stock levels</p>
                </div>
                <div class="employee-action-card" onclick="window.location.href='add_product.php'">
                    <i class="fas fa-plus"></i>
                    <h3>Add Product</h3>
                    <p>Add new products to the inventory</p>
                </div>
                <div class="employee-action-card" onclick="window.location.href='help.php'">
                    <i class="fas fa-question-circle"></i>
                    <h3>Get Help</h3>
                    <p>Access support guides and assistance</p>
                </div>
            </div>
            
            <!-- Low Stock Alerts -->
            <?php if ($low_stock_count > 0): ?>
            <div class="employee-sections">
                <div class="employee-section">
                    <h3><i class="fas fa-exclamation-triangle"></i> Low Stock Alerts</h3>
                    <div class="employee-section-content">
                        <table class="employee-table">
                            <thead>
                                <tr>
                                    <th>Product Name</th>
                                    <th>Quantity Left</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = $low_stock_products->fetch_assoc()): ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['name']) ?></td>
                                    <td><?= $row['quantity'] ?></td>
                                    <td>
                                        <span class="quantity-badge <?= $row['quantity'] <= 2 ? 'low' : '' ?>">
                                            <?= $row['quantity'] <= 2 ? 'Critical' : 'Low' ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Recent Sales -->
            <div class="employee-sections">
                <div class="employee-section">
                    <h3><i class="fas fa-history"></i> Recent Sales</h3>
                    <div class="employee-section-content">
                        <?php if ($recent_sales->num_rows > 0): ?>
                        <table class="employee-table">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Quantity</th>
                                    <th>Price</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = $recent_sales->fetch_assoc()): ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['product_name']) ?></td>
                                    <td><?= $row['quantity_sold'] ?></td>
                                    <td>KES <?= number_format($row['selling_price'], 2) ?></td>
                                    <td><?= date('M j, Y', strtotime($row['sale_date'])) ?></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                        <?php else: ?>
                        <div class="no-data">
                            <i class="fas fa-inbox"></i>
                            <p>No recent sales to display</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Set today's date
        document.getElementById("today-date").textContent = new Date().toDateString();

        // Enhanced dropdown functionality
        function toggleDropdown(dropdownId) {
            console.log('toggleDropdown called with:', dropdownId);
            const dropdown = document.getElementById(dropdownId);
            console.log('Dropdown element:', dropdown);
            
            if (!dropdown) {
                console.error('Dropdown not found:', dropdownId);
                return;
            }
            
            const allDropdowns = document.querySelectorAll('.dropdown-menu');
            
            // Close all other dropdowns
            allDropdowns.forEach(dd => {
                if (dd.id !== dropdownId) {
                    dd.style.display = 'none';
                    dd.classList.remove('show');
                }
            });
            
            // Toggle current dropdown
            const isVisible = dropdown.style.display === 'block' || dropdown.classList.contains('show');
            console.log('Current visibility:', isVisible);
            
            if (isVisible) {
                dropdown.style.display = 'none';
                dropdown.classList.remove('show');
            } else {
                dropdown.style.display = 'block';
                dropdown.classList.add('show');
            }
            
            console.log('New display value:', dropdown.style.display);
        }

        // Close dropdowns when clicking outside
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.nav-item')) {
                document.querySelectorAll('.dropdown-menu').forEach(dropdown => {
                    dropdown.style.display = 'none';
                    dropdown.classList.remove('show');
                });
                
                // Remove active class from all nav items
                document.querySelectorAll('.nav-item.has-dropdown').forEach(navItem => {
                    navItem.classList.remove('active-dropdown');
                });
            }
        });

        // Add smooth scrolling and performance optimizations
        document.addEventListener('DOMContentLoaded', function() {
            // Lazy load any heavy content if needed
            const actionCards = document.querySelectorAll('.employee-action-card');
            actionCards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-5px)';
                });
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });
            
                    // Ensure dropdowns are properly initialized
        const dropdownItems = document.querySelectorAll('.dropdown-item');
        console.log('Found dropdown items:', dropdownItems.length);
        dropdownItems.forEach(item => {
            item.addEventListener('click', function(e) {
                e.stopPropagation(); // Prevent event bubbling
                const href = this.getAttribute('onclick');
                if (href) {
                    // Extract the URL from onclick attribute
                    const urlMatch = href.match(/window\.location\.href='([^']+)'/);
                    if (urlMatch) {
                        window.location.href = urlMatch[1];
                    }
                }
            });
        });
        
        // Debug: Check if dropdown elements exist
        const productsNav = document.getElementById('products-nav');
        const productDropdown = document.getElementById('product-dropdown');
        console.log('Products nav element:', productsNav);
        console.log('Product dropdown element:', productDropdown);
            
            // Prevent the nav item from triggering navigation when dropdown is clicked
            const navItemsWithDropdown = document.querySelectorAll('.nav-item.has-dropdown');
            navItemsWithDropdown.forEach(navItem => {
                navItem.addEventListener('click', function(e) {
                    // Only toggle dropdown if clicking on the nav item itself, not the dropdown
                    if (!e.target.closest('.dropdown-menu')) {
                        e.preventDefault();
                        e.stopPropagation();
                        
                        // Remove active class from all nav items
                        navItemsWithDropdown.forEach(item => item.classList.remove('active-dropdown'));
                        
                        // Toggle the dropdown for this nav item
                        const dropdownId = this.querySelector('.dropdown-menu').id;
                        const isVisible = this.querySelector('.dropdown-menu').style.display === 'block';
                        
                        if (!isVisible) {
                            this.classList.add('active-dropdown');
                        }
                        
                        toggleDropdown(dropdownId);
                    }
                });
            });
        });
    </script>
</body>
</html>
