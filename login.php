
<?php
// Starts a new session fuction 
session_start();

// Database connection settings, we have used Hanson's account information and linked it to the DB under his account. 
// Database host, Brockport server
define('DB_HOST', 'csdb.brockport.edu');
define('DB_USER', 'hchau1');
define('DB_PASSWORD', '_fal26_1');
define('DB_NAME', 'fal26_cis442_hchau1');

// Stores the database connection through the $dbc variable.
// then Connects to the database using the host, username, password, and database name.
$dbc = @mysqli_connect(DB_HOST, DB_USER, DB_PASSWORD, DB_NAME)
    // Stops the script and displays an error message if the connection fails
    OR die('Connection error');
//chartset is establihed in the DB
mysqli_set_charset($dbc, 'utf8');
// Gets form data submitted using the POST method.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die('Invalid request.');
}
// Sign-up directions when signupEmail is submitted
if (isset($_POST['signupEmail'])) {
    $companyName = trim($_POST['companyName'] ?? '');
    $email = strtolower(trim($_POST['signupEmail'] ?? ''));
    $password = $_POST['signupPassword'] ?? '';
    $confirmPassword = $_POST['confirmPassword'] ?? '';
    // make sure the passwords are the same. 
    if (
        $companyName === '' ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($password) < 8 ||
        $password !== $confirmPassword
    ) {
        die('Please check your information and passwords.');
    }
    // Check for an existing account with this email

//Used AI in this part of the code. 
// Prepare a query to find the email in the users table
$check = mysqli_prepare($dbc, "SELECT id FROM users WHERE email = ?");
// Add the email value to the query (? means a string)
mysqli_stmt_bind_param($check, "s", $email); 
// Run the query
mysqli_stmt_execute($check);
// Store the results so the number of matching rows can be counted
mysqli_stmt_store_result($check);
// Check if an account with this email already exists
if (mysqli_stmt_num_rows($check) > 0) {
    // Close the prepared statement
    mysqli_stmt_close($check);
    // Close the database connection
    mysqli_close($dbc);
    // Stop the script and display an error message
    die('An account already exists for this email. Please log in.');
}
// Close the prepared statement
mysqli_stmt_close($check);
    
    // Insert a new user record into the database
    $stmt = mysqli_prepare($dbc, "INSERT INTO users (company_name, email, password) VALUES (?, ?, ?)");
    // Add the company name, email, and password to the query (sss means all three are strings)
    mysqli_stmt_bind_param($stmt, "sss", $companyName, $email, $password);
    // Check if the new user record was successfully added
    if (mysqli_stmt_execute($stmt)) {
        // Generate a new session ID for security
        session_regenerate_id(true);
        // Store the new user's ID in the session
        $_SESSION['user_id'] = mysqli_insert_id($dbc);
        // Store the company name in the session
        $_SESSION['company_name'] = $companyName;
        // Store the email in the session
        $_SESSION['email'] = $email;
        // Close the prepared statement
        mysqli_stmt_close($stmt);
        // Close the database connection
        mysqli_close($dbc);
        // Redirect the user to the home page
        header("Location: index.html");
        // Stop the script after redirecting
        exit();
    } else {
        // Close the prepared statement
        mysqli_stmt_close($stmt);
        // Close the database connection
        mysqli_close($dbc);
        // Stop the script and display an error message
        die('Unable to create account. Please try again.');
    }
}
//AI code is done. 

    
// Login flow when loginEmail is submitted
elseif (isset($_POST['loginEmail'])) {
    $email = strtolower(trim($_POST['loginEmail'] ?? ''));
    $password = $_POST['loginPassword'] ?? '';
    if ($email === '' || $password === '') {
        die('Please enter your email and password.');
    }
    // Look up matching user by email
    $stmt = mysqli_prepare($dbc, "SELECT id, company_name, email, password FROM users WHERE email = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    // Verify password match
    $validPassword = false;
    if ($user && $password === $user['password']) {
        $validPassword = true;
    }
    if ($validPassword) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['company_name'] = $user['company_name'];
        $_SESSION['email'] = $user['email'];
        mysqli_close($dbc);
        header("Location: index.html");
        exit();
    } else {
        mysqli_close($dbc);
        die('Invalid email or password. Please try again.');
    }
}
// Fallback when neither form payload is present
else {
    mysqli_close($dbc);
    die('Invalid form submission.');
}
?>
