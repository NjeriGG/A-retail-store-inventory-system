<?php
session_start();

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Log the request
error_log("Search request received: " . ($_GET['q'] ?? 'no query'));

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit('Unauthorized');
}

$search = $_GET['q'] ?? '';
$search = trim($search);

error_log("Search term: '$search'");

if (strlen($search) < 2) {
    echo json_encode([]);
    exit;
}

$results = [];

// Try to include database connection
try {
    include 'php/connect.php';
    
    // Search in products with category name
    $product_query = "SELECT p.id, p.name, p.quantity, p.price, c.category_name 
                      FROM products p 
                      LEFT JOIN categories c ON p.category_id = c.category_id 
                      WHERE p.name LIKE ? OR c.category_name LIKE ? 
                      LIMIT 5";
    $stmt = $conn->prepare($product_query);
    if ($stmt) {
        $search_term = "%$search%";
        $stmt->bind_param("ss", $search_term, $search_term);
        $stmt->execute();
        $product_result = $stmt->get_result();
        
        while ($row = $product_result->fetch_assoc()) {
            $category_info = $row['category_name'] ? ' | Category: ' . $row['category_name'] : '';
            $results[] = [
                'type' => 'product',
                'id' => $row['id'],
                'title' => $row['name'],
                'subtitle' => 'Stock: ' . $row['quantity'] . ' | Price: KES ' . number_format($row['price'], 2) . $category_info,
                'url' => 'product.php'
            ];
        }
    }
    
    // If no products found, try a broader search
    if (empty($results)) {
        $broad_query = "SELECT p.id, p.name, p.quantity, p.price 
                       FROM products p 
                       WHERE p.name LIKE ? 
                       LIMIT 3";
        $stmt = $conn->prepare($broad_query);
        if ($stmt) {
            $broad_term = "%$search%";
            $stmt->bind_param("s", $broad_term);
            $stmt->execute();
            $broad_result = $stmt->get_result();
            
            while ($row = $broad_result->fetch_assoc()) {
                $results[] = [
                    'type' => 'product',
                    'id' => $row['id'],
                    'title' => $row['name'],
                    'subtitle' => 'Stock: ' . $row['quantity'] . ' | Price: KES ' . number_format($row['price'], 2),
                    'url' => 'product.php'
                ];
            }
        }
    }
    
} catch (Exception $e) {
    error_log("Database error: " . $e->getMessage());
    // If database fails, return empty results instead of error
    $results = [];
}

// If no results found, let's see what products exist
if (empty($results)) {
    // Get all products to show what's available
    $all_products_query = "SELECT p.id, p.name, p.quantity, p.price, c.category_name 
                          FROM products p 
                          LEFT JOIN categories c ON p.category_id = c.category_id 
                          LIMIT 3";
    $stmt = $conn->prepare($all_products_query);
    if ($stmt) {
        $stmt->execute();
        $all_result = $stmt->get_result();
        
        if ($all_result->num_rows > 0) {
            $results[] = [
                'type' => 'product',
                'id' => 0,
                'title' => 'Available products (search: "' . $search . '")',
                'subtitle' => 'Try searching for these product names',
                'url' => 'product.php'
            ];
            
            while ($row = $all_result->fetch_assoc()) {
                $category_info = $row['category_name'] ? ' | Category: ' . $row['category_name'] : '';
                $results[] = [
                    'type' => 'product',
                    'id' => $row['id'],
                    'title' => $row['name'],
                    'subtitle' => 'Stock: ' . $row['quantity'] . ' | Price: KES ' . number_format($row['price'], 2) . $category_info,
                    'url' => 'product.php'
                ];
            }
        } else {
            $results[] = [
                'type' => 'product',
                'id' => 1,
                'title' => 'No products in database',
                'subtitle' => 'Add some products first using the Add Product page',
                'url' => 'add_product.php'
            ];
        }
    }
}

error_log("Search results count: " . count($results));

header('Content-Type: application/json');
echo json_encode($results);
?> 