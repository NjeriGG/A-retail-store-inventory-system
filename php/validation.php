<?php
/**
 * Input Validation Helper Functions
 * 
 * This file contains comprehensive validation functions for the Sifa Varieties
 * inventory system. It provides robust input validation for product names,
 * prices, quantities, and other form inputs to ensure data integrity.
 * 
 * @author Sifa Varieties
 * @version 1.0
 */

/**
 * Validate Product Name
 * 
 * Performs comprehensive validation of product names to ensure they are
 * meaningful, properly formatted, and meet business requirements.
 * 
 * @param string $name The product name to validate
 * @return string|null Error message if validation fails, null if successful
 */
function validateProductName($name) {
    // Remove leading and trailing whitespace
    $name = trim($name);
    
    // Check if name is empty
    if (empty($name)) {
        return "Product name is required.";
    }
    
    // Validate minimum length requirement
    if (strlen($name) < 3) {
        return "Product name must be at least 3 characters long.";
    }
    
    // Validate maximum length requirement
    if (strlen($name) > 100) {
        return "Product name cannot exceed 100 characters.";
    }
    
    // Validate character set - only allow letters, numbers, spaces, hyphens, underscores, and periods
    if (!preg_match('/^[a-zA-Z0-9\s\-_\.]+$/', $name)) {
        return "Product name can only contain letters, numbers, spaces, hyphens, underscores, and periods.";
    }
    
    // Check if the name is just numbers (e.g., "456", "123")
    if (preg_match('/^\d+$/', $name)) {
        return "Product name cannot be just numbers. Please provide a meaningful product name. Examples: Cotton T-Shirt, Leather Wallet, Stainless Steel Water Bottle";
    }
    
    // Check if the name contains at least 2 letters (to ensure it's meaningful)
    $letterCount = preg_match_all('/[a-zA-Z]/', $name);
    if ($letterCount < 2) {
        return "Product name must contain at least 2 letters to be meaningful.";
    }
    
    // Check if the name is too generic (just common words)
    $genericWords = ['item', 'product', 'goods', 'stuff', 'thing', 'object', 'new', 'temp', 'test', 'sample', 'demo', 'example'];
    $nameLower = strtolower($name);
    if (in_array($nameLower, $genericWords)) {
        return "Product name is too generic. Please be more specific (e.g., 'Cotton T-Shirt' instead of 'Item')";
    }
    
    // Check if the name is not just punctuation or symbols
    if (preg_match('/^[\s\-_\.]+$/', $name)) {
        return "Product name cannot be just punctuation or symbols.";
    }
    
    // Check for common meaningless patterns that indicate poor naming
    $meaninglessPatterns = [
        '/^\d{1,3}$/',           // 1-3 digit numbers
        '/^[a-zA-Z]{1}$/',       // Single letter
        '/^[a-zA-Z]{1}\d+$/',    // Single letter followed by numbers
        '/^\d+[a-zA-Z]{1}$/',    // Numbers followed by single letter
        '/^test$/i',              // Test names
        '/^sample$/i',            // Sample names
        '/^demo$/i',              // Demo names
        '/^example$/i',           // Example names
        '/^temp$/i',              // Temporary names
        '/^new$/i',               // Generic "new" names
        '/^item$/i',              // Generic "item" names
        '/^product$/i',           // Generic "product" names
        '/^goods$/i',             // Generic "goods" names
        '/^stuff$/i',             // Generic "stuff" names
        '/^thing$/i',             // Generic "thing" names
        '/^object$/i',            // Generic "object" names
        '/^[a-zA-Z]{1,2}$/',     // Very short names (1-2 letters)
        '/^\d{1,2}[a-zA-Z]{1,2}$/', // Very short alphanumeric combinations
        '/^[a-zA-Z]{1,2}\d{1,2}$/', // Very short alphanumeric combinations
    ];
    
    // Check each meaningless pattern
    foreach ($meaninglessPatterns as $pattern) {
        if (preg_match($pattern, $name)) {
            return "Product name appears to be meaningless. Please provide a real product name. Good examples: 'Cotton T-Shirt', 'Leather Wallet', 'Stainless Steel Water Bottle'";
        }
    }
    
    // Suggest better naming if the name is very short
    if (strlen($name) < 5) {
        return "Product name is too short. Consider using a more descriptive name (e.g., 'Cotton T-Shirt' instead of 'Shirt')";
    }
    
    return null; // No error - validation passed
}

