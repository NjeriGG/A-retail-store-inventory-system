<?php
session_start();

// Define sidebar visibility
$hasSidebar = true;

include 'php/connect.php';
include 'config.php';
include 'nav.php';

// ✅ Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Handle search
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// ✅ Fetch categories for the dropdown
$categories = $conn->query("SELECT category_id, category_name FROM categories");

// ✅ Fetch all products with joined category names
$sql = "
    SELECT p.id, p.name, p.price as selling_price, p.quantity, p.description, p.image, p.category_id, c.category_name,
           COALESCE(p.buying_price, p.price * 0.7) as buying_price
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.category_id
";

if ($search !== '') {
    $searchTerm = "%{$search}%";
    $stmt = $conn->prepare($sql . " WHERE p.name LIKE ? OR c.category_name LIKE ? ORDER BY p.name ASC");
    $stmt->bind_param("ss", $searchTerm, $searchTerm);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query($sql . " ORDER BY p.name ASC");
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Products - Sifa Varieties</title>
    <link rel="stylesheet" href="css/view_product.css?v=<?= time() ?>">
    <style>
        .profit-margin.positive {
            color: #28a745;
            font-weight: bold;
        }
        
        .profit-margin.negative {
            color: #dc3545;
            font-weight: bold;
        }
        
        .buying-price {
            color: #6c757d;
            font-weight: 500;
        }
        
        .selling-price {
            color: #007bff;
            font-weight: 600;
        }
        
        table {
            border-collapse: collapse;
            width: 100%;
            font-size: 14px;
        }
        
        th, td {
            border: 1px solid #dee2e6;
            padding: 12px 8px;
            text-align: left;
            vertical-align: top;
        }
        
        th {
            background-color: #f8f9fa;
            font-weight: 600;
            color: #495057;
        }
        
        tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        
        tr:hover {
            background-color: #e9ecef;
        }
        
        .search-container {
            margin: 20px 0;
            display: flex;
            gap: 10px;
            align-items: center;
            justify-content: space-between;
        }
        
        .export-buttons {
            display: flex;
            gap: 10px;
        }
        
        .export-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        
        .export-btn.excel {
            background: #217346;
            color: white;
        }
        
        .export-btn.excel:hover {
            background: #1e5f3d;
            transform: translateY(-2px);
        }
        
        .export-btn.pdf {
            background: #dc3545;
            color: white;
        }
        
        .export-btn.pdf:hover {
            background: #c82333;
            transform: translateY(-2px);
        }
            align-items: center;
        }
        
        .search-container input[type="text"] {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            flex: 1;
            max-width: 300px;
        }
        
        .search-container button {
            padding: 8px 16px;
            background-color: #007bff;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        
        .search-container button:hover {
            background-color: #0056b3;
        }
        
        .clear-search {
            padding: 8px 16px;
            background-color: #6c757d;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
        }
        
        .clear-search:hover {
            background-color: #545b62;
        }
        
        /* Remove the custom button styles to use the original CSS file styles */
    </style>
</head>
<body>
<div class="main-content" style="margin-left: 250px; padding: 20px;">
        <h1>Products Inventory</h1>
         <!-- Search and Export Bar -->
        <div class="search-container">
            <form method="GET" action="product.php" style="display: flex; gap: 10px; align-items: center; flex: 1;">
                <input type="text" name="search" placeholder="Search products or categories..." value="<?= htmlspecialchars($search) ?>">
                <button type="submit">Search</button>
                <?php if ($search): ?>
                    <a href="product.php" class="clear-search">Clear Search</a>
                <?php endif; ?>
            </form>
            
            <!-- Export Buttons -->
            <div class="export-buttons" style="display: flex; gap: 10px;">
                <a href="export_products.php?format=excel&search=<?= htmlspecialchars($search) ?>" class="export-btn excel">
                    <i class="fas fa-file-excel"></i> Export to Excel
                </a>
                <a href="export_products.php?format=pdf&search=<?= htmlspecialchars($search) ?>" class="export-btn pdf">
                    <i class="fas fa-file-pdf"></i> Export to PDF
                </a>
            </div>
        </div>

        <!-- Success/Error Messages -->
        <?php if (isset($_GET['deleted']) && $_GET['deleted'] === 'success'): ?>
            <div style="background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 20px 0; border: 1px solid #c3e6cb;">
                <i class="fas fa-check-circle"></i> <?= htmlspecialchars($_GET['message'] ?? 'Product deleted successfully') ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_GET['updated']) && $_GET['updated'] === 'success'): ?>
            <div style="background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 20px 0; border: 1px solid #c3e6cb;">
                <i class="fas fa-check-circle"></i> <?= htmlspecialchars($_GET['message'] ?? 'Product updated successfully') ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_GET['error'])): ?>
            <div style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 20px 0; border: 1px solid #f5c6cb;">
                <i class="fas fa-exclamation-triangle"></i> <?= htmlspecialchars($_GET['message'] ?? 'An error occurred') ?>
            </div>
        <?php endif; ?>

    <?php if ($result && $result->num_rows > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Product Name</th>
                    <th>Category</th>
                    <th>Buying Price (Ksh)</th>
                    <th>Selling Price (Ksh)</th>
                    <th>Profit Margin (Ksh)</th>
                    <th>Quantity</th>
                    <th>Description</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <?php
                    $buying_price = floatval($row['buying_price']);
                    $selling_price = floatval($row['selling_price']);
                    $profit_margin = $selling_price - $buying_price;
                    ?>
                    <tr>
                        <td>
                            <?php if ($row['image']): ?>
                                <img src="uploads/<?= htmlspecialchars($row['image']) ?>" alt="<?= htmlspecialchars($row['name']) ?>" style="width: 50px; height: 50px; object-fit: cover; margin-right: 10px;">
                            <?php endif; ?>
                            <?= htmlspecialchars($row['name']) ?>
                        </td>
                        <td><?= htmlspecialchars($row['category_name'] ?? 'Uncategorized') ?></td>
                        <td class="buying-price"><?= number_format($buying_price, 2) ?></td>
                        <td class="selling-price"><?= number_format($selling_price, 2) ?></td>
                        <td class="profit-margin <?= $profit_margin >= 0 ? 'positive' : 'negative' ?>">
                            <?= number_format($profit_margin, 2) ?>
                        </td>
                        <td><?= htmlspecialchars($row['quantity']) ?></td>
                        <td><?= htmlspecialchars($row['description'] ?? '') ?></td>
                        <td>
                            <div class="actions-container">
                                <a href="edit_product.php?id=<?= $row['id'] ?>" class="edit-btn">Edit</a>
                                <?php if ($_SESSION['role'] === 'owner'): ?>
                                    <a href="php/delete_product.php?id=<?= $row['id'] ?>" class="delete-btn" onclick="return confirm('Are you sure you want to delete this product?')">Delete</a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        
        <div style="margin-top: 20px;">
            <a href="add_product.php" class="btn-add">Add New Product</a>
            <a href="<?= ($_SESSION['role'] === 'owner') ? 'dashboard.php' : 'employeesdashboard.php' ?>" class="btn-back">Back to Dashboard</a>
        </div>
        
    <?php else: ?>
        <div style="text-align: center; padding: 40px;">
            <h3>No products found</h3>
            <?php if ($search): ?>
                <p>No products match your search for "<?= htmlspecialchars($search) ?>"</p>
                <a href="product.php" class="clear-search">Clear Search</a>
            <?php else: ?>
                <p>Start by adding your first product to the inventory.</p>
            <?php endif; ?>
            <a href="add_product.php" class="btn-add">Add New Product</a>
        </div>
    <?php endif; ?>
</div>

<script src="js/view product.js"></script>
</body>
</html>

          