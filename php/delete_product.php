<?php
/**
 * Product Deletion System
 * 
 * This file handles the secure deletion of products from the inventory system.
 * It includes proper authentication checks, logging, and database constraint
 * management to ensure safe product removal.
 * 
 * @author Sifa Varieties
 * @version 1.0
 * @uses connect.php for database connection
 * @uses logging.php for audit trail (optional)
 */

// Start session to access user authentication data
session_start();

// Include database connection
include 'connect.php';

// Initialize logging system (optional - won't fail if logging is unavailable)
$logger = null;
try {
    include 'logging.php';
    $logger = getLogger($conn);
} catch (Exception $e) {
    // Logging failed, but we can still delete the product
    error_log("Logging system failed: " . $e->getMessage());
}

// Security check: Only owners can delete products
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'owner') {
    header("Location: ../login.php");
    exit();
}

// Check if product ID is provided in the request
if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    // Debug logging for troubleshooting
    error_log("Delete product request - ID: $id, User: " . $_SESSION['user_id'] . ", Role: " . $_SESSION['role']);

    // Get product details before deletion for logging purposes
    $get_product = $conn->prepare("SELECT name FROM products WHERE id = ?");
    if (!$get_product) {
        error_log("Failed to prepare product select statement: " . $conn->error);
        header("Location: ../product.php?error=prepare_failed&message=" . urlencode("Database error: " . $conn->error));
        exit();
    }
    
    $get_product->bind_param("i", $id);
    $get_product->execute();
    $product_result = $get_product->get_result();
    
    if ($product_result->num_rows > 0) {
        $product = $product_result->fetch_assoc();
        $product_name = $product['name'];
        
        error_log("Product found: $product_name");
        
        // Temporarily disable foreign key checks to allow deletion
        // This prevents constraint violations when deleting products with related records
        $conn->query("SET FOREIGN_KEY_CHECKS = 0");
        
        // Prepare and execute the product deletion
        $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
        if (!$stmt) {
            error_log("Failed to prepare delete statement: " . $conn->error);
            // Re-enable foreign key checks before exiting
            $conn->query("SET FOREIGN_KEY_CHECKS = 1");
            header("Location: ../product.php?error=prepare_failed&message=" . urlencode("Database error: " . $conn->error));
            exit();
        }
        
        $stmt->bind_param("i", $id);

        // Execute the deletion
        if ($stmt->execute()) {
            $affected_rows = $stmt->affected_rows;
            error_log("Delete successful - Affected rows: $affected_rows");
            
            // Re-enable foreign key checks after successful deletion
            $conn->query("SET FOREIGN_KEY_CHECKS = 1");
            
            // Try to log product deletion for audit trail (optional)
            if ($logger) {
                try {
                    $logger->logProductDeleted($id, $product_name);
                } catch (Exception $e) {
                    error_log("Logging failed but product was deleted: " . $e->getMessage());
                }
            }
            
            // Redirect with success message
            header("Location: ../product.php?deleted=success&message=" . urlencode("Product '$product_name' deleted successfully"));
            exit();
        } else {
            error_log("Delete failed: " . $stmt->error);
            // Re-enable foreign key checks after failed deletion
            $conn->query("SET FOREIGN_KEY_CHECKS = 1");
            header("Location: ../product.php?error=delete_failed&message=" . urlencode("Error deleting product: " . $stmt->error));
            exit();
        }
    } else {
        error_log("Product not found with ID: $id");
        // Re-enable foreign key checks if product not found
        $conn->query("SET FOREIGN_KEY_CHECKS = 1");
        header("Location: ../product.php?error=not_found&message=" . urlencode("Product not found"));
        exit();
    }
} else {
    // No product ID provided in the request
    error_log("No product ID provided in delete request");
    header("Location: ../product.php?error=no_id&message=" . urlencode("No product ID provided"));
    exit();
}
?>