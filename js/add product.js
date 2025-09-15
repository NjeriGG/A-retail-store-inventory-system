// Add Product Form Validation and Functionality

// Client-side validation functions
function validateProductName() {
    const name = document.getElementById('name');
    const errorElement = document.getElementById('nameError');
    const value = name.value.trim();
    
    if (!value) {
        showError(name, errorElement, 'Product name is required.');
        return false;
    }
    
    if (value.length < 3) {
        showError(name, errorElement, 'Product name must be at least 3 characters long.');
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
    
    // Check if the name is just numbers (e.g., "456", "123")
    if (/^\d+$/.test(value)) {
        showError(name, errorElement, 'Product name cannot be just numbers. Please provide a meaningful product name. Examples: "Cotton T-Shirt", "Leather Wallet", "Stainless Steel Water Bottle"');
        return false;
    }
    
    // Check if the name contains at least 2 letters (to ensure it's meaningful)
    const letterCount = (value.match(/[a-zA-Z]/g) || []).length;
    if (letterCount < 2) {
        showError(name, errorElement, 'Product name must contain at least 2 letters to be meaningful.');
        return false;
    }
    
    // Check if the name is too generic (just common words)
    const genericWords = ['item', 'product', 'goods', 'stuff', 'thing', 'object', 'new', 'temp', 'test', 'sample', 'demo', 'example'];
    const nameLower = value.toLowerCase();
    if (genericWords.includes(nameLower)) {
        showError(name, errorElement, 'Product name is too generic. Please be more specific (e.g., "Cotton T-Shirt" instead of "Item")');
        return false;
    }
    
    // Check if the name is not just punctuation or symbols
    if (/^[\s\-_\.]+$/.test(value)) {
        showError(name, errorElement, 'Product name cannot be just punctuation or symbols.');
        return false;
    }
    
    // Check for common meaningless patterns
    const meaninglessPatterns = [
        /^\d{1,3}$/,           // 1-3 digit numbers
        /^[a-zA-Z]{1}$/,       // Single letter
        /^[a-zA-Z]{1}\d+$/,    // Single letter followed by numbers
        /^\d+[a-zA-Z]{1}$/,    // Numbers followed by single letter
        /^test$/i,              // Test names
        /^sample$/i,            // Sample names
        /^demo$/i,              // Demo names
        /^example$/i,           // Example names
        /^temp$/i,              // Temporary names
        /^new$/i,               // Generic "new" names
        /^item$/i,              // Generic "item" names
        /^product$/i,           // Generic "product" names
        /^goods$/i,             // Generic "goods" names
        /^stuff$/i,             // Generic "stuff" names
        /^thing$/i,             // Generic "thing" names
        /^object$/i,            // Generic "object" names
        /^[a-zA-Z]{1,2}$/,     // Very short names (1-2 letters)
        /^\d{1,2}[a-zA-Z]{1,2}$/, // Very short alphanumeric combinations
        /^[a-zA-Z]{1,2}\d{1,2}$/, // Very short alphanumeric combinations
    ];
    
    for (const pattern of meaninglessPatterns) {
        if (pattern.test(value)) {
            showError(name, errorElement, 'Product name appears to be meaningless. Please provide a real product name. Good examples: "Cotton T-Shirt", "Leather Wallet", "Stainless Steel Water Bottle"');
            return false;
        }
    }
    
    // Suggest better naming if the name is very short
    if (value.length < 5) {
        showError(name, errorElement, 'Product name is too short. Consider using a more descriptive name (e.g., "Cotton T-Shirt" instead of "Shirt")');
        return false;
    }
    
    // Check if the name could be improved
    if (value.length < 8 && !value.includes(' ') && !value.includes('-')) {
        // Show a warning but don't block submission
        const successElement = document.getElementById('nameSuccess');
        if (successElement) {
            successElement.textContent = '✓ Valid, but consider adding more detail (e.g., material, type, brand)';
            successElement.style.color = '#ffc107';
        }
    } else {
        const successElement = document.getElementById('nameSuccess');
        if (successElement) {
            successElement.textContent = '✓ Excellent product name!';
            successElement.style.color = '#28a745';
        }
    }
    
    showSuccess(name, errorElement);
    return true;
}

function validateCategory() {
    const category = document.getElementById('category_id');
    const errorElement = document.getElementById('categoryError');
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
    const buyingPrice = document.getElementById('buying_price');
    const errorElement = document.getElementById('buyingPriceError');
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
    
    // Check if buying price is lower than selling price
    const sellingPrice = parseFloat(document.getElementById('price').value);
    if (!isNaN(sellingPrice) && value >= sellingPrice) {
        showError(buyingPrice, errorElement, 'Buying price must be lower than selling price.');
        return false;
    }
    
    showSuccess(buyingPrice, errorElement);
    return true;
}

function validatePrice() {
    const price = document.getElementById('price');
    const errorElement = document.getElementById('priceError');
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
    const buyingPrice = parseFloat(document.getElementById('buying_price').value);
    if (!isNaN(buyingPrice) && value <= buyingPrice) {
        showError(price, errorElement, 'Selling price must be higher than buying price.');
        return false;
    }
    
    showSuccess(price, errorElement);
    return true;
}

function validateQuantity() {
    const quantity = document.getElementById('quantity');
    const errorElement = document.getElementById('quantityError');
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

function validateDescription() {
    const description = document.getElementById('description');
    const errorElement = document.getElementById('descriptionError');
    const value = description.value.trim();
    
    if (value.length > 500) {
        showError(description, errorElement, 'Description cannot exceed 500 characters.');
        return false;
    }
    
    showSuccess(description, errorElement);
    return true;
}

function validateImage() {
    const image = document.getElementById('image');
    const errorElement = document.getElementById('imageError');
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
    }
}

function showSuccess(element, errorElement) {
    element.classList.remove('error');
    element.classList.add('valid');
    if (errorElement) {
        errorElement.textContent = '';
    }
    
    // Show success message for product name
    if (element.id === 'name') {
        const successElement = document.getElementById('nameSuccess');
        if (successElement) {
            successElement.textContent = '✓ Valid product name';
        }
    }
}

function validateAddProductForm() {
    const isNameValid = validateProductName();
    const isCategoryValid = validateCategory();
    const isBuyingPriceValid = validateBuyingPrice();
    const isPriceValid = validatePrice();
    const isQuantityValid = validateQuantity();
    const isDescriptionValid = validateDescription();
    const isImageValid = validateImage();
    
    return isNameValid && isCategoryValid && isBuyingPriceValid && isPriceValid && isQuantityValid && isDescriptionValid && isImageValid;
}

// Add event listeners for real-time validation
document.addEventListener('DOMContentLoaded', function() {
    const nameField = document.getElementById('name');
    const categoryField = document.getElementById('category_id');
    const buyingPriceField = document.getElementById('buying_price');
    const priceField = document.getElementById('price');
    const quantityField = document.getElementById('quantity');
    const descriptionField = document.getElementById('description');
    const imageField = document.getElementById('image');
    
    if (nameField) {
        nameField.addEventListener('blur', validateProductName);
        nameField.addEventListener('input', updateNameCounter);
        updateNameCounter(); // Initialize counter
    }
    if (categoryField) categoryField.addEventListener('change', validateCategory);
    if (buyingPriceField) buyingPriceField.addEventListener('blur', validateBuyingPrice);
    if (priceField) priceField.addEventListener('blur', validatePrice);
    if (quantityField) quantityField.addEventListener('blur', validateQuantity);
    if (descriptionField) descriptionField.addEventListener('blur', validateDescription);
    if (imageField) imageField.addEventListener('change', validateImage);
    
    // Cross-validation between buying price and selling price
    if (buyingPriceField && priceField) {
        buyingPriceField.addEventListener('input', function() {
            if (priceField.value) validatePrice();
        });
        priceField.addEventListener('input', function() {
            if (buyingPriceField.value) validatePrice();
        });
    }
});

// Function to update character counter for product name
function updateNameCounter() {
    const nameField = document.getElementById('name');
    const counterElement = document.getElementById('nameCounter');
    
    if (nameField && counterElement) {
        const currentLength = nameField.value.length;
        const maxLength = 100;
        counterElement.textContent = `${currentLength}/${maxLength}`;
        
        // Change color based on length
        if (currentLength < 3) {
            counterElement.style.color = '#dc3545';
        } else if (currentLength < 5) {
            counterElement.style.color = '#ffc107';
        } else {
            counterElement.style.color = '#28a745';
        }
    }
}
