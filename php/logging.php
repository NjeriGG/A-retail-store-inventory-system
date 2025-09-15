<?php
/**
 * Activity Logging System for Sifa Varieties Inventory Management
 * 
 * This file provides comprehensive logging functionality for tracking user activities,
 * system events, and business operations. It creates an audit trail for security,
 * compliance, and debugging purposes.
 * 
 * @author Sifa Varieties
 * @version 1.0
 * @uses mysqli for database operations
 */

/**
 * ActivityLogger Class
 * 
 * Handles all logging operations including user activities, system events,
 * and business transactions. Provides methods for different types of logging
 * with automatic timestamp and user tracking.
 */
class ActivityLogger {
    /** @var mysqli Database connection object */
    private $conn;
    
    /**
     * Constructor
     * 
     * @param mysqli $conn Database connection object
     */
    public function __construct($conn) {
        $this->conn = $conn;
    }
    
    /**
     * Log User Activity
     * 
     * General logging method for recording any user action or system event.
     * Automatically handles user ID detection, timestamp generation, and
     * database insertion with proper error handling.
     * 
     * @param string $action The action performed (e.g., 'login', 'add_product', 'record_sale')
     * @param string $description Detailed description of the action
     * @param array $details Additional details as associative array (optional)
     * @param int|null $user_id User ID who performed the action (optional, auto-detected if null)
     */
    public function log($action, $description, $details = [], $user_id = null) {
        // Get user ID from session if not provided
        if ($user_id === null && isset($_SESSION['user_id'])) {
            $user_id = $_SESSION['user_id'];
        }
        
        // Get current timestamp in Africa/Nairobi timezone
        $timestamp = (new DateTime('now', new DateTimeZone('Africa/Nairobi')))->format('Y-m-d H:i:s');
        
        // Convert details array to JSON for storage
        $details_json = !empty($details) ? json_encode($details) : null;
        
        try {
            // Check if user_agent column exists in the database table
            $check_column = $this->conn->query("SHOW COLUMNS FROM activity_logs LIKE 'user_agent'");
            $has_user_agent = $check_column->num_rows > 0;
            
            if ($has_user_agent) {
                // Use the full table structure with user_agent column
                $columns = ['user_id', 'action', 'description', 'details', 'user_agent', 'timestamp'];
                $placeholders = ['?', '?', '?', '?', '?', '?'];
                $bind_types = "isssss";
                $user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
                $bind_values = [$user_id, $action, $description, $details_json, $user_agent, $timestamp];
            } else {
                // Use the simplified table structure without user_agent column
                $columns = ['user_id', 'action', 'description', 'details', 'timestamp'];
                $placeholders = ['?', '?', '?', '?', '?'];
                $bind_types = "issss";
                $bind_values = [$user_id, $action, $description, $details_json, $timestamp];
            }
            
            // Prepare and execute the insert query with dynamic column handling
            $sql = "INSERT INTO activity_logs (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $placeholders) . ")";
            $stmt = $this->conn->prepare($sql);
            
            if ($stmt) {
                $stmt->bind_param($bind_types, ...$bind_values);
                $result = $stmt->execute();
                
                if (!$result) {
                    error_log("Failed to log activity: " . $stmt->error);
                }
                
                $stmt->close();
            } else {
                error_log("Failed to prepare log statement: " . $this->conn->error);
            }
        } catch (Exception $e) {
            error_log("Logging error: " . $e->getMessage());
        }
    }
    
    /**
     * Log User Login
     * 
     * Records successful and failed login attempts with detailed information.
     * 
     * @param int|null $user_id User ID if login successful, null if failed
     * @param string $username Username used in login attempt
     * @param bool $success Whether the login was successful
     */
    public function logLogin($user_id, $username, $success = true) {
        $action = $success ? 'login_success' : 'login_failed';
        $description = $success ? 
            "User '$username' logged in successfully" : 
            "Failed login attempt for username '$username'";
        
        $this->log($action, $description, [
            'username' => $username,
            'success' => $success
        ], $user_id);
    }
    
    /**
     * Log User Logout
     * 
     * Records when users log out of the system.
     * 
     * @param int $user_id User ID who logged out
     * @param string $username Username of the user who logged out
     */
    public function logLogout($user_id, $username) {
        $this->log('logout', "User '$username' logged out", [
            'username' => $username
        ], $user_id);
    }
    
    /**
     * Log Product Addition
     * 
     * Records when new products are added to the inventory.
     * 
     * @param int $product_id The ID of the newly added product
     * @param string $product_name The name of the product
     * @param int $quantity The initial quantity added
     * @param float $price The selling price of the product
     */
    public function logProductAdded($product_id, $product_name, $quantity, $price) {
        $this->log('add_product', "Product '$product_name' added to inventory", [
            'product_id' => $product_id,
            'product_name' => $product_name,
            'quantity' => $quantity,
            'price' => $price
        ]);
    }
    
    /**
     * Log Product Update
     * 
     * Records when existing products are modified in the inventory.
     * 
     * @param int $product_id The ID of the product being updated
     * @param string $product_name The name of the product
     * @param array $changes Associative array of changes made
     */
    public function logProductUpdated($product_id, $product_name, $changes) {
        $this->log('update_product', "Product '$product_name' updated", [
            'product_id' => $product_id,
            'product_name' => $product_name,
            'changes' => $changes
        ]);
    }
    
    /**
     * Log Product Deletion
     * 
     * Records when products are removed from the inventory.
     * 
     * @param int $product_id The ID of the product being deleted
     * @param string $product_name The name of the product
     */
    public function logProductDeleted($product_id, $product_name) {
        $this->log('delete_product', "Product '$product_name' deleted from inventory", [
            'product_id' => $product_id,
            'product_name' => $product_name
        ]);
    }
    
    /**
     * Log Sale Recording
     * 
     * Records when a sale transaction is completed.
     * 
     * @param int $sale_id The ID of the sale record
     * @param string $product_name The name of the product sold
     * @param int $quantity The quantity sold
     * @param float $selling_price The selling price per unit
     * @param float $total_amount The total amount of the sale
     */
    public function logSaleRecorded($sale_id, $product_name, $quantity, $selling_price, $total_amount) {
        $this->log('record_sale', "Sale recorded for product '$product_name'", [
            'sale_id' => $sale_id,
            'product_name' => $product_name,
            'quantity' => $quantity,
            'selling_price' => $selling_price,
            'total_amount' => $total_amount
        ]);
    }
    
    /**
     * Log Purchase Recording
     * 
     * Records when a purchase transaction is completed.
     * 
     * @param int $purchase_id The ID of the purchase record
     * @param string $product_name The name of the product purchased
     * @param int $quantity The quantity purchased
     * @param float $price The purchase price per unit
     * @param float $total_amount The total amount of the purchase
     */
    public function logPurchaseRecorded($purchase_id, $product_name, $quantity, $price, $total_amount) {
        $this->log('record_purchase', "Purchase recorded for product '$product_name'", [
            'purchase_id' => $purchase_id,
            'product_name' => $product_name,
            'quantity' => $quantity,
            'price' => $price,
            'total_amount' => $total_amount
        ]);
    }
    
    /**
     * Log Low Stock Warning
     * 
     * Records when a product's stock level falls below a critical threshold.
     * 
     * @param string $product_name The name of the product
     * @param int $current_quantity The current quantity in stock
     */
    public function logLowStockWarning($product_name, $current_quantity) {
        $this->log('low_stock_warning', "Low stock warning for product '$product_name'", [
            'product_name' => $product_name,
            'current_quantity' => $current_quantity
        ]);
    }
    
    /**
     * Log Loss Sale
     * 
     * Records when a product is sold at a loss (selling price lower than cost price).
     * 
     * @param string $product_name The name of the product
     * @param float $cost_price The cost price of the product
     * @param float $selling_price The selling price of the product
     * @param float $loss_amount The amount of loss
     */
    public function logLossSale($product_name, $cost_price, $selling_price, $loss_amount) {
        $this->log('loss_sale', "Loss sale recorded for product '$product_name'", [
            'product_name' => $product_name,
            'cost_price' => $cost_price,
            'selling_price' => $selling_price,
            'loss_amount' => $loss_amount
        ]);
    }
    
    /**
     * Log System Error
     * 
     * Records any unexpected errors or exceptions that occur during system operation.
     * 
     * @param string $error_message The error message
     * @param array $error_details Additional details about the error (optional)
     */
    public function logError($error_message, $error_details = []) {
        $this->log('system_error', $error_message, $error_details);
    }
    
    /**
     * Log Critical System Event
     * 
     * Records critical events that might indicate a system failure or security breach.
     * 
     * @param string $message The event message
     * @param array $details Additional details about the event (optional)
     */
    public function logCritical($message, $details = []) {
        $this->log('critical_event', $message, $details);
    }
    

    
    /**
     * Get Logs with Filters
     * 
     * Retrieves activity logs from the database based on various filters.
     * 
     * @param array $filters Associative array of filters (e.g., ['user_id' => 1, 'action' => 'login'])
     * @param int $limit Number of logs to return (default: 100)
     * @param int $offset Starting offset for pagination (default: 0)
     * @return array Array of log records
     */
    public function getLogs($filters = [], $limit = 100, $offset = 0) {
        $where_conditions = [];
        $params = [];
        $types = '';
        
        // Build where conditions based on filters
        if (!empty($filters['user_id'])) {
            $where_conditions[] = "user_id = ?";
            $params[] = $filters['user_id'];
            $types .= 'i';
        }
        
        if (!empty($filters['action'])) {
            $where_conditions[] = "action = ?";
            $params[] = $filters['action'];
            $types .= 's';
        }
        

        
        if (!empty($filters['date_from'])) {
            $where_conditions[] = "timestamp >= ?";
            $params[] = $filters['date_from'];
            $types .= 's';
        }
        
        if (!empty($filters['date_to'])) {
            $where_conditions[] = "timestamp <= ?";
            $params[] = $filters['date_to'];
            $types .= 's';
        }
        
        // Build the query
        $sql = "
            SELECT al.*, u.username 
            FROM activity_logs al 
            LEFT JOIN users u ON al.user_id = u.id
        ";
        
        if (!empty($where_conditions)) {
            $sql .= " WHERE " . implode(" AND ", $where_conditions);
        }
        
        $sql .= " ORDER BY timestamp DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        $types .= 'ii';
        
        // Prepare and execute the query
        $stmt = $this->conn->prepare($sql);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        $logs = $result->fetch_all(MYSQLI_ASSOC);
        
        $stmt->close();
        
        return $logs;
    }
    
    /**
     * Get Log Statistics
     * 
     * Retrieves summary statistics about the logged activities.
     * 
     * @param array $filters Associative array of filters (e.g., ['date_from' => '2023-01-01'])
     * @return array Associative array with total logs, unique users, and unique actions
     */
    public function getLogStats($filters = []) {
        $where_conditions = [];
        $params = [];
        $types = '';
        
        // Build where conditions based on filters
        if (!empty($filters['date_from'])) {
            $where_conditions[] = "timestamp >= ?";
            $params[] = $filters['date_from'];
            $types .= 's';
        }
        
        if (!empty($filters['date_to'])) {
            $where_conditions[] = "timestamp <= ?";
            $params[] = $filters['date_to'];
            $types .= 's';
        }
        
        // Build the query
        $sql = "
            SELECT 
                COUNT(*) as total_logs,
                COUNT(DISTINCT user_id) as unique_users,
                COUNT(DISTINCT action) as unique_actions
            FROM activity_logs
        ";
        
        if (!empty($where_conditions)) {
            $sql .= " WHERE " . implode(" AND ", $where_conditions);
        }
        
        // Prepare and execute the query
        $stmt = $this->conn->prepare($sql);
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        $stats = $result->fetch_assoc();
        
        $stmt->close();
        
        return $stats;
    }
    
    /**
     * Clean Old Logs
     * 
     * Deletes activity logs older than a specified number of days.
     * 
     * @param int $days_to_keep Number of days to keep logs (default: 90)
     * @return int Number of logs deleted
     */
    public function cleanOldLogs($days_to_keep = 90) {
        $cutoff_date = (new DateTime('now', new DateTimeZone('Africa/Nairobi')))->modify("-$days_to_keep days")->format('Y-m-d H:i:s');
        
        $stmt = $this->conn->prepare("DELETE FROM activity_logs WHERE timestamp < ?");
        $stmt->bind_param("s", $cutoff_date);
        $result = $stmt->execute();
        $deleted_count = $stmt->affected_rows;
        $stmt->close();
        
        return $deleted_count;
    }
}

// Initialize logger instance
function getLogger($conn) {
    static $logger = null;
    if ($logger === null) {
        $logger = new ActivityLogger($conn);
    }
    return $logger;
}
?> 