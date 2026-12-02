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
// Return JSON for client-side JavaScript consumption
header('Content-Type: application/json');
// Query quote requests and classify orders within 30 days as 'current'
$sql = "
    SELECT
        id,
        product_name,
        created_at,
        CASE
            WHEN created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            THEN 'current'
            ELSE 'past'
        END AS order_status
    FROM quote_requests
    ORDER BY created_at DESC
";
$result = mysqli_query($dbc, $sql);
// Handle query failure with a 500 JSON response
if (!$result) {
    http_response_code(500);
    print json_encode([
        'success' => false,
        'message' => 'Unable to retrieve order information.'
    ]);
    mysqli_close($dbc);
    exit;
}
// Partition rows into current and past order arrays
$currentOrders = [];
$pastOrders = [];
while ($row = mysqli_fetch_assoc($result)) {
    $order = [
        'id' => $row['id'],
        'product' => $row['product_name'],
        'orderDate' => $row['created_at'],
        'status' => $row['order_status']
    ];
    if ($row['order_status'] === 'current') {
        $currentOrders[] = $order;
    } else {
        $pastOrders[] = $order;
    }
}
// Send grouped orders back as JSON and clean up resources
print json_encode([
    'success' => true,
    'currentOrders' => $currentOrders,
    'pastOrders' => $pastOrders
]);
mysqli_free_result($result);
mysqli_close($dbc);
?>
