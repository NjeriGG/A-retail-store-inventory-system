<?php
session_start();

// Check if customer is logged in
if (!isset($_SESSION['customer_id'])) {
    header("Location: customer_login.php");
    exit();
}

// Start session for cart management
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Generate unique session ID for cart if not exists
if (!isset($_SESSION['cart_session_id'])) {
    $_SESSION['cart_session_id'] = uniqid('cart_', true);
}

include 'php/connect.php';

// Handle search and filtering
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category_filter = isset($_GET['category']) ? intval($_GET['category']) : 0;
$min_price = isset($_GET['min_price']) && $_GET['min_price'] !== '' ? floatval($_GET['min_price']) : null;
$max_price = isset($_GET['max_price']) && $_GET['max_price'] !== '' ? floatval($_GET['max_price']) : null;
$sort_by = isset($_GET['sort']) ? $_GET['sort'] : 'name';
$sort_order = isset($_GET['order']) ? $_GET['order'] : 'asc';

// Fetch categories for filter dropdown
$categories = $conn->query("SELECT category_id, category_name FROM categories ORDER BY category_name");

// Build SQL query with filters
$sql = "
    SELECT p.id, p.name, p.price, p.quantity, p.description, p.image, p.category_id, c.category_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.category_id
    WHERE p.quantity > 0
";

$params = [];
$types = "";

if ($search !== '') {
    $sql .= " AND (p.name LIKE ? OR c.category_name LIKE ?)";
    $searchTerm = "%{$search}%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= "ss";
}

if ($category_filter > 0) {
    $sql .= " AND p.category_id = ?";
    $params[] = $category_filter;
    $types .= "i";
}

if ($min_price !== null) {
    $sql .= " AND p.price >= ?";
    $params[] = $min_price;
    $types .= "d";
}

if ($max_price !== null) {
    $sql .= " AND p.price <= ?";
    $params[] = $max_price;
    $types .= "d";
}

// Add sorting
$allowed_sort_fields = ['name', 'price', 'category_name'];
$sort_by = in_array($sort_by, $allowed_sort_fields) ? $sort_by : 'name';
$sort_order = strtolower($sort_order) === 'desc' ? 'DESC' : 'ASC';
$sql .= " ORDER BY $sort_by $sort_order";

