<?php
/**
 * Add Product Page - Sifa Varieties Inventory System
 * 
 * This page allows authorized users (owners and employees) to add new products
 * to the inventory system. It includes comprehensive validation, image upload
 * handling, and user-friendly error messages.
 * 
 * Features:
 * - Product name validation (prevents meaningless names like "456")
 * - Image upload with file type and size validation
 * - Duplicate product name checking
 * - Real-time form validation
 * - Comprehensive error handling and user feedback
 * 
 * @author Sifa Varieties
 * @version 1.0
 * @since 2024
 */

// Start the session to maintain user login state
session_start();

// Define sidebar visibility for navigation layout
$hasSidebar = true;

// Include necessary PHP files for functionality
include 'php/connect.php';        // Database connection
include 'php/error_display.php';  // Error handling utilities
include 'php/validation.php';     // Input validation functions
include 'php/logging.php';        // Activity logging system

// Initialize the logging system for tracking product additions
$logger = getLogger($conn);

// Include configuration and navigation
include 'config.php';             // System configuration
include 'nav.php';                // Navigation sidebar

// ============================================================================
// ACCESS CONTROL & SECURITY
// ============================================================================

// Check if user is logged in, redirect to login if not
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Allow both owners and employees to add products
// Redirect unauthorized users to appropriate dashboard
if (!in_array($_SESSION['role'], ['owner', 'employee'])) {
    header("Location: " . ($_SESSION['role'] === 'employee' ? 'employeesdashboard.php' : 'dashboard.php'));
    exit();
}

// ============================================================================
// DATA PREPARATION
// ============================================================================

// Fetch available product categories for the dropdown selection
$categories = $conn->query("SELECT category_id, category_name FROM categories");

// Initialize form variables with default values
$name = $description = '';                    // Text fields
$category_id = $buying_price = $price = $quantity = 0;  // Numeric fields
$error = '';                                  // Error message storage
$success = '';                                // Success message storage

// ============================================================================
// FORM PROCESSING
// ============================================================================

