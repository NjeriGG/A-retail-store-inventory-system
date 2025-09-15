<?php
include 'php/connect.php';

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $phone_number = trim($_POST['phone_number']);
    $gender = $_POST['gender'];
    $address = trim($_POST['address']);
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $role = $_POST['role'];
    
    if (!empty($username) && !empty($email) && !empty($password) && in_array($role, ['owner', 'employee'])) {
        
        // Check if username already exists
        $check = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $check->bind_param("s", $username);
        $check->execute();
        $checkResult = $check->get_result();

        if ($checkResult->num_rows > 0) {
            $message = "❌ Username already exists.";
        } else {
           $password_hash = password_hash($password, PASSWORD_DEFAULT);
           $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, phone_number, gender, address, username, email, password_hash, role) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
           $stmt->bind_param("sssssssss", $first_name, $last_name, $phone_number, $gender, $address, $username, $email, $password_hash, $role);

            if ($stmt->execute()) {
                header("Location: login.php?signup=success");
                exit();
            } else {
                $message = "Something went wrong.";
            }
        }
    } else {
        $message = "Please fill in all fields correctly.";
    }
}
?>

<!DOCTYPE html><html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Sign Up | Sifa Varieties</title>
    <link rel="stylesheet" href="css/signup.css?v=<?= time() ?>">
</head>
<body>
<div class="auth-container">
    <h2>Register New User</h2>
    <?php if (!empty($message)) echo "<p class='error'>$message</p>"; ?>
    <form method="POST" action="signup.php">
        <div class="form-row">
            <div class="form-group">
                <label for="first_name">First Name <span class="required">*</span></label>
                <input type="text" id="first_name" name="first_name" placeholder="Enter first name" required>
            </div>
            <div class="form-group">
                <label for="last_name">Last Name <span class="required">*</span></label>
                <input type="text" id="last_name" name="last_name" placeholder="Enter last name" required>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label for="phone_number">Phone Number</label>
                <input type="tel" id="phone_number" name="phone_number" placeholder="Enter phone number">
            </div>
            <div class="form-group">
                <label for="gender">Gender <span class="required">*</span></label>
                <select id="gender" name="gender" required>
                    <option value="">Select Gender</option>
                    <option value="Male">Male</option>
                    <option value="Female">Female</option>
                    <option value="Other">Other</option>
                </select>
            </div>
        </div>
        
        <div class="form-group">
            <label for="address">Address</label>
            <textarea id="address" name="address" class="address-field" placeholder="Enter your full address (optional)"></textarea>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label for="username">Username <span class="required">*</span></label>
                <input type="text" id="username" name="username" placeholder="Choose a username" required>
            </div>
            <div class="form-group">
                <label for="email">Email <span class="required">*</span></label>
                <input type="email" id="email" name="email" placeholder="Enter your email" required>
            </div>
        </div>
        
        <div class="form-group">
            <label for="password">Password <span class="required">*</span></label>
            <div class="password-wrapper">
                <input type="password" id="password" name="password" placeholder="Enter password" required>
                <span class="toggle-password" onclick="togglePassword()">👁</span>
            </div>
        </div>
        
        <div class="form-group">
            <label for="role">Role <span class="required">*</span></label>
            <select id="role" name="role" required>
                <option value="">Select Role</option>
                <option value="employee">Employee</option>
                <option value="owner">Owner</option>
            </select>
        </div>
        
        <button type="submit">Sign Up</button>
    </form>
    <p>Already have an account? <a href="login.php">Back to Login</a></p>
    
    <script>
        function togglePassword() {
            const passwordInput = document.getElementById("password");
            const toggleIcon = document.querySelector(".toggle-password");

            if (passwordInput.type === "password") {
                passwordInput.type = "text";
                toggleIcon.textContent = "🙈";
            } else {
                passwordInput.type = "password";
                toggleIcon.textContent = "👁";
            }
        }
    </script>
</div>
</body>
</html>
  