// Execute query
if (!empty($params)) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query($sql);
}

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
    <title>Welcome to Sifa Varieties - Your Shopping Paradise</title>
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
            font-size: 0.95rem;
            line-height: 1.6;
        }

        h1, h2, h3, h4, h5, h6 {
            font-weight: 600;
            line-height: 1.3;
            margin-bottom: 1rem;
        }

        h1 { font-size: 2.5rem; }
        h2 { font-size: 2rem; }
        h3 { font-size: 1.5rem; }
        h4 { font-size: 1.25rem; }
        h5 { font-size: 1.1rem; }
        h6 { font-size: 1rem; }

        p {
            margin-bottom: 1rem;
            line-height: 1.7;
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
            transition: all 0.3s ease;
            border-radius: 8px;
        }

        .cart-icon:hover {
            color: #10b981;
            background: #ecfdf5;
            transform: translateY(-1px);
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
            width: 22px;
            height: 22px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            font-weight: 700;
        }

        .buy-now-btn {
            background: #10b981;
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
            background: #059669;
            transform: translateY(-2px);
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
            padding: 4rem 2rem;
            position: relative;
            overflow: hidden;
        }

        .hero-content {
            max-width: 1400px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 3rem;
            align-items: center;
            position: relative;
            z-index: 2;
        }

        .hero-text h1 {
            font-size: 2.8rem;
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

        .cta-button {
            background: #ffffff;
            color: #059669;
            border: 2px solid #ffffff;
            padding: 1rem 2rem;
            border-radius: 50px;
            font-weight: 600;
            font-size: 1.1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .cta-button:hover {
            background: transparent;
            color: #ffffff;
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(255, 255, 255, 0.2);
        }

        .hero-image {
            text-align: center;
            position: relative;
        }

        .shopping-bags-container {
            display: flex;
            gap: 1.5rem;
            justify-content: center;
            align-items: center;
            flex-wrap: wrap;
        }

        .shopping-bag {
            width: 120px;
            height: 120px;
            background: rgba(255, 255, 255, 0.15);
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(10px);
            transition: all 0.3s ease;
            animation: float 3s ease-in-out infinite;
        }

        .shopping-bag i {
            font-size: 3rem;
            color: rgba(255, 255, 255, 0.9);
        }

        .bag-1 {
            animation-delay: 0s;
        }

        .bag-2 {
            animation-delay: 0.5s;
        }

        .bag-3 {
            animation-delay: 1s;
        }

        .shopping-bag:hover {
            transform: translateY(-10px) scale(1.1);
            background: rgba(255, 255, 255, 0.25);
            border-color: rgba(255, 255, 255, 0.5);
        }

        @keyframes float {
            0%, 100% {
                transform: translateY(0px);
            }
            50% {
                transform: translateY(-15px);
            }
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
            max-width: 1400px;
            margin: 0 auto;
            padding: 3rem 2rem;
        }

        .section-title {
            text-align: center;
            margin-bottom: 3rem;
        }

        .section-title h2 {
            font-size: 2rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 1rem;
        }

        .section-title p {
            font-size: 0.95rem;
            color: #6b7280;
        }

        /* Enhanced Filters Section */
        .filters-section {
            background: white;
            border-radius: 16px;
            padding: 2.5rem;
            margin-bottom: 3rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            border: 1px solid #e2e8f0;
        }

        .filters-header {
            margin-bottom: 2rem;
            text-align: center;
        }

        .filters-header h3 {
            color: #0f172a;
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .filters-header p {
            color: #6b7280;
            font-size: 0.9rem;
        }

        .filters-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 1.5rem;
            align-items: end;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: #374151;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-group input,
        .form-group select {
            padding: 0.75rem;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            background: #ffffff;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #10b981;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
        }

        .price-range {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .price-range input {
            flex: 1;
        }

        .price-range span {
            color: #64748b;
            font-weight: 500;
        }

        .search-btn {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.95rem;
        }

        .search-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(59, 130, 246, 0.3);
        }

        .clear-btn {
            background: #64748b;
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
            font-size: 0.95rem;
        }

        .clear-btn:hover {
            background: #475569;
            transform: translateY(-2px);
        }

        .filter-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-top: 1rem;
        }

        .filter-tag {
            background: #eff6ff;
            color: #1d4ed8;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            border: 1px solid #dbeafe;
        }

        /* Products Grid */
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }

        .product-card {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            transition: all 0.3s ease;
            position: relative;
            border: 1px solid #e2e8f0;
        }

        .product-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
            border-color: #3b82f6;
        }

        .product-image-container {
            position: relative;
            height: 250px;
            overflow: hidden;
        }

        .product-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }

        .product-card:hover .product-image {
            transform: scale(1.1);
        }

        .no-image {
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #6c757d;
            font-size: 3rem;
        }

        .product-info {
            padding: 1.5rem;
        }

        .product-name {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: #374151;
            line-height: 1.3;
        }

        .product-category {
            color: #10b981;
            font-size: 0.9rem;
            margin-bottom: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .product-price {
            font-size: 1.5rem;
            font-weight: 700;
            color: #059669;
            margin-bottom: 0.75rem;
        }

        .product-stock {
            color: #7f8c8d;
            font-size: 0.9rem;
            margin-bottom: 1rem;
            font-weight: 500;
        }

        .product-description {
            color: #6b7280;
            font-size: 0.85rem;
            margin-bottom: 1.5rem;
            line-height: 1.5;
        }

        .add-to-cart-form {
            margin-top: 1rem;
        }

        .quantity-input {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 1rem;
        }

        .quantity-input input {
            width: 70px;
            text-align: center;
            padding: 0.5rem;
            border: 2px solid #E1E5E9;
            border-radius: 8px;
            font-size: 0.9rem;
            font-weight: 600;
        }

        .quantity-input label {
            font-weight: 600;
            color: #333;
            font-size: 0.9rem;
        }

        .add-to-cart-btn {
            width: 100%;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            border: none;
            padding: 1rem;
            border-radius: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 1rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .add-to-cart-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(16, 185, 129, 0.3);
        }

        .add-to-cart-btn:disabled {
            background: #bdc3c7;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .no-products {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .no-products i {
            font-size: 5rem;
            color: #bdc3c7;
            margin-bottom: 1.5rem;
        }

        .no-products h3 {
            color: #7f8c8d;
            margin-bottom: 1rem;
            font-size: 1.5rem;
        }

        .no-products p {
            color: #95a5a6;
            font-size: 1.1rem;
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .hero-content {
                grid-template-columns: 1fr;
                text-align: center;
            }

            .hero-text h1 {
                font-size: 3rem;
            }

            .products-grid {
                grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            }
        }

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

            .filters-form {
                grid-template-columns: 1fr;
            }

            .products-grid {
                grid-template-columns: 1fr;
            }

            .main-container {
                padding: 2rem 1rem;
            }

            .hero-section {
                padding: 3rem 1rem;
            }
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
                <a href="customer_dashboard.php" class="active">HOME</a>
                <a href="customer_dashboard.php#products">PRODUCTS</a>
                <a href="customer_profile.php">PROFILE</a>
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
                <h1>HAPPY SHOPPING</h1>
                <p>Discover amazing products at unbeatable prices. From household essentials to trendy items, we've got everything you need to make your life better.</p>
                <a href="#products" class="cta-button">
                    <i class="fas fa-shopping-bag"></i> Explore Products
                </a>
            </div>
            
            <div class="hero-image">
                <div class="shopping-bags-container">
                    <div class="shopping-bag bag-1">
                        <i class="fas fa-shopping-bag"></i>
                    </div>
                    <div class="shopping-bag bag-2">
                        <i class="fas fa-shopping-bag"></i>
                    </div>
                    <div class="shopping-bag bag-3">
                        <i class="fas fa-shopping-bag"></i>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Main Content -->
    <div class="main-container" id="products">
        <div class="section-title">
            <h2>Our Amazing Products</h2>
            <p>Browse through our carefully curated collection of quality products</p>
        </div>

            
            <form method="GET" class="filters-form">
                <div class="form-group">
                    <label for="search">Search Products</label>
                    <input type="text" id="search" name="search" placeholder="Search by name or category..." value="<?= htmlspecialchars($search) ?>">
                </div>
                
                <div class="form-group">
                    <label for="category">Category</label>
                    <select id="category" name="category">
                        <option value="0">All Categories</option>
                        <?php while ($cat = $categories->fetch_assoc()): ?>
                            <option value="<?= $cat['category_id'] ?>" <?= $category_filter == $cat['category_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['category_name']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="sort">Sort By</label>
                    <select id="sort" name="sort">
                        <option value="name" <?= $sort_by === 'name' ? 'selected' : '' ?>>Name</option>
                        <option value="price" <?= $sort_by === 'price' ? 'selected' : '' ?>>Price</option>
                        <option value="category_name" <?= $sort_by === 'category_name' ? 'selected' : '' ?>>Category</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="order">Order</label>
                    <select id="order" name="order">
                        <option value="asc" <?= $sort_order === 'ASC' ? 'selected' : '' ?>>Ascending</option>
                        <option value="desc" <?= $sort_order === 'DESC' ? 'selected' : '' ?>>Descending</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="search-btn">
                        <i class="fas fa-search"></i> Apply Filters
                    </button>
                </div>
                
                <?php if ($search !== '' || $category_filter > 0 || !empty($_GET['min_price']) || !empty($_GET['max_price'])): ?>
                    <div class="form-group">
                        <a href="customer_dashboard.php" class="clear-btn">
                            <i class="fas fa-times"></i> Clear All
                        </a>
                    </div>
                <?php endif; ?>
            </form>
            
            <?php if ($search !== '' || $category_filter > 0 || !empty($_GET['min_price']) || !empty($_GET['max_price'])): ?>
                <div class="filter-tags">
                    <?php if ($search !== ''): ?>
                        <span class="filter-tag">Search: "<?= htmlspecialchars($search) ?>"</span>
                    <?php endif; ?>
                    <?php if ($category_filter > 0): ?>
                        <?php 
                        $cat_result = $conn->query("SELECT category_name FROM categories WHERE category_id = $category_filter");
                        $cat_name = $cat_result->fetch_assoc()['category_name'];
                        ?>
                        <span class="filter-tag">Category: <?= htmlspecialchars($cat_name) ?></span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Products Grid -->
        <?php if ($result->num_rows > 0): ?>
            <div class="products-grid">
                <?php while ($product = $result->fetch_assoc()): ?>
                    <div class="product-card">
                        <div class="product-image-container">
                            <?php if (!empty($product['image']) && file_exists('uploads/' . $product['image'])): ?>
                                <img src="uploads/<?= htmlspecialchars($product['image']) ?>" 
                                     alt="<?= htmlspecialchars($product['name']) ?>" 
                                     class="product-image">
                            <?php else: ?>
                                <div class="no-image">
                                    <i class="fas fa-image"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="product-info">
                            <h3 class="product-name"><?= htmlspecialchars($product['name']) ?></h3>
                            <div class="product-category"><?= htmlspecialchars($product['category_name']) ?></div>
                            <div class="product-price">KES <?= number_format($product['price'], 2) ?></div>
                            <div class="product-stock">In Stock: <?= $product['quantity'] ?></div>
                            
                            <?php if (!empty($product['description'])): ?>
                                <p class="product-description"><?= htmlspecialchars($product['description']) ?></p>
                            <?php endif; ?>
                            
                            <form action="add_to_cart.php" method="POST" class="add-to-cart-form">
                                <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                <input type="hidden" name="product_name" value="<?= htmlspecialchars($product['name']) ?>">
                                <input type="hidden" name="product_price" value="<?= $product['price'] ?>">
                                
                                <div class="quantity-input">
                                    <label for="quantity_<?= $product['id'] ?>">Qty:</label>
                                    <input type="number" 
                                           id="quantity_<?= $product['id'] ?>" 
                                           name="quantity" 
                                           value="1" 
                                           min="1" 
                                           max="<?= $product['quantity'] ?>" 
                                           required>
                                </div>
                                
                                <button type="submit" class="add-to-cart-btn" <?= $product['quantity'] <= 0 ? 'disabled' : '' ?>>
                                    <?php if ($product['quantity'] > 0): ?>
                                        <i class="fas fa-cart-plus"></i> Add to Cart
                                    <?php else: ?>
                                        <i class="fas fa-times"></i> Out of Stock
                                    <?php endif; ?>
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="no-products">
                <i class="fas fa-search"></i>
                <h3>No Products Found</h3>
                <p>Try adjusting your search criteria or browse all categories.</p>
            </div>
        <?php endif; ?>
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

    <script>
        // Auto-submit form when filters change
        document.getElementById('category').addEventListener('change', function() {
            this.form.submit();
        });
        
        document.getElementById('sort').addEventListener('change', function() {
            this.form.submit();
        });
        
        document.getElementById('order').addEventListener('change', function() {
            this.form.submit();
        });

        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
    </script>
</body>
</html> 