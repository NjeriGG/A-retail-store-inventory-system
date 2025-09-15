<?php
session_start();

// Check if customer is logged in
if (!isset($_SESSION['customer_id'])) {
    header("Location: customer_login.php");
    exit();
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'php/connect.php';

// Generate session ID if not exists
if (!isset($_SESSION['cart_session_id'])) {
    $_SESSION['cart_session_id'] = uniqid('cart_', true);
}

$session_id = $_SESSION['cart_session_id'];

// Fetch cart items
$cart_sql = "
    SELECT c.id as cart_id, c.quantity, p.id as product_id, p.name, p.price, p.quantity as stock_quantity
    FROM cart c
    JOIN products p ON c.product_id = p.id
    WHERE c.session_id = ?
    ORDER BY c.added_at DESC
";

$cart_stmt = $conn->prepare($cart_sql);
$cart_stmt->bind_param("s", $session_id);
$cart_stmt->execute();
$cart_result = $cart_stmt->get_result();

$cart_items = [];
$total_amount = 0;

while ($item = $cart_result->fetch_assoc()) {
    $cart_items[] = $item;
    $total_amount += $item['price'] * $item['quantity'];
}

// Redirect if cart is empty
if (empty($cart_items)) {
    header("Location: customer_cart.php");
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_name = trim($_POST['customer_name']);
    $customer_email = trim($_POST['customer_email']);
    $customer_phone = trim($_POST['customer_phone']);
    $customer_address = trim($_POST['customer_address']);
    $order_notes = trim($_POST['order_notes'] ?? '');
    $payment_method = $_POST['payment_method'] ?? '';
    
    // Validate required fields
    if (empty($customer_name) || empty($customer_email) || empty($customer_phone) || empty($customer_address) || empty($payment_method)) {
        $error = "Please fill in all required fields and select a payment method.";
    } else {
        // Validate email format
        if (!filter_var($customer_email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address.";
        } else {
            // Validate payment method details
            $payment_error = "";
            
            if ($payment_method === 'mpesa') {
                $mpesa_phone = trim($_POST['mpesa_phone'] ?? '');
                if (empty($mpesa_phone) || !preg_match('/^254[0-9]{9}$/', $mpesa_phone)) {
                    $payment_error = "Please enter a valid M-Pesa phone number (format: 254700000000).";
                }
            } elseif ($payment_method === 'card') {
                $card_number = trim($_POST['card_number'] ?? '');
                $card_expiry = trim($_POST['card_expiry'] ?? '');
                $card_cvv = trim($_POST['card_cvv'] ?? '');
                $card_name = trim($_POST['card_name'] ?? '');
                
                if (empty($card_number) || empty($card_expiry) || empty($card_cvv) || empty($card_name)) {
                    $payment_error = "Please fill in all card details.";
                } elseif (!preg_match('/^[0-9\s]{13,19}$/', $card_number)) {
                    $payment_error = "Please enter a valid card number.";
                } elseif (!preg_match('/^(0[1-9]|1[0-2])\/([0-9]{2})$/', $card_expiry)) {
                    $payment_error = "Please enter a valid expiry date (MM/YY).";
                } elseif (!preg_match('/^[0-9]{3,4}$/', $card_cvv)) {
                    $payment_error = "Please enter a valid CVV.";
                }
            }
            
            if (!empty($payment_error)) {
                $error = $payment_error;
            } else {
                try {
                    // Start transaction
                    $conn->begin_transaction();
                    
                    // Create or get customer
                    $customer_stmt = $conn->prepare("
                        INSERT INTO customers (name, email, phone, address) 
                        VALUES (?, ?, ?, ?) 
                        ON DUPLICATE KEY UPDATE 
                        name = VALUES(name), phone = VALUES(phone), address = VALUES(address)
                    ");
                    $customer_stmt->bind_param("ssss", $customer_name, $customer_email, $customer_phone, $customer_address);
                    $customer_stmt->execute();
                    
                    $customer_id = $conn->insert_id;
                    if ($customer_id == 0) {
                        // Customer already exists, get their ID
                        $get_customer_stmt = $conn->prepare("SELECT id FROM customers WHERE email = ?");
                        $get_customer_stmt->bind_param("s", $customer_email);
                        $get_customer_stmt->execute();
                        $customer_id = $get_customer_stmt->get_result()->fetch_assoc()['id'];
                    }
                    
                    // Generate order number
                    $order_number = 'ORD-' . (new DateTime('now', new DateTimeZone('Africa/Nairobi')))->format('Ymd') . '-' . strtoupper(uniqid());
                    
                                    // Create order with payment method
                $order_stmt = $conn->prepare("
                    INSERT INTO orders (customer_id, order_number, total_amount, notes, payment_method) 
                    VALUES (?, ?, ?, ?, ?)
                ");
                $order_stmt->bind_param("isds", $customer_id, $order_number, $total_amount, $order_notes, $payment_method);
                $order_stmt->execute();
                
                $order_id = $conn->insert_id;
                
                // Handle M-Pesa payment
                if ($payment_method === 'mpesa') {
                    $mpesa_phone = trim($_POST['mpesa_phone']);
                    
                    // Include M-Pesa API
                    require_once 'mpesa_api.php';
                    
                    try {
                        $mpesa = new MpesaAPI($conn);
                        $stk_result = $mpesa->initiateSTKPush($mpesa_phone, $total_amount, $order_number, $customer_name);
                        
                        if ($stk_result['success']) {
                            // STK push successful, redirect to payment status page
                            $_SESSION['mpesa_payment'] = array(
                                'order_number' => $order_number,
                                'checkout_request_id' => $stk_result['checkout_request_id'],
                                'customer_message' => $stk_result['customer_message']
                            );
                            
                            header("Location: mpesa_payment_status.php?order_number=" . urlencode($order_number));
                            exit();
                        } else {
                            // STK push failed
                            $error = "M-Pesa payment initiation failed: " . ($stk_result['error'] ?? 'Unknown error');
                            // Rollback the order creation
                            $conn->rollback();
                            throw new Exception($error);
                        }
                    } catch (Exception $e) {
                        $error = "M-Pesa API Error: " . $e->getMessage();
                        $conn->rollback();
                        throw new Exception($error);
                    }
                }
                    
                    // Create order items
                    $order_item_stmt = $conn->prepare("
                        INSERT INTO order_items (order_id, product_id, quantity, unit_price, total_price) 
                        VALUES (?, ?, ?, ?, ?)
                    ");
                    
                    foreach ($cart_items as $item) {
                        $item_total = $item['price'] * $item['quantity'];
                        $order_item_stmt->bind_param("iiidd", $order_id, $item['product_id'], $item['quantity'], $item['price'], $item_total);
                        $order_item_stmt->execute();
                        
                        // Update product stock
                        $new_stock = $item['stock_quantity'] - $item['quantity'];
                        $update_stock_stmt = $conn->prepare("UPDATE products SET quantity = ? WHERE id = ?");
                        $update_stock_stmt->bind_param("ii", $new_stock, $item['product_id']);
                        $update_stock_stmt->execute();
                    }
                    
                    // Clear cart
                    $clear_cart_stmt = $conn->prepare("DELETE FROM cart WHERE session_id = ?");
                    $clear_cart_stmt->bind_param("s", $session_id);
                    $clear_cart_stmt->execute();
                    
                    // Commit transaction
                    $conn->commit();
                    
                    // Redirect to success page
                    header("Location: order_success.php?order_number=" . urlencode($order_number));
                    exit();
                    
                } catch (Exception $e) {
                    // Rollback transaction on error
                    $conn->rollback();
                    $error = "An error occurred while processing your order. Please try again.";
                    error_log("Checkout error: " . $e->getMessage());
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Sifa Varieties</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: #f8fafc;
            min-height: 100vh;
            color: #334155;
        }

        .header {
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            padding: 1rem 2rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }

        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            transition: all 0.3s ease;
        }

        .logo:hover {
            transform: translateY(-1px);
        }

        .logo-icon {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            width: 45px;
            height: 45px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 20px rgba(16, 185, 129, 0.3);
        }

        .logo-icon i {
            color: #ffffff;
            font-size: 1.5rem;
            font-weight: 600;
        }

        .logo-text {
            display: flex;
            flex-direction: column;
            line-height: 1;
        }

        .logo-main {
            font-size: 1.8rem;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: -0.5px;
        }

        .logo-sub {
            font-size: 0.9rem;
            font-weight: 600;
            color: #64748b;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .nav-links {
            display: flex;
            gap: 2rem;
        }

        .nav-links a {
            color: #64748b;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            padding: 0.6rem 1rem;
            border-radius: 8px;
        }

        .nav-links a:hover {
            color: #10b981;
            background: #ecfdf5;
        }

        .main-container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 2rem;
        }

        .checkout-header {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            text-align: center;
        }

        .checkout-header h1 {
            color: #2c3e50;
            margin-bottom: 0.5rem;
        }

        .checkout-header p {
            color: #7f8c8d;
            font-size: 1.1rem;
        }

        .checkout-content {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
        }

        .checkout-form {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .form-section {
            margin-bottom: 2rem;
        }

        .form-section h3 {
            color: #2c3e50;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #ecf0f1;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            font-weight: 500;
            margin-bottom: 0.5rem;
            color: #555;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e1e5e9;
            border-radius: 8px;
            font-size: 0.9rem;
            transition: border-color 0.3s ease;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #10b981;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .required {
            color: #e74c3c;
        }

        .order-summary {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            height: fit-content;
            position: sticky;
            top: 2rem;
        }

        .order-summary h3 {
            color: #2c3e50;
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #ecf0f1;
        }

        .order-items {
            margin-bottom: 1.5rem;
        }

        .order-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem 0;
            border-bottom: 1px solid #ecf0f1;
        }

        .order-item:last-child {
            border-bottom: none;
        }

        .item-name {
            flex: 1;
            color: #2c3e50;
        }

        .item-quantity {
            color: #7f8c8d;
            margin: 0 1rem;
        }

        .item-price {
            color: #27ae60;
            font-weight: 600;
        }

        .order-total {
            border-top: 2px solid #ecf0f1;
            padding-top: 1rem;
            margin-top: 1rem;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
            font-size: 1.1rem;
        }

        .total-row:last-child {
            font-weight: 700;
            font-size: 1.3rem;
            color: #2c3e50;
            border-top: 1px solid #ecf0f1;
            padding-top: 0.5rem;
        }

        .checkout-btn {
            width: 100%;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            border: none;
            padding: 1rem;
            border-radius: 8px;
            font-weight: 600;
            font-size: 1.1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 1rem;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.2);
        }

        .checkout-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(16, 185, 129, 0.3);
        }

        .checkout-btn:disabled {
            background: #bdc3c7;
            cursor: not-allowed;
            transform: none;
        }

        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            border: 1px solid #f5c6cb;
        }

        .back-btn {
            display: inline-block;
            background: #95a5a6;
            color: white;
            text-decoration: none;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 500;
            margin-bottom: 1.5rem;
            transition: background-color 0.3s ease;
        }

        .back-btn:hover {
            background: #7f8c8d;
        }

        /* Payment Methods Styles */
        .payment-methods {
            margin-bottom: 1.5rem;
        }

        .payment-option {
            margin-bottom: 1rem;
        }

        .payment-option input[type="radio"] {
            display: none;
        }

        .payment-label {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            border: 2px solid #e1e5e9;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
            background: white;
        }

        .payment-option input[type="radio"]:checked + .payment-label {
            border-color: #10b981;
            background: #ecfdf5;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
        }

        .payment-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
        }

        .payment-details {
            flex: 1;
        }

        .payment-name {
            display: block;
            font-weight: 600;
            font-size: 1.1rem;
            color: #333;
            margin-bottom: 0.25rem;
        }

        .payment-desc {
            display: block;
            font-size: 0.9rem;
            color: #666;
        }

        .payment-details-form {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 1.5rem;
            margin-top: 1rem;
            border-left: 4px solid #10b981;
        }

        .payment-details-form h4 {
            color: #333;
            margin-bottom: 1rem;
            font-size: 1.1rem;
        }

        .card-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .mpesa-info {
            background: #e3f2fd;
            border-radius: 8px;
            padding: 1rem;
            margin-top: 1rem;
        }

        .mpesa-info p {
            color: #1976d2;
            font-size: 0.9rem;
            margin: 0;
        }

        .mpesa-info i {
            margin-right: 0.5rem;
        }

        /* Footer Styles */
        .footer {
            background: linear-gradient(135deg, #0f172a 0%, #020617 100%);
            color: #ffffff;
            margin-top: 4rem;
            padding: 3rem 0 1rem 0;
        }

        .footer-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
        }

        .footer-section h4 {
            color: #10b981;
            margin-bottom: 1rem;
            font-size: 1.1rem;
        }

        .footer-logo {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 1rem;
        }

        .footer-logo-icon {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .footer-logo-icon i {
            color: #ffffff;
            font-size: 1.2rem;
        }

        .footer-logo-text {
            display: flex;
            flex-direction: column;
            line-height: 1;
        }

        .footer-logo-main {
            font-size: 1.5rem;
            font-weight: 800;
            color: #ffffff;
        }

        .footer-logo-sub {
            font-size: 0.8rem;
            font-weight: 600;
            color: #10b981;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .footer-links {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .footer-links a {
            color: #cbd5e1;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .footer-links a:hover {
            color: #10b981;
        }

        .social-links {
            display: flex;
            gap: 1rem;
        }

        .social-link {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            background: #334155;
            color: #ffffff;
            text-decoration: none;
            border-radius: 50%;
            transition: all 0.3s ease;
        }

        .social-link:hover {
            background: #10b981;
            transform: translateY(-2px);
        }

        .footer-bottom {
            border-top: 1px solid #334155;
            margin-top: 2rem;
            padding-top: 1rem;
        }

        .footer-bottom-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .footer-bottom-links {
            display: flex;
            gap: 1.5rem;
        }

        .footer-bottom-links a {
            color: #cbd5e1;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .footer-bottom-links a:hover {
            color: #10b981;
        }

        @media (max-width: 768px) {
            .checkout-content {
                grid-template-columns: 1fr;
            }

            .order-summary {
                position: static;
            }

            .header-content {
                flex-direction: column;
                gap: 1rem;
            }

            .nav-links {
                gap: 1rem;
            }

            .footer-content {
                grid-template-columns: 1fr;
                text-align: center;
            }

            .footer-bottom-content {
                flex-direction: column;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="header-content">
            <a href="customer_dashboard.php" class="logo">
                <div class="logo-icon">
                    <i class="fas fa-store"></i>
                </div>
                <div class="logo-text">
                    <span class="logo-main">SIFA</span>
                    <span class="logo-sub">VARIETIES</span>
                </div>
            </a>
            <nav class="nav-links">
                <a href="customer_dashboard.php">
                    <i class="fas fa-home"></i> Browse Products
                </a>
                <a href="customer_cart.php">
                    <i class="fas fa-shopping-cart"></i> Cart
                </a>
            </nav>
        </div>
    </header>

    <div class="main-container">
        <div class="checkout-header">
            <h1><i class="fas fa-credit-card"></i> Checkout</h1>
            <p>Complete your order by providing your information</p>
        </div>

        <div class="checkout-content">
            <div class="checkout-form">
                <a href="customer_cart.php" class="back-btn">
                    <i class="fas fa-arrow-left"></i> Back to Cart
                </a>

                <?php if (isset($error)): ?>
                    <div class="error-message">
                        <i class="fas fa-exclamation-triangle"></i> <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" id="checkout-form" onsubmit="return validateCheckoutForm()">
                    <div class="form-section">
                        <h3><i class="fas fa-user"></i> Customer Information</h3>
                        
                        <div class="form-group">
                            <label for="customer_name">Full Name <span class="required">*</span></label>
                            <input type="text" id="customer_name" name="customer_name" 
                                   value="<?= htmlspecialchars($_POST['customer_name'] ?? '') ?>" required>
                            <span class="error-message" id="customerNameError"></span>
                        </div>
                        
                        <div class="form-group">
                            <label for="customer_email">Email Address <span class="required">*</span></label>
                            <input type="email" id="customer_email" name="customer_email" 
                                   value="<?= htmlspecialchars($_POST['customer_email'] ?? '') ?>" required>
                            <span class="error-message" id="customerEmailError"></span>
                        </div>
                        
                        <div class="form-group">
                            <label for="customer_phone">Phone Number <span class="required">*</span></label>
                            <input type="tel" id="customer_phone" name="customer_phone" 
                                   value="<?= htmlspecialchars($_POST['customer_phone'] ?? '') ?>" required>
                            <span class="error-message" id="customerPhoneError"></span>
                        </div>
                        
                        <div class="form-group">
                            <label for="customer_address">Delivery Address <span class="required">*</span></label>
                            <textarea id="customer_address" name="customer_address" required><?= htmlspecialchars($_POST['customer_address'] ?? '') ?></textarea>
                            <span class="error-message" id="customerAddressError"></span>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h3><i class="fas fa-edit"></i> Additional Information</h3>
                        
                        <div class="form-group">
                            <label for="order_notes">Order Notes (Optional)</label>
                            <textarea id="order_notes" name="order_notes" placeholder="Any special instructions or requests..."><?= htmlspecialchars($_POST['order_notes'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <div class="form-section">
                        <h3><i class="fas fa-credit-card"></i> Payment Method</h3>
                        
                        <div class="payment-methods">
                            <div class="payment-option">
                                <input type="radio" id="mpesa" name="payment_method" value="mpesa" required>
                                <label for="mpesa" class="payment-label">
                                    <div class="payment-icon">
                                        <i class="fas fa-mobile-alt"></i>
                                    </div>
                                    <div class="payment-details">
                                        <span class="payment-name">M-Pesa</span>
                                        <span class="payment-desc">Pay with M-Pesa mobile money</span>
                                    </div>
                                </label>
                            </div>
                            
                            <div class="payment-option">
                                <input type="radio" id="card" name="payment_method" value="card" required>
                                <label for="card" class="payment-label">
                                    <div class="payment-icon">
                                        <i class="fas fa-credit-card"></i>
                                    </div>
                                    <div class="payment-details">
                                        <span class="payment-name">Credit/Debit Card</span>
                                        <span class="payment-desc">Pay with Visa, Mastercard, or other cards</span>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <div id="mpesa-details" class="payment-details-form" style="display: none;">
                            <h4>M-Pesa Payment Details</h4>
                            <div class="form-group">
                                <label for="mpesa_phone">M-Pesa Phone Number <span class="required">*</span></label>
                                <input type="tel" id="mpesa_phone" name="mpesa_phone" placeholder="254700000000" pattern="254[0-9]{9}">
                                <span class="error-message" id="mpesaPhoneError"></span>
                            </div>
                            <div class="mpesa-info">
                                <p><i class="fas fa-info-circle"></i> You will receive an M-Pesa prompt on your phone to complete the payment.</p>
                            </div>
                        </div>

                        <div id="card-details" class="payment-details-form" style="display: none;">
                            <h4>Card Payment Details</h4>
                            <div class="form-group">
                                <label for="card_number">Card Number <span class="required">*</span></label>
                                <input type="text" id="card_number" name="card_number" placeholder="1234 5678 9012 3456" maxlength="19">
                                <span class="error-message" id="cardNumberError"></span>
                            </div>
                            <div class="card-row">
                                <div class="form-group">
                                    <label for="card_expiry">Expiry Date <span class="required">*</span></label>
                                    <input type="text" id="card_expiry" name="card_expiry" placeholder="MM/YY" maxlength="5">
                                    <span class="error-message" id="cardExpiryError"></span>
                                </div>
                                <div class="form-group">
                                    <label for="card_cvv">CVV <span class="required">*</span></label>
                                    <input type="text" id="card_cvv" name="card_cvv" placeholder="123" maxlength="4">
                                    <span class="error-message" id="cardCvvError"></span>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="card_name">Cardholder Name <span class="required">*</span></label>
                                <input type="text" id="card_name" name="card_name" placeholder="As it appears on the card">
                            </div>
                        </div>
                    </div>

                </form>
            </div>

            <div class="order-summary">
                <h3><i class="fas fa-list"></i> Order Summary</h3>
                
                <div class="order-items">
                    <?php foreach ($cart_items as $item): ?>
                        <div class="order-item">
                            <div class="item-name"><?= htmlspecialchars($item['name']) ?></div>
                            <div class="item-quantity">x<?= $item['quantity'] ?></div>
                            <div class="item-price">KES <?= number_format($item['price'] * $item['quantity'], 2) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="order-total">
                    <div class="total-row">
                        <span>Items:</span>
                        <span><?= count($cart_items) ?></span>
                    </div>
                    <div class="total-row">
                        <span>Total Amount:</span>
                        <span>KES <?= number_format($total_amount, 2) ?></span>
                    </div>
                </div>
                
                <button type="submit" form="checkout-form" class="checkout-btn">
                    <i class="fas fa-lock"></i> Place Order
                </button>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-content">
            <div class="footer-section">
                <div class="footer-logo">
                    <div class="footer-logo-icon">
                        <i class="fas fa-store"></i>
                    </div>
                    <div class="footer-logo-text">
                        <span class="footer-logo-main">SIFA</span>
                        <span class="footer-logo-sub">VARIETIES</span>
                    </div>
                </div>
                <p>Your trusted source for quality products and exceptional service.</p>
            </div>
            
            <div class="footer-section">
                <h4>Quick Links</h4>
                <div class="footer-links">
                    <a href="customer_dashboard.php">Browse Products</a>
                    <a href="customer_about.php">About Us</a>
                    <a href="customer_contact.php">Contact</a>
                </div>
            </div>
            
            <div class="footer-section">
                <h4>Customer Service</h4>
                <div class="footer-links">
                    <a href="customer_contact.php">Help & Support</a>
                    <a href="customer_contact.php">Shipping Info</a>
                    <a href="customer_contact.php">Returns</a>
                </div>
            </div>
            
            <div class="footer-section">
                <h4>Connect With Us</h4>
                <div class="social-links">
                    <a href="#" class="social-link"><i class="fab fa-facebook"></i></a>
                    <a href="#" class="social-link"><i class="fab fa-twitter"></i></a>
                    <a href="#" class="social-link"><i class="fab fa-instagram"></i></a>
                    <a href="#" class="social-link"><i class="fab fa-whatsapp"></i></a>
                </div>
            </div>
        </div>
        
        <div class="footer-bottom">
            <div class="footer-bottom-content">
                <p>&copy; 2025 Sifa Varieties. All rights reserved.</p>
                <div class="footer-bottom-links">
                    <a href="#">Privacy Policy</a>
                    <a href="#">Terms of Service</a>
                </div>
            </div>
        </div>
    </footer>

    <script>
        // Payment method selection handling
        document.addEventListener('DOMContentLoaded', function() {
            const mpesaRadio = document.getElementById('mpesa');
            const cardRadio = document.getElementById('card');
            const mpesaDetails = document.getElementById('mpesa-details');
            const cardDetails = document.getElementById('card-details');

            function showPaymentDetails() {
                if (mpesaRadio.checked) {
                    mpesaDetails.style.display = 'block';
                    cardDetails.style.display = 'none';
                    // Make M-Pesa fields required
                    document.getElementById('mpesa_phone').required = true;
                    // Make card fields not required
                    document.getElementById('card_number').required = false;
                    document.getElementById('card_expiry').required = false;
                    document.getElementById('card_cvv').required = false;
                    document.getElementById('card_name').required = false;
                } else if (cardRadio.checked) {
                    cardDetails.style.display = 'block';
                    mpesaDetails.style.display = 'none';
                    // Make card fields required
                    document.getElementById('card_number').required = true;
                    document.getElementById('card_expiry').required = true;
                    document.getElementById('card_cvv').required = true;
                    document.getElementById('card_name').required = true;
                    // Make M-Pesa fields not required
                    document.getElementById('mpesa_phone').required = false;
                } else {
                    mpesaDetails.style.display = 'none';
                    cardDetails.style.display = 'none';
                }
            }

            mpesaRadio.addEventListener('change', showPaymentDetails);
            cardRadio.addEventListener('change', showPaymentDetails);

            // Card number formatting
            const cardNumber = document.getElementById('card_number');
            cardNumber.addEventListener('input', function(e) {
                let value = e.target.value.replace(/\s+/g, '').replace(/[^0-9]/gi, '');
                let formattedValue = value.match(/.{1,4}/g)?.join(' ') || value;
                e.target.value = formattedValue;
            });

            // Expiry date formatting
            const cardExpiry = document.getElementById('card_expiry');
            cardExpiry.addEventListener('input', function(e) {
                let value = e.target.value.replace(/\D/g, '');
                if (value.length >= 2) {
                    value = value.slice(0, 2) + '/' + value.slice(2, 4);
                }
                e.target.value = value;
            });

            // CVV formatting
            const cardCvv = document.getElementById('card_cvv');
            cardCvv.addEventListener('input', function(e) {
                e.target.value = e.target.value.replace(/\D/g, '');
            });

            // Phone number formatting for M-Pesa
            const mpesaPhone = document.getElementById('mpesa_phone');
            mpesaPhone.addEventListener('input', function(e) {
                let value = e.target.value.replace(/\D/g, '');
                if (value.length > 0 && !value.startsWith('254')) {
                    value = '254' + value;
                }
                e.target.value = value;
            });
        });

        // Auto-submit form when checkout button is clicked
        document.querySelector('.checkout-btn').addEventListener('click', function() {
            // Validate payment method selection
            const selectedPayment = document.querySelector('input[name="payment_method"]:checked');
            if (!selectedPayment) {
                alert('Please select a payment method.');
                return;
            }

            // Validate payment details based on selected method
            if (selectedPayment.value === 'mpesa') {
                const mpesaPhone = document.getElementById('mpesa_phone').value;
                if (!mpesaPhone || mpesaPhone.length < 12) {
                    alert('Please enter a valid M-Pesa phone number.');
                    return;
                }
            } else if (selectedPayment.value === 'card') {
                const cardNumber = document.getElementById('card_number').value;
                const cardExpiry = document.getElementById('card_expiry').value;
                const cardCvv = document.getElementById('card_cvv').value;
                const cardName = document.getElementById('card_name').value;
                
                if (!cardNumber || !cardExpiry || !cardCvv || !cardName) {
                    alert('Please fill in all card details.');
                    return;
                }
            }

            document.querySelector('form').submit();
        });

        // Form validation functions
        function validateCheckoutForm() {
            let isValid = true;
            
            // Clear all previous errors
            clearAllErrors();
            
            // Validate customer information
            if (!validateField('customer_name', 'customerNameError', 'Full name is required.')) isValid = false;
            if (!validateField('customer_email', 'customerEmailError', 'Email address is required.')) isValid = false;
            if (!validateEmail('customer_email', 'customerEmailError', 'Please enter a valid email address.')) isValid = false;
            if (!validateField('customer_phone', 'customerPhoneError', 'Phone number is required.')) isValid = false;
            if (!validatePhone('customer_phone', 'customerPhoneError', 'Please enter a valid phone number.')) isValid = false;
            if (!validateField('customer_address', 'customerAddressError', 'Delivery address is required.')) isValid = false;
            
            // Validate payment method selection
            const selectedPayment = document.querySelector('input[name="payment_method"]:checked');
            if (!selectedPayment) {
                showError('payment_method', 'Please select a payment method.');
                isValid = false;
            } else {
                // Validate payment details based on selected method
                if (selectedPayment.value === 'mpesa') {
                    if (!validateField('mpesa_phone', 'mpesaPhoneError', 'M-Pesa phone number is required.')) isValid = false;
                    if (!validateMpesaPhone('mpesa_phone', 'mpesaPhoneError', 'Please enter a valid M-Pesa phone number (254XXXXXXXXX).')) isValid = false;
                } else if (selectedPayment.value === 'card') {
                    if (!validateField('card_number', 'cardNumberError', 'Card number is required.')) isValid = false;
                    if (!validateCardNumber('card_number', 'cardNumberError', 'Please enter a valid card number.')) isValid = false;
                    if (!validateField('card_expiry', 'cardExpiryError', 'Expiry date is required.')) isValid = false;
                    if (!validateCardExpiry('card_expiry', 'cardExpiryError', 'Please enter a valid expiry date (MM/YY).')) isValid = false;
                    if (!validateField('card_cvv', 'cardCvvError', 'CVV is required.')) isValid = false;
                    if (!validateCardCvv('card_cvv', 'cardCvvError', 'Please enter a valid CVV.')) isValid = false;
                }
            }
            
            return isValid;
        }
        
        function validateField(fieldId, errorId, errorMessage) {
            const field = document.getElementById(fieldId);
            const errorElement = document.getElementById(errorId);
            const value = field.value.trim();
            
            if (!value) {
                showFieldError(field, errorElement, errorMessage);
                return false;
            }
            
            clearFieldError(field, errorElement);
            return true;
        }
        
        function validateEmail(fieldId, errorId, errorMessage) {
            const field = document.getElementById(fieldId);
            const errorElement = document.getElementById(errorId);
            const value = field.value.trim();
            
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(value)) {
                showFieldError(field, errorElement, errorMessage);
                return false;
            }
            
            clearFieldError(field, errorElement);
            return true;
        }
        
        function validatePhone(fieldId, errorId, errorMessage) {
            const field = document.getElementById(fieldId);
            const errorElement = document.getElementById(errorId);
            const value = field.value.trim();
            
            const phoneRegex = /^(\+254|254|0)?[17]\d{8}$/;
            if (!phoneRegex.test(value)) {
                showFieldError(field, errorElement, errorMessage);
                return false;
            }
            
            clearFieldError(field, errorElement);
            return true;
        }
        
        function validateMpesaPhone(fieldId, errorId, errorMessage) {
            const field = document.getElementById(fieldId);
            const errorElement = document.getElementById(errorId);
            const value = field.value.trim();
            
            const mpesaRegex = /^254[17]\d{8}$/;
            if (!mpesaRegex.test(value)) {
                showFieldError(field, errorElement, errorMessage);
                return false;
            }
            
            clearFieldError(field, errorElement);
            return true;
        }
        
        function validateCardNumber(fieldId, errorId, errorMessage) {
            const field = document.getElementById(fieldId);
            const errorElement = document.getElementById(errorId);
            const value = field.value.replace(/\s/g, '');
            
            if (value.length < 13 || value.length > 19) {
                showFieldError(field, errorElement, errorMessage);
                return false;
            }
            
            clearFieldError(field, errorElement);
            return true;
        }
        
        function validateCardExpiry(fieldId, errorId, errorMessage) {
            const field = document.getElementById(fieldId);
            const errorElement = document.getElementById(errorId);
            const value = field.value.trim();
            
            const expiryRegex = /^(0[1-9]|1[0-2])\/([0-9]{2})$/;
            if (!expiryRegex.test(value)) {
                showFieldError(field, errorElement, errorMessage);
                return false;
            }
            
            // Check if expiry date is in the future
            const [month, year] = value.split('/');
            const expiryDate = new Date(2000 + parseInt(year), parseInt(month) - 1);
            const today = new Date();
            
            if (expiryDate <= today) {
                showFieldError(field, errorElement, 'Card has expired.');
                return false;
            }
            
            clearFieldError(field, errorElement);
            return true;
        }
        
        function validateCardCvv(fieldId, errorId, errorMessage) {
            const field = document.getElementById(fieldId);
            const errorElement = document.getElementById(errorId);
            const value = field.value.trim();
            
            if (value.length < 3 || value.length > 4) {
                showFieldError(field, errorElement, errorMessage);
                return false;
            }
            
            clearFieldError(field, errorElement);
            return true;
        }
        
        function showFieldError(field, errorElement, message) {
            field.classList.add('error');
            if (errorElement) {
                errorElement.textContent = message;
                errorElement.style.display = 'block';
            }
        }
        
        function clearFieldError(field, errorElement) {
            field.classList.remove('error');
            if (errorElement) {
                errorElement.textContent = '';
                errorElement.style.display = 'none';
            }
        }
        
        function clearAllErrors() {
            const errorElements = document.querySelectorAll('.error-message');
            errorElements.forEach(element => {
                element.textContent = '';
                element.style.display = 'none';
            });
            
            const errorFields = document.querySelectorAll('.error');
            errorFields.forEach(field => {
                field.classList.remove('error');
            });
        }
        
        function showError(elementId, message) {
            // For payment method validation
            const errorDiv = document.createElement('div');
            errorDiv.className = 'error-message';
            errorDiv.textContent = message;
            errorDiv.style.color = '#dc3545';
            errorDiv.style.marginTop = '10px';
            
            const paymentSection = document.querySelector('.payment-methods');
            const existingError = paymentSection.querySelector('.error-message');
            if (existingError) {
                existingError.remove();
            }
            paymentSection.appendChild(errorDiv);
        }
    </script>
    
    <style>
        .required {
            color: #dc3545;
            margin-left: 5px;
        }
        
        .error-message {
            color: #dc3545;
            font-size: 0.85em;
            margin-top: 5px;
            display: none;
        }
        
        .form-group input.error,
        .form-group textarea.error {
            border-color: #dc3545;
            box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25);
        }
        
        .form-group input.valid,
        .form-group textarea.valid {
            border-color: #28a745;
        }
    </style>
</body>
</html> 