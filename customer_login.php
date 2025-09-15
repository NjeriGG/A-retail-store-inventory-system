<?php
session_start();

// Redirect if already logged in
if (isset($_SESSION['customer_id'])) {
    header("Location: customer_dashboard.php");
    exit();
}

include 'php/connect.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'login') {
            // Customer login
            $username = trim($_POST['username']);
            $password = $_POST['password'];
            
            if (empty($username) || empty($password)) {
                $error = "Please enter both username and password.";
            } else {
                $stmt = $conn->prepare("SELECT id, name, username, email, password FROM customers WHERE username = ?");
                $stmt->bind_param("s", $username);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows > 0) {
                    $customer = $result->fetch_assoc();
                    
                    // Check if password field exists and is not null
                    if (isset($customer['password']) && !empty($customer['password'])) {
                        // Verify password using password_verify
                        if (password_verify($password, $customer['password'])) {
                            $_SESSION['customer_id'] = $customer['id'];
                            $_SESSION['customer_name'] = $customer['name'];
                            $_SESSION['customer_username'] = $customer['username'];
                            $_SESSION['customer_email'] = $customer['email'];
                            
                            header("Location: customer_dashboard.php");
                            exit();
                        } else {
                            $error = "Invalid username or password. Please try again.";
                        }
                    } else {
                        // Fallback for customers with default password 'password'
                        if ($password === 'password') {
                            $_SESSION['customer_id'] = $customer['id'];
                            $_SESSION['customer_name'] = $customer['name'];
                            $_SESSION['customer_username'] = $customer['username'];
                            $_SESSION['customer_email'] = $customer['email'];
                            
                            header("Location: customer_dashboard.php");
                            exit();
                        } else {
                            $error = "Invalid username or password. Please try again.";
                        }
                    }
                } else {
                    $error = "Invalid username or password. Please try again or register.";
                }
            }
        } elseif ($_POST['action'] === 'register') {
            // Customer registration
            $name = trim($_POST['name']);
            $username = trim($_POST['username']);
            $password = $_POST['password'];
            $confirm_password = $_POST['confirm_password'];
            $email = trim($_POST['email']);
            $phone = trim($_POST['phone']);
            $address = trim($_POST['address']);
            
            if (empty($name) || empty($username) || empty($password) || empty($confirm_password) || empty($email) || empty($phone) || empty($address)) {
                $error = "Please fill in all fields.";
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = "Please enter a valid email address.";
            } elseif (strlen($username) < 3) {
                $error = "Username must be at least 3 characters long.";
            } elseif (strlen($password) < 6) {
                $error = "Password must be at least 6 characters long.";
            } elseif ($password !== $confirm_password) {
                $error = "Passwords do not match.";
            } else {
                // Check if username already exists
                $check_username = $conn->prepare("SELECT id FROM customers WHERE username = ?");
                $check_username->bind_param("s", $username);
                $check_username->execute();
                
                if ($check_username->get_result()->num_rows > 0) {
                    $error = "Username already taken. Please choose a different one.";
                } else {
                    // Check if email already exists
                    $check_email = $conn->prepare("SELECT id FROM customers WHERE email = ?");
                    $check_email->bind_param("s", $email);
                    $check_email->execute();
                    
                    if ($check_email->get_result()->num_rows > 0) {
                        $error = "An account with this email already exists. Please login instead.";
                    } else {
                        // Hash password
                        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                        
                        // Create new customer
                        $insert_stmt = $conn->prepare("INSERT INTO customers (name, username, password, email, phone, address) VALUES (?, ?, ?, ?, ?, ?)");
                        $insert_stmt->bind_param("ssssss", $name, $username, $hashed_password, $email, $phone, $address);
                        
                        if ($insert_stmt->execute()) {
                            $customer_id = $conn->insert_id;
                            $_SESSION['customer_id'] = $customer_id;
                            $_SESSION['customer_name'] = $name;
                            $_SESSION['customer_username'] = $username;
                            $_SESSION['customer_email'] = $email;
                            
                            $success = "Account created successfully! Welcome to Sifa Varieties.";
                            
                            // Redirect after a short delay
                            header("refresh:2;url=customer_dashboard.php");
                        } else {
                            $error = "Failed to create account. Please try again.";
                        }
                    }
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Login - Sifa Varieties</title>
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
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }

        .login-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.1);
            overflow: hidden;
            width: 100%;
            max-width: 900px;
            display: flex;
        }

        .login-side {
            flex: 1;
            padding: 3rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .welcome-side {
            flex: 1;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            padding: 3rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
        }

        .welcome-side h2 {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            font-weight: 700;
        }

        .welcome-side p {
            font-size: 1.1rem;
            opacity: 0.9;
            line-height: 1.6;
        }

        .logo {
            font-size: 3rem;
            margin-bottom: 2rem;
        }

        .form-container {
            margin-bottom: 2rem;
        }

        .form-container h2 {
            color: #2c3e50;
            margin-bottom: 1.5rem;
            text-align: center;
            font-size: 2rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #555;
            font-weight: 500;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e1e5e9;
            border-radius: 8px;
            font-size: 0.9rem;
            transition: border-color 0.3s ease;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #10b981;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }

        .btn {
            width: 100%;
            padding: 0.75rem;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s ease;
            font-size: 1rem;
            margin-bottom: 1rem;
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        .btn-primary {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
        }

        .btn-secondary {
            background: #95a5a6;
            color: white;
        }

        .form-toggle {
            text-align: center;
            margin-top: 1rem;
        }

        .form-toggle a {
            color: #10b981;
            text-decoration: none;
            font-weight: 500;
        }

        .form-toggle a:hover {
            text-decoration: underline;
        }

        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            border: 1px solid #f5c6cb;
        }

        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            border: 1px solid #c3e6cb;
        }

        .admin-link {
            text-align: center;
            margin-top: 2rem;
            padding-top: 1rem;
            border-top: 1px solid #e1e5e9;
        }

        .admin-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
        }

        .admin-link a:hover {
            text-decoration: underline;
        }

        .required {
            color: red;
            margin-left: 5px;
        }

        .error-message {
            color: #dc3545;
            font-size: 0.85em;
            margin-top: 5px;
            display: block;
        }

        .form-group input.error,
        .form-group textarea.error {
            border-color: #dc3545;
        }

        .form-group input.valid,
        .form-group textarea.valid {
            border-color: #28a745;
        }

        /* Password Toggle Styles */
        .password-container {
            position: relative;
            display: flex;
            align-items: center;
        }

        .password-container input[type="password"],
        .password-container input[type="text"] {
            padding-right: 40px;
            width: 100%;
        }

        .password-toggle {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            padding: 5px;
            color: #666;
            font-size: 16px;
            transition: color 0.3s ease;
            z-index: 10;
        }

        .password-toggle:hover {
            color: #10b981;
        }

        .password-toggle:focus {
            outline: none;
        }

        @media (max-width: 768px) {
            .login-container {
                flex-direction: column;
            }

            .welcome-side {
                order: -1;
                padding: 2rem;
            }

            .welcome-side h2 {
                font-size: 2rem;
            }

            .login-side {
                padding: 2rem;
            }

            body {
                padding: 1rem;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-side">
            <div class="form-container" id="login-form">
                <h2><i class="fas fa-sign-in-alt"></i> Customer Login</h2>
                
                <?php if (!empty($error)): ?>
                    <div class="error-message">
                        <i class="fas fa-exclamation-triangle"></i> <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($success)): ?>
                    <div class="success-message">
                        <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" id="login-form" onsubmit="return validateLoginForm()">
                    <input type="hidden" name="action" value="login">
                    
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" required>
                        <span class="error-message" id="usernameError"></span>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Password</label>
                        <div class="password-container">
                            <input type="password" id="password" name="password" required>
                            <button type="button" class="password-toggle" onclick="togglePassword('password')">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <span class="error-message" id="passwordError"></span>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </button>
                </form>
                
                <div class="form-toggle">
                    <p>Don't have an account? <a href="#" onclick="showRegister()">Register here</a></p>
                </div>
            </div>

            <div class="form-container" id="register-form" style="display: none;">
                <h2><i class="fas fa-user-plus"></i> Customer Registration</h2>
                
                <form method="POST" id="register-form-submit" onsubmit="return validateRegisterForm()">
                    <input type="hidden" name="action" value="register">
                    
                    <div class="form-group">
                        <label for="reg_name">Full Name <span class="required">*</span></label>
                        <input type="text" id="reg_name" name="name" required>
                        <span class="error-message" id="regNameError"></span>
                    </div>
                    
                    <div class="form-group">
                        <label for="reg_username">Username <span class="required">*</span></label>
                        <input type="text" id="reg_username" name="username" required>
                        <small style="color: #666; font-size: 0.8em;">Must be at least 3 characters long</small>
                        <span class="error-message" id="regUsernameError"></span>
                    </div>
                    
                    <div class="form-group">
                        <label for="reg_password">Password <span class="required">*</span></label>
                        <div class="password-container">
                            <input type="password" id="reg_password" name="password" required>
                            <button type="button" class="password-toggle" onclick="togglePassword('reg_password')">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <small style="color: #666; font-size: 0.8em;">Must be at least 6 characters long</small>
                        <span class="error-message" id="regPasswordError"></span>
                    </div>
                    
                    <div class="form-group">
                        <label for="reg_confirm_password">Confirm Password <span class="required">*</span></label>
                        <div class="password-container">
                            <input type="password" id="reg_confirm_password" name="confirm_password" required>
                            <button type="button" class="password-toggle" onclick="togglePassword('reg_confirm_password')">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <span class="error-message" id="regConfirmPasswordError"></span>
                    </div>
                    
                    <div class="form-group">
                        <label for="reg_email">Email Address <span class="required">*</span></label>
                        <input type="email" id="reg_email" name="email" required>
                        <span class="error-message" id="regEmailError"></span>
                    </div>
                    
                    <div class="form-group">
                        <label for="reg_phone">Phone Number <span class="required">*</span></label>
                        <input type="tel" id="reg_phone" name="phone" required>
                        <span class="error-message" id="regPhoneError"></span>
                    </div>
                    
                    <div class="form-group">
                        <label for="reg_address">Delivery Address <span class="required">*</span></label>
                        <textarea id="reg_address" name="address" required></textarea>
                        <span class="error-message" id="regAddressError"></span>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-user-plus"></i> Create Account
                    </button>
                </form>
                
                <div class="form-toggle">
                    <p>Already have an account? <a href="#" onclick="showLogin()">Login here</a></p>
                </div>
            </div>

            <div class="admin-link">
                <a href="login.php">
                    <i class="fas fa-user-shield"></i> Admin/Employee Login
                </a>
            </div>
        </div>

        <div class="welcome-side">
            <div class="logo">
                <i class="fas fa-store"></i>
            </div>
            <h2>Welcome to Sifa Varieties</h2>
            <p>
                Discover our amazing collection of quality products. 
                Browse, order, and enjoy seamless shopping experience with us.
            </p>
        </div>
    </div>

    <script>
        function showRegister() {
            document.getElementById('login-form').style.display = 'none';
            document.getElementById('register-form').style.display = 'block';
        }

        function showLogin() {
            document.getElementById('register-form').style.display = 'none';
            document.getElementById('login-form').style.display = 'block';
        }

        function validateLoginForm() {
            let username = document.getElementById('username').value;
            let password = document.getElementById('password').value;
            let usernameError = document.getElementById('usernameError');
            let passwordError = document.getElementById('passwordError');

            usernameError.textContent = ''; // Clear previous errors
            passwordError.textContent = '';

            if (username === '') {
                usernameError.textContent = 'Username is required.';
                return false;
            }
            if (password === '') {
                passwordError.textContent = 'Password is required.';
                return false;
            }
            return true;
        }

        function validateRegisterForm() {
            let regName = document.getElementById('reg_name').value;
            let regUsername = document.getElementById('reg_username').value;
            let regPassword = document.getElementById('reg_password').value;
            let regConfirmPassword = document.getElementById('reg_confirm_password').value;
            let regEmail = document.getElementById('reg_email').value;
            let regPhone = document.getElementById('reg_phone').value;
            let regAddress = document.getElementById('reg_address').value;
            let regNameError = document.getElementById('regNameError');
            let regUsernameError = document.getElementById('regUsernameError');
            let regPasswordError = document.getElementById('regPasswordError');
            let regConfirmPasswordError = document.getElementById('regConfirmPasswordError');
            let regEmailError = document.getElementById('regEmailError');
            let regPhoneError = document.getElementById('regPhoneError');
            let regAddressError = document.getElementById('regAddressError');

            regNameError.textContent = '';
            regUsernameError.textContent = '';
            regPasswordError.textContent = '';
            regConfirmPasswordError.textContent = '';
            regEmailError.textContent = '';
            regPhoneError.textContent = '';
            regAddressError.textContent = '';

            if (regName === '') {
                regNameError.textContent = 'Full Name is required.';
                return false;
            }
            if (regUsername === '') {
                regUsernameError.textContent = 'Username is required.';
                return false;
            }
            if (regPassword === '') {
                regPasswordError.textContent = 'Password is required.';
                return false;
            }
            if (regConfirmPassword === '') {
                regConfirmPasswordError.textContent = 'Confirm Password is required.';
                return false;
            }
            if (regPassword !== regConfirmPassword) {
                regConfirmPasswordError.textContent = 'Passwords do not match.';
                return false;
            }
            if (regEmail === '') {
                regEmailError.textContent = 'Email Address is required.';
                return false;
            }
            if (!isValidEmail(regEmail)) {
                regEmailError.textContent = 'Please enter a valid email address.';
                return false;
            }
            if (regPhone === '') {
                regPhoneError.textContent = 'Phone Number is required.';
                return false;
            }
            if (regAddress === '') {
                regAddressError.textContent = 'Delivery Address is required.';
                return false;
            }

            // Password strength validation (optional, can be more complex)
            if (regPassword.length < 6) {
                regPasswordError.textContent = 'Password must be at least 6 characters long.';
                return false;
            }

            return true;
        }

        function isValidEmail(email) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return emailRegex.test(email);
        }

        function togglePassword(inputId) {
            const input = document.getElementById(inputId);
            const icon = input.parentElement.querySelector('.password-toggle i');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
    </script>
</body>
</html> 