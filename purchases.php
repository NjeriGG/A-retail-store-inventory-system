<?php
/**
 * Purchases Management System
 * 
 * This file handles the recording of product purchases for the Sifa Varieties inventory system.
 * It allows owners to record new purchases, create new products if they don't exist,
 * and automatically updates product quantities and prices.
 * 
 * @author Sifa Varieties
 * @version 1.0
 */

session_start();

// Define sidebar visibility for layout
$hasSidebar = true;

// Include necessary PHP files for functionality
include 'php/connect.php';
include 'php/error_display.php';
include 'php/validation.php';
include 'php/logging.php';

// Initialize logger for audit trail
$logger = getLogger($conn);
include 'config.php';
include 'nav.php';

// Restrict access to owners only for security
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'owner') {
    header("Location: login.php");
    exit();
}

// Initialize form variables with default values
$purchase_date = $product_name = $supplier = $size = '';
$quantity = $price = $total_amount = 0;
$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Sanitize and validate all input fields
        $purchase_date = isset($_POST['purchase_date']) ? sanitizeInput($_POST['purchase_date']) : '';
        $product_name = isset($_POST['product_name']) ? sanitizeInput($_POST['product_name']) : '';
        $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 0;
        $size = isset($_POST['size']) ? sanitizeInput($_POST['size']) : '';
        $price = isset($_POST['price']) ? floatval($_POST['price']) : 0;
        $supplier = isset($_POST['supplier']) ? sanitizeInput($_POST['supplier']) : '';
        $total_amount = isset($_POST['total_amount']) ? floatval($_POST['total_amount']) : 0;

        // Validate required fields
        if (empty($purchase_date) || empty($product_name) || $quantity <= 0 || $price <= 0 || empty($size)) {
            $error = "Please fill in all required fields correctly.";
        } else {
            // Check if the product already exists in the database
            $check = $conn->prepare("SELECT id, buying_price FROM products WHERE name = ? AND size = ?");
            if (!$check) {
                $error = "Database error: " . $conn->error;
            } else {
                $check->bind_param("ss", $product_name, $size);
                $check->execute();
                $result = $check->get_result();

                if ($result->num_rows > 0) {
                    // Product exists - update existing product
                    $row = $result->fetch_assoc();
                    $product_id = $row['id'];

                    // Insert purchase record into purchases table
                    $stmt = $conn->prepare("INSERT INTO purchases (product_id, purchase_date, quantity, size, price, total_amount, supplier) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    if (!$stmt) {
                        $error = "Database error: " . $conn->error;
                    } else {
                        $stmt->bind_param("isisdds", $product_id, $purchase_date, $quantity, $size, $price, $total_amount, $supplier);
                        
                        if ($stmt->execute()) {
                            // Get the purchase ID for logging purposes
                            $purchase_id = $conn->insert_id;

                            // Update product quantity and buying price (not selling price)
                            $update_stmt = $conn->prepare("UPDATE products SET quantity = quantity + ?, buying_price = ? WHERE id = ?");
                            if ($update_stmt) {
                                $update_stmt->bind_param("idi", $quantity, $price, $product_id);
                                $update_stmt->execute();
                            }
                            
                            // Log the purchase for audit trail
                            $logger->logPurchaseRecorded($purchase_id, $product_name, $quantity, $price, $total_amount);
                            
                            $success = "Purchase recorded successfully!";
                            
                            // Clear form data after successful submission
                            $purchase_date = $product_name = $supplier = $size = '';
                            $quantity = $price = $total_amount = 0;
                        } else {
                            $error = "Failed to record purchase: " . $stmt->error;
                        }
                    }
                } else {
                    // Product does not exist - create new product first
                    $insertProduct = $conn->prepare("INSERT INTO products (name, quantity, size, buying_price, price) VALUES (?, ?, ?, ?, ?)");
                    if (!$insertProduct) {
                        $error = "Database error: " . $conn->error;
                    } else {
                        $insertProduct->bind_param("sisdd", $product_name, $quantity, $size, $price, $price); // Set both buying and selling price initially
                        if ($insertProduct->execute()) {
                            $product_id = $conn->insert_id;

                            // Now insert the purchase record
                            $stmt = $conn->prepare("INSERT INTO purchases (product_id, purchase_date, quantity, size, price, total_amount, supplier) VALUES (?, ?, ?, ?, ?, ?, ?)");
                            if (!$stmt) {
                                $error = "Database error: " . $conn->error;
                            } else {
                                $stmt->bind_param("isisdds", $product_id, $purchase_date, $quantity, $size, $price, $total_amount, $supplier);
                                
                                if ($stmt->execute()) {
                                    // Get the purchase ID for logging
                                    $purchase_id = $conn->insert_id;
                                    
                                    // Log both the purchase and product creation for audit trail
                                    $logger->logPurchaseRecorded($purchase_id, $product_name, $quantity, $price, $total_amount);
                                    $logger->logProductAdded($product_id, $product_name, $quantity, $price);
                                    
                                    $success = "Product created and purchase recorded successfully!";
                                    
                                    // Clear form data after successful submission
                                    $purchase_date = $product_name = $supplier = $size = '';
                                    $quantity = $price = $total_amount = 0;
                                } else {
                                    $error = "Failed to record purchase: " . $stmt->error;
                                }
                            }
                        } else {
                            $error = "Failed to create product: " . $insertProduct->error;
                        }
                    }
                }
            }
        }
    } catch (Exception $e) {
        // Handle any unexpected errors gracefully
        $error = "An error occurred: " . $e->getMessage();
        error_log("Purchase error: " . $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Record Purchase | Sifa Varieties</title>
    <link rel="stylesheet" href="css/purchases.css?v=<?= time() ?>">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
</head>
<body>

<div class="main-content" style="margin-left: <?= $hasSidebar ? '250px' : '0' ?>; padding: 20px;">
    <div class="form-container">
        <h1>Record Purchase</h1>
        
        <!-- Success message popup -->
        <?php if (isset($success) && $success): ?>
            <div style="position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 20px; border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.3); z-index: 1000; text-align: center;">
                <p style="color: #28a745; font-size: 16px; margin-bottom: 15px;"><?= htmlspecialchars($success) ?></p>
                <a href="purchases.php" style="background-color: #28a745; color: white; padding: 8px 16px; border-radius: 4px; text-decoration: none;">OK</a>
            </div>
        <?php endif; ?>
        
        <!-- Error message popup -->
        <?php if (isset($error) && $error): ?>
            <div style="position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 20px; border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.3); z-index: 1000; text-align: center;">
                <p style="color: #dc3545; font-size: 16px; margin-bottom: 15px;"><?= htmlspecialchars($error) ?></p>
                <a href="purchases.php" style="background-color: #dc3545; color: white; padding: 8px 16px; border-radius: 4px; text-decoration: none;">OK</a>
            </div>
        <?php endif; ?>

        <!-- Purchase Form -->
        <form method="POST" id="purchaseForm">
            <!-- Purchase Date Field -->
            <div class="form-group">
                <label for="purchase_date">Purchase Date <span class="required">*</span></label>
                <input type="date" id="purchase_date" name="purchase_date" value="<?= htmlspecialchars($purchase_date ?? date('Y-m-d')) ?>" required>
            </div>

            <!-- Product Name Field -->
            <div class="form-group">
                <label for="product_name">Product Name <span class="required">*</span></label>
                <input type="text" id="product_name" name="product_name" value="<?= htmlspecialchars($product_name ?? '') ?>" required>
            </div>

            <!-- Quantity Field -->
            <div class="form-group">
                <label for="quantity">Quantity <span class="required">*</span></label>
                <input type="number" id="quantity" name="quantity" value="<?= htmlspecialchars($quantity ?? '') ?>" min="1" required onblur="calculateTotalAmount()">
            </div>

            <!-- Size Field -->
            <div class="form-group">
                <label for="size">Size <span class="required">*</span></label>
                <input type="text" id="size" name="size" value="<?= htmlspecialchars($size ?? '') ?>" placeholder="e.g., Small, Medium, Large, XL, 42, etc." required>
            </div>

            <!-- Price per Unit Field -->
            <div class="form-group">
                <label for="price">Price per Unit (KSH) <span class="required">*</span></label>
                <input type="number" id="price" name="price" value="<?= htmlspecialchars($price ?? '') ?>" step="0.01" min="0" required onblur="calculateTotalAmount()">
            </div>

            <!-- Total Amount Field (Read-only) -->
            <div class="form-group">
                <label for="totalAmount">Total Amount (KES)</label>
                <input type="text" id="totalAmount" readonly style="background-color: #f8f9fa; color: #495057; font-weight: bold;">
                <input type="hidden" name="total_amount" id="totalAmountHidden">
            </div>

            <!-- Supplier Field -->
            <div class="form-group">
                <label for="supplier">Supplier</label>
                <input type="text" id="supplier" name="supplier" value="<?= htmlspecialchars($supplier ?? '') ?>" placeholder="Supplier name or company">
            </div>

            <!-- Form Action Buttons -->
            <div class="form-actions">
                <button type="submit" class="btn-primary">Record Purchase</button>
                <button type="reset" class="btn-secondary">Reset Form</button>
                <a href="product.php" class="btn-secondary">View Products</a>
            </div>
        </form>
    </div>
</div>

<script>
/**
 * Calculate Total Amount Function
 * 
 * This function automatically calculates the total amount based on quantity and price.
 * It updates both the display field and the hidden field for form submission.
 */
function calculateTotalAmount() {
    const quantity = document.getElementById('quantity').value;
    const price = document.getElementById('price').value;
    const totalAmountField = document.getElementById('totalAmount');
    const totalAmountHidden = document.getElementById('totalAmountHidden');
    
    // Check if both quantity and price are valid numbers
    if (quantity && price && !isNaN(quantity) && !isNaN(price)) {
        const total = parseFloat(quantity) * parseFloat(price);
        totalAmountField.value = 'KES ' + total.toFixed(2);
        totalAmountHidden.value = total;
    } else {
        // Clear fields if input is invalid
        totalAmountField.value = '';
        totalAmountHidden.value = '';
    }
}

// Calculate total when page loads if values are present
document.addEventListener('DOMContentLoaded', function() {
    calculateTotalAmount();
});
</script>
</body>
</html>
