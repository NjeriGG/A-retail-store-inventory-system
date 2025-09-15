<?php
session_start();

// Check if customer is logged in
if (!isset($_SESSION['customer_id'])) {
    header("Location: customer_login.php");
    exit();
}

include 'php/connect.php';

// Get customer details from session
$customer_id = $_SESSION['customer_id'];
$customer_name = $_SESSION['customer_name'] ?? 'Customer';

// Additional safety check - if customer_name is still empty, set a default
if (empty($customer_name)) {
    $customer_name = 'Customer';
}

// Fetch customer details from database for additional safety
$customer_stmt = $conn->prepare("SELECT name, username, email, created_at FROM customers WHERE id = ?");
$customer_stmt->bind_param("i", $customer_id);
$customer_stmt->execute();
$customer_result = $customer_stmt->get_result();

if ($customer_result->num_rows > 0) {
    $customer_data = $customer_result->fetch_assoc();
    // Use database data if session data is missing
    if (empty($customer_name) || $customer_name === 'Customer') {
        $customer_name = $customer_data['name'] ?? 'Customer';
    }
    $customer_username = $customer_data['username'] ?? 'N/A';
    $customer_email = $customer_data['email'] ?? 'N/A';
            $customer_created = $customer_data['created_at'] ?? (new DateTime('now', new DateTimeZone('Africa/Nairobi')))->format('Y-m-d H:i:s');
} else {
    // Fallback values if customer not found in database
    $customer_username = 'N/A';
    $customer_email = 'N/A';
    $customer_created = (new DateTime('now', new DateTimeZone('Africa/Nairobi')))->format('Y-m-d H:i:s');
}

// Handle profile update
$update_message = '';
$update_error = '';

if ($_POST && isset($_POST['update_profile'])) {
    $name = trim($_POST['name']);
    
    if (empty($name)) {
        $update_error = "Name is required";
    } elseif (strlen($name) < 2) {
        $update_error = "Name must be at least 2 characters long";
    } elseif (strlen($name) > 100) {
        $update_error = "Name must be less than 100 characters";
    } else {
        $update_stmt = $conn->prepare("UPDATE customers SET name = ? WHERE id = ?");
        $update_stmt->bind_param("si", $name, $customer_id);
        
        if ($update_stmt->execute()) {
            $update_message = "Profile updated successfully!";
            $_SESSION['customer_name'] = $name;
            $customer_name = $name; // Update local variable for immediate display
            
            // Also update the database result for immediate display
            if (isset($customer_data)) {
                $customer_data['name'] = $name;
            }
        } else {
            $update_error = "Failed to update profile: " . $conn->error;
        }
    }
}

// Get cart count
$cart_count = 0;
if (isset($_SESSION['cart_session_id'])) {
    $cart_stmt = $conn->prepare("SELECT COUNT(*) as count FROM cart WHERE session_id = ?");
    if ($cart_stmt) {
        $cart_stmt->bind_param("s", $_SESSION['cart_session_id']);
        $cart_stmt->execute();
        $cart_result = $cart_stmt->get_result();
        if ($cart_result) {
            $cart_count = $cart_result->fetch_assoc()['count'] ?? 0;
        }
    }
}

// Final safety check - ensure all variables are defined and not null
if (!isset($customer_name) || $customer_name === null || $customer_name === '') {
    $customer_name = 'Customer';
}
if (!isset($customer_username) || $customer_username === null) {
    $customer_username = 'N/A';
}
if (!isset($customer_email) || $customer_email === null) {
    $customer_email = 'N/A';
}
if (!isset($customer_created) || $customer_created === null) {
    $customer_created = (new DateTime('now', new DateTimeZone('Africa/Nairobi')))->format('Y-m-d H:i:s');
}

// Create safe getter functions to ensure variables are always defined
function safeCustomerName() {
    global $customer_name;
    if (!isset($customer_name) || $customer_name === null || $customer_name === '') {
        return 'Customer';
    }
    return $customer_name;
}

function safeCustomerUsername() {
    global $customer_username;
    if (!isset($customer_username) || $customer_username === null) {
        return 'N/A';
    }
    return $customer_username;
}

function safeCustomerEmail() {
    global $customer_email;
    if (!isset($customer_email) || $customer_email === null) {
        return 'N/A';
    }
    return $customer_email;
}

