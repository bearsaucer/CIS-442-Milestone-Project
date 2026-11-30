
<?php
session_start();

define('DB_HOST', 'csdb.brockport.edu');
define('DB_USER', 'hchau1');
define('DB_PASSWORD', 'YOUR_EXISTING_DATABASE_PASSWORD');
define('DB_NAME', 'fal26_cis442_hchau1');

$dbc = @mysqli_connect(DB_HOST, DB_USER, DB_PASSWORD, DB_NAME)
OR die('Connection error');

if (!$dbc) {
    die("Connection failed: " . mysqli_connect_error());
}

mysqli_set_charset($dbc, 'utf8');

// Set the response type to JSON so JavaScript can read the data.
header('Content-Type: application/json');

// Retrieve quote requests and calculate whether they are current or past.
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

if (!$result) {
    http_response_code(500);
    print json_encode([
        'success' => false,
        'message' => 'Unable to retrieve order information.'
    ]);

    mysqli_close($dbc);
    exit;
}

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

// Send both lists to the website.
print json_encode([
    'success' => true,
    'currentOrders' => $currentOrders,
    'pastOrders' => $pastOrders
]);

mysqli_free_result($result);
mysqli_close($dbc);

?>
