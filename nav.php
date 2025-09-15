<?php
/**
 * Navigation and Sidebar System
 * 
 * This file provides the main navigation sidebar for the Sifa Varieties
 * inventory management system. It includes role-based access control,
 * responsive design, and dynamic menu generation based on user permissions.
 * 
 * @author Sifa Varieties
 * @version 1.0
 */

// Prevent undefined variable warning by setting default sidebar state
if (!isset($hasSidebar)) {
    $hasSidebar = false;
}
?>

<?php if ($hasSidebar): ?>
<!-- Include Font Awesome for navigation icons -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<!-- Include sidebar CSS with cache-busting -->
<link rel="stylesheet" href="css/sidebar.css?v=<?= time() ?>">

<!-- Inline styles to ensure sidebar visibility and positioning -->
<style>
  /* Ensure sidebar is visible and properly positioned */
  .sidebar {
    height: 100vh !important;
    width: 250px !important;
    background-color: #1a1a1a !important;
    position: fixed !important;
    z-index: 1000 !important;
    top: 0 !important;
    left: 0 !important;
    overflow-y: auto !important;
    padding-top: 20px !important;
    transition: 0.3s ease !important;
  }
  
  /* Ensure main content doesn't overlap with sidebar */
  .main-content {
    margin-left: 250px !important;
    padding: 20px !important;
  }
</style>

<!-- Main Sidebar Container -->
<div class="sidebar">
  <!-- Company Logo/Title -->
  <h2 class="logo">Sifa Varieties</h2>

  <!-- Dashboard Link - Dynamic based on user role -->
  <a href="<?= (($_SESSION['role'] ?? '') === 'owner') ? 'dashboard.php' : 'employeesdashboard.php' ?>">
    <i class="fas fa-home"></i> Dashboard
  </a>

  <!-- Products Dropdown Menu (owner vs employee) -->
  <button class="dropdown-btn"><i class="fas fa-box"></i> Products <i class="fas fa-caret-down arrow"></i></button>
  <div class="dropdown-container">
    <a href="product.php">View Products</a>
    <?php if (($_SESSION['role'] ?? '') === 'owner'): ?>
      <a href="add_product.php">Add Product</a>
    <?php endif; ?>
  </div>

  <!-- Owner-Only Features -->
  <?php if (($_SESSION['role'] ?? '') === 'owner'): ?>
    <a href="purchases.php"><i class="fas fa-cart-plus"></i> Purchases</a>
  <?php endif; ?>
  
  <!-- Common Features for All Users -->
  <a href="sales.php"><i class="fas fa-money-bill-wave"></i> Sales</a>
  <a href="help.php"><i class="fas fa-question-circle"></i> Help & Support</a>

  <!-- Owner-Only Administrative Features -->
  <?php if (($_SESSION['role'] ?? '') === 'owner'): ?>
    <a href="manage_employees.php"><i class="fas fa-users"></i> Employees</a>
    <a href="report.php"><i class="fas fa-chart-line"></i> Reports</a>
    <a href="logs.php"><i class="fas fa-history"></i> Activity Logs</a>
    <a href="admin_orders.php"><i class="fas fa-shopping-bag"></i> Customer Orders</a>
  <?php endif; ?>

  <!-- Logout Link -->
  <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
</div>

<!-- JavaScript for Dropdown Menu Functionality -->
<script>
  // Get all dropdown buttons and add click event listeners
  const dropdowns = document.getElementsByClassName("dropdown-btn");
  for (let i = 0; i < dropdowns.length; i++) {
    dropdowns[i].addEventListener("click", function () {
      // Toggle active state for visual feedback
      this.classList.toggle("active");
      
      // Toggle dropdown visibility
      const dropdown = this.nextElementSibling;
      dropdown.style.display = dropdown.style.display === "block" ? "none" : "block";
    });
  }
</script>
<?php endif; ?>