// Handle form submission when POST method is used
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // ====================================================================
        // INPUT SANITIZATION & VALIDATION
        // ====================================================================
        
        // Sanitize and validate all form inputs with proper error checking
        $name = isset($_POST['name']) ? sanitizeInput($_POST['name']) : '';
        $category_id = isset($_POST['category_id']) ? intval($_POST['category_id']) : 0;
        $buying_price = isset($_POST['buying_price']) ? floatval($_POST['buying_price']) : 0;
        $price = isset($_POST['price']) ? floatval($_POST['price']) : 0;
        $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 0;
        $description = isset($_POST['description']) ? sanitizeInput($_POST['description']) : '';
        
        // Enhanced validation using dedicated validation functions
        // This prevents meaningless product names like "456" and ensures data quality
        $nameError = validateProductName($name);
        if ($nameError) {
            $error = $nameError;
        } elseif ($category_id <= 0) {
            $error = "Please select a valid category.";
        } elseif ($buying_price <= 0) {
            $error = "Buying price must be greater than 0.";
        } elseif ($price <= 0) {
            $error = "Selling price must be greater than 0.";
        } elseif ($quantity <= 0) {
            $error = "Quantity must be greater than 0.";
        } elseif ($price <= $buying_price) {
            $error = "Selling price must be higher than buying price.";
        } else {
            // ================================================================
            // IMAGE UPLOAD HANDLING
            // ================================================================
            
            // Initialize image name variable
            $image_name = null;
            
            // Check if an image was uploaded and there were no upload errors
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = 'uploads/';  // Directory to store uploaded images
                
                // Get file extension and convert to lowercase for validation
                $file_extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
                
                // Define allowed image file types for security
                $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
                
                // Validate file extension
                if (in_array($file_extension, $allowed_extensions)) {
                    // Generate unique filename to prevent conflicts
                    $image_name = uniqid() . '.' . $file_extension;
                    $upload_path = $upload_dir . $image_name;
                    
                    // Attempt to move uploaded file to destination
                    if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                        // File uploaded successfully - no action needed
                    } else {
                        $error = "Failed to upload image. Please try again.";
                    }
                } else {
                    $error = "Invalid file type. Please upload JPG, JPEG, PNG, or GIF files only.";
                }
            }

            // ================================================================
            // DATABASE OPERATIONS
            // ================================================================
            
            // Only proceed with database operations if no errors occurred
            if (empty($error)) {
                // Check for duplicate product names to prevent confusion
                $check = $conn->prepare("SELECT id FROM products WHERE name = ?");
                if (!$check) {
                    $error = "Database error: " . $conn->error;
                } else {
                    $check->bind_param("s", $name);
                    $check->execute();
                    $checkResult = $check->get_result();

                    if ($checkResult->num_rows > 0) {
                        $error = "A product with this name already exists.";
                    } else {
                        // ====================================================
                        // PRODUCT INSERTION
                        // ====================================================
                        
                        // Prepare SQL statement based on whether image was uploaded
                        if ($image_name) {
                            // Insert with image
                            $stmt = $conn->prepare("INSERT INTO products (name, category_id, buying_price, price, quantity, description, image) VALUES (?, ?, ?, ?, ?, ?, ?)");
                            if (!$stmt) {
                                $error = "Database error: " . $conn->error;
                            } else {
                                $stmt->bind_param("siddiss", $name, $category_id, $buying_price, $price, $quantity, $description, $image_name);
                            }
                        } else {
                            // Insert without image
                            $stmt = $conn->prepare("INSERT INTO products (name, category_id, buying_price, price, quantity, description) VALUES (?, ?, ?, ?, ?, ?)");
                            if (!$stmt) {
                                $error = "Database error: " . $conn->error;
                            } else {
                                $stmt->bind_param("siddss", $name, $category_id, $buying_price, $price, $quantity, $description);
                            }
                        }

                        // Execute the prepared statement if it was created successfully
                        if (isset($stmt) && $stmt) {
                            if ($stmt->execute()) {
                                // Get the ID of the newly inserted product
                                $product_id = $conn->insert_id;
                                $success = "Product added successfully!";
                                
                                // Log the product addition for audit trail
                                $logger->logProductAdded($product_id, $name, $quantity, $price);
                                
                                // Clear form data after successful submission for better UX
                                $name = $description = '';
                                $category_id = $buying_price = $price = $quantity = 0;
                            } else {
                                $error = "Failed to add product: " . $stmt->error;
                            }
                        }
                    }
                }
            }
        }
    } catch (Exception $e) {
        // Catch any unexpected errors and log them for debugging
        $error = "An error occurred: " . $e->getMessage();
        error_log("Add product error: " . $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Product - Sifa Varieties</title>
    <!-- Include CSS with cache-busting parameter -->
    <link rel="stylesheet" href="css/add product.css?v=<?= time() ?>">
</head>
<body>

<!-- Main content container with sidebar margin -->
<div class="main-content" style="margin-left: <?= $hasSidebar ? '250px' : '0' ?>; padding: 20px;">
    <div class="form-container">
        <h1>Add New Product</h1>
        
        <!-- ====================================================================
             SUCCESS MESSAGE DISPLAY
             ==================================================================== -->
        
        <!-- Modal-style success message -->
        <?php if (isset($success) && $success): ?>
            <div style="position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 20px; border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.3); z-index: 1000; text-align: center;">
                <p style="color: #28a745; font-size: 16px; margin-bottom: 15px;"><?= htmlspecialchars($success) ?></p>
                <a href="add_product.php" style="background-color: #28a745; color: white; padding: 8px 16px; border-radius: 4px; text-decoration: none;">OK</a>
            </div>
        <?php endif; ?>
        
        <!-- ====================================================================
             ERROR MESSAGE DISPLAY
             ==================================================================== -->
        
        <!-- Modal-style error message -->
        <?php if (isset($error) && $error): ?>
            <div style="position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 20px; border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.3); z-index: 1000; text-align: center;">
                <p style="color: #dc3545; font-size: 16px; margin-bottom: 15px;"><?= htmlspecialchars($error) ?></p>
                <a href="add_product.php" style="background-color: #dc3545; color: white; padding: 8px 16px; border-radius: 4px; text-decoration: none;">OK</a>
            </div>
        <?php endif; ?>
        
        <!-- ====================================================================
             PRODUCT ADDITION FORM
             ==================================================================== -->
        
        <!-- Main form for adding new products -->
        <form method="POST" enctype="multipart/form-data" id="addProductForm" onsubmit="return validateAddProductForm()">
            
            <!-- Product Name Field -->
            <div class="form-group">
                <label for="name">Product Name <span class="required">*</span></label>
                <input type="text" id="name" name="name" value="<?= htmlspecialchars($name ?? '') ?>" required maxlength="100">
                <!-- Validation status display with error, success, and character counter -->
                <div class="validation-status">
                    <span id="nameError" class="error-message"></span>
                    <span id="nameSuccess" class="success-message"></span>
                    <span id="nameCounter" class="char-counter"></span>
                </div>
            </div>
            
            <!-- Category Selection Field -->
            <div class="form-group">
                <label for="category_id">Category <span class="required">*</span></label>
                <select id="category_id" name="category_id" required>
                    <option value="">Select a category</option>
                    <?php while ($category = $categories->fetch_assoc()): ?>
                        <option value="<?= $category['category_id'] ?>" <?= (isset($category_id) && $category_id == $category['category_id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($category['category_name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                <span id="categoryError" class="error-message"></span>
            </div>
            
            <!-- Buying Price Field -->
            <div class="form-group">
                <label for="buying_price">Buying Price (KSH) <span class="required">*</span></label>
                <input type="number" id="buying_price" name="buying_price" step="0.01" min="0" max="999999.99" value="<?= htmlspecialchars($buying_price ?? '') ?>" required>
                <small style="color: #666; font-size: 0.85em;">Cost price from supplier</small>
                <span id="buyingPriceError" class="error-message"></span>
            </div>
            
            <!-- Selling Price Field -->
            <div class="form-group">
                <label for="price">Selling Price (KSH) <span class="required">*</span></label>
                <input type="number" id="price" name="price" step="0.01" min="0" max="999999.99" value="<?= htmlspecialchars($price ?? '') ?>" required>
                <small style="color: #666; font-size: 0.85em;">Retail price for customers</small>
                <span id="priceError" class="error-message"></span>
            </div>
            
            <!-- Quantity Field -->
            <div class="form-group">
                <label for="quantity">Quantity <span class="required">*</span></label>
                <input type="number" id="quantity" name="quantity" min="0" max="999999" value="<?= htmlspecialchars($quantity ?? '') ?>" required>
                <span id="quantityError" class="error-message"></span>
            </div>
            
            <!-- Description Field -->
            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="4" maxlength="500"><?= htmlspecialchars($description ?? '') ?></textarea>
                <span id="descriptionError" class="error-message"></span>
            </div>
            
            <!-- Image Upload Field -->
            <div class="form-group">
                <label for="image">Product Image</label>
                <input type="file" id="image" name="image" accept="image/*">
                <small style="color: #666; font-size: 0.85em;">Optional: JPG, JPEG, PNG, or GIF (max 5MB)</small>
                <span id="imageError" class="error-message"></span>
            </div>
            
            <!-- Form Action Buttons -->
            <div class="form-actions">
                <button type="submit" class="btn-primary">Add Product</button>
                <button type="reset" class="btn-secondary">Reset Form</button>
                <a href="product.php" class="btn-secondary">View Products</a>
            </div>
        </form>
    </div>
</div>

<!-- Include JavaScript for client-side validation and form handling -->
<script src="js/add product.js"></script>
</body>
</html> 