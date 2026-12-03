<?php
session_start();
// Database connection settings
define('DB_HOST', 'csdb.brockport.edu');
define('DB_USER', 'hchau1');
define('DB_PASSWORD', '_fal26_1');
define('DB_NAME', 'fal26_cis442_hchau1');
// Connect to MySQL and set UTF-8 encoding
$dbc = mysqli_connect(DB_HOST, DB_USER, DB_PASSWORD, DB_NAME);
// Stop the page and show an error if the connection does not work
if (!$dbc) {
    die("Database connection failed: " . mysqli_connect_error());
}
mysqli_set_charset($dbc, 'utf8');
// Make sure the form was submitted using POST
// This prevents someone from opening this page directly
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("Invalid request.");
}
// Get the information entered in the quote request form
// trim() removes extra spaces from the beginning and end
$productId = trim($_POST['productId'] ?? '');
$productName = trim($_POST['productName'] ?? '');
$customerName = trim($_POST['customerName'] ?? '');
$businessName = trim($_POST['businessName'] ?? '');
$businessEmail = strtolower(trim($_POST['businessEmail'] ?? ''));
$phone = trim($_POST['phone'] ?? '');
// Check that the quantity is a whole number
$quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);
// Get the project details entered by the customer
$projectDetails = trim($_POST['projectDetails'] ?? '');
// Check that all required fields have valid information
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
    // Show a message if any required information is missing or invalid
    die("Please complete all required fields with valid information.");
}
// Create the SQL statement to save the quote request in the database
// The question marks are filled in with the form information below
$sql = "INSERT INTO quote_requests
        (product_id, product_name, customer_name, business_name,
         business_email, phone, quantity, project_details)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
// Prepare the SQL statement before adding the form information
$stmt = mysqli_prepare($dbc, $sql);
// Show an error if the SQL statement could not be prepared
if (!$stmt) {
    die("Database query preparation failed: " . mysqli_error($dbc));
}
// Add the form information to the SQL statement
// s means text and i means a whole number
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
// Run the SQL statement to save the quote request
if (mysqli_stmt_execute($stmt)) {
    // Close the statement and database connection after saving
    mysqli_stmt_close($stmt);
    mysqli_close($dbc);
    // Send the customer back to the orders page after a successful submission
    header("Location: order.html?quote=success");
    exit();
} else {
    // Show an error if the quote request could not be saved
    // htmlspecialchars() helps display the error safely
    echo "Unable to save your quote request: " .
         htmlspecialchars(mysqli_stmt_error($stmt));
}
// Close the statement and database connection
mysqli_stmt_close($stmt);
mysqli_close($dbc);
?>
