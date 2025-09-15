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

// Handle cart actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_quantity':
                $cart_id = intval($_POST['cart_id']);
                $new_quantity = intval($_POST['quantity']);
                
                if ($new_quantity > 0) {
                    // Check stock availability
                    $check_stmt = $conn->prepare("
                        SELECT p.quantity as stock_quantity 
                        FROM cart c 
                        JOIN products p ON c.product_id = p.id 
                        WHERE c.id = ?
                    ");
                    $check_stmt->bind_param("i", $cart_id);
                    $check_stmt->execute();
                    $result = $check_stmt->get_result();
                    
                    if ($result->num_rows > 0) {
                        $stock = $result->fetch_assoc()['stock_quantity'];
                        if ($new_quantity <= $stock) {
                            $update_stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE id = ? AND session_id = ?");
                            $update_stmt->bind_param("iis", $new_quantity, $cart_id, $session_id);
                            $update_stmt->execute();
                        }
                    }
                }
                break;
                
            case 'remove_item':
                $cart_id = intval($_POST['cart_id']);
                $remove_stmt = $conn->prepare("DELETE FROM cart WHERE id = ? AND session_id = ?");
                $remove_stmt->bind_param("is", $cart_id, $session_id);
                $remove_stmt->execute();
                break;
                
            case 'clear_cart':
                $clear_stmt = $conn->prepare("DELETE FROM cart WHERE session_id = ?");
                $clear_stmt->bind_param("s", $session_id);
                $clear_stmt->execute();
                break;
        }
        
        // Redirect to refresh the page
        header("Location: customer_cart.php");
        exit();
    }
}

