
<?php
require_once "../includes/auth_check.php";
require_once "../db_connect.php";

$tenant_id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$tenant_id || $tenant_id <= 0) {
    header("Location: index.php");
    exit;
}

$stmt = $pdo->prepare(
    "SELECT * FROM tenants WHERE tenant_id = ?"
);
$stmt->execute([$tenant_id]);
$tenant = $stmt->fetch();

if (!$tenant) {
    header("Location: index.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $full_name = trim($_POST["full_name"] ?? "");
    $contact_number = trim($_POST["contact_number"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $room_id = (int) ($_POST["room_id"] ?? 0);
    $move_in_date = $_POST["move_in_date"] ?? "";

    if (
        $full_name === "" ||
        $contact_number === "" ||
        $email === "" ||
        $room_id <= 0 ||
        $move_in_date === ""
    ) {
        $error = "Please complete all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif (strlen($full_name) > 100 || strlen($contact_number) > 20) {
        $error = "Some fields exceed the allowed length.";
    } elseif (!preg_match('/^[0-9+\-\s()]+$/', $contact_number)) {
        $error = "Please enter a valid contact number.";
    } else {
        try {
            $pdo->beginTransaction();

            $checkEmail = $pdo->prepare(
                "SELECT COUNT(*) FROM tenants
                 WHERE email = ? AND tenant_id != ?"
            );
            $checkEmail->execute([$email, $tenant_id]);

            if ($checkEmail->fetchColumn() > 0) {
                throw new Exception("Email address is already registered.");
            }

            $roomStmt = $pdo->prepare(
                "SELECT room_id, capacity, room_status
                 FROM rooms
                 WHERE room_id = ?
                 FOR UPDATE"
            );
            $roomStmt->execute([$room_id]);
            $room = $roomStmt->fetch();

            if (!$room || $room["room_status"] === "Maintenance") {
                throw new Exception("Selected room is not available.");
            }

            $countStmt = $pdo->prepare(
                "SELECT COUNT(*) FROM tenants
                 WHERE room_id = ? AND tenant_id != ?"
            );
            $countStmt->execute([$room_id, $tenant_id]);
            $occupants = (int) $countStmt->fetchColumn();

            if ($occupants >= (int) $room["capacity"]) {
                throw new Exception("Selected room is already full.");
            }

            $update = $pdo->prepare(
                "UPDATE tenants
                 SET full_name = ?,
                     contact_number = ?,
                     email = ?,
                     room_id = ?,
                     move_in_date = ?
                 WHERE tenant_id = ?"
            );

            $update->execute([
                $full_name,
                $contact_number,
                $email,
                $room_id,
                $move_in_date,
                $tenant_id
            ]);

            $status = ($occupants + 1 >= (int) $room["capacity"])
                ? "Occupied"
                : "Available";

            $updateRoom = $pdo->prepare(
                "UPDATE rooms SET room_status = ? WHERE room_id = ?"
            );
            $updateRoom->execute([$status, $room_id]);

            if ((int) $tenant["room_id"] !== $room_id) {
                $oldRoom = (int) $tenant["room_id"];

                $oldCount = $pdo->prepare(
                    "SELECT COUNT(*) FROM tenants WHERE room_id = ?"
                );
                $oldCount->execute([$oldRoom]);

                $oldStatus = ((int) $oldCount->fetchColumn() >= 1)
                    ? "Occupied"
                    : "Available";

                $updateRoom->execute([$oldStatus, $oldRoom]);
            }

            $pdo->commit();

            header("Location: index.php?success=updated");
            exit;

        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $error = $e->getMessage();
        }
    }
}

$rooms = $pdo->query(
    "SELECT rooms.room_id, rooms.room_number,
            rooms.room_type, rooms.monthly_rent,
            rooms.capacity,
            (SELECT COUNT(*) FROM tenants
             WHERE tenants.room_id = rooms.room_id) AS occupants
     FROM rooms
     WHERE rooms.room_status != 'Maintenance'
     ORDER BY rooms.room_number"
)->fetchAll();

?>

<?php include "../includes/header.php"; ?>
<?php include "../includes/sidebar.php"; ?>

<main class="main-content">

    <header class="topbar">
        <h1>Edit Tenant</h1>
        <p>Update tenant information.</p>
    </header>

    <section class="recent-section">

        <h2>Tenant Information</h2>

        <?php if ($error !== ""): ?>
            <p class="error-message">
                <?php echo htmlspecialchars($error); ?>
            </p>
        <?php endif; ?>

        <form method="POST" class="tenant-form">

            <label>Full Name</label>
            <input type="text" name="full_name"
                maxlength="100" required
                value="<?php echo htmlspecialchars($_POST["full_name"] ?? $tenant["full_name"]); ?>">

            <label>Contact Number</label>
            <input type="text" name="contact_number"
                maxlength="20" required
                value="<?php echo htmlspecialchars($_POST["contact_number"] ?? $tenant["contact_number"]); ?>">

            <label>Email Address</label>
            <input type="email" name="email"
                maxlength="100" required
                value="<?php echo htmlspecialchars($_POST["email"] ?? $tenant["email"]); ?>">

            <label>Assign Room</label>
            <select name="room_id" required>
                <option value="">Select a room</option>

                <?php foreach ($rooms as $room): ?>
                    <?php
                    $isCurrentRoom = (int) $room["room_id"] === (int) $tenant["room_id"];
                    $availableSlots = (int) $room["capacity"] - (int) $room["occupants"];
                    ?>

                    <?php if ($availableSlots > 0 || $isCurrentRoom): ?>
                        <option value="<?php echo $room["room_id"]; ?>"
                            <?php echo (($_POST["room_id"] ?? $tenant["room_id"]) == $room["room_id"]) ? "selected" : ""; ?>>
                            Room <?php echo htmlspecialchars($room["room_number"]); ?>
                            - <?php echo htmlspecialchars($room["room_type"]); ?>
                            - ₱<?php echo number_format($room["monthly_rent"], 2); ?>
                        </option>
                    <?php endif; ?>
                <?php endforeach; ?>

            </select>

            <label>Move-in Date</label>
            <input type="date" name="move_in_date"
                required
                value="<?php echo htmlspecialchars($_POST["move_in_date"] ?? $tenant["move_in_date"]); ?>">

            <div class="form-buttons">
                <button type="submit" class="save-btn">Update Tenant</button>
                <a href="index.php" class="cancel-btn">Cancel</a>
            </div>

        </form>

    </section>

</main>

<?php include "../includes/footer.php"; ?>
