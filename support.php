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

// Check if the support form was submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Get the form values and remove extra spaces
    $fullName         = trim($_POST['fullName'] ?? '');
    $businessEmail    = strtolower(trim($_POST['businessEmail'] ?? ''));
    $userId           = trim($_POST['userId'] ?? '');
    $issueType        = trim($_POST['issueType'] ?? '');
    $issueDescription = trim($_POST['issueDescription'] ?? '');
    $physicalVisit    = trim($_POST['physicalVisit'] ?? '');

    // Make sure all required fields have been filled out
    if (
        $fullName === '' ||
        $businessEmail === '' ||
        $userId === '' ||
        $issueType === '' ||
        $issueDescription === '' ||
        $physicalVisit === ''
    ) {
        die("Invalid support request data");
    }

    // Prepare the SQL statement to save the support request
    $stmt = mysqli_prepare(
        $dbc,
        "INSERT INTO support_tickets (full_name, business_email, user_id, issue_type, issue_description, physical_visit) VALUES (?, ?, ?, ?, ?, ?)"
    );
    // Connect the form values to the SQL statement
    mysqli_stmt_bind_param(
        $stmt,
        "ssssss",
        $fullName,
        $businessEmail,
        $userId,
        $issueType,
        $issueDescription,
        $physicalVisit
    );
    // Check if the support request was saved successfully
    if (mysqli_stmt_execute($stmt)) {

        // Get the new ticket ID from the database
        $ticketId = mysqli_insert_id($dbc);

        // Display the submitted support request details
        print "<h1>Support Request Submitted</h1>";
        print "Reference ID: " . htmlspecialchars($ticketId) . "<br />";
        print "Name: " . htmlspecialchars($fullName) . "<br />";
        print "Email: " . htmlspecialchars($businessEmail) . "<br />";
        print "User ID: " . htmlspecialchars($userId) . "<br />";
        print "Issue Type: " . htmlspecialchars($issueType) . "<br />";
        print "Physical Visit: " . htmlspecialchars($physicalVisit) . "<br />";

    } else {
        // Display an error if the request could not be saved
        print "<h1>Error submitting support request</h1>";
    }
    // Close the prepared statement
    mysqli_stmt_close($stmt);
}
// Close the database connection
mysqli_close($dbc);

// Display links to return to the website
print "<br /><a href='support.html'>Back to support</a>";
print "<br /><a href='index.html'>Homepage</a>";
?>