// Fetch cart items with product details
$cart_sql = "
    SELECT c.id as cart_id, c.quantity, p.id as product_id, p.name, p.price, p.image, p.quantity as stock_quantity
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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - Sifa Varieties</title>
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
            color: #10b981;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s ease;
        }

        .nav-links a:hover {
            color: #059669;
        }

        .main-container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 2rem;
        }

        .cart-header {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            text-align: center;
        }

        .cart-header h1 {
            color: #2c3e50;
            margin-bottom: 0.5rem;
        }

        .cart-header p {
            color: #7f8c8d;
            font-size: 1.1rem;
        }

        .cart-content {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .cart-items {
            margin-bottom: 2rem;
        }

        .cart-item {
            display: grid;
            grid-template-columns: 80px 2fr 1fr 1fr 1fr auto;
            gap: 1rem;
            align-items: center;
            padding: 1rem;
            border-bottom: 1px solid #ecf0f1;
            transition: background-color 0.3s ease;
        }

        .cart-item:hover {
            background-color: #f8f9fa;
        }

        .cart-item:last-child {
            border-bottom: none;
        }

        .item-image {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid #e1e5e9;
        }

        .no-image {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 8px;
            border: 2px solid #e1e5e9;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #6c757d;
            font-size: 1.5rem;
        }

        .item-details h3 {
            color: #2c3e50;
            margin-bottom: 0.25rem;
        }

        .item-price {
            color: #27ae60;
            font-weight: 600;
            font-size: 1.1rem;
        }

        .quantity-controls {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .quantity-input {
            width: 60px;
            text-align: center;
            padding: 0.5rem;
            border: 2px solid #e1e5e9;
            border-radius: 6px;
            font-size: 0.9rem;
        }

        .quantity-btn {
            background: #10b981;
            color: white;
            border: none;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            cursor: pointer;
            font-size: 0.8rem;
            transition: all 0.3s ease;
        }

        .quantity-btn:hover {
            background: #059669;
            transform: scale(1.1);
        }

        .item-total {
            color: #2c3e50;
            font-weight: 600;
            font-size: 1.1rem;
        }

        .remove-btn {
            background: #e74c3c;
            color: white;
            border: none;
            padding: 0.5rem;
            border-radius: 6px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .remove-btn:hover {
            background: #c0392b;
        }

        .cart-summary {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1.5rem;
            margin-top: 2rem;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1rem;
            font-size: 1.1rem;
        }

        .summary-row:last-child {
            border-top: 2px solid #dee2e6;
            padding-top: 1rem;
            margin-bottom: 0;
            font-weight: 700;
            font-size: 1.3rem;
            color: #2c3e50;
        }

        .cart-actions {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
            justify-content: center;
        }

        .btn {
            padding: 1rem 2rem;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: transform 0.2s ease;
            font-size: 1rem;
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        .btn-primary:hover {
            box-shadow: 0 8px 25px rgba(16, 185, 129, 0.3);
        }

        .btn-primary {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.2);
        }

        .btn-secondary {
            background: #95a5a6;
            color: white;
        }

        .btn-danger {
            background: #e74c3c;
            color: white;
        }

        .empty-cart {
            text-align: center;
            padding: 3rem;
        }

        .empty-cart i {
            font-size: 4rem;
            color: #bdc3c7;
            margin-bottom: 1rem;
        }

        .empty-cart h3 {
            color: #7f8c8d;
            margin-bottom: 0.5rem;
        }

        .empty-cart p {
            color: #95a5a6;
            margin-bottom: 2rem;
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
            .cart-item {
                grid-template-columns: 1fr;
                text-align: center;
                gap: 0.5rem;
            }

            .item-image, .no-image {
                margin: 0 auto;
            }

            .cart-actions {
                flex-direction: column;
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
        <div class="cart-header">
            <h1><i class="fas fa-shopping-cart"></i> Shopping Cart</h1>
            <p>Review your items and proceed to checkout</p>
        </div>

        <div class="cart-content">
            <?php if (empty($cart_items)): ?>
                <div class="empty-cart">
                    <i class="fas fa-shopping-cart"></i>
                    <h3>Your cart is empty</h3>
                    <p>Start shopping to add items to your cart</p>
                    <a href="customer_dashboard.php" class="btn btn-primary">
                        <i class="fas fa-store"></i> Browse Products
                    </a>
                </div>
            <?php else: ?>
                <div class="cart-items">
                    <?php foreach ($cart_items as $item): ?>
                        <div class="cart-item">
                            <?php if (!empty($item['image']) && file_exists('uploads/' . $item['image'])): ?>
                                <img src="uploads/<?= htmlspecialchars($item['image']) ?>" 
                                     alt="<?= htmlspecialchars($item['name']) ?>" 
                                     class="item-image">
                            <?php else: ?>
                                <div class="no-image">
                                    <i class="fas fa-image"></i>
                                </div>
                            <?php endif; ?>
                            
                            <div class="item-details">
                                <h3><?= htmlspecialchars($item['name']) ?></h3>
                                <div class="item-price">KES <?= number_format($item['price'], 2) ?></div>
                            </div>
                            
                            <div class="quantity-controls">
                                <form method="POST" style="display: flex; align-items: center; gap: 0.5rem;">
                                    <input type="hidden" name="action" value="update_quantity">
                                    <input type="hidden" name="cart_id" value="<?= $item['cart_id'] ?>">
                                    
                                    <button type="submit" name="quantity" value="<?= max(1, $item['quantity'] - 1) ?>" 
                                            class="quantity-btn" <?= $item['quantity'] <= 1 ? 'disabled' : '' ?>>
                                        <i class="fas fa-minus"></i>
                                    </button>
                                    
                                    <span style="min-width: 40px; text-align: center;"><?= $item['quantity'] ?></span>
                                    
                                    <button type="submit" name="quantity" value="<?= $item['quantity'] + 1 ?>" 
                                            class="quantity-btn" <?= $item['quantity'] >= $item['stock_quantity'] ? 'disabled' : '' ?>>
                                        <i class="fas fa-plus"></i>
                                    </button>
                                </form>
                            </div>
                            
                            <div class="item-total">
                                KES <?= number_format($item['price'] * $item['quantity'], 2) ?>
                            </div>
                            
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="action" value="remove_item">
                                <input type="hidden" name="cart_id" value="<?= $item['cart_id'] ?>">
                                <button type="submit" class="remove-btn" onclick="return confirm('Remove this item from cart?')">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="cart-summary">
                    <div class="summary-row">
                        <span>Items:</span>
                        <span><?= count($cart_items) ?></span>
                    </div>
                    <div class="summary-row">
                        <span>Total Amount:</span>
                        <span>KES <?= number_format($total_amount, 2) ?></span>
                    </div>
                </div>

                <div class="cart-actions">
                    <a href="customer_dashboard.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Continue Shopping
                    </a>
                    
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="action" value="clear_cart">
                        <button type="submit" class="btn btn-danger" onclick="return confirm('Clear all items from cart?')">
                            <i class="fas fa-trash"></i> Clear Cart
                        </button>
                    </form>
                    
                    <a href="customer_checkout.php" class="btn btn-primary">
                        <i class="fas fa-credit-card"></i> Proceed to Checkout
                    </a>
                </div>
            <?php endif; ?>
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
</body>
</html> 