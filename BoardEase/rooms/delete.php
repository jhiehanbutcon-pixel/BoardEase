<?php
require_once "../includes/auth_check.php";
require_once "../db_connect.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit;
}

$room_id = filter_input(INPUT_POST, "room_id", FILTER_VALIDATE_INT);

if (!$room_id) {
    header("Location: index.php?error=invalid");
    exit;
}

try {
    $stmt = $pdo->prepare(
        "DELETE FROM rooms WHERE room_id = ?"
    );

    $stmt->execute([$room_id]);

    if ($stmt->rowCount() > 0) {
        header("Location: index.php?success=deleted");
    } else {
        header("Location: index.php?error=notfound");
    }

    exit;

} catch (PDOException $e) {
    if ($e->getCode() === "23000") {
        header("Location: index.php?error=occupied");
    } else {
        error_log($e->getMessage());
        header("Location: index.php?error=failed");
    }

    exit;
}
?>
