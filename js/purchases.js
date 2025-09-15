// Purchases Form Validation and Functionality

// Function to calculate total amount
function calculateTotalAmount() {
    const quantity = document.getElementById('quantity').value;
    const price = document.getElementById('price').value;
    const totalAmountField = document.getElementById('totalAmount');
    const totalAmountHidden = document.getElementById('totalAmountHidden');
    
    if (quantity && price && !isNaN(quantity) && !isNaN(price)) {
        const total = parseFloat(quantity) * parseFloat(price);
        totalAmountField.value = 'KES ' + total.toFixed(2);
        totalAmountHidden.value = total; // Set hidden input value
    } else {
        totalAmountField.value = '';
        totalAmountHidden.value = ''; // Clear hidden input value
    }
}

// Client-side validation functions
function validatePurchaseDate() {
    const purchaseDate = document.getElementById('purchase_date');
    const errorElement = document.getElementById('purchaseDateError');
    const value = purchaseDate.value;
    
    if (!value) {
        showError(purchaseDate, errorElement, 'Purchase date is required.');
        return false;
    }
    
    const selectedDate = new Date(value);
    const today = new Date();
    
    // Reset time to start of day for both dates to compare only the date part
    selectedDate.setHours(0, 0, 0, 0);
    today.setHours(0, 0, 0, 0);
    
    // Allow today's date and past dates, but not future dates
    if (selectedDate > today) {
        showError(purchaseDate, errorElement, 'Date cannot be in the future.');
        return false;
    }
    
    showSuccess(purchaseDate, errorElement);
    return true;
}

function validateProductName() {
    const productName = document.getElementById('product_name');
    const errorElement = document.getElementById('productNameError');
    const value = productName.value.trim();
    
    if (!value) {
        showError(productName, errorElement, 'Product name is required.');
        return false;
    }
    
    if (value.length < 2) {
        showError(productName, errorElement, 'Product name must be at least 2 characters long.');
        return false;
    }
    
    if (value.length > 100) {
        showError(productName, errorElement, 'Product name cannot exceed 100 characters.');
        return false;
    }
    
    if (!/^[a-zA-Z0-9\s\-_\.]+$/.test(value)) {
        showError(productName, errorElement, 'Product name can only contain letters, numbers, spaces, hyphens, underscores, and periods.');
        return false;
    }
    
    showSuccess(productName, errorElement);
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
    
    if (value < 1) {
        showError(quantity, errorElement, 'Quantity must be at least 1.');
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
    const price = document.getElementById('price');
    const errorElement = document.getElementById('priceError');
    const value = parseFloat(price.value);
    
    if (!price.value || isNaN(value)) {
        showError(price, errorElement, 'Price must be a valid number.');
        return false;
    }
    
    if (value < 0) {
        showError(price, errorElement, 'Price cannot be negative.');
        return false;
    }
    
    if (value > 999999.99) {
        showError(price, errorElement, 'Price cannot exceed KES 999,999.99.');
        return false;
    }
    
    showSuccess(price, errorElement);
    return true;
}

function validateSupplier() {
    const supplier = document.getElementById('supplier');
    const errorElement = document.getElementById('supplierError');
    const value = supplier.value.trim();
    
    // Supplier is optional, so if empty, it's valid
    if (!value) {
        showSuccess(supplier, errorElement);
        return true;
    }
    
    if (value.length < 2) {
        showError(supplier, errorElement, 'Supplier name must be at least 2 characters long.');
        return false;
    }
    
    if (value.length > 100) {
        showError(supplier, errorElement, 'Supplier name cannot exceed 100 characters.');
        return false;
    }
    
    if (!/^[a-zA-Z0-9\s\-_\.&]+$/.test(value)) {
        showError(supplier, errorElement, 'Supplier name can only contain letters, numbers, spaces, hyphens, underscores, periods, and ampersands.');
        return false;
    }
    
    showSuccess(supplier, errorElement);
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
}

function validatePurchaseForm() {
    const isDateValid = validatePurchaseDate();
    const isProductValid = validateProductName();
    const isQuantityValid = validateQuantity();
    const isPriceValid = validatePrice();
    const isSupplierValid = validateSupplier();
    
    return isDateValid && isProductValid && isQuantityValid && isPriceValid && isSupplierValid;
}

// Add event listeners for real-time validation and total calculation
document.addEventListener('DOMContentLoaded', function() {
    const quantityField = document.getElementById('quantity');
    const priceField = document.getElementById('price');
    
    if (quantityField) {
        quantityField.addEventListener('input', calculateTotalAmount);
        quantityField.addEventListener('blur', validateQuantity);
    }
    
    if (priceField) {
        priceField.addEventListener('input', calculateTotalAmount);
        priceField.addEventListener('blur', validatePrice);
    }
    
    // Add other validation event listeners
    const purchaseDateField = document.getElementById('purchase_date');
    const productNameField = document.getElementById('product_name');
    const supplierField = document.getElementById('supplier');
    
    if (purchaseDateField) purchaseDateField.addEventListener('blur', validatePurchaseDate);
    if (productNameField) productNameField.addEventListener('blur', validateProductName);
    if (supplierField) supplierField.addEventListener('blur', validateSupplier);
});
