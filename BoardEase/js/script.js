
const messageBox = document.getElementById("form-message");

if (messageBox) {
    const params = new URLSearchParams(window.location.search);

    const messages = {
        empty: "Please complete all required fields.",
        username: "Username must be 3-30 characters and use only letters, numbers, or underscores.",
        email: "Please enter a valid email address.",
        password: "Password must contain at least 8 characters.",
        match: "Passwords do not match.",
        duplicate: "Username or email is already registered.",
        failed: "Something went wrong. Please try again.",
        invalid: "Incorrect username/email or password.",
        disabled: "Registration is currently disabled.",
        registered: "Account created successfully! You can now log in.",
        logout: "You have successfully logged out."
    };

    const error = params.get("error");
    const success = params.get("registered")
        ? "registered"
        : params.get("logout")
        ? "logout"
        : null;

    if (error && messages[error]) {
        messageBox.textContent = messages[error];
        messageBox.classList.add("error-message");
    } else if (success) {
        messageBox.textContent = messages[success];
        messageBox.classList.add("success-message");
    }
}

function confirmDelete() {
    return confirm("Are you sure you want to delete this record?");
}

document.addEventListener("DOMContentLoaded", function () {
    const sidebar = document.getElementById("sidebar");
    const toggleButton = document.getElementById("sidebarToggle");
    const appContainer = document.querySelector(".app-container");

    if (!sidebar || !toggleButton) {
        return;
    }

    const savedState = localStorage.getItem("boardeaseSidebar");

    if (savedState === "collapsed") {
        sidebar.classList.add("collapsed");

        if (appContainer) {
            appContainer.classList.add("sidebar-collapsed");
        }
    }

    toggleButton.addEventListener("click", function () {
        sidebar.classList.toggle("collapsed");

        if (appContainer) {
            appContainer.classList.toggle("sidebar-collapsed");
        }

        const isCollapsed = sidebar.classList.contains("collapsed");

        localStorage.setItem(
            "boardeaseSidebar",
            isCollapsed ? "collapsed" : "expanded"
        );
    });
});
