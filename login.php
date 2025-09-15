<?php
/**
 * User Authentication and Login System
 * 
 * This file handles user authentication for the Sifa Varieties inventory system.
 * It validates user credentials, manages user sessions, and redirects users
 * to appropriate dashboards based on their role (owner or employee).
 * 
 * @author Sifa Varieties
 * @version 1.0
 * @uses php/connect.php for database connection
 * @uses php/logging.php for audit logging
 */

// Start session to manage user login state
session_start();

// Include necessary PHP files for functionality
include 'php/connect.php';
include 'php/logging.php';

// Initialize logger for audit trail
$logger = getLogger($conn);

// Initialize error message variable
$error = "";

// Handle form submission for user authentication
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get username and password from form submission
    $username = $_POST['username'];
    $password = $_POST['password'];

    // Prepare SQL statement to prevent SQL injection
    $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    // Check if user exists in database
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();

        // Validate password (employee approval no longer required)
        if (password_verify($password, $user['password_hash'])) {
            // Password is correct - set session variables
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];

            // Log successful login for audit trail
            $logger->logLogin($user['id'], $user['username'], true);

            // Redirect user to appropriate dashboard based on role
            if ($user['role'] === 'owner') {
                header("Location: dashboard.php");
            } elseif ($user['role'] === 'employee') {
                header("Location: employeesdashboard.php");
            }
            exit();
        } else {
            // Password is incorrect - log failed attempt
            $logger->logLogin(null, $username, false);
            $error = "❌ Invalid password.";
        }
    } else {
        // Username doesn't exist - log failed attempt
        $logger->logLogin(null, $username, false);
        $error = "❌ Invalid username.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Login - Sifa Varieties</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <style>
    /* Reset default browser styles */
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }
    
    /* Main body styling */
    body {
      font-family: Arial, sans-serif;
      background: #f0f2f5;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 20px;
    }
    
    /* Login container styling */
    .login-container {
      background: white;
      padding: 40px;
      border-radius: 10px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
      width: 100%;
      max-width: 400px;
    }
    
    /* Login title styling */
    .login-title {
      text-align: center;
      margin-bottom: 30px;
      color: #333;
      font-size: 24px;
      font-weight: bold;
    }
    
    /* Form field styling */
    .form-field {
      margin-bottom: 20px;
    }
    
    .form-field label {
      display: block;
      margin-bottom: 5px;
      color: #333;
      font-weight: 500;
    }
    
    .form-field input,
    .form-field select {
      width: 100%;
      padding: 12px;
      border: 1px solid #ddd;
      border-radius: 5px;
      font-size: 16px;
    }
    
    .form-field input:focus,
    .form-field select:focus {
      outline: none;
      border-color: #4CAF50;
    }
    
    .password-container {
      position: relative;
    }
    
    .password-container input {
      padding-right: 50px;
    }
    
    .password-toggle {
      position: absolute;
      right: 12px;
      top: 50%;
      transform: translateY(-50%);
      background: none;
      border: none;
      cursor: pointer;
      font-size: 18px;
      color: #666;
    }
    
    .login-button {
      width: 100%;
      padding: 12px;
      background: #e74c3c;
      color: white;
      border: none;
      border-radius: 5px;
      font-size: 16px;
      cursor: pointer;
      margin-top: 10px;
    }
    
    .login-button:hover {
      background: #c0392b;
    }
    
    .error-message {
      color: red;
      text-align: center;
      margin: 15px 0;
      padding: 10px;
      background: #ffe6e6;
      border-radius: 5px;
    }
    
    .register-link {
      text-align: center;
      margin-top: 20px;
      padding-top: 20px;
      border-top: 1px solid #eee;
    }
    
    .register-link a {
      color: #e74c3c;
      text-decoration: none;
    }
    
    .register-link a:hover {
      color: #c0392b;
      text-decoration: underline;
    }
  </style>
</head>
<body>
  <div class="login-container">
    <h1 class="login-title">Login</h1>
    
    <?php if ($error): ?>
      <div class="error-message"><?= $error ?></div>
    <?php endif; ?>
    
    <form method="POST" action="login.php">
      <div class="form-field">
        <label for="username">Username</label>
        <input type="text" id="username" name="username" placeholder="Enter username" required>
      </div>
      
      <div class="form-field">
        <label for="password">Password</label>
        <div class="password-container">
          <input type="password" id="password" name="password" placeholder="Enter password" required>
          <button type="button" class="password-toggle" onclick="togglePassword()">👁</button>
        </div>
      </div>
      
      <div class="form-field">
        <label for="role">Role</label>
        <select id="role" name="role" required>
          <option value="">Select role</option>
          <option value="employee">Employee</option>
          <option value="owner">Owner</option>
        </select>
      </div>
      
      <button type="submit" class="login-button">Login</button>
    </form>
    
    <div class="register-link">
      <p>Don't have an account? <a href="signup.php">Register here</a></p>
    </div>
  </div>

  <script>
    function togglePassword() {
      const passwordInput = document.getElementById("password");
      const toggleButton = document.querySelector(".password-toggle");
      
      if (passwordInput.type === "password") {
        passwordInput.type = "text";
        toggleButton.textContent = "🙈";
      } else {
        passwordInput.type = "password";
        toggleButton.textContent = "👁";
      }
    }
  </script>
</body>
</html>
