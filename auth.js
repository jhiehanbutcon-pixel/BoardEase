
const AUTH_API_URL = "http://localhost:8080";

const registerForm = document.getElementById("registerForm");
const loginForm = document.getElementById("loginForm");

// REGISTER
if (registerForm) {
    registerForm.addEventListener("submit", async function(event) {
        event.preventDefault();

        const full_name = document.getElementById("full_name").value.trim();
        const username = document.getElementById("username").value.trim();
        const email = document.getElementById("email").value.trim();
        const password = document.getElementById("password").value;
        const confirmPassword = document.getElementById("confirm_password").value;
        const message = document.getElementById("message");

        if (password !== confirmPassword) {
            message.textContent = "Passwords do not match.";
            message.style.color = "red";
            return;
        }

        if (password.length < 8) {
            message.textContent = "Password must be at least 8 characters.";
            message.style.color = "red";
            return;
        }

        try {
            const response = await fetch(AUTH_API_URL + "/api/register", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json"
                },
                body: JSON.stringify({
                    full_name,
                    username,
                    email,
                    password
                })
            });

            const result = await response.json();

            message.textContent = result.message;
            message.style.color = result.success ? "green" : "red";

            if (result.success) {
                registerForm.reset();

                setTimeout(() => {
                    window.location.href = "login.html";
                }, 1200);
            }

        } catch (error) {
            message.textContent = "Cannot connect to the server. Check if backend is running.";
            message.style.color = "red";
        }
    });
}

// LOGIN
if (loginForm) {
    loginForm.addEventListener("submit", async function(event) {
        event.preventDefault();

        const username = document.getElementById("login_username").value.trim();
        const password = document.getElementById("login_password").value;
        const message = document.getElementById("message");

        try {
            const response = await fetch(AUTH_API_URL + "/api/login", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json"
                },
                body: JSON.stringify({
                    username,
                    password
                })
            });

            const result = await response.json();

            if (result.success) {
                sessionStorage.setItem(
                    "boardeaseUser",
                    JSON.stringify(result.user)
                );

                window.location.href = "index.html";

            } else {
                message.textContent = result.message;
                message.style.color = "red";
            }

        } catch (error) {
            message.textContent = "Cannot connect to the server. Check if backend is running.";
            message.style.color = "red";
        }
    });
}

// DASHBOARD ACCESS CHECK
if (
    window.location.pathname.endsWith("/index.html") ||
    window.location.pathname.endsWith("/BoardEase/")
) {
    if (!sessionStorage.getItem("boardeaseUser")) {
        window.location.replace("login.html");
    }
}

// LOGOUT
function logout() {
    sessionStorage.removeItem("boardeaseUser");
    window.location.replace("login.html");
}