/**
 * Validate Price
 * 
 * Ensures price values are valid numbers within acceptable business ranges.
 * 
 * @param mixed $price The price value to validate
 * @return string|null Error message if validation fails, null if successful
 */
function validatePrice($price) {
    // Check if price is a valid number
    if (!is_numeric($price)) {
        return "Price must be a valid number.";
    }
    
    // Convert to float for precise validation
    $price = floatval($price);
    
    // Check for negative prices
    if ($price < 0) {
        return "Price cannot be negative.";
    }
    
    // Check maximum price limit (KES 999,999.99)
    if ($price > 999999.99) {
        return "Price cannot exceed KES 999,999.99.";
    }
    
    return null; // No error - validation passed
}

/**
 * Validate Quantity
 * 
 * Ensures quantity values are valid integers within acceptable business ranges.
 * 
 * @param mixed $quantity The quantity value to validate
 * @return string|null Error message if validation fails, null if successful
 */
function validateQuantity($quantity) {
    // Check if quantity is a valid number
    if (!is_numeric($quantity)) {
        return "Quantity must be a valid number.";
    }
    
    // Convert to integer for whole number validation
    $quantity = intval($quantity);
    
    // Check for negative quantities
    if ($quantity < 0) {
        return "Quantity cannot be negative.";
    }
    
    // Check maximum quantity limit (999,999)
    if ($quantity > 999999) {
        return "Quantity cannot exceed 999,999.";
    }
    
    return null; // No error - validation passed
}

/**
 * Validate Date
 * 
 * Ensures date values are in correct format and are not in the future.
 * Uses Africa/Nairobi timezone for consistency with the system.
 * 
 * @param string $date The date string to validate (YYYY-MM-DD format)
 * @return string|null Error message if validation fails, null if successful
 */
function validateDate($date) {
    // Check if date is provided
    if (empty($date)) {
        return "Date is required.";
    }
    
    // Validate date format using DateTime
    $date_obj = DateTime::createFromFormat('Y-m-d', $date);
    
    // Check if date parsing was successful
    if (!$date_obj || $date_obj->format('Y-m-d') !== $date) {
        return "Please enter a valid date in YYYY-MM-DD format.";
    }
    
    // Set timezone to Africa/Nairobi to match the system configuration
    $date_obj->setTimezone(new DateTimeZone('Africa/Nairobi'));
    
    // Get today's date in the same timezone for comparison
    $today = new DateTime('now', new DateTimeZone('Africa/Nairobi'));
    $today->setTime(0, 0, 0);
    
    // Reset the input date to start of day for fair comparison
    $date_obj->setTime(0, 0, 0);
    
    // Check if date is in the future
    if ($date_obj > $today) {
        return "Date cannot be in the future.";
    }
    
    return null; // No error - validation passed
}

/**
 * Validate Supplier
 * 
 * Validates supplier names for proper formatting and length.
 * Supplier field is optional, so empty values are considered valid.
 * 
 * @param string $supplier The supplier name to validate
 * @return string|null Error message if validation fails, null if successful
 */
function validateSupplier($supplier) {
    // Remove leading and trailing whitespace
    $supplier = trim($supplier);
    
    // Supplier is optional, so if empty, it's valid
    if (empty($supplier)) {
        return null; // No error
    }
    
    // Check minimum length requirement
    if (strlen($supplier) < 2) {
        return "Supplier name must be at least 2 characters long.";
    }
    
    // Check maximum length requirement
    if (strlen($supplier) > 100) {
        return "Supplier name cannot exceed 100 characters.";
    }
    
    // Validate character set - allow letters, numbers, spaces, hyphens, underscores, periods, and ampersands
    if (!preg_match('/^[a-zA-Z0-9\s\-_\.&]+$/', $supplier)) {
        return "Supplier name can only contain letters, numbers, spaces, hyphens, underscores, periods, and ampersands.";
    }
    
    return null; // No error
}

