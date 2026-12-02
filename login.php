<?php

session_start();



define('DB_HOST', 'csdb.brockport.edu');

define('DB_USER', 'hchau1');

define('DB_PASSWORD', '_fal26_1');

define('DB_NAME', 'fal26_cis442_hchau1');



// Connect to the MySQL database.

$dbc = @mysqli_connect(DB_HOST, DB_USER, DB_PASSWORD, DB_NAME)

    OR die('Connection error');



// Set the character encoding for the database connection.

mysqli_set_charset($dbc, 'utf8');





// --------------------------------------------------

// CHECK FORM SUBMISSION

// --------------------------------------------------



// Only allow this PHP file to process POST form submissions.

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    die('Invalid request.');

}





// --------------------------------------------------

// SIGN UP SECTION

// --------------------------------------------------



// If signupEmail exists, the user submitted the signup form.

if (isset($_POST['signupEmail'])) {



    // Get the information entered in the signup form.

    $companyName = trim($_POST['companyName'] ?? '');

    $email = strtolower(trim($_POST['signupEmail'] ?? ''));

    $password = $_POST['signupPassword'] ?? '';

    $confirmPassword = $_POST['confirmPassword'] ?? '';





    // Make sure all required information is valid.

    if (

        $companyName === '' ||

        !filter_var($email, FILTER_VALIDATE_EMAIL) ||

        strlen($password) < 8 ||

        $password !== $confirmPassword

    ) {

        die('Please check your information and passwords.');

    }





    // Check whether an account already exists with this email.

    $check = mysqli_prepare(

        $dbc,

        "SELECT id FROM users WHERE email = ?"

    );



    mysqli_stmt_bind_param($check, "s", $email);

    mysqli_stmt_execute($check);

    mysqli_stmt_store_result($check);



    // Stop registration if the email is already registered.

    if (mysqli_stmt_num_rows($check) > 0) {

        mysqli_stmt_close($check);

        mysqli_close($dbc);

        die('An account already exists for this email. Please log in.');

    }



    mysqli_stmt_close($check);





    // Insert the new account into the users table.

    // This version stores the password in plain text.

    $stmt = mysqli_prepare(

        $dbc,

        "INSERT INTO users (company_name, email, password)

         VALUES (?, ?, ?)"

    );



    mysqli_stmt_bind_param(

        $stmt,

        "sss",

        $companyName,

        $email,

        $password

    );





    // Execute the INSERT statement.

    if (mysqli_stmt_execute($stmt)) {



        // Create a new session ID after successful registration.

        session_regenerate_id(true);



        // Save the user's information in the session.

        $_SESSION['user_id'] = mysqli_insert_id($dbc);

        $_SESSION['company_name'] = $companyName;

        $_SESSION['email'] = $email;



        // Close the database resources.

        mysqli_stmt_close($stmt);

        mysqli_close($dbc);



        // Send the newly registered user to the homepage.

        header("Location: index.html");

        exit();



    } else {



        // Display an error if registration fails.

        mysqli_stmt_close($stmt);

        mysqli_close($dbc);

        die('Unable to create account. Please try again.');

    }

}





// --------------------------------------------------

// LOG IN SECTION

// --------------------------------------------------



// If loginEmail exists, the user submitted the login form.

elseif (isset($_POST['loginEmail'])) {



    // Get the email and password entered by the user.

    $email = strtolower(trim($_POST['loginEmail'] ?? ''));

    $password = $_POST['loginPassword'] ?? '';



    // Make sure both fields have been completed.

    if ($email === '' || $password === '') {

        die('Please enter your email and password.');

    }





    // Find the account that matches the submitted email.

    $stmt = mysqli_prepare(

        $dbc,

        "SELECT id, company_name, email, password

         FROM users

         WHERE email = ?

         LIMIT 1"

    );



    mysqli_stmt_bind_param($stmt, "s", $email);

    mysqli_stmt_execute($stmt);



    // Retrieve the matching user record.

    $result = mysqli_stmt_get_result($stmt);

    $user = mysqli_fetch_assoc($result);



    mysqli_stmt_close($stmt);





    // Check whether the entered password matches the database password.

    $validPassword = false;



    if ($user) {



        // Compare the entered password with the stored password.

        if ($password === $user['password']) {

            $validPassword = true;

        }

    }





    // Continue only if the email and password are correct.

    if ($validPassword) {



        // Create a new session ID after successful login.

        session_regenerate_id(true);



        // Save the logged-in user's information in the session.

        $_SESSION['user_id'] = $user['id'];

        $_SESSION['company_name'] = $user['company_name'];

        $_SESSION['email'] = $user['email'];



        // Close the database connection.

        mysqli_close($dbc);



        // Redirect the user to the homepage.

        header("Location: index.html");

        exit();



    } else {



        // Display an error if the login details do not match.

        mysqli_close($dbc);

        die('Invalid email or password. Please try again.');

    }

}





// --------------------------------------------------

// INVALID FORM SUBMISSION

// --------------------------------------------------



// Display this message if neither signup nor login was submitted.

else {

    mysqli_close($dbc);

    die('Invalid form submission.');

}



?>