function safeCustomerCreated() {
    global $customer_created;
    if (!isset($customer_created) || $customer_created === null) {
        return (new DateTime('now', new DateTimeZone('Africa/Nairobi')))->format('Y-m-d H:i:s');
    }
    return $customer_created;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Sifa Varieties</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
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
            color: #334155;
            overflow-x: hidden;
        }

        /* Header Styles */
        .header {
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            padding: 1rem 2rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .header-content {
            max-width: 1400px;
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
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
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
            gap: 0.5rem;
            align-items: center;
            background: #f1f5f9;
            padding: 0.5rem;
            border-radius: 12px;
            border: 1px solid #cbd5e1;
        }

        .nav-links a {
            color: #64748b;
            text-decoration: none;
            font-weight: 500;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            position: relative;
            padding: 0.6rem 1rem;
            border-radius: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .nav-links a:hover {
            color: #10b981;
            background: #ecfdf5;
            transform: translateY(-1px);
        }

        .nav-links a.active {
            color: #ffffff;
            background: #10b981;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        }

        .nav-links a.active::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 50%;
            transform: translateX(-50%);
            width: 16px;
            height: 2px;
            background: #ffffff;
            border-radius: 1px;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }

        .cart-icon {
            position: relative;
            font-size: 1.3rem;
            color: #6b7280;
            text-decoration: none;
            padding: 0.5rem;
            transition: color 0.3s ease;
        }

        .cart-icon:hover {
            color: #10b981;
        }

        .user-greeting {
            color: #6b7280;
            font-weight: 500;
            font-size: 0.9rem;
            padding: 0.5rem 0.75rem;
            border-radius: 8px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
        }

        .user-greeting i {
            color: #10b981;
            margin-right: 0.5rem;
        }

        .cart-count {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #ef4444;
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            font-weight: 600;
        }

        .buy-now-btn {
            background: #10b981;
            color: white;
            border: none;
            padding: 0.6rem 1.25rem;
            border-radius: 6px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            font-size: 0.85rem;
        }

        .buy-now-btn:hover {
            background: #059669;
            transform: translateY(-1px);
        }

        /* Footer Styles */
        .footer {
            background: linear-gradient(135deg, #0f172a 0%, #020617 100%);
            color: #ffffff;
            margin-top: 4rem;
            padding-top: 3rem;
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
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 1rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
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
            font-weight: 600;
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
            letter-spacing: -0.5px;
        }

        .footer-logo-sub {
            font-size: 0.8rem;
            font-weight: 600;
            color: #9ca3af;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .footer-description {
            color: #d1d5db;
            line-height: 1.6;
            margin-bottom: 1rem;
        }

        .footer-links {
            list-style: none;
            padding: 0;
        }

        .footer-links li {
            margin-bottom: 0.5rem;
        }

        .footer-links a {
            color: #d1d5db;
            text-decoration: none;
            transition: color 0.3s ease;
            display: inline-block;
            padding: 0.25rem 0;
        }

        .footer-links a:hover {
            color: #10b981;
            transform: translateX(5px);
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
            background: #374151;
            color: #ffffff;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .social-link:hover {
            background: #10b981;
            transform: translateY(-2px);
        }

        .footer-bottom {
            border-top: 1px solid #374151;
            margin-top: 2rem;
            padding: 1.5rem 0;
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

        .footer-bottom p {
            color: #9ca3af;
            margin: 0;
        }

        .footer-bottom-links {
            display: flex;
            gap: 1.5rem;
        }

        .footer-bottom-links a {
            color: #9ca3af;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .footer-bottom-links a:hover {
            color: #10b981;
        }

        @media (max-width: 768px) {
            .footer-content {
                grid-template-columns: 1fr;
                text-align: center;
            }

            .footer-bottom-content {
                flex-direction: column;
                text-align: center;
            }
        }

        /* Hero Section */
        .hero-section {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            padding: 3rem 2rem;
            position: relative;
            overflow: hidden;
            text-align: center;
        }

        .hero-content {
            max-width: 800px;
            margin: 0 auto;
            position: relative;
            z-index: 2;
        }

        .hero-text h1 {
            font-size: 2.5rem;
            font-weight: 700;
            color: #ffffff;
            margin-bottom: 1.5rem;
            line-height: 1.1;
        }

        .hero-text p {
            font-size: 1rem;
            color: #e2e8f0;
            margin-bottom: 2rem;
            line-height: 1.6;
        }

        /* Background Elements */
        .bg-circle {
            position: absolute;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            z-index: 1;
        }

        .bg-circle-1 {
            width: 300px;
            height: 300px;
            top: -150px;
            right: -150px;
        }

        .bg-circle-2 {
            width: 200px;
            height: 200px;
            bottom: -100px;
            left: -100px;
        }

        /* Main Content */
        .main-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }

        .section-title {
            text-align: center;
            margin-bottom: 2rem;
        }

        .section-title h2 {
            font-size: 1.8rem;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 1rem;
        }

        .section-title p {
            font-size: 0.9rem;
            color: #6b7280;
        }

        .profile-section .section-title {
            text-align: left;
            margin-bottom: 1.5rem;
        }

        .profile-section .section-title h3 {
            font-size: 1.3rem;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 0;
        }

        .orders-section .section-title {
            text-align: left;
            margin-bottom: 1.5rem;
        }

        .orders-section .section-title h3 {
            font-size: 1.3rem;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 0;
        }

        /* About Content */
        .about-content {
            background: white;
            border-radius: 20px;
            padding: 3rem;
            margin-bottom: 3rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .about-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 3rem;
            align-items: center;
            margin-bottom: 3rem;
        }

        .about-text h3 {
            font-size: 2rem;
            font-weight: 700;
            color: #333;
            margin-bottom: 1.5rem;
        }

        .about-text p {
            font-size: 1.1rem;
            color: #666;
            line-height: 1.8;
            margin-bottom: 1.5rem;
        }

        .about-image {
            text-align: center;
        }

        .about-image img {
            max-width: 100%;
            height: auto;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .values-section {
            margin-top: 3rem;
        }

        .values-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
        }

        .value-card {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 2rem;
            text-align: center;
            transition: transform 0.3s ease;
        }

        .value-card:hover {
            transform: translateY(-5px);
        }

        .value-card i {
            font-size: 3rem;
            color: #7C3AED;
            margin-bottom: 1rem;
        }

        .value-card h4 {
            font-size: 1.3rem;
            font-weight: 700;
            color: #333;
            margin-bottom: 1rem;
        }

        .value-card p {
            color: #666;
            line-height: 1.6;
        }

        .stats-section {
            background: linear-gradient(135deg, #7C3AED 0%, #8B5CF6 100%);
            border-radius: 20px;
            padding: 3rem;
            margin-bottom: 3rem;
            color: white;
            text-align: center;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
        }

        .stat-item h3 {
            font-size: 2.5rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
        }

        .stat-item p {
            font-size: 1.1rem;
            opacity: 0.9;
        }

        .cta-section {
            text-align: center;
            background: white;
            border-radius: 20px;
            padding: 3rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .cta-button {
            background: linear-gradient(135deg, #7C3AED 0%, #8B5CF6 100%);
            color: white;
            border: none;
            padding: 1rem 2rem;
            border-radius: 50px;
            font-weight: 600;
            font-size: 1.1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            margin-top: 1rem;
        }

        .cta-button:hover {
            background: #6D28D9;
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(124, 58, 237, 0.3);
        }

        /* Profile Sections */
        .profile-section {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            border: 1px solid #e2e8f0;
        }

        .profile-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
        }

        .profile-info {
            background: #f9fafb;
            padding: 1.25rem;
            border-radius: 8px;
            border: 1px solid #e5e7eb;
        }

        .info-item {
            margin-bottom: 1rem;
        }

        .info-label {
            font-weight: 500;
            color: #6b7280;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 0.25rem;
        }

        .info-value {
            color: #111827;
            font-size: 0.95rem;
            font-weight: 500;
        }

        .orders-section {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            border: 1px solid #e2e8f0;
        }

        .btn {
            background: #10b981;
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 6px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.9rem;
            text-decoration: none;
            display: inline-block;
        }

        .btn:hover {
            background: #059669;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.2);
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            font-weight: 500;
            color: #6b7280;
            margin-bottom: 0.5rem;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-group input {
            width: 100%;
            padding: 0.6rem;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            background: #ffffff;
        }

        .form-group input:focus {
            outline: none;
            border-color: #10b981;
            box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.1);
        }

        /* Messages */
        .message {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            font-weight: 500;
        }

        .message.success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }

        .message.error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 1rem;
            }

            .nav-links {
                gap: 1.5rem;
            }

            .hero-text h1 {
                font-size: 2rem;
            }

            .profile-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }

            .main-container {
                padding: 1.5rem 1rem;
            }

            .hero-section {
                padding: 2rem 1rem;
            }

            .profile-section,
            .orders-section {
                padding: 1.5rem;
            }
        }

        @media (max-width: 480px) {
            .hero-text h1 {
                font-size: 1.8rem;
            }

            .section-title h2 {
                font-size: 1.5rem;
            }

            .logo {
                font-size: 1.5rem;
            }

            .profile-section,
            .orders-section {
                padding: 1rem;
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
                <a href="customer_dashboard.php">HOME</a>
                <a href="customer_dashboard.php#products">PRODUCTS</a>
                <a href="customer_profile.php" class="active">PROFILE</a>
                <a href="customer_about.php">ABOUT</a>
                <a href="customer_contact.php">CONTACT</a>
            </nav>
            
            <div class="header-actions">
                <span class="user-greeting">
                    <i class="fas fa-user"></i> Hi, <?= htmlspecialchars($_SESSION['customer_name']) ?>
                </span>
                
                <a href="customer_cart.php" class="cart-icon">
                    <i class="fas fa-shopping-cart"></i>
                    <?php if ($cart_count > 0): ?>
                        <span class="cart-count"><?= $cart_count ?></span>
                    <?php endif; ?>
                </a>
                
                <a href="customer_logout.php" class="buy-now-btn">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="bg-circle bg-circle-1"></div>
        <div class="bg-circle bg-circle-2"></div>
        
        <div class="hero-content">
            <div class="hero-text">
                <h1>My Profile</h1>
                <p>Manage your account information and view your order history. Keep your details up to date for a seamless shopping experience.</p>
            </div>
        </div>
    </section>

    <!-- Messages -->
    <?php if ($update_message): ?>
        <div class="main-container">
            <div class="message success"><?= htmlspecialchars($update_message) ?></div>
        </div>
    <?php endif; ?>

    <?php if ($update_error): ?>
        <div class="main-container">
            <div class="message error"><?= htmlspecialchars($update_error) ?></div>
        </div>
    <?php endif; ?>

    <!-- Debug Info (remove this after testing) -->
    <?php if (isset($_GET['debug']) && $_GET['debug'] === '1'): ?>
        <div class="main-container">
            <div style="background: #f3f4f6; padding: 1rem; border-radius: 8px; margin-bottom: 1rem; font-family: monospace; font-size: 0.8rem;">
                <strong>Debug Info:</strong><br>
                customer_id: <?= var_export($customer_id, true) ?><br>
                customer_name: <?= var_export($customer_name, true) ?><br>
                customer_username: <?= var_export($customer_username, true) ?><br>
                customer_email: <?= var_export($customer_email, true) ?><br>
                customer_created: <?= var_export($customer_created, true) ?><br>
                SESSION customer_name: <?= var_export($_SESSION['customer_name'] ?? 'NOT SET', true) ?><br>
                SESSION customer_id: <?= var_export($_SESSION['customer_id'] ?? 'NOT SET', true) ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Main Content -->
    <div class="main-container">
        <!-- Profile Information Section -->
        <div class="profile-section">
            <h3 class="section-title">
                <i class="fas fa-user"></i> Personal Information
            </h3>
            
            <div class="profile-grid">
                <div class="profile-info">
                    <h4 style="margin-bottom: 1rem; color: #0f172a;">Current Information</h4>
                    
                    <div class="info-item">
                        <div class="info-label">Full Name</div>
                        <div class="info-value"><?= htmlspecialchars(safeCustomerName()) ?></div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label">Username</div>
                        <div class="info-value"><?= htmlspecialchars(safeCustomerUsername()) ?></div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label">Email</div>
                        <div class="info-value"><?= htmlspecialchars(safeCustomerEmail()) ?></div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label">Member Since</div>
                        <div class="info-value"><?= date('F j, Y', strtotime(safeCustomerCreated())) ?></div>
                    </div>
                </div>
                
                <div class="profile-edit">
                    <h4 style="margin-bottom: 1rem; color: #0f172a;">Update Information</h4>
                    
                    <form method="POST">
                        <div class="form-group">
                            <label for="name">Full Name</label>
                            <input type="text" id="name" name="name" value="<?= htmlspecialchars(safeCustomerName()) ?>" required>
                        </div>
                        
                        <button type="submit" name="update_profile" class="btn">
                            <i class="fas fa-save"></i> Update Profile
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Order History Section -->
        <div class="orders-section">
            <h3 class="section-title">
                <i class="fas fa-shopping-bag"></i> Order History
            </h3>
            
            <div style="text-align: center; padding: 2rem; color: #64748b;">
                <i class="fas fa-shopping-bag" style="font-size: 3rem; margin-bottom: 1rem; display: block;"></i>
                <p>Your order history will appear here once you place orders.</p>
                <a href="customer_dashboard.php" class="btn" style="margin-top: 1rem;">
                    <i class="fas fa-shopping-cart"></i> Start Shopping
                </a>
            </div>
        </div>
    </div>

    <!-- Professional Footer -->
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
                <p class="footer-description">
                    Your trusted source for quality products and exceptional service. 
                    We're committed to bringing you the best shopping experience.
                </p>
            </div>
            
            <div class="footer-section">
                <h4>Quick Links</h4>
                <ul class="footer-links">
                    <li><a href="customer_dashboard.php">Home</a></li>
                    <li><a href="customer_dashboard.php#products">Products</a></li>
                    <li><a href="customer_about.php">About Us</a></li>
                    <li><a href="customer_contact.php">Contact</a></li>
                </ul>
            </div>
            
            <div class="footer-section">
                <h4>Customer Service</h4>
                <ul class="footer-links">
                    <li><a href="customer_profile.php">My Profile</a></li>
                    <li><a href="customer_cart.php">Shopping Cart</a></li>
                    <li><a href="customer_contact.php">Support</a></li>
                    <li><a href="customer_about.php">FAQs</a></li>
                </ul>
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