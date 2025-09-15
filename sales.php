<?php
session_start();

// Define sidebar visibility
$hasSidebar = true;

include 'php/connect.php';
include 'php/error_display.php';
include 'php/validation.php';
include 'php/logging.php';

// Initialize logger
$logger = getLogger($conn);
include 'nav.php';
include 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $sale_date = $_POST['sale_date'];
  $product_name = $_POST['product_name'];
  $quantity_sold = $_POST['quantity_sold'];
  $selling_price = $_POST['selling_price'];
  $total_amount = $_POST['total_amount'];

  // Validate all inputs
  if (empty($sale_date) || empty($product_name) || empty($quantity_sold) || empty($selling_price)) {
    displayCenteredError("❌ Please fill in all fields.");
  } else if ($quantity_sold <= 0) {
    displayCenteredError("❌ Quantity must be greater than 0.");
  } else if ($selling_price <= 0) {
    displayCenteredError("❌ Selling price must be greater than 0.");
  } else {
    // Convert to proper types after validation
    $quantity_sold = intval($quantity_sold);
    $selling_price = floatval($selling_price);
    $total_amount = floatval($total_amount);

  // Step 1: Get product ID, current quantity, and cost price
  $stmt = $conn->prepare("SELECT p.id, p.quantity, p.price as cost_price, 
                         (SELECT AVG(price) FROM purchases WHERE product_id = p.id) as avg_cost_price,
                         p.buying_price
                         FROM products p WHERE p.name = ?");
  $stmt->bind_param("s", $product_name);
  $stmt->execute();
  $result = $stmt->get_result();

  if ($result->num_rows > 0) {
    $product = $result->fetch_assoc();
    $product_id = $product['id'];
    $current_quantity = $product['quantity'];
    $buying_price = $product['buying_price'] ?? 0;

    if ($quantity_sold > $current_quantity) {
      displayCenteredError("❌ Not enough stock available.");
    } else if ($buying_price > 0 && $selling_price < $buying_price) {
      // Prevent loss sales (but allow selling at cost price)
      $loss_amount = $buying_price - $selling_price;
      displayCenteredError("❌ Cannot sell below cost price! Cost: KES " . number_format($buying_price, 2) . ", Selling: KES " . number_format($selling_price, 2) . ". Loss would be KES " . number_format($loss_amount, 2) . " per unit.");
    } else {
      $new_quantity = $current_quantity - $quantity_sold;

      // Step 2: Insert into sales table
      $insert = $conn->prepare("INSERT INTO sales (product_id, quantity_sold, selling_price, total_amount, sale_date) VALUES (?, ?, ?, ?, ?)");
      $insert->bind_param("iidds", $product_id, $quantity_sold, $selling_price, $total_amount, $sale_date);
      $insert->execute();
      
      // Get the sale ID for logging
      $sale_id = $conn->insert_id;
     
      // Step 3: Update product quantity
      $update = $conn->prepare("UPDATE products SET quantity = ? WHERE id = ?");
      $update->bind_param("ii", $new_quantity, $product_id);
      $update->execute();

      // Log the sale
      $logger->logSaleRecorded($sale_id, $product_name, $quantity_sold, $selling_price, $total_amount);
      
      // Show success message
      header("Location: sales.php?added=success");
      exit();
    }
  } else {
    displayCenteredError("❌ Product not found. Please add it first in the Product page.");
  }
  }
}

// Get products for dropdown
$products_result = $conn->query("SELECT name, price FROM products ORDER BY name");

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title> Sales | Sifa Varieties</title>
  <link rel="stylesheet" href="css/sales.css?v=<?= time() ?>">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
