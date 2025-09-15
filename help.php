<?php
session_start();

// Define sidebar visibility
$hasSidebar = true;

include 'php/connect.php';
include 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Include the navigation
include 'nav.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Help & Support | Sifa Varieties</title>
  <link rel="stylesheet" href="css/help.css?v=<?= time() ?>">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
</head>
<body>
  <div class="main-content" style="margin-left: 250px; padding: 20px;">
    <div class="help-container">
      <h1>Help & Support</h1>

      <div class="help-section">
        <h2>1. How to Add a Product</h2>
        <p>Go to the Products page and click the "Add Product" button. Fill in the form with the product's name, category, price, quantity, and description, then click "Add".</p>

        <h2>2. How to Record a Purchase</h2>
        <p>Navigate to the Purchases page, enter the details of the purchase, including product name, quantity, price, and supplier. Once submitted, the inventory is updated automatically.</p>

        <h2>3. How to Record a Sale</h2>
        <p>Visit the Sales page, fill in the product sold, quantity, and selling price. This automatically updates stock levels.</p>

        <h2>4. How to Edit or Delete Products</h2>
        <p>Go to the Products page, locate the product and click "Edit" or "Delete" next to it to make changes or remove it.</p>

        <h2>5. How to View Reports</h2>
        <p>Access the Reports page from the navigation menu to view sales, purchases, and profit summaries with date and product filters.</p>

        <h2>6. How to Manage Users</h2>
        <p>Only the system owner can create user accounts and assign roles (employee or owner). Visit the User Registration page to add new users.</p>

        <h2>7. Forgot Your Password?</h2>
        <p>If you've forgotten your password, please contact the system administrator (owner) to reset your login credentials.</p>

        <h2>8. Need More Help?</h2>
        <p>For further assistance, contact our support at: <strong>sifasupport@example.com</strong> or call <strong>+254 712 345678</strong>.</p>

        <a href="<?= ($_SESSION['role'] === 'owner') ? 'dashboard.php' : 'employeesdashboard.php' ?>" class="back-btn">← Back to Dashboard</a>
      </div>
    </div>
  </div>
</body>
</html> 