<?php
session_start();
// Database connection settings
define('DB_HOST', 'csdb.brockport.edu');
define('DB_USER', 'hchau1');
define('DB_PASSWORD', '_fal26_1');
define('DB_NAME', 'fal26_cis442_hchau1');
// Connect to MySQL and set UTF-8 encoding
$dbc = mysqli_connect(DB_HOST, DB_USER, DB_PASSWORD, DB_NAME);
if (!$dbc) {
    die("Database connection failed: " . mysqli_connect_error());
}
mysqli_set_charset($dbc, 'utf8');
// Require POST requests for form handling
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("Invalid request.");
}
// Read and sanitize submitted quote fields
$productId = trim($_POST['productId'] ?? '');
$productName = trim($_POST['productName'] ?? '');
$customerName = trim($_POST['customerName'] ?? '');
$businessName = trim($_POST['businessName'] ?? '');
$businessEmail = strtolower(trim($_POST['businessEmail'] ?? ''));
$phone = trim($_POST['phone'] ?? '');
$quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);
$projectDetails = trim($_POST['projectDetails'] ?? '');
// Validate required inputs and formats
if (
    $productId === '' ||
    $productName === '' ||
    $customerName === '' ||
    $businessName === '' ||
    !filter_var($businessEmail, FILTER_VALIDATE_EMAIL) ||
    $phone === '' ||
    !$quantity || $quantity < 1 ||
    $projectDetails === ''
) {
    die("Please complete all required fields with valid information.");
}
// Prepare INSERT for quote_requests
$sql = "INSERT INTO quote_requests
        (product_id, product_name, customer_name, business_name,
         business_email, phone, quantity, project_details)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
$stmt = mysqli_prepare($dbc, $sql);
if (!$stmt) {
    die("Database query preparation failed: " . mysqli_error($dbc));
}
mysqli_stmt_bind_param(
    $stmt,
    "ssssssis",
    $productId,
    $productName,
    $customerName,
    $businessName,
    $businessEmail,
    $phone,
    $quantity,
    $projectDetails
);
// Redirect to orders page on success or show error
if (mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    mysqli_close($dbc);
    header("Location: order.html?quote=success");
    exit();
} else {
    echo "Unable to save your quote request: " .
         htmlspecialchars(mysqli_stmt_error($stmt));
}
mysqli_stmt_close($stmt);
mysqli_close($dbc);
?>