</head>
<body>
  <div class="main-content" style="margin-left: 250px; padding: 20px;">
    <div class="sales-container">
    <h2>Record New Sale</h2>
    <?php if (isset($_GET['added']) && $_GET['added'] === 'success'): ?>
      <div style="position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 25px; border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.3); z-index: 1000; text-align: center; max-width: 400px;">
        <p style="color: #28a745; font-size: 18px; margin-bottom: 15px; font-weight: bold;">✅ Sale recorded successfully!</p>
        <?php if (isset($_GET['loss'])): ?>
          <p style="color: #dc3545; font-weight: bold; margin: 10px 0;">⚠️ This sale resulted in a loss of KES <?= htmlspecialchars($_GET['loss']) ?></p>
        <?php elseif (isset($_GET['low_margin'])): ?>
          <p style="color: #ffc107; font-weight: bold; margin: 10px 0;">⚠️ Low profit margin of <?= htmlspecialchars($_GET['low_margin']) ?>%</p>
        <?php elseif (isset($_GET['profit'])): ?>
          <p style="color: #28a745; font-weight: bold; margin: 10px 0;">✅ Profit earned: KES <?= htmlspecialchars($_GET['profit']) ?></p>
        <?php endif; ?>
        <a href="sales.php" style="background-color: #28a745; color: white; padding: 8px 16px; border-radius: 4px; text-decoration: none; margin-top: 15px; display: inline-block;">OK</a>
      </div>
    <?php endif; ?>

  
      <div class="form-group">
        <form method="POST" id="saleForm" onsubmit="return validateSaleForm()">
        <label for="saleDate">Date of Sale</label>
        <input type="date" name="sale_date" id="saleDate" required max="<?= (new DateTime('now', new DateTimeZone('Africa/Nairobi')))->format('Y-m-d') ?>">
        <span class="error-message" id="saleDateError"></span>
      </div>

      <div class="form-group">
        <label for="productName">Product Name</label>
        <select name="product_name" id="productName" class="product-select" required>
          <option value="">Select a product...</option>
          <?php while ($product = $products_result->fetch_assoc()): ?>
            <option value="<?= htmlspecialchars($product['name']) ?>" data-price="<?= $product['price'] ?>">
              <?= htmlspecialchars($product['name']) ?> - KES <?= number_format($product['price'], 2) ?>
            </option>
          <?php endwhile; ?>
        </select>
        <span class="error-message" id="productNameError"></span>
      </div>

      <div class="form-group">
        <label for="quantitySold">Quantity Sold</label>
        <input type="number" name="quantity_sold" id="quantitySold" min="1" max="999999" required>
        <span class="error-message" id="quantitySoldError"></span>
      </div>

      <div class="form-group">
        <label for="sellingPrice">Selling Price (KES)</label>
        <input type="number" name="selling_price" id="sellingPrice" min="0" max="999999.99" step="0.01" required>
        <span class="error-message" id="sellingPriceError"></span>
      </div>

      <div class="form-group">
        <label for="totalAmount">Total Amount (KES)</label>
        <input type="text" id="totalAmount" readonly style="background-color: #f8f9fa; color: #495057; font-weight: bold;">
        <input type="hidden" name="total_amount" id="totalAmountHidden">
        <span class="error-message" id="totalAmountError"></span>
      </div>

      

      <button type="submit">Add Sale</button>
      <p id="saleMessage" class="message"></p>
    </form>
    

  <a href="<?= ($_SESSION['role'] === 'owner') ? 'dashboard.php' : 'employeesdashboard.php' ?>" class="back-btn">← Back to Dashboard</a>
  </div>

    </div>
  </div>
  
     <script>
     // Get product cost prices via AJAX
     const productSelect = document.getElementById('productName');
     const sellingPriceInput = document.getElementById('sellingPrice');
     const quantityInput = document.getElementById('quantitySold');
     
     let productCostPrices = {};
     
     // Load cost prices for all products
     fetch('get_product_cost_prices.php')
       .then(response => response.json())
       .then(data => {
         productCostPrices = data;
       })
       .catch(error => console.error('Error loading cost prices:', error));
     
     // Client-side validation functions
     function validateSaleDate() {
       const saleDate = document.getElementById('saleDate');
       const errorElement = document.getElementById('saleDateError');
       const value = saleDate.value;
       
       if (!value) {
         showError(saleDate, errorElement, 'Sale date is required.');
         return false;
       }
       
       const selectedDate = new Date(value);
       const today = new Date();
       
       // Reset time to start of day for both dates to compare only the date part
       selectedDate.setHours(0, 0, 0, 0);
       today.setHours(0, 0, 0, 0);
       
       // Allow today's date and past dates, but not future dates
       if (selectedDate > today) {
         showError(saleDate, errorElement, 'Date cannot be in the future.');
         return false;
       }
       
       showSuccess(saleDate, errorElement);
       return true;
     }
     
     function validateProductName() {
       const productName = document.getElementById('productName');
       const errorElement = document.getElementById('productNameError');
       const value = productName.value;
       
       if (!value) {
         showError(productName, errorElement, 'Please select a product.');
         return false;
       }
       
       showSuccess(productName, errorElement);
       return true;
     }
     
     function validateQuantity() {
       const quantity = document.getElementById('quantitySold');
       const errorElement = document.getElementById('quantitySoldError');
       const value = parseInt(quantity.value);
       
       if (!quantity.value || isNaN(value)) {
         showError(quantity, errorElement, 'Quantity must be a valid number.');
         return false;
       }
       
       if (value < 1) {
         showError(quantity, errorElement, 'Quantity must be at least 1.');
         return false;
       }
       
       if (value > 999999) {
         showError(quantity, errorElement, 'Quantity cannot exceed 999,999.');
         return false;
       }
       
       showSuccess(quantity, errorElement);
       return true;
     }
     
     function validateSellingPrice() {
       const sellingPrice = document.getElementById('sellingPrice');
       const errorElement = document.getElementById('sellingPriceError');
       const value = parseFloat(sellingPrice.value);
       
       if (!sellingPrice.value || isNaN(value)) {
         showError(sellingPrice, errorElement, 'Selling price must be a valid number.');
         return false;
       }
       
       if (value < 0) {
         showError(sellingPrice, errorElement, 'Selling price cannot be negative.');
         return false;
       }
       
       if (value > 999999.99) {
         showError(sellingPrice, errorElement, 'Selling price cannot exceed KES 999,999.99.');
         return false;
       }
       
       // Check if selling below cost price
       const selectedProduct = productSelect.value;
       const costPrice = productCostPrices[selectedProduct] || 0;
       
       if (costPrice > 0 && value < costPrice) {
         showError(sellingPrice, errorElement, `⚠️ Selling below cost! Cost price is KES ${costPrice.toFixed(2)}. You will make a loss.`);
         return false;
       }
       
       // Note: Selling at cost price is now allowed (no profit but no loss)
       
       showSuccess(sellingPrice, errorElement);
       return true;
     }
     
     function showError(element, errorElement, message) {
       element.classList.remove('valid');
       element.classList.add('error');
       errorElement.textContent = message;
     }
     
     function showSuccess(element, errorElement) {
       element.classList.remove('error');
       element.classList.add('valid');
       errorElement.textContent = '';
     }
     
     function validateSaleForm() {
       const isDateValid = validateSaleDate();
       const isProductValid = validateProductName();
       const isQuantityValid = validateQuantity();
       const isPriceValid = validateSellingPrice();
       
       return isDateValid && isProductValid && isQuantityValid && isPriceValid;
     }
     
     // Add event listeners for total amount calculation
     document.getElementById('quantitySold').addEventListener('input', calculateTotalAmount);
     document.getElementById('sellingPrice').addEventListener('input', calculateTotalAmount);
     
     // Function to calculate total amount
     function calculateTotalAmount() {
       const quantity = document.getElementById('quantitySold').value;
       const price = document.getElementById('sellingPrice').value;
       const totalAmountField = document.getElementById('totalAmount');
       const totalAmountHidden = document.getElementById('totalAmountHidden');
       
       if (quantity && price && !isNaN(quantity) && !isNaN(price)) {
         const total = parseFloat(quantity) * parseFloat(price);
         totalAmountField.value = 'KES ' + total.toFixed(2);
         totalAmountHidden.value = total.toFixed(2); // Set hidden input value
       } else {
         totalAmountField.value = '';
         totalAmountHidden.value = ''; // Clear hidden input value
       }
     }
   </script>
  
  <script src="js/sales.js"></script>
</body>
</html>
