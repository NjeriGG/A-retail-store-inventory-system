<?php
// owner_dashboard.php
session_start();

// Define sidebar visibility before including nav
$page = basename($_SERVER['PHP_SELF']);
$hideSidebarPages = ['edit_product.php'];
$hasSidebar = !in_array($page, $hideSidebarPages);

include 'php/connect.php';
include 'nav.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'owner') {
    header("Location: login.php");
    exit();
}

// Initialize variables
$total_products = 0;
$total_sales = 0;

// Count total products
$total_products_result = $conn->query("SELECT COUNT(*) AS total_products FROM products");
$total_products = $total_products_result->fetch_assoc()['total_products'];

// Get total stock units
$total_stock_result = $conn->query("SELECT SUM(quantity) AS total_units FROM products");
$total_stock = $total_stock_result->fetch_assoc()['total_units'] ?? 0;
$purchases_result = $conn->query("SELECT SUM(price * quantity) AS total_purchase FROM purchases");
$total_purchase = $purchases_result->fetch_assoc()['total_purchase'] ?? 0;

$sales_result = $conn->query("SELECT SUM(selling_price * quantity_sold) AS total_sales FROM sales");
$total_sales = $sales_result->fetch_assoc()['total_sales'] ?? 0;

// Calculate profit (simplified calculation)
$total_profit = $total_sales - $total_purchase;

// Get today's sales
$today = (new DateTime('now', new DateTimeZone('Africa/Nairobi')))->format('Y-m-d');
$today_sales_result = $conn->query("SELECT COUNT(*) as today_sales_count, SUM(selling_price * quantity_sold) as today_sales_value FROM sales WHERE DATE(sale_date) = '$today'");
$today_sales_data = $today_sales_result->fetch_assoc();
$today_sales_count = $today_sales_data['today_sales_count'] ?? 0;
$today_sales_value = $today_sales_data['today_sales_value'] ?? 0;

// Get this month's sales
$current_month = (new DateTime('now', new DateTimeZone('Africa/Nairobi')))->format('Y-m');
$month_sales_result = $conn->query("SELECT COUNT(*) as month_sales_count, SUM(selling_price * quantity_sold) as month_sales_value FROM sales WHERE DATE_FORMAT(sale_date, '%Y-%m') = '$current_month'");
$month_sales_data = $month_sales_result->fetch_assoc();
$month_sales_count = $month_sales_data['month_sales_count'] ?? 0;
$month_sales_value = $month_sales_data['month_sales_value'] ?? 0;

