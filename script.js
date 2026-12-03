// Check whether the current page is the login page
const isLoginPage = Boolean(document.getElementById("login-form"));
// If this is not the login page, then check whether the user has signed in
if (!isLoginPage) {
    // Get the saved email from sessionStorage
    const signedInEmail = sessionStorage.getItem("kodakBusinessSignedInEmail");
    // Send the user to the login page if no signed-in email is found
    if (!signedInEmail) {
        window.location.replace("login.html");
    }
}
// LOGIN PAGE: Handle switching between login and sign-up forms
if (document.getElementById("login-form") && document.getElementById("signup-form")) {
    // Get the page sections, forms, buttons, and message areas
    const accountOptions = document.getElementById("account-options");
    const loginSection = document.getElementById("login-section");
    const signupSection = document.getElementById("signup-section");
    const loginForm = document.getElementById("login-form");
    const signupForm = document.getElementById("signup-form");
    const showLoginButton = document.getElementById("show-login");
    const showSignupButton = document.getElementById("show-signup");
    const loginToSignupButton = document.getElementById("login-to-signup");
    const signupToLoginButton = document.getElementById("signup-to-login");
    const loginMessage = document.getElementById("login-message");
    const signupMessage = document.getElementById("signup-message");
    // Show the login form and hide the other sections
    function showLoginForm() {
        accountOptions.hidden = true;
        loginSection.hidden = false;
        signupSection.hidden = true;
        // Clear any old message when opening the form
        loginMessage.textContent = "";
    }
    // Show the sign-up form and hide the other sections
    function showSignupForm() {
        accountOptions.hidden = true;
        loginSection.hidden = true;
        signupSection.hidden = false;
        signupMessage.textContent = "";
    }
    // Check that the passwords match before sending the sign-up information
    function handleSignupSubmit(event) {
        // Stop the form from refreshing the page when it is submitted
        event.preventDefault();
        signupMessage.textContent = "";
        // Get the password and confirmation entered by the user
        const password = signupForm.elements.signupPassword.value;
        const confirmPassword = signupForm.elements.confirmPassword.value;
        // Show an error if the two passwords are different
        if (password !== confirmPassword) {
            signupMessage.textContent = "Passwords do not match.";
            return;
        }
        // Get the email, remove extra spaces, and change it to lowercase
        const email = signupForm.elements.signupEmail.value.trim().toLowerCase();
        // FormData collects all the form fields so they can be sent to PHP
        const formData = new FormData(signupForm);
        // Send the sign-up information to login.php using a POST request
        fetch("login.php", { method: "POST", body: formData })
            // Check the response returned by the PHP file
            .then(function(response) {
                // Check if the request was successful
                if (!response.ok) {
                    throw new Error("Could not complete sign up.");
                }
                // Check if PHP redirected the user after a successful sign-up
                if (response.redirected || response.url.endsWith("index.html")) {
                    // Save the email so the user can access the other pages
                    sessionStorage.setItem("kodakBusinessSignedInEmail", email);
                    // Open the home page after signing up
                    window.location.replace("index.html");
                    return null;
                }
                // Read the message returned by PHP if sign-up was not successful
                return response.text();
            })
            // Display the message returned by PHP
            .then(function(message) {
                if (message !== null) {
                    signupMessage.textContent = message || "Sign up failed.";
                }
            })
            // Catch errors if the request cannot be completed
            .catch(function(error) {
                console.error("Signup error:", error);
                signupMessage.textContent = "Unable to sign up. Please try again.";
            });
    }
    // Check the login information and send it to the PHP file
    function handleLoginSubmit(event) {
        event.preventDefault();
        loginMessage.textContent = "";
        // Get the email and prepare the form information
        const email = loginForm.elements.loginEmail.value.trim().toLowerCase();
        const formData = new FormData(loginForm);
        // Send the login information to login.php
        fetch("login.php", { method: "POST", body: formData })
            .then(function(response) {
                // Show an error if the request was not successful
                if (!response.ok) {
                    throw new Error("Could not complete login.");
                }
                // Check whether PHP redirected the user after a successful login
                if (response.redirected || response.url.endsWith("index.html")) {
                    // Save the email for use on the other website pages
                    sessionStorage.setItem("kodakBusinessSignedInEmail", email);
                    window.location.replace("index.html");
                    return null;
                }
                // Get the message returned by PHP if the login was not successful
                return response.text();
            })
            .then(function(message) {
                if (message !== null) {
                    loginMessage.textContent = message || "Invalid email or password.";
                }
            })
            // Show a message if something goes wrong during login
            .catch(function(error) {
                console.error("Login error:", error);
                loginMessage.textContent = "Unable to log in. Please try again.";
            });
    }
    // Run the correct function when each button is clicked or form is submitted
    showLoginButton.addEventListener("click", showLoginForm);
    showSignupButton.addEventListener("click", showSignupForm);
    loginToSignupButton.addEventListener("click", showSignupForm);
    signupToLoginButton.addEventListener("click", showLoginForm);
    signupForm.addEventListener("submit", handleSignupSubmit);
    loginForm.addEventListener("submit", handleLoginSubmit);
}
// ORDERS PAGE: Load orders and switch between current and past orders
// Check whether the order page buttons are available
if (document.getElementById("current-orders-button") && document.getElementById("past-orders-button")) {
    // These arrays hold the order information received from PHP
    let currentOrders = [];
    let pastOrders = [];
    // Get the buttons and sections used to display the orders
    const currentButton = document.getElementById("current-orders-button");
    const pastButton = document.getElementById("past-orders-button");
    const currentPanel = document.getElementById("current-orders-panel");
    const pastPanel = document.getElementById("past-orders-panel");
    // Add one cell to a table row and place the order information inside it
    function addCell(row, value) {
        const cell = document.createElement("td");
        // Show "Not available" if the order information is missing
        cell.textContent = value || "Not available";
        // Add the new cell to the table row
        row.appendChild(cell);
    }
    // Display the orders inside the correct table
    function displayOrders(orders, tableId, messageId, containerId) {
        // Find the table, message, and container using their HTML IDs
        const tableBody = document.getElementById(tableId);
        const emptyMessage = document.getElementById(messageId);
        const tableContainer = document.getElementById(containerId);
        // Clear old rows before adding the latest order information
        tableBody.replaceChildren();
        // Check if there are any orders to display
        if (orders.length === 0) {
            emptyMessage.hidden = false;
            tableContainer.hidden = true;
            return;
        }
        // Show the table and hide the message about having no orders
        emptyMessage.hidden = true;
        tableContainer.hidden = false;
        // Go through each order and create a new row for it
        orders.forEach(function(order) {
            const row = document.createElement("tr");
            // Add the order information to the row
            addCell(row, order.id);
            addCell(row, order.product);
            addCell(row, order.orderDate);
            // Tracking information is not collected by the quote form
            addCell(row, "Not available");
            // Add the completed row to the table
            tableBody.appendChild(row);
        });
    }
    // Decide which order section should be visible
    function showOrders(type) {
        // Check whether the user selected current or past orders
        const showCurrent = type === "current";
        // Show one section and hide the other
        currentPanel.hidden = !showCurrent;
        pastPanel.hidden = showCurrent;
        // Add or remove the selected style from the buttons
        currentButton.classList.toggle("selected", showCurrent);
        pastButton.classList.toggle("selected", !showCurrent);
        // Update these attributes to show which button is selected
        currentButton.setAttribute("aria-pressed", String(showCurrent));
        pastButton.setAttribute("aria-pressed", String(!showCurrent));
        // Display the orders for the selected section
        if (showCurrent) {
            displayOrders(currentOrders, "current-orders-table", "no-current-orders", "current-orders-container");
        } else {
            displayOrders(pastOrders, "past-orders-table", "no-past-orders", "past-orders-container");
        }
    }
    // Ask order.php to get the current and past orders from the database
    fetch("order.php")
        .then(function(response) {
            // Check if the request worked before reading the information
            if (!response.ok) {
                throw new Error("Could not load orders from the database.");
            }
            // Convert the response into JavaScript data
            return response.json();
        })
        .then(function(data) {
            // Check whether PHP reported that the orders were loaded successfully
            if (!data.success) {
                throw new Error(data.message || "Unable to load orders.");
            }
            // Save the orders in the arrays so they can be displayed later
            currentOrders = data.currentOrders || [];
            pastOrders = data.pastOrders || [];
            // Show the current orders first when the page opens
            showOrders("current");
        })
        // Display an error message if the orders cannot be loaded
        .catch(function(error) {
            console.error("Order loading error:", error);
            document.getElementById("no-current-orders").textContent = "Unable to load orders. Please try again.";
            document.getElementById("no-current-orders").hidden = false;
        });
    // Switch to current orders when the current orders button is clicked
    currentButton.addEventListener("click", function() {
        showOrders("current");
    });
    // Switch to past orders when the past orders button is clicked
    pastButton.addEventListener("click", function() {
        showOrders("past");
    });
}
// PRODUCT PAGES: Read the selected product from the URL
// Check whether the page contains product cards or product information
if (document.querySelector(".product-card") || document.querySelector("[data-product]")) {
    // This function reads the product ID from the URL
    function readSelectedProduct() {
        // URLSearchParams makes it easier to read information after the ? in a URL
        const urlParameters = new URLSearchParams(window.location.search);
        // Get the value stored under the name "product"
        return urlParameters.get("product");
    }
    // Store the product ID returned by the function
    const selectedProduct = readSelectedProduct();
    // Show the selected product ID in the browser console if one was provided
    if (selectedProduct) {
        console.log("Selected product:", selectedProduct);
    }
}
// SUPPORT PAGE: Update the character count and handle the support form
// Only run this code when the support form is on the page
if (document.getElementById("support-form")) {
    // Get the form fields and message areas
    const supportForm = document.getElementById("support-form");
    const supportMessage = document.getElementById("support-message");
    const issueDescription = document.getElementById("issue-description");
    const characterCount = document.getElementById("character-count");
    // Update the character count as the user types
    function updateCharacterCount() {
        // .value gets the text entered, and .length counts its characters
        const currentLength = issueDescription.value.length;
        // Show the number of characters entered out of the 2000 allowed
        characterCount.textContent = currentLength + " / 2000 characters";
        // Change the text color when the description gets close to the limit
        characterCount.style.color = currentLength >= 1800 ? "#c82026" : "#666666";
    }
    // Handle the support form when the customer submits it
    function handleSupportSubmit(event) {
        // Stop the page from refreshing when the form is submitted
        event.preventDefault();
        // Clear the form fields after submission
        supportForm.reset();
        // Reset the character count back to zero
        updateCharacterCount();
        // Show a confirmation message for this website demonstration
        supportMessage.textContent =
            "Your support request has been completed for this demonstration. " +
            "Please keep reference number 123456789 for your records.";
        supportMessage.style.color = "#16803c";
    }
    // Clear the confirmation message when the form is reset
    function handleSupportReset() {
        supportMessage.textContent = "";
        updateCharacterCount();
    }
    // Run the character counter whenever the customer types in the description
    issueDescription.addEventListener("input", updateCharacterCount);
    // Run the submit and reset functions when the matching form actions happen
    supportForm.addEventListener("submit", handleSupportSubmit);
    supportForm.addEventListener("reset", handleSupportReset);
    // Show the correct character count when the page first opens
    updateCharacterCount();
}
