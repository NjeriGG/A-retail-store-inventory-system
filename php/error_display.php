<?php
/**
 * Error Display Helper Functions
 * 
 * This file provides utility functions for displaying user-friendly error messages,
 * warnings, and confirmations in a consistent, centered modal format across the
 * Sifa Varieties inventory system.
 * 
 * @author Sifa Varieties
 * @version 1.0
 */

/**
 * Display Centered Error Message
 * 
 * Shows a centered error message with optional OK button. Useful for displaying
 * validation errors, system errors, or other critical messages to users.
 * 
 * @param string $message The error message to display
 * @param string $type The type of message ('error' or 'warning')
 * @param bool $showOkButton Whether to show an OK button to dismiss the message
 */
function displayCenteredError($message, $type = 'error', $showOkButton = true) {
    // Set colors based on message type
    $bgColor = $type === 'error' ? '#dc3545' : '#ffc107';
    $textColor = $type === 'error' ? 'white' : 'black';
    
    // Create centered modal with error styling
    echo "<div style='position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 25px; border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.3); z-index: 1000; text-align: center; max-width: 400px;'>";
    echo "<p style='color: $bgColor; font-size: 16px; margin-bottom: 15px;'>$message</p>";
    
    // Show OK button if requested
    if ($showOkButton) {
        echo "<a href='" . $_SERVER['PHP_SELF'] . "' style='background-color: $bgColor; color: $textColor; padding: 8px 16px; border-radius: 4px; text-decoration: none;'>OK</a>";
    }
    echo "</div>";
}

/**
 * Display Centered Warning with Confirmation
 * 
 * Shows a centered warning message with details and optional confirmation form.
 * Useful for displaying warnings that require user confirmation before proceeding.
 * 
 * @param string $title The main warning title
 * @param array $details Array of detail messages to display
 * @param string $formAction HTML form action content (hidden inputs, etc.)
 * @param bool $showCancel Whether to show a cancel button
 */
function displayCenteredWarning($title, $details, $formAction = '', $showCancel = true) {
    // Create centered modal with warning styling
    echo "<div style='position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 25px; border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.3); z-index: 1000; text-align: center; max-width: 400px;'>";
    
    // Display warning title
    echo "<p style='color: #dc3545; font-weight: bold; font-size: 18px; margin-bottom: 15px;'>$title</p>";
    
    // Display each detail message
    foreach ($details as $detail) {
        echo "<p style='color: #dc3545; margin: 5px 0;'>$detail</p>";
    }
    
    // Show confirmation form if provided
    if ($formAction) {
        echo "<form method='POST' style='margin-top: 15px;'>";
        echo $formAction;
        echo "<button type='submit' style='background-color: #dc3545; color: white; padding: 8px 16px; border: none; border-radius: 4px; margin-right: 10px;'>Confirm</button>";
        
        // Show cancel button if requested
        if ($showCancel) {
            echo "<a href='" . $_SERVER['PHP_SELF'] . "' style='background-color: #6c757d; color: white; padding: 8px 16px; border: none; border-radius: 4px; text-decoration: none;'>Cancel</a>";
        }
        echo "</form>";
    }
    echo "</div>";
}

/**
 * Display Centered Low Margin Warning
 * 
 * Shows a centered warning message specifically for low margin scenarios.
 * Uses yellow warning colors and includes confirmation options.
 * 
 * @param string $title The main warning title
 * @param array $details Array of detail messages to display
 * @param string $formAction HTML form action content (hidden inputs, etc.)
 */
function displayCenteredLowMarginWarning($title, $details, $formAction = '') {
    // Create centered modal with low margin warning styling (yellow theme)
    echo "<div style='position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 25px; border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.3); z-index: 1000; text-align: center; max-width: 400px;'>";
    
    // Display warning title in yellow
    echo "<p style='color: #ffc107; font-weight: bold; font-size: 18px; margin-bottom: 15px;'>$title</p>";
    
    // Display each detail message in yellow
    foreach ($details as $detail) {
        echo "<p style='color: #ffc107; margin: 5px 0;'>$detail</p>";
    }
    
    // Show confirmation form if provided
    if ($formAction) {
        echo "<form method='POST' style='margin-top: 15px;'>";
        echo $formAction;
        echo "<button type='submit' style='background-color: #ffc107; color: black; padding: 8px 16px; border: none; border-radius: 4px; margin-right: 10px;'>Confirm</button>";
        echo "<a href='" . $_SERVER['PHP_SELF'] . "' style='background-color: #6c757d; color: white; padding: 8px 16px; border: none; border-radius: 4px; text-decoration: none;'>Cancel</a>";
        echo "</form>";
    }
    echo "</div>";
}
?> 