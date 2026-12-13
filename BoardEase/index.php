<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION["admin_id"])) {
    header("Location: dashboard.php");
    exit;
}

header("Location: auth/login.html");
exit;
?>
