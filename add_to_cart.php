<?php
session_start();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'php/connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
    $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;
    $product_name = isset($_POST['product_name']) ? trim($_POST['product_name']) : '';
    $product_price = isset($_POST['product_price']) ? floatval($_POST['product_price']) : 0;
    
    // Validate inputs
    if ($product_id <= 0 || $quantity <= 0 || empty($product_name) || $product_price <= 0) {
        header("Location: customer_dashboard.php?error=invalid_input");
        exit();
    }
    
    // Check if product exists and has enough stock
    $stmt = $conn->prepare("SELECT quantity FROM products WHERE id = ? AND quantity >= ?");
    $stmt->bind_param("ii", $product_id, $quantity);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        header("Location: customer_dashboard.php?error=insufficient_stock");
        exit();
    }
    
    // Generate session ID if not exists
    if (!isset($_SESSION['cart_session_id'])) {
        $_SESSION['cart_session_id'] = uniqid('cart_', true);
    }
    
    $session_id = $_SESSION['cart_session_id'];
    
    // Check if product already in cart
    $check_stmt = $conn->prepare("SELECT id, quantity FROM cart WHERE session_id = ? AND product_id = ?");
    $check_stmt->bind_param("si", $session_id, $product_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        // Update existing cart item
        $cart_item = $check_result->fetch_assoc();
        $new_quantity = $cart_item['quantity'] + $quantity;
        
        // Check if new total quantity doesn't exceed stock
        if ($new_quantity <= $result->fetch_assoc()['quantity']) {
            $update_stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
            $update_stmt->bind_param("ii", $new_quantity, $cart_item['id']);
            $update_stmt->execute();
        } else {
            header("Location: customer_dashboard.php?error=insufficient_stock");
            exit();
        }
    } else {
        // Add new cart item
        $insert_stmt = $conn->prepare("INSERT INTO cart (session_id, product_id, quantity) VALUES (?, ?, ?)");
        $insert_stmt->bind_param("sii", $session_id, $product_id, $quantity);
        $insert_stmt->execute();
    }
    
    header("Location: customer_dashboard.php?success=added_to_cart&product=" . urlencode($product_name));
    exit();
} else {
    header("Location: customer_dashboard.php");
    exit();
}
?> 