/**
 * Validate Description
 * 
 * Validates product descriptions for length and formatting.
 * Description field is optional, so empty values are considered valid.
 * 
 * @param string $description The description text to validate
 * @return string|null Error message if validation fails, null if successful
 */
function validateDescription($description) {
    // Remove leading and trailing whitespace
    $description = trim($description);
    
    // Check maximum length requirement (500 characters)
    if (strlen($description) > 500) {
        return "Description cannot exceed 500 characters.";
    }
    
    return null; // No error - validation passed
}

/**
 * Validate Image Upload
 * 
 * Validates uploaded image files for size, type, and format.
 * Image field is optional, so no upload is considered valid.
 * 
 * @param array $file The uploaded file array from $_FILES
 * @return string|null Error message if validation fails, null if successful
 */
function validateImage($file) {
    // Check if no file was uploaded (this is acceptable)
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null; // No image uploaded is fine
    }
    
    // Check for upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return "Image upload failed. Please try again.";
    }
    
    // Check file size (maximum 5MB)
    if ($file['size'] > 5 * 1024 * 1024) {
        return "Image file size must be less than 5MB.";
    }
    
    // Check MIME type for security
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mime_type, $allowed_types)) {
        return "Only JPG, JPEG, PNG, and GIF images are allowed.";
    }
    
    // Double-check file extension for additional security
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
    
    if (!in_array($extension, $allowed_extensions)) {
        return "Invalid file extension. Only JPG, JPEG, PNG, and GIF files are allowed.";
    }
    
    return null; // No error - validation passed
}

/**
 * Validate Category
 * 
 * Ensures a valid category ID is selected for the product.
 * 
 * @param mixed $category_id The category ID to validate
 * @return string|null Error message if validation fails, null if successful
 */
function validateCategory($category_id) {
    // Check if category is selected
    if (empty($category_id)) {
        return "Category is required.";
    }
    
    // Validate that category ID is a positive integer
    if (!is_numeric($category_id) || intval($category_id) <= 0) {
        return "Please select a valid category.";
    }
    
    return null; // No error - validation passed
}

/**
 * Validate Sale Data
 * 
 * Comprehensive validation for sale records including date, product name,
 * quantity sold, and selling price. Returns an array of validation errors.
 * 
 * @param string $sale_date The date of the sale
 * @param string $product_name The name of the product sold
 * @param mixed $quantity_sold The quantity sold
 * @param mixed $selling_price The selling price per unit
 * @return array Array of validation errors, empty if all validations pass
 */
function validateSaleData($sale_date, $product_name, $quantity_sold, $selling_price) {
    $errors = [];
    
    // Validate sale date using the validateDate function
    $date_error = validateDate($sale_date);
    if ($date_error) {
        $errors['sale_date'] = $date_error;
    }
    
    // Validate product name using the validateProductName function
    $product_error = validateProductName($product_name);
    if ($product_error) {
        $errors['product_name'] = $product_error;
    }
    
    // Validate quantity sold using the validateQuantity function
    $quantity_error = validateQuantity($quantity_sold);
    if ($quantity_error) {
        $errors['quantity_sold'] = $quantity_error;
    }
    
    // Validate selling price using the validatePrice function
    $price_error = validatePrice($selling_price);
    if ($price_error) {
        $errors['selling_price'] = $price_error;
    }
    
    return $errors;
}

/**
 * Validate Purchase Data
 * 
 * Comprehensive validation for purchase records including date, product name,
 * quantity, price, and supplier. Returns an array of validation errors.
 * 
 * @param string $purchase_date The date of the purchase
 * @param string $product_name The name of the product purchased
 * @param mixed $quantity The quantity purchased
 * @param mixed $price The purchase price per unit
 * @param string $supplier The supplier name
 * @return array Array of validation errors, empty if all validations pass
 */
