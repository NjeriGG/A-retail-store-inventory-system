<?php
session_start();

// Clear customer session
unset($_SESSION['customer_id']);
unset($_SESSION['customer_name']);
unset($_SESSION['customer_username']);
unset($_SESSION['customer_email']);

// Clear cart session
unset($_SESSION['cart_session_id']);

// Redirect to customer login
header("Location: customer_login.php");
exit();
?> 