
<?php
require_once "../includes/auth_check.php";
require_once "../db_connect.php";

$stmt = $pdo->query("
    SELECT rooms.*,
        (SELECT COUNT(*) FROM tenants
         WHERE tenants.room_id = rooms.room_id) AS occupants
    FROM rooms
    ORDER BY rooms.room_id ASC
");

$rooms = $stmt->fetchAll();

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<main class="main-content">

    <div class="page-content">

        <div class="page-header room-management-header">
            <div class="room-header-text">
                <h1>Room Management</h1>
                <p>Manage your boarding house room advertisements.</p>
            </div>

            <a href="add.php" class="btn btn-primary add-room-header-btn">
                <span>+</span> Add Room
            </a>
        </div>

        <?php if (isset($_GET["success"]) && $_GET["success"] === "added"): ?>
            <p class="success-message">Room successfully added!</p>
        <?php endif; ?>

        <?php if (count($rooms) > 0): ?>

            <div class="room-grid">

                <?php foreach ($rooms as $room): ?>

                    <?php
                    $roomId = (int)$room["room_id"];
                    $capacity = (int)$room["capacity"];
                    $occupants = (int)$room["occupants"];
                    $availableSlots = max(0, $capacity - $occupants);

                    $storedImage = trim($room["image_path"] ?? "");

                    if ($storedImage !== "") {
                        $storedImage = str_replace("\\", "/", $storedImage);
                        $storedImage = preg_replace('#^/?BoardEase/#', '', $storedImage);

                        $imagePath = "/BoardEase/" . implode(
                            "/",
                            array_map("rawurlencode", explode("/", ltrim($storedImage, "/")))
                        );
                    } else {
                        $imagePath = "/BoardEase/images/default-room.jpg";
                    }
                    ?>

                    <div class="room-card">

                        <div class="room-image-container">

                            <img
                                src="<?= htmlspecialchars($imagePath) ?>"
                                alt="Room <?= htmlspecialchars($room["room_number"]) ?>"
                                onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                            >

                            <div class="empty-state" style="display:none;">
                                Image not available
                            </div>

                        </div>

                        <div class="room-card-content">

                            <h2>
                                Room <?= htmlspecialchars($room["room_number"]) ?>
                            </h2>

                            <span class="room-gender">
                                Accepting:
                                <?= htmlspecialchars($room["gender_preference"]) ?>
                            </span>

                            <p>
                                <strong>Monthly Rent:</strong>
                                ₱<?= number_format((float)$room["monthly_rent"], 2) ?>
                            </p>

                            <p class="room-capacity">
                                <strong>Capacity:</strong>
                                <?= $capacity ?> tenants
                            </p>

                            <p class="room-capacity">
                                <strong>Current Occupants:</strong>
                                <?= $occupants ?> / <?= $capacity ?>
                            </p>

                            <p class="room-capacity">
                                <strong>Available Slots:</strong>
                                <?= $availableSlots ?>
                            </p>

                            <a
                                href="view.php?id=<?= $roomId ?>"
                                class="view-details-btn"
                            >
                                View Details
                            </a>

                            <div class="room-actions">

                                <a
                                    href="edit.php?id=<?= $roomId ?>"
                                    class="edit-btn"
                                >
                                    Edit
                                </a>

                                <form
                                    action="delete.php"
                                    method="POST"
                                    onsubmit="return confirm('Are you sure you want to delete this room?');"
                                >
                                    <input
                                        type="hidden"
                                        name="room_id"
                                        value="<?= $roomId ?>"
                                    >

                                    <button type="submit" class="delete-btn">
                                        Delete
                                    </button>
                                </form>

                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="empty-state">
                <h3>No rooms found</h3>
                <p>Click Add Room to create your first room advertisement.</p>
            </div>

        <?php endif; ?>

    </div>

</main>

<?php require_once "../includes/footer.php"; ?>
