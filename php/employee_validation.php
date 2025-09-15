<?php
/**
 * Employee Validation and Management System
 * 
 * This file handles the approval, rejection, and removal of employee accounts
 * by system owners. It provides secure access control and database operations
 * for managing employee validation status.
 * 
 * @author Sifa Varieties
 * @version 1.0
 * @uses connect.php for database connection
 */

// Start session to access user authentication data
session_start();

// Include database connection
include 'connect.php';

// Security check: Only owners can approve/reject employees
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'owner') {
    header('Location: ../login.php');
    exit();
}

// Note: No schema changes here to avoid database compatibility issues

// Handle POST requests for employee management actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get and validate user ID and action from form submission
    $user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;
    $action = $_POST['action'] ?? '';

    // Validate that we have a valid user ID and action
    if ($user_id > 0 && in_array($action, ['approve', 'reject', 'remove'], true)) {
        
        if ($action === 'approve') {
            // Approve employee by setting validation status to 1
            $stmt = $conn->prepare("UPDATE users SET is_validated = 1 WHERE id = ? AND role = 'employee'");
            if ($stmt) {
                $stmt->bind_param('i', $user_id);
                $stmt->execute();
            } else {
                error_log('Approve prepare failed: ' . $conn->error);
            }
            
        } elseif ($action === 'reject') {
            // Reject employee by deleting unvalidated employee accounts
            $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'employee' AND (is_validated = 0 OR is_validated IS NULL)");
            if ($stmt) {
                $stmt->bind_param('i', $user_id);
                $stmt->execute();
            } else {
                error_log('Reject prepare failed: ' . $conn->error);
            }
            
        } else { // remove action
            // Remove employee by deleting the account regardless of validation status
            $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'employee'");
            if ($stmt) {
                $stmt->bind_param('i', $user_id);
                $stmt->execute();
            } else {
                error_log('Remove prepare failed: ' . $conn->error);
            }
        }
        
    } else {
        // Log invalid action attempts for security monitoring
        error_log('Invalid employee action or user_id: action=' . $action . ', user_id=' . $user_id);
    }
}

// Redirect back to the appropriate page after action completion
// Prefer the referring page if it's manage_employees.php, otherwise default to it
$redirect = isset($_SERVER['HTTP_REFERER']) && strpos($_SERVER['HTTP_REFERER'], 'manage_employees.php') !== false
    ? $_SERVER['HTTP_REFERER']
    : '../manage_employees.php';

header('Location: ' . $redirect);
exit();
?>


