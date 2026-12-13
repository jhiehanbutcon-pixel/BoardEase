
<?php

session_start();
require_once "../db_connect.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: register.html");
    exit;
}

$username = trim($_POST["username"] ?? "");
$email = trim($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";
$confirm_password = $_POST["confirm_password"] ?? "";

if (
    $username === "" ||
    $email === "" ||
    $password === "" ||
    $confirm_password === ""
) {
    header("Location: register.html?error=empty");
    exit;
}

if (
    strlen($username) < 3 ||
    strlen($username) > 30 ||
    !preg_match('/^[a-zA-Z0-9_]+$/', $username)
) {
    header("Location: register.html?error=username");
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header("Location: register.html?error=email");
    exit;
}

if (strlen($password) < 8) {
    header("Location: register.html?error=password");
    exit;
}

if ($password !== $confirm_password) {
    header("Location: register.html?error=match");
    exit;
}

$setting = $pdo->prepare(
    "SELECT setting_value
     FROM app_settings
     WHERE setting_name = 'registration_enabled'"
);

$setting->execute();

if ($setting->fetchColumn() !== "1") {
    header("Location: login.html?error=disabled");
    exit;
}

try {
    $check = $pdo->prepare(
        "SELECT admin_id FROM admins
         WHERE username = ? OR email = ?"
    );

    $check->execute([$username, $email]);

    if ($check->fetch()) {
        header("Location: register.html?error=duplicate");
        exit;
    }

    $password_hash = password_hash(
        $password,
        PASSWORD_DEFAULT
    );

    $insert = $pdo->prepare(
        "INSERT INTO admins
         (username, email, password_hash)
         VALUES (?, ?, ?)"
    );

    $insert->execute([
        $username,
        $email,
        $password_hash
    ]);

    header("Location: login.html?registered=1");
    exit;

} catch (PDOException $e) {
    error_log($e->getMessage());
    header("Location: register.html?error=failed");
    exit;
}