// Get top selling products
$top_products = $conn->query("
  SELECT p.name, p.image, SUM(s.quantity_sold) as total_sold, SUM(s.selling_price * s.quantity_sold) as total_revenue
  FROM sales s 
  JOIN products p ON s.product_id = p.id 
  GROUP BY p.id, p.name, p.image
  ORDER BY total_sold DESC 
  LIMIT 5
");

$recent_sales = $conn->query("
  SELECT s.*, p.name AS product_name, p.image AS product_image
  FROM sales s 
  JOIN products p ON s.product_id = p.id 
  ORDER BY s.sale_date DESC 
  LIMIT 10
");

// Low stock products
$low_stock_result = $conn->query("SELECT name, quantity, image FROM products WHERE quantity < 5 ORDER BY quantity ASC");

// Ensure employee validation column exists and fetch pending employees
$hasValidationCol = false;
$colCheck = $conn->query("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'is_validated'");
if ($colCheck && $colCheck->num_rows > 0) {
  $hasValidationCol = true;
} else {
  // Try to add the column if missing
  $conn->query("ALTER TABLE users ADD COLUMN is_validated TINYINT(1) NOT NULL DEFAULT 0 AFTER role");
  $hasValidationCol = true;
}

$pending_employees = null;
if ($hasValidationCol) {
  $pending_employees = $conn->query("SELECT id, first_name, last_name, username, email FROM users WHERE role='employee' AND is_validated = 0 ORDER BY id DESC LIMIT 10");
}

// Current employees list (show all employees, with status if available)
$employees_list = $conn->query("SELECT id, first_name, last_name, username, email, " . ($hasValidationCol ? "is_validated" : "1 AS is_validated") . " FROM users WHERE role='employee' ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
<meta http-equiv="Pragma" content="no-cache">
<meta http-equiv="Expires" content="0">
  <title>Sifa Varieties | Dashboard</title>
  <link rel="stylesheet" href="css/style.css?v=<?= time() ?>">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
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
       </div><div class="sidebar-nav">
          <div class="nav-item active" onclick="window.location.href='dashboard.php'">
            <i class="fas fa-tachometer-alt"></i>
            <span>Dashboard</span>
          </div>
          <div class="nav-item has-dropdown" onclick="toggleDropdown('product-dropdown')">
            <i class="fas fa-boxes"></i>
            <span>Products</span>
          </div>
          <div class="dropdown-menu" id="product-dropdown">
            <div class="dropdown-item" onclick="window.location.href='add_product.php'">
              <i class="fas fa-plus-circle"></i>
              <span>Add Product</span>
            </div>
            <div class="dropdown-item" onclick="window.location.href='product.php'">
              <i class="fas fa-eye"></i>
              <span>View Products</span>
            </div>
          </div>
          <div class="nav-item" onclick="window.location.href='sales.php'">
            <i class="fas fa-cash-register"></i>
            <span>Sales</span>
          </div>
          <div class="nav-item" onclick="window.location.href='purchases.php'">
            <i class="fas fa-shopping-cart"></i>
            <span>Purchases</span>
          </div>
          <div class="nav-item" onclick="window.location.href='manage_employees.php'">
            <i class="fas fa-users"></i>
            <span>Employees</span>
          </div>
                     <div class="nav-item" onclick="window.location.href='report.php'">
             <i class="fas fa-chart-line"></i>
             <span>Reports</span>
           </div>
           <div class="nav-item" onclick="window.location.href='logs.php'">
             <i class="fas fa-history"></i>
             <span>Activity Logs</span>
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
      <!-- Header -->
      <div class="header">
        <div class="header-left">
          <button class="add-button" onclick="window.location.href='add_product.php'">
            <i class="fas fa-plus"></i>
          </button>
          <div class="search-bar">
            <i class="fas fa-search"></i>
            <input type="text" placeholder="Search products, sales, purchases..." id="searchInput">
            <div class="search-results" id="searchResults">
              <!-- Search results will be populated here -->
            </div>
          </div>
        </div>
        <div class="header-right">
          <div class="header-item" onclick="showCurrentTime()">
            <i class="fas fa-clock"></i>
          </div>
          <div class="header-item" onclick="toggleCompanyMenu()">
            <span>Sifa Varieties</span>
            <i class="fas fa-chevron-down"></i>
          </div>
          <div class="header-item" onclick="showNotifications()">
            <i class="fas fa-bell"></i>
          </div>
          <div class="header-item" onclick="showSettings()">
            <i class="fas fa-cog"></i>
          </div>
          <div class="header-item" onclick="window.location.href='help.php'">
            <i class="fas fa-question-circle"></i>
          </div>
          <div class="user-profile" onclick="showUserMenu()">
            O
          </div>
        </div>
      </div>

      <!-- Welcome Message -->
      <div class="welcome-section">
        <div class="welcome-content">
          <div class="welcome-text">
            <h1>Welcome, Owner! 👋</h1>
            <p>Here's your business overview for today. Keep track of your inventory and sales performance.</p>
          </div>
          <div class="welcome-icon">
            <i class="fas fa-chart-line"></i>
          </div>
        </div>
      </div>

      <!-- Dashboard Content -->
      <div class="dashboard-content">
        <!-- Top Row -->
        <div class="dashboard-grid">
          <!-- Sales Activity -->
          <div class="widget-section">
            <div class="widget-title">
              <i class="fas fa-chart-bar"></i>
              Sales Activity
            </div>
            <div class="sales-cards">
              <div class="sales-card">
                <div class="value"><?= $total_products ?></div>
                <div class="label">TOTAL PRODUCTS</div>
              </div>
              <div class="sales-card red">
                <div class="value"><?= $low_stock_result->num_rows ?></div>
                <div class="label">LOW STOCK</div>
              </div>
              <div class="sales-card green">
                <div class="value"><?= $today_sales_count ?></div>
                <div class="label">TODAY'S SALES</div>
              </div>
              <div class="sales-card blue">
                <div class="value"><?= $month_sales_count ?></div>
                <div class="label">MONTH SALES</div>
              </div>
            </div>
          </div>

          <!-- Inventory Summary -->
          <div class="widget-section">
            <div class="widget-title">
              <i class="fas fa-warehouse"></i>
              Inventory Summary
            </div>
            <div class="inventory-summary">
              <div class="summary-item">
                <span class="summary-label">QUANTITY IN HAND</span>
                <span class="summary-value"><?= $total_stock ?></span>
              </div>
              <div class="summary-item">
                <span class="summary-label">TOTAL VALUE</span>
                <span class="summary-value">KES <?= number_format($total_purchase, 2) ?></span>
              </div>
            </div>
          </div>
        </div>

        <!-- Bottom Row -->
        <div class="dashboard-grid">
          

          <!-- Product Details -->
          <div class="widget-section">
            <div class="widget-title">
              <i class="fas fa-boxes"></i>
              Product Details
            </div>
            <div class="product-details">
              <div class="product-list">
                <div class="product-item red">
                  <span>Low Stock Items</span>
                  <span class="count"><?= $low_stock_result->num_rows ?></span>
                </div>
                <div class="product-item">
                  <span>All Items</span>
                  <span class="count"><?= $total_products ?></span>
                </div>
                <div class="product-item">
                  <span>Total Stock Units</span>
                  <span class="count"><?= $total_stock ?></span>
                </div>
                <div class="product-item red">
                  <span>Total Sales Value</span>
                  <span class="count">KES <?= number_format($total_sales, 2) ?></span>
                </div>
              </div>
              <div class="chart-container">
                <div class="chart-circle">
                  <div class="chart-percentage">71%</div>
                </div>
                <div>Active Items</div>
              </div>
            </div>
          </div>

                     <!-- Top Selling Items -->
           <div class="widget-section">
             <div class="top-items">
               <div class="widget-title">
                 <i class="fas fa-trophy"></i>
                 Top Selling Items
               </div>
                             <?php if ($top_products->num_rows > 0): ?>
                 <?php $count = 0; ?>
                                   <?php while ($row = $top_products->fetch_assoc()): ?>
                    <?php if ($count >= 2) break; ?>
                    <div class="top-item">
                      <div class="item-image">
                        <?php if (!empty($row['image']) && file_exists('uploads/' . $row['image'])): ?>
                          <img src="uploads/<?= htmlspecialchars($row['image']) ?>" 
                               alt="<?= htmlspecialchars($row['name']) ?>" 
                               style="width: 100%; height: 100%; object-fit: cover; border-radius: 8px;">
                        <?php else: ?>
                          <i class="fas fa-box"></i>
                        <?php endif; ?>
                      </div>
                      <div class="item-details">
                        <div class="item-name"><?= htmlspecialchars(substr($row['name'], 0, 25)) ?>...</div>
                        <div class="item-quantity"><?= $row['total_sold'] ?> pcs</div>
                      </div>
                    </div>
                    <?php $count++; ?>
                  <?php endwhile; ?>
              <?php else: ?>
                <div class="top-item">
                  <div class="item-image">
                    <i class="fas fa-box"></i>
                  </div>
                  <div class="item-details">
                    <div class="item-name">No data available</div>
                    <div class="item-quantity">0 pcs</div>
                  </div>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <!-- Recent Sales -->
        <div class="recent-sales">
          <div class="widget-title">
            <i class="fas fa-history"></i>
            Recent Sales
          </div>
          <?php if ($recent_sales->num_rows > 0): ?>
            <table class="sales-table">
              <thead>
                <tr>
                  <th>Product</th>
                  <th>Image</th>
                  <th>Quantity</th>
                  <th>Price</th>
                  <th>Date</th>
                </tr>
              </thead>
              <tbody>
                <?php while ($row = $recent_sales->fetch_assoc()): ?>
                  <tr>
                    <td><?= htmlspecialchars($row['product_name']) ?></td>
                    <td>
                      <?php if (!empty($row['product_image']) && file_exists('uploads/' . $row['product_image'])): ?>
                        <img src="uploads/<?= htmlspecialchars($row['product_image']) ?>" 
                             alt="<?= htmlspecialchars($row['product_name']) ?>" 
                             class="product-image-small">
                      <?php else: ?>
                        <div class="no-image-small">
                          <span>No<br>Img</span>
                        </div>
                      <?php endif; ?>
                    </td>
                    <td><?= $row['quantity_sold'] ?></td>
                    <td>KES <?= number_format($row['selling_price'], 2) ?></td>
                    <td><?= $row['sale_date'] ?></td>
                  </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
          <?php else: ?>
            <div style="text-align: center; padding: 40px; color: #666;">
              <i class="fas fa-history" style="font-size: 3em; color: #ddd; margin-bottom: 15px;"></i>
              <p>No recent sales data available.</p>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

             <script>
       // Add click handlers for navigation
       document.querySelectorAll('.nav-item').forEach(item => {
         item.addEventListener('click', function() {
           if (!this.classList.contains('has-dropdown')) {
             document.querySelectorAll('.nav-item').forEach(nav => nav.classList.remove('active'));
             this.classList.add('active');
           }
         });
       });
       
       // Dropdown functionality
       function toggleDropdown(dropdownId) {
         const dropdown = document.getElementById(dropdownId);
         const navItem = dropdown.previousElementSibling;
         
         // Close all other dropdowns
         document.querySelectorAll('.dropdown-menu').forEach(menu => {
           if (menu.id !== dropdownId) {
             menu.classList.remove('show');
             menu.previousElementSibling.classList.remove('active');
           }
         });
         
         // Toggle current dropdown
         dropdown.classList.toggle('show');
         navItem.classList.toggle('active');
       }
       
       // Search functionality
       const searchInput = document.getElementById('searchInput');
       const searchResults = document.getElementById('searchResults');
       let searchTimeout;
       
       searchInput.addEventListener('input', function() {
         const query = this.value.trim();
         
         clearTimeout(searchTimeout);
         
         if (query.length < 2) {
           searchResults.classList.remove('show');
           return;
         }
         
         searchTimeout = setTimeout(() => {
           performSearch(query);
         }, 300);
       });
       
       searchInput.addEventListener('focus', function() {
         if (this.value.trim().length >= 2) {
           searchResults.classList.add('show');
         }
       });
       
       // Close search results when clicking outside
       document.addEventListener('click', function(e) {
         if (!searchInput.contains(e.target) && !searchResults.contains(e.target)) {
           searchResults.classList.remove('show');
         }
       });
       
               function performSearch(query) {
          console.log('Searching for:', query);
          fetch(`search.php?q=${encodeURIComponent(query)}`)
            .then(response => {
              console.log('Response status:', response.status);
              if (!response.ok) {
                throw new Error('Network response was not ok');
              }
              return response.json();
            })
            .then(data => {
              console.log('Search results:', data);
              displaySearchResults(data);
            })
            .catch(error => {
              console.error('Search error:', error);
              searchResults.innerHTML = '<div class="no-results">Search error occurred</div>';
              searchResults.classList.add('show');
            });
        }
       
       function displaySearchResults(results) {
         if (results.length === 0) {
           searchResults.innerHTML = '<div class="no-results">No results found</div>';
         } else {
           searchResults.innerHTML = results.map(result => `
             <div class="search-result-item" onclick="navigateToResult('${result.url}', ${result.id})">
               <div class="search-result-icon">
                 <i class="fas ${getIconForType(result.type)}"></i>
               </div>
               <div class="search-result-content">
                 <div class="search-result-title">${result.title}</div>
                 <div class="search-result-subtitle">${result.subtitle}</div>
               </div>
               <div class="search-result-type">${result.type}</div>
             </div>
           `).join('');
         }
         searchResults.classList.add('show');
       }
       
               function getIconForType(type) {
          switch(type) {
            case 'product': return 'fa-box';
            case 'sale': return 'fa-cash-register';
            case 'purchase': return 'fa-shopping-cart';
            case 'test': return 'fa-flask';
            default: return 'fa-search';
          }
        }
       
               function navigateToResult(url, id) {
          // For now, just navigate to the page
          // In a full implementation, you might want to highlight the specific item
          window.location.href = url;
        }
        
        // Header icon functions
        function showCurrentTime() {
          const now = new Date();
          const timeString = now.toLocaleTimeString();
          const dateString = now.toLocaleDateString();
          alert(`Current Time: ${timeString}\nDate: ${dateString}`);
        }
        
        function toggleCompanyMenu() {
          // For now, just show company info
          alert('Sifa Varieties\nInventory Management System\nVersion 1.0');
        }
        
        function showNotifications() {
          // For now, show a simple notification
          alert('No new notifications at this time.');
        }
        
        function showSettings() {
          // For now, show settings info
          alert('Settings\n- Theme: Default\n- Language: English\n- Timezone: Local');
        }
        
        function showUserMenu() {
          // For now, show user options
          const choice = confirm('User Menu\n\nClick OK to view profile\nClick Cancel to logout');
          if (choice) {
            alert('User Profile\nName: Owner\nRole: Administrator\nEmail: ownersifavarieties@gmail.com');
          } else {
            window.location.href = 'logout.php';
          }
        }
     </script>
</body>
</html>