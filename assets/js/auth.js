/* =========================================
   Authentication JavaScript
   Login / Register Validation
   ========================================= */

document.addEventListener("DOMContentLoaded", function () {
    initPasswordToggle();
    initLoginValidation();
    initRegisterValidation();
});

/* Password Show/Hide */
function initPasswordToggle() {
    const togglePassword = document.getElementById("togglePassword");
    const passwordInput = document.getElementById("password");

    if (!togglePassword || !passwordInput) return;

    togglePassword.addEventListener("click", function () {
        const currentType = passwordInput.getAttribute("type");

        if (currentType === "password") {
            passwordInput.setAttribute("type", "text");
            togglePassword.classList.remove("fa-eye");
            togglePassword.classList.add("fa-eye-slash");
        } else {
            passwordInput.setAttribute("type", "password");
            togglePassword.classList.remove("fa-eye-slash");
            togglePassword.classList.add("fa-eye");
        }
    });
}

/* Login Form Validation */
function initLoginValidation() {
    const loginForm = document.getElementById("loginForm");

    if (!loginForm) return;

    loginForm.addEventListener("submit", function (event) {
        const email = document.getElementById("email").value.trim();
        const password = document.getElementById("password").value.trim();
        const role = document.getElementById("role").value;

        if (!isValidEmail(email)) {
            event.preventDefault();
            showToast("Please enter a valid email address.", "error");
            return;
        }

        if (password.length < 6) {
            event.preventDefault();
            showToast("Password must be at least 6 characters.", "error");
            return;
        }

        if (role === "") {
            event.preventDefault();
            showToast("Please select your login role.", "error");
            return;
        }

        /*
           Backend connect korle event.preventDefault() remove korben na.
           Form automatically backend/auth/login.php e submit hobe.
        */

        showToast("Login request submitted.", "success");
    });
}

/* Register Form Validation */
function initRegisterValidation() {
    const registerForm = document.getElementById("registerForm");

    if (!registerForm) return;

    registerForm.addEventListener("submit", function (event) {
        const fullName = document.getElementById("fullName").value.trim();
        const userId = document.getElementById("studentId").value.trim();
        const email = document.getElementById("email").value.trim();
        const department = document.getElementById("department").value;
        const role = document.getElementById("role").value;
        const password = document.getElementById("password").value.trim();
        const confirmPassword = document.getElementById("confirmPassword").value.trim();

        if (fullName.length < 3) {
            event.preventDefault();
            showToast("Full name must be at least 3 characters.", "error");
            return;
        }

        if (userId.length < 3) {
            event.preventDefault();
            showToast("Please enter a valid student/faculty ID.", "error");
            return;
        }

        if (!isValidEmail(email)) {
            event.preventDefault();
            showToast("Please enter a valid email address.", "error");
            return;
        }

        if (department === "") {
            event.preventDefault();
            showToast("Please select your department.", "error");
            return;
        }

        if (role === "") {
            event.preventDefault();
            showToast("Please select your role.", "error");
            return;
        }

        if (password.length < 6) {
            event.preventDefault();
            showToast("Password must be at least 6 characters.", "error");
            return;
        }

        if (password !== confirmPassword) {
            event.preventDefault();
            showToast("Password and confirm password do not match.", "error");
            return;
        }

        showToast("Registration request submitted.", "success");
    });
}

/* Email Validation */
function isValidEmail(email) {
    const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailPattern.test(email);
}

/* Toast Fallback if main.js not loaded */
if (typeof showToast !== "function") {
    function showToast(message, type = "info") {
        alert(message);
    }
}