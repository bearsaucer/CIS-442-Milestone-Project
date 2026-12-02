// Shared across all Kodak Business Hub pages: enforce session login outside login.html
const isLoginPage = Boolean(document.getElementById("login-form"));
if (!isLoginPage) {
    const signedInEmail = sessionStorage.getItem("kodakBusinessSignedInEmail");
    if (!signedInEmail) {
        window.location.replace("login.html");
    }
}
// Login page (login.html): form switching, sign-up, and login submission
if (document.getElementById("login-form") && document.getElementById("signup-form")) {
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
    // Panel visibility helpers
    function showLoginForm() {
        accountOptions.hidden = true;
        loginSection.hidden = false;
        signupSection.hidden = true;
        loginMessage.textContent = "";
    }
    function showSignupForm() {
        accountOptions.hidden = true;
        loginSection.hidden = true;
        signupSection.hidden = false;
        signupMessage.textContent = "";
    }
    function returnToAccountOptions() {
        accountOptions.hidden = false;
        loginSection.hidden = true;
        signupSection.hidden = true;
        loginMessage.textContent = "";
        signupMessage.textContent = "";
    }
    // Submit new account registration to login.php
    function handleSignupSubmit(event) {
        event.preventDefault();
        signupMessage.textContent = "";
        const password = signupForm.elements.signupPassword.value;
        const confirmPassword = signupForm.elements.confirmPassword.value;
        if (password !== confirmPassword) {
            signupMessage.textContent = "Passwords do not match.";
            return;
        }
        const email = signupForm.elements.signupEmail.value.trim().toLowerCase();
        const formData = new FormData(signupForm);
        fetch("login.php", { method: "POST", body: formData })
            .then(function(response) {
                if (!response.ok) {
                    throw new Error("Could not complete sign up.");
                }
                if (response.redirected || response.url.endsWith("index.html")) {
                    sessionStorage.setItem("kodakBusinessSignedInEmail", email);
                    window.location.replace("index.html");
                    return null;
                }
                return response.text();
            })
            .then(function(message) {
                if (message !== null) {
                    signupMessage.textContent = message || "Sign up failed.";
                }
            })
            .catch(function(error) {
                console.error("Signup error:", error);
                signupMessage.textContent = "Unable to sign up. Please try again.";
            });
    }
    // Submit credentials to login.php and store demo session email
    function handleLoginSubmit(event) {
        event.preventDefault();
        loginMessage.textContent = "";
        const email = loginForm.elements.loginEmail.value.trim().toLowerCase();
        const formData = new FormData(loginForm);
        fetch("login.php", { method: "POST", body: formData })
            .then(function(response) {
                if (!response.ok) {
                    throw new Error("Could not complete login.");
                }
                if (response.redirected || response.url.endsWith("index.html")) {
                    sessionStorage.setItem("kodakBusinessSignedInEmail", email);
                    window.location.replace("index.html");
                    return null;
                }
                return response.text();
            })
            .then(function(message) {
                if (message !== null) {
                    loginMessage.textContent = message || "Invalid email or password.";
                }
            })
            .catch(function(error) {
                console.error("Login error:", error);
                loginMessage.textContent = "Unable to log in. Please try again.";
            });
    }
    showLoginButton.addEventListener("click", showLoginForm);
    showSignupButton.addEventListener("click", showSignupForm);
    loginToSignupButton.addEventListener("click", showSignupForm);
    signupToLoginButton.addEventListener("click", showLoginForm);
    signupForm.addEventListener("submit", handleSignupSubmit);
    loginForm.addEventListener("submit", handleLoginSubmit);
}
// Orders page (order.html): fetch orders from order.php and toggle current/past tables
if (document.getElementById("current-orders-button") && document.getElementById("past-orders-button")) {
    let currentOrders = [];
    let pastOrders = [];
    const currentButton = document.getElementById("current-orders-button");
    const pastButton = document.getElementById("past-orders-button");
    const currentPanel = document.getElementById("current-orders-panel");
    const pastPanel = document.getElementById("past-orders-panel");
    function addCell(row, value) {
        const cell = document.createElement("td");
        cell.textContent = value || "Not available";
        row.appendChild(cell);
    }
    function displayOrders(orders, tableId, messageId, containerId) {
        const tableBody = document.getElementById(tableId);
        const emptyMessage = document.getElementById(messageId);
        const tableContainer = document.getElementById(containerId);
        tableBody.replaceChildren();
        if (orders.length === 0) {
            emptyMessage.hidden = false;
            tableContainer.hidden = true;
            return;
        }
        emptyMessage.hidden = true;
        tableContainer.hidden = false;
        orders.forEach(function(order) {
            const row = document.createElement("tr");
            addCell(row, order.id);
            addCell(row, order.product);
            addCell(row, order.orderDate);
            // Tracking/delivery columns are not collected by the quote form
            addCell(row, "Not available");
            tableBody.appendChild(row);
        });
    }
    function showOrders(type) {
        const showCurrent = type === "current";
        currentPanel.hidden = !showCurrent;
        pastPanel.hidden = showCurrent;
        currentButton.classList.toggle("selected", showCurrent);
        pastButton.classList.toggle("selected", !showCurrent);
        currentButton.setAttribute("aria-pressed", String(showCurrent));
        pastButton.setAttribute("aria-pressed", String(!showCurrent));
        if (showCurrent) {
            displayOrders(currentOrders, "current-orders-table", "no-current-orders", "current-orders-container");
        } else {
            displayOrders(pastOrders, "past-orders-table", "no-past-orders", "past-orders-container");
        }
    }
    fetch("order.php")
        .then(function(response) {
            if (!response.ok) {
                throw new Error("Could not load orders from the database.");
            }
            return response.json();
        })
        .then(function(data) {
            if (!data.success) {
                throw new Error(data.message || "Unable to load orders.");
            }
            currentOrders = data.currentOrders || [];
            pastOrders = data.pastOrders || [];
            showOrders("current");
        })
        .catch(function(error) {
            console.error("Order loading error:", error);
            document.getElementById("no-current-orders").textContent = "Unable to load orders. Please try again.";
            document.getElementById("no-current-orders").hidden = false;
        });
    currentButton.addEventListener("click", function() {
        showOrders("current");
    });
    pastButton.addEventListener("click", function() {
        showOrders("past");
    });
}
// Product pages: read ?product= query parameter if present
if (document.querySelector(".product-card") || document.querySelector("[data-product]")) {
    function readSelectedProduct() {
        const urlParameters = new URLSearchParams(window.location.search);
        return urlParameters.get("product");
    }
    const selectedProduct = readSelectedProduct();
    if (selectedProduct) {
        console.log("Selected product:", selectedProduct);
    }
}
// Support page (support.html): 2000-char counter, demo submission, and reset handling
if (document.getElementById("support-form")) {
    const supportForm = document.getElementById("support-form");
    const supportMessage = document.getElementById("support-message");
    const issueDescription = document.getElementById("issue-description");
    const characterCount = document.getElementById("character-count");
    function updateCharacterCount() {
        const currentLength = issueDescription.value.length;
        characterCount.textContent = currentLength + " / 2000 characters";
        characterCount.style.color = currentLength >= 1800 ? "#c82026" : "#666666";
    }
    function handleSupportSubmit(event) {
        event.preventDefault();
        supportForm.reset();
        updateCharacterCount();
        supportMessage.textContent =
            "Your support request has been completed for this demonstration. " +
            "Please keep reference number 123456789 for your records.";
        supportMessage.style.color = "#16803c";
    }
    function handleSupportReset() {
        supportMessage.textContent = "";
        updateCharacterCount();
    }
    issueDescription.addEventListener("input", updateCharacterCount);
    supportForm.addEventListener("submit", handleSupportSubmit);
    supportForm.addEventListener("reset", handleSupportReset);
    updateCharacterCount();
}
