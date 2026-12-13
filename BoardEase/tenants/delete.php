
<?php
require_once "../includes/auth_check.php";
require_once "../db_connect.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit;
}

$tenant_id = filter_input(INPUT_POST, "tenant_id", FILTER_VALIDATE_INT);

if (!$tenant_id || $tenant_id <= 0) {
    header("Location: index.php");
    exit;
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        "SELECT room_id FROM tenants WHERE tenant_id = ?"
    );
    $stmt->execute([$tenant_id]);
    $tenant = $stmt->fetch();

    if (!$tenant) {
        throw new Exception("Tenant not found.");
    }

    $room_id = (int) $tenant["room_id"];

    $roomStmt = $pdo->prepare(
        "SELECT capacity, room_status FROM rooms
         WHERE room_id = ? FOR UPDATE"
    );
    $roomStmt->execute([$room_id]);
    $room = $roomStmt->fetch();

    if (!$room) {
        throw new Exception("Room not found.");
    }

    $delete = $pdo->prepare(
        "DELETE FROM tenants WHERE tenant_id = ?"
    );
    $delete->execute([$tenant_id]);

    if ($room["room_status"] !== "Maintenance") {
        $count = $pdo->prepare(
            "SELECT COUNT(*) FROM tenants WHERE room_id = ?"
        );
        $count->execute([$room_id]);

        $remaining = (int) $count->fetchColumn();

        $status = ($remaining >= (int) $room["capacity"])
            ? "Occupied"
            : "Available";

        $update = $pdo->prepare(
            "UPDATE rooms SET room_status = ? WHERE room_id = ?"
        );
        $update->execute([$status, $room_id]);
    }

    $pdo->commit();

    header("Location: index.php?success=deleted");
    exit;

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());
    header("Location: index.php?error=delete_failed");
    exit;
}
?>