function validatePurchaseData($purchase_date, $product_name, $quantity, $price, $supplier) {
    $errors = [];
    
    // Validate purchase date using the validateDate function
    $date_error = validateDate($purchase_date);
    if ($date_error) {
        $errors['purchase_date'] = $date_error;
    }
    
    // Validate product name using the validateProductName function
    $product_error = validateProductName($product_name);
    if ($product_error) {
        $errors['product_name'] = $product_error;
    }
    
    // Validate quantity using the validateQuantity function
    $quantity_error = validateQuantity($quantity);
    if ($quantity_error) {
        $errors['quantity'] = $quantity_error;
    }
    
    // Validate price using the validatePrice function
    $price_error = validatePrice($price);
    if ($price_error) {
        $errors['price'] = $price_error;
    }
    
    // Validate supplier using the validateSupplier function
    $supplier_error = validateSupplier($supplier);
    if ($supplier_error) {
        $errors['supplier'] = $supplier_error;
    }
    
    return $errors;
}

/**
 * Validate Product Data
 * 
 * Comprehensive validation for product information including name, category,
 * prices, quantity, description, and image. Returns an array of validation errors.
 * 
 * @param string $name The product name
 * @param mixed $category_id The category ID
 * @param mixed $buying_price The buying price
 * @param mixed $price The selling price
 * @param mixed $quantity The product quantity
 * @param string $description The product description (optional)
 * @param array|null $image The uploaded image file (optional)
 * @return array Array of validation errors, empty if all validations pass
 */
function validateProductData($name, $category_id, $buying_price, $price, $quantity, $description = '', $image = null) {
    $errors = [];
    
    // Validate product name using the validateProductName function
    $name_error = validateProductName($name);
    if ($name_error) {
        $errors['name'] = $name_error;
    }
    
    // Validate category using the validateCategory function
    $category_error = validateCategory($category_id);
    if ($category_error) {
        $errors['category_id'] = $category_error;
    }
    
    // Validate buying price using the validatePrice function
    $buying_price_error = validatePrice($buying_price);
    if ($buying_price_error) {
        $errors['buying_price'] = $buying_price_error;
    }
    
    // Validate selling price using the validatePrice function
    $price_error = validatePrice($price);
    if ($price_error) {
        $errors['price'] = $price_error;
    }
    
    // Business logic validation: selling price must be higher than buying price
    if (is_numeric($buying_price) && is_numeric($price)) {
        if (floatval($price) <= floatval($buying_price)) {
            $errors['price'] = "Selling price must be higher than buying price.";
        }
    }
    
    // Validate quantity using the validateQuantity function
    $quantity_error = validateQuantity($quantity);
    if ($quantity_error) {
        $errors['quantity'] = $quantity_error;
    }
    
    // Validate description using the validateDescription function
    $description_error = validateDescription($description);
    if ($description_error) {
        $errors['description'] = $description_error;
    }
    
    // Validate image if provided
    if ($image) {
        $image_error = validateImage($image);
        if ($image_error) {
            $errors['image'] = $image_error;
        }
    }
    
    return $errors;
}

/**
 * Sanitize Input
 * 
 * Cleans and sanitizes user input to prevent XSS attacks and ensure
 * data safety. Removes leading/trailing whitespace and converts special
 * characters to HTML entities.
 * 
 * @param string $input The raw user input to sanitize
 * @return string The sanitized input string
 */
function sanitizeInput($input) {
    // Remove leading/trailing whitespace and convert special characters to HTML entities
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function displayValidationErrors($errors) {
    if (empty($errors)) {
        return;
    }
    
    echo "<div style='position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 25px; border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.3); z-index: 1000; text-align: center; max-width: 500px;'>";
    echo "<p style='color: #dc3545; font-weight: bold; font-size: 18px; margin-bottom: 15px;'>❌ Validation Errors</p>";
    
    foreach ($errors as $field => $error) {
        echo "<p style='color: #dc3545; margin: 5px 0;'><strong>" . ucfirst(str_replace('_', ' ', $field)) . ":</strong> $error</p>";
    }
    
    echo "<a href='" . $_SERVER['PHP_SELF'] . "' style='background-color: #dc3545; color: white; padding: 8px 16px; border-radius: 4px; text-decoration: none; margin-top: 15px; display: inline-block;'>OK</a>";
    echo "</div>";
}
?> 