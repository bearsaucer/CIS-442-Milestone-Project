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
mysqli_set_charset($dbc, 'utf8');
// Require POST requests for form handling
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die('Invalid request.');
}
// Sign-up flow when signupEmail is submitted
if (isset($_POST['signupEmail'])) {
    $companyName = trim($_POST['companyName'] ?? '');
    $email = strtolower(trim($_POST['signupEmail'] ?? ''));
    $password = $_POST['signupPassword'] ?? '';
    $confirmPassword = $_POST['confirmPassword'] ?? '';
    // Validate required fields and password match
    if (
        $companyName === '' ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($password) < 8 ||
        $password !== $confirmPassword
    ) {
        die('Please check your information and passwords.');
    }
    // Check for an existing account with this email
    $check = mysqli_prepare($dbc, "SELECT id FROM users WHERE email = ?");
    mysqli_stmt_bind_param($check, "s", $email);
    mysqli_stmt_execute($check);
    mysqli_stmt_store_result($check);
    if (mysqli_stmt_num_rows($check) > 0) {
        mysqli_stmt_close($check);
        mysqli_close($dbc);
        die('An account already exists for this email. Please log in.');
    }
    mysqli_stmt_close($check);
    // Insert new user record (plain-text password in this course version)
    $stmt = mysqli_prepare($dbc, "INSERT INTO users (company_name, email, password) VALUES (?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "sss", $companyName, $email, $password);
    if (mysqli_stmt_execute($stmt)) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = mysqli_insert_id($dbc);
        $_SESSION['company_name'] = $companyName;
        $_SESSION['email'] = $email;
        mysqli_stmt_close($stmt);
        mysqli_close($dbc);
        header("Location: index.html");
        exit();
    } else {
        mysqli_stmt_close($stmt);
        mysqli_close($dbc);
        die('Unable to create account. Please try again.');
    }
}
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
