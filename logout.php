<?php
session_start();
include 'php/connect.php';
include 'php/logging.php';

// Initialize logger
$logger = getLogger($conn);

// Log logout if user was logged in
if (isset($_SESSION['user_id']) && isset($_SESSION['username'])) {
    $logger->logLogout($_SESSION['user_id'], $_SESSION['username']);
}

session_destroy();
header("Location: login.php");
exit();
