
<?php

session_start();
require_once "../db_connect.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: login.html");
    exit;
}

$identifier = trim($_POST["login_identifier"] ?? "");
$password = $_POST["password"] ?? "";

if ($identifier === "" || $password === "") {
    header("Location: login.html?error=empty");
    exit;
}

try {
    $stmt = $pdo->prepare(
        "SELECT admin_id, username, email, password_hash
         FROM admins
         WHERE username = ? OR email = ?
         LIMIT 1"
    );

    $stmt->execute([$identifier, $identifier]);

    $admin = $stmt->fetch();

    if (
        !$admin ||
        !password_verify($password, $admin["password_hash"])
    ) {
        header("Location: login.html?error=invalid");
        exit;
    }

    session_regenerate_id(true);

    $_SESSION["admin_id"] = $admin["admin_id"];
    $_SESSION["admin_username"] = $admin["username"];

    header("Location: ../dashboard.php");
    exit;

} catch (PDOException $e) {
    error_log($e->getMessage());
    header("Location: login.html?error=failed");
    exit;
}
