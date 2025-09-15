<?php
session_start();
include 'php/connect.php';
include 'config.php';
include 'nav.php';

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Validate product ID
if (!isset($_GET['id'])) {
    header("Location: product.php");
    exit();
}

$id = intval($_GET['id']);
$stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();

if (!$product) {
    echo "Product not found.";
    exit();
}

// Fetch categories
$category_result = $conn->query("SELECT category_id, category_name FROM categories");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Product | Sifa Varieties</title>
    <style>
        .current-image {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid #ddd;
            margin: 10px 0;
        }
        .form-group {
            margin-bottom: 15px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        input[type="text"], input[type="number"], select, textarea {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }
        button {
            background-color: #4CAF50;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        button:hover {
            background-color: #45a049;
        }
        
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
        .form-group select.error,
        .form-group textarea.error {
            border-color: #dc3545;
            box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25);
        }
        
        .form-group input.valid,
        .form-group select.valid,
        .form-group textarea.valid {
            border-color: #28a745;
        }
        
        .image-preview {
            max-width: 200px;
            max-height: 200px;
            margin-top: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        
        .form-actions {
            margin-top: 20px;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            margin-right: 10px;
        }
        
        .btn-primary {
            background-color: #4CAF50;
            color: white;
        }
        
        .btn-primary:hover {
            background-color: #45a049;
        }
        
        .btn-secondary {
            background-color: #6c757d;
            color: white;
        }
        
        .btn-secondary:hover {
            background-color: #5a6268;
        }
    </style>
</head>
<body>
    <div class="main-content" style="<?= $hasSidebar ? 'margin-left: 250px; padding: 20px;' : 'margin: 20px;' ?>">
    <h2>Edit Product</h2>

    <form action="php/update_product.php" method="POST" enctype="multipart/form-data" id="editProductForm" onsubmit="return validateEditProductForm()">
        <input type="hidden" name="id" value="<?= $product['id'] ?>">

        <div class="form-group">
            <label>Product Name: <span class="required">*</span></label>
            <input type="text" name="name" id="edit_name" value="<?= htmlspecialchars($product['name']) ?>" required>
            <span class="error-message" id="editNameError"></span>
        </div>

        <div class="form-group">
            <label>Category: <span class="required">*</span></label>
            <select name="category_id" id="edit_category_id" required>
                <?php while ($row = $category_result->fetch_assoc()): ?>
                    <option value="<?= $row['category_id'] ?>" <?= ($row['category_id'] == $product['category_id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($row['category_name']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
            <span class="error-message" id="editCategoryError"></span>
        </div>

        <div class="form-group">
            <label>Buying Price: <span class="required">*</span></label>
            <input type="number" step="0.01" name="buying_price" id="edit_buying_price" value="<?= htmlspecialchars($product['buying_price'] ?? '') ?>" required>
            <small style="color: #666; font-size: 0.85em;">Cost price from supplier</small>
            <span class="error-message" id="editBuyingPriceError"></span>
        </div>

        <div class="form-group">
            <label>Quantity: <span class="required">*</span></label>
            <input type="number" name="quantity" id="edit_quantity" value="<?= $product['quantity'] ?>" required>
            <span class="error-message" id="editQuantityError"></span>
        </div>

        <div class="form-group">
            <label>Selling Price: <span class="required">*</span></label>
            <input type="number" step="0.01" name="price" id="edit_price" value="<?= $product['price'] ?>" required>
            <small style="color: #666; font-size: 0.85em;">Retail price for customers</small>
            <span class="error-message" id="editPriceError"></span>
        </div>

        <div class="form-group">
            <label>Description:</label>
            <textarea name="description" id="edit_description" rows="3"><?= htmlspecialchars($product['description'] ?? '') ?></textarea>
            <span class="error-message" id="editDescriptionError"></span>
        </div>

        <div class="form-group">
            <label>Current Image:</label>
            <?php if (!empty($product['image']) && file_exists('uploads/' . $product['image'])): ?>
                <img src="uploads/<?= htmlspecialchars($product['image']) ?>" alt="Current Product Image" class="current-image">
            <?php else: ?>
                <p>No image currently uploaded</p>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label>New Image (Optional):</label>
            <input type="file" name="new_image" id="edit_new_image" accept="image/*" onchange="previewNewImage(this)">
            <span class="error-message" id="editImageError"></span>
            <img id="new-image-preview" class="image-preview" alt="New image preview" style="display: none;">
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Update Product</button>
            <a href="product.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
    </div>
    <br>
    <a href="product.php" class="back-btn">← Back to Product Page</a>
    <a href="<?= ($_SESSION['role'] === 'owner') ? 'dashboard.php' : 'employeesdashboard.php' ?>" class="back-btn">← Back to Dashboard</a>
    
    <script>
        // Image preview functionality
        function previewNewImage(input) {
            const preview = document.getElementById('new-image-preview');
            const file = input.files[0];
            
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                }
                reader.readAsDataURL(file);
            } else {
                preview.style.display = 'none';
            }
        }
        
        // Form validation functions
        function validateEditProductForm() {
            let isValid = true;
            
            // Clear all previous errors
            clearAllErrors();
            
            // Validate product name
            if (!validateProductName()) isValid = false;
            
            // Validate category
            if (!validateCategory()) isValid = false;
            
            // Validate buying price
            if (!validateBuyingPrice()) isValid = false;
            
            // Validate quantity
            if (!validateQuantity()) isValid = false;
            
            // Validate selling price
            if (!validatePrice()) isValid = false;
            
            // Validate description (optional but check length if provided)
            if (!validateDescription()) isValid = false;
            
            // Validate new image if selected
            if (!validateNewImage()) isValid = false;
            
            return isValid;
        }
        
        function validateProductName() {
            const name = document.getElementById('edit_name');
            const errorElement = document.getElementById('editNameError');
            const value = name.value.trim();
            
            if (!value) {
                showError(name, errorElement, 'Product name is required.');
                return false;
            }
            
            if (value.length < 2) {
                showError(name, errorElement, 'Product name must be at least 2 characters long.');
                return false;
            }
            
            if (value.length > 100) {
                showError(name, errorElement, 'Product name cannot exceed 100 characters.');
                return false;
            }
            
            if (!/^[a-zA-Z0-9\s\-_\.]+$/.test(value)) {
                showError(name, errorElement, 'Product name can only contain letters, numbers, spaces, hyphens, underscores, and periods.');
                return false;
            }
            
            showSuccess(name, errorElement);
            return true;
        }
        
        function validateCategory() {
            const category = document.getElementById('edit_category_id');
            const errorElement = document.getElementById('editCategoryError');
            const value = category.value;
            
            if (!value) {
                showError(category, errorElement, 'Category is required.');
                return false;
            }
            
            if (!/^\d+$/.test(value) || parseInt(value) <= 0) {
                showError(category, errorElement, 'Please select a valid category.');
                return false;
            }
            
            showSuccess(category, errorElement);
            return true;
        }
        
        function validateBuyingPrice() {
            const buyingPrice = document.getElementById('edit_buying_price');
            const errorElement = document.getElementById('editBuyingPriceError');
            const value = parseFloat(buyingPrice.value);
            
            if (!buyingPrice.value || isNaN(value)) {
                showError(buyingPrice, errorElement, 'Buying price must be a valid number.');
                return false;
            }
            
            if (value < 0) {
                showError(buyingPrice, errorElement, 'Buying price cannot be negative.');
                return false;
            }
            
            if (value > 999999.99) {
                showError(buyingPrice, errorElement, 'Buying price cannot exceed KES 999,999.99.');
                return false;
            }
            
            showSuccess(buyingPrice, errorElement);
            return true;
        }
        
        function validateQuantity() {
            const quantity = document.getElementById('edit_quantity');
            const errorElement = document.getElementById('editQuantityError');
            const value = parseInt(quantity.value);
            
            if (!quantity.value || isNaN(value)) {
                showError(quantity, errorElement, 'Quantity must be a valid number.');
                return false;
            }
            
            if (value < 0) {
                showError(quantity, errorElement, 'Quantity cannot be negative.');
                return false;
            }
            
            if (value > 999999) {
                showError(quantity, errorElement, 'Quantity cannot exceed 999,999.');
                return false;
            }
            
            showSuccess(quantity, errorElement);
            return true;
        }
        
        function validatePrice() {
            const price = document.getElementById('edit_price');
            const errorElement = document.getElementById('editPriceError');
            const value = parseFloat(price.value);
            
            if (!price.value || isNaN(value)) {
                showError(price, errorElement, 'Selling price must be a valid number.');
                return false;
            }
            
            if (value < 0) {
                showError(price, errorElement, 'Selling price cannot be negative.');
                return false;
            }
            
            if (value > 999999.99) {
                showError(price, errorElement, 'Selling price cannot exceed KES 999,999.99.');
                return false;
            }
            
            // Check if selling price is higher than buying price
            const buyingPrice = parseFloat(document.getElementById('edit_buying_price').value);
            if (!isNaN(buyingPrice) && value <= buyingPrice) {
                showError(price, errorElement, 'Selling price must be higher than buying price.');
                return false;
            }
            
            showSuccess(price, errorElement);
            return true;
        }
        
        function validateDescription() {
            const description = document.getElementById('edit_description');
            const errorElement = document.getElementById('editDescriptionError');
            const value = description.value.trim();
            
            if (value.length > 500) {
                showError(description, errorElement, 'Description cannot exceed 500 characters.');
                return false;
            }
            
            showSuccess(description, errorElement);
            return true;
        }
        
        function validateNewImage() {
            const image = document.getElementById('edit_new_image');
            const errorElement = document.getElementById('editImageError');
            const file = image.files[0];
            
            if (file) {
                // Check file size (max 5MB)
                if (file.size > 5 * 1024 * 1024) {
                    showError(image, errorElement, 'Image file size must be less than 5MB.');
                    return false;
                }
                
                // Check file extension
                const extension = file.name.split('.').pop().toLowerCase();
                const allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];
                
                if (!allowedExtensions.includes(extension)) {
                    showError(image, errorElement, 'Only JPG, JPEG, PNG, and GIF files are allowed.');
                    return false;
                }
            }
            
            showSuccess(image, errorElement);
            return true;
        }
        
        function showError(element, errorElement, message) {
            element.classList.remove('valid');
            element.classList.add('error');
            if (errorElement) {
                errorElement.textContent = message;
                errorElement.style.display = 'block';
            }
        }
        
        function showSuccess(element, errorElement) {
            element.classList.remove('error');
            element.classList.add('valid');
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
        
        // Add event listeners for real-time validation
        document.getElementById('edit_name').addEventListener('blur', validateProductName);
        document.getElementById('edit_category_id').addEventListener('change', validateCategory);
        document.getElementById('edit_buying_price').addEventListener('blur', validateBuyingPrice);
        document.getElementById('edit_quantity').addEventListener('blur', validateQuantity);
        document.getElementById('edit_price').addEventListener('blur', validatePrice);
        document.getElementById('edit_description').addEventListener('blur', validateDescription);
        document.getElementById('edit_new_image').addEventListener('change', validateNewImage);
    </script>
</body>
</html>