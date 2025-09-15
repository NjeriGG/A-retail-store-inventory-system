<?php
session_start();

// Check if customer is logged in
if (!isset($_SESSION['customer_id'])) {
    header("Location: customer_login.php");
    exit();
}

include 'php/connect.php';

// Get cart count
$cart_count = 0;
if (isset($_SESSION['cart_session_id'])) {
    $cart_stmt = $conn->prepare("SELECT COUNT(*) as count FROM cart WHERE session_id = ?");
    $cart_stmt->bind_param("s", $_SESSION['cart_session_id']);
    $cart_stmt->execute();
    $cart_result = $cart_stmt->get_result();
    $cart_count = $cart_result->fetch_assoc()['count'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - Sifa Varieties</title>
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
            color:rgb(51, 85, 77);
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
            font-size: 1.5rem;
            color: #333;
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
            background: #FF6B35;
            color: white;
            border-radius: 50%;
            width: 22px;
            height: 22px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            font-weight: 700;
        }

        .buy-now-btn {
            background: #333;
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .buy-now-btn:hover {
            background: #FF6B35;
            transform: translateY(-2px);
        }

        /* Hero Section */
        .hero-section {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            padding: 4rem 2rem;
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
            font-size: 3.5rem;
            font-weight: 800;
            color: #333;
            margin-bottom: 1.5rem;
            line-height: 1.1;
        }

        .hero-text p {
            font-size: 1.2rem;
            color: #666;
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
            padding: 3rem 2rem;
        }

        .section-title {
            text-align: center;
            margin-bottom: 3rem;
        }

        .section-title h2 {
            font-size: 2.5rem;
            font-weight: 700;
            color: #333;
            margin-bottom: 1rem;
        }

        .section-title p {
            font-size: 1.1rem;
            color: #666;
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
            color: #10b981;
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
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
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
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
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
            background: #059669;
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(16, 185, 129, 0.3);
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
                font-size: 2.5rem;
            }

            .about-grid {
                grid-template-columns: 1fr;
                text-align: center;
            }

            .main-container {
                padding: 2rem 1rem;
            }

            .hero-section {
                padding: 3rem 1rem;
            }

            .about-content {
                padding: 2rem;
            }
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

        @media (max-width: 480px) {
            .hero-text h1 {
                font-size: 2rem;
            }

            .section-title h2 {
                font-size: 2rem;
            }

            .logo {
                font-size: 1.8rem;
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
                <a href="customer_dashboard.php">HOME</a>
                <a href="customer_dashboard.php#products">PRODUCTS</a>
                <a href="customer_about.php" class="active">ABOUT</a>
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
                <h1>About Sifa Varieties</h1>
                <p>Your trusted partner for quality products and exceptional service. We're committed to bringing you the best shopping experience.</p>
            </div>
        </div>
    </section>

    <!-- Main Content -->
    <div class="main-container">
        <div class="about-content">
            <div class="about-grid">
                <div class="about-text">
                    <h3>Our Story</h3>
                    <p>Sifa Varieties was founded with a simple mission: to provide our customers with high-quality products at affordable prices. What started as a small family business has grown into a trusted name in retail, serving thousands of satisfied customers.</p>
                    <p>We believe that everyone deserves access to quality products that make life better. That's why we carefully select each item in our inventory, ensuring it meets our high standards for quality, durability, and value.</p>
                </div>
                <div class="about-image">
                    <img src="https://images.unsplash.com/photo-1556742049-0cfed4f6a45d?w=500&h=400&fit=crop&crop=center" 
                         alt="Our Store" style="max-width: 400px;">
                </div>
            </div>

            <div class="values-section">
                <div class="section-title">
                    <h2>Our Values</h2>
                    <p>The principles that guide everything we do</p>
                </div>
                
                <div class="values-grid">
                    <div class="value-card">
                        <i class="fas fa-star"></i>
                        <h4>Quality First</h4>
                        <p>We never compromise on quality. Every product in our store is carefully selected to ensure it meets our high standards.</p>
                    </div>
                    
                    <div class="value-card">
                        <i class="fas fa-handshake"></i>
                        <h4>Customer Trust</h4>
                        <p>Building lasting relationships with our customers through honesty, transparency, and exceptional service.</p>
                    </div>
                    
                    <div class="value-card">
                        <i class="fas fa-heart"></i>
                        <h4>Community Focus</h4>
                        <p>We're proud to be part of our local community and support local businesses and initiatives.</p>
                    </div>
                    
                    <div class="value-card">
                        <i class="fas fa-rocket"></i>
                        <h4>Innovation</h4>
                        <p>Constantly evolving and improving our services to provide the best shopping experience possible.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="stats-section">
            <div class="section-title" style="color: white;">
                <h2>Why Choose Sifa Varieties?</h2>
                <p>Numbers that speak for themselves</p>
            </div>
            
            <div class="stats-grid">
                <div class="stat-item">
                    <h3>1000+</h3>
                    <p>Happy Customers</p>
                </div>
                <div class="stat-item">
                    <h3>500+</h3>
                    <p>Quality Products</p>
                </div>
                <div class="stat-item">
                    <h3>5+</h3>
                    <p>Years of Service</p>
                </div>
                <div class="stat-item">
                    <h3>24/7</h3>
                    <p>Customer Support</p>
                </div>
            </div>
        </div>

        <div class="cta-section">
            <h2>Ready to Experience the Difference?</h2>
            <p>Join thousands of satisfied customers who trust Sifa Varieties for their shopping needs.</p>
            <a href="customer_dashboard.php" class="cta-button">
                <i class="fas fa-shopping-bag"></i> Start Shopping Now
            </a>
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