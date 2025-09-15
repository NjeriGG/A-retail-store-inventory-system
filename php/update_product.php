<?php
/**
 * Product Update System
 * 
 * This file handles the updating of existing products in the inventory system.
 * It supports updating product details, prices, quantities, and images with
 * proper validation, logging, and file upload handling.
 * 
 * @author Sifa Varieties
 * @version 1.0
 * @uses connect.php for database connection
 * @uses logging.php for audit trail
 */

// Start session to access user authentication data
session_start();

// Include necessary files
include 'connect.php';
include 'logging.php';

// Initialize logger for audit trail
$logger = getLogger($conn);

// Security check: User must be logged in to update products
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

// Handle POST requests for product updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Extract and sanitize form data
    $id = intval($_POST['id']);
    $name = trim($_POST['name']);
    $category_id = intval($_POST['category_id']);
    $buying_price = floatval($_POST['buying_price']);
    $quantity = intval($_POST['quantity']);
    $price = floatval($_POST['price']);
    $description = trim($_POST['description']);
    
    // Get old product data for comparison and logging
    $old_product = $conn->prepare("SELECT name, buying_price, price, quantity, description FROM products WHERE id = ?");
    $old_product->bind_param("i", $id);
    $old_product->execute();
    $old_data = $old_product->get_result()->fetch_assoc();
    
    // Handle image upload if a new image is provided
    $image_name = null;
    if (isset($_FILES['new_image']) && $_FILES['new_image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../uploads/';
        $file_extension = strtolower(pathinfo($_FILES['new_image']['name'], PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
        
        // Validate file extension
        if (in_array($file_extension, $allowed_extensions)) {
            // Generate unique filename to prevent conflicts
            $image_name = uniqid() . '.' . $file_extension;
            $upload_path = $upload_dir . $image_name;
            
            // Move uploaded file to uploads directory
            if (move_uploaded_file($_FILES['new_image']['tmp_name'], $upload_path)) {
                // File uploaded successfully
            } else {
                header("Location: ../product.php?error=upload_failed&message=" . urlencode("Failed to upload image"));
                exit();
            }
        } else {
            header("Location: ../product.php?error=invalid_file_type&message=" . urlencode("Invalid file type. Please upload JPG, JPEG, PNG, or GIF files only"));
            exit();
        }
    }

    // Validate that all required fields are properly filled
    if (!empty($name) && $category_id > 0 && $buying_price >= 0 && $quantity >= 0 && $price >= 0) {
        
        // Prepare update statement based on whether a new image was uploaded
        if ($image_name) {
            // Update including new image
            $update = $conn->prepare("UPDATE products SET name = ?, category_id = ?, buying_price = ?, quantity = ?, price = ?, description = ?, image = ? WHERE id = ?");
            $update->bind_param("sidiissi", $name, $category_id, $buying_price, $quantity, $price, $description, $image_name, $id);
        } else {
            // Update without changing image
            $update = $conn->prepare("UPDATE products SET name = ?, category_id = ?, buying_price = ?, quantity = ?, price = ?, description = ? WHERE id = ?");
            $update->bind_param("sidiisi", $name, $category_id, $buying_price, $quantity, $price, $description, $id);
        }
        
        // Execute the update
        if ($update->execute()) {
            // Track changes for audit logging
            $changes = [];
            if ($old_data['name'] !== $name) $changes['name'] = ['old' => $old_data['name'], 'new' => $name];
            if ($old_data['buying_price'] != $buying_price) $changes['buying_price'] = ['old' => $old_data['buying_price'], 'new' => $buying_price];
            if ($old_data['price'] != $price) $changes['price'] = ['old' => $old_data['price'], 'new' => $price];
            if ($old_data['quantity'] != $quantity) $changes['quantity'] = ['old' => $old_data['quantity'], 'new' => $quantity];
            if ($old_data['description'] !== $description) $changes['description'] = ['old' => $old_data['description'], 'new' => $description];
            if ($image_name) $changes['image'] = ['old' => 'previous image', 'new' => 'new image uploaded'];
            
            // Log the product update for audit trail
            $logger->logProductUpdated($id, $name, $changes);
            
            // Redirect with success message
            header("Location: ../product.php?updated=success&message=" . urlencode("Product '$name' updated successfully"));
            exit();
        } else {
            // Handle database update failure
            header("Location: ../product.php?error=update_failed&message=" . urlencode("Error updating product: " . $conn->error));
            exit();
        }
    } else {
        // Handle validation failure
        header("Location: ../product.php?error=validation_failed&message=" . urlencode("Please fill in all fields correctly"));
        exit();
    }
} else {
    // Handle invalid request method
    header("Location: ../product.php?error=invalid_request&message=" . urlencode("Invalid request method"));
    exit();
}
?>
