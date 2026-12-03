<?php
session_start();
// Database connection settings
define('DB_HOST', 'csdb.brockport.edu');
define('DB_USER', 'hchau1');
define('DB_PASSWORD', '_fal26_1');
define('DB_NAME', 'fal26_cis442_hchau1');
// Connect to MySQL and set UTF-8 encoding
$dbc = @mysqli_connect(DB_HOST, DB_USER, DB_PASSWORD, DB_NAME)
OR die('Connection error');
if (!$dbc) {
    die("Connection failed: " . mysqli_connect_error());
}
mysqli_set_charset($dbc, 'utf8');

// Set the response type to JSON for JavaScript
header('Content-Type: application/json');
// Get quote requests and mark orders within the last 1 days as current, otherwise past
$sql = "
    SELECT
        id,
        product_name,
        created_at,
        CASE
            WHEN created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)
            THEN 'current'
            ELSE 'past'
        END AS order_status
    FROM quote_requests
    ORDER BY created_at DESC
";
// Run the SQL query and store the result
$result = mysqli_query($dbc, $sql);
// Check if the query failed
//Used AI for this part
if (!$result) {
    // Set the response status to server error 
    http_response_code(server error);
    
    // Convert the error message into JSON format
    print json_encode([
        'success' => false,
        'message' => 'Unable to retrieve order information.'
    ]);
    //AI code done. 
    // Close the database connection
    mysqli_close($dbc);
    // Stop the script
    exit;
}
// Partition rows into current and past order arrays
$currentOrders = [];
$pastOrders = [];
while ($row = mysqli_fetch_assoc($result)) {
    // Store the order information in an array
    $order = [
        'id' => $row['id'],
        'product' => $row['product_name'],
        'orderDate' => $row['created_at'],
        'status' => $row['order_status']
    ];
    // Check if the order is current
    if ($row['order_status'] === 'current') {
        $currentOrders[] = $order;
    } else {
        // Add the order to the past orders list
        $pastOrders[] = $order;
    }
}
//AI code
// Convert the order lists into JSON and send them to JavaScript
print json_encode([
    'success' => true,
    'currentOrders' => $currentOrders,
    'pastOrders' => $pastOrders
]);
//AI code done. 
mysqli_free_result($result);
mysqli_close($dbc);
?>
