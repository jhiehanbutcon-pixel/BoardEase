
<?php
require_once "../includes/auth_check.php";
require_once "../db_connect.php";

$roomId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$roomId || $roomId <= 0) {
    header("Location: index.php");
    exit;
}

$stmt = $pdo->prepare("
    SELECT rooms.*,
        (SELECT COUNT(*) FROM tenants
         WHERE tenants.room_id = rooms.room_id) AS occupants
    FROM rooms
    WHERE rooms.room_id = ?
");

$stmt->execute([$roomId]);
$room = $stmt->fetch();

if (!$room) {
    echo "Room not found. <a href='index.php'>Back to Rooms</a>";
    exit;
}

$tenantStmt = $pdo->prepare("
    SELECT tenant_id, full_name, contact_number, email, move_in_date
    FROM tenants
    WHERE room_id = ?
    ORDER BY tenant_id DESC
");

$tenantStmt->execute([$roomId]);
$tenants = $tenantStmt->fetchAll();

$facilities = preg_split(
    '/\r\n|\r|\n/',
    $room["nearby_facilities"] ?? ""
);

$roomTypes = preg_split(
    '/\r\n|\r|\n/',
    $room["accepted_room_types"] ?? ""
);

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

$capacity = (int)$room["capacity"];
$occupants = (int)$room["occupants"];
$availableSlots = max(0, $capacity - $occupants);

if (($room["room_status"] ?? "") === "Maintenance") {
    $status = "Maintenance";
    $statusClass = "maintenance";
} elseif ($occupants >= $capacity) {
    $status = "Occupied";
    $statusClass = "occupied";
} else {
    $status = "Available";
    $statusClass = "available";
}

$roomTypes = array_filter(array_map("trim", $roomTypes));
$facilities = array_filter(array_map("trim", $facilities));

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<main class="main-content">

    <div class="room-detail-page">

        <div class="admin-room-heading">

            <div>
                <a href="index.php" class="back-link">
                    ← Back to Rooms
                </a>

                <h1>Room <?= htmlspecialchars($room["room_number"]) ?></h1>
                <p>Complete room information and occupancy records.</p>
            </div>

            <a href="edit.php?id=<?= $roomId ?>" class="admin-room-edit-btn">
                Edit Room
            </a>

        </div>

        <div class="admin-room-profile">

            <div class="admin-room-photo">
                <img
                    src="<?= htmlspecialchars($imagePath) ?>"
                    alt="Room <?= htmlspecialchars($room["room_number"]) ?>"
                    onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                >

                <div class="empty-state" style="display:none;">
                    Room image is not available.
                </div>
            </div>

            <div class="admin-room-overview">

                <div>
                    <span class="admin-room-label">ROOM NUMBER</span>
                    <h2><?= htmlspecialchars($room["room_number"]) ?></h2>
                    <p><?= htmlspecialchars($room["room_type"]) ?></p>
                </div>

                <span class="admin-room-status <?= $statusClass ?>">
                    <?= htmlspecialchars($status) ?>
                </span>

                <div class="admin-room-rent">
                    <span>Monthly Rental</span>
                    <h2>₱<?= number_format((float)$room["monthly_rent"], 2) ?></h2>
                </div>

            </div>

        </div>

        <div class="admin-room-stats">

            <div class="admin-room-stat">
                <span>Maximum Capacity</span>
                <h2><?= $capacity ?></h2>
                <small>Tenants</small>
            </div>

            <div class="admin-room-stat">
                <span>Current Occupants</span>
                <h2><?= $occupants ?></h2>
                <small>Registered tenants</small>
            </div>

            <div class="admin-room-stat">
                <span>Available Slots</span>
                <h2><?= $availableSlots ?></h2>
                <small>Remaining spaces</small>
            </div>

            <div class="admin-room-stat">
                <span>Gender Preference</span>
                <h2 class="admin-room-stat-text">
                    <?= htmlspecialchars($room["gender_preference"]) ?>
                </h2>
                <small>Accepted tenants</small>
            </div>

        </div>

        <div class="admin-room-sections">

            <section class="admin-room-section">

                <div class="admin-section-heading">
                    <h3>Rental Information</h3>
                    <p>Room rental details and payment arrangements.</p>
                </div>

                <div class="admin-info-grid">

                    <div class="admin-info-item">
                        <span>Room ID</span>
                        <strong>#<?= $roomId ?></strong>
                    </div>

                    <div class="admin-info-item">
                        <span>Room Number</span>
                        <strong><?= htmlspecialchars($room["room_number"]) ?></strong>
                    </div>

                    <div class="admin-info-item">
                        <span>Room Type</span>
                        <strong><?= htmlspecialchars($room["room_type"]) ?></strong>
                    </div>

                    <div class="admin-info-item">
                        <span>Monthly Rent</span>
                        <strong>₱<?= number_format((float)$room["monthly_rent"], 2) ?></strong>
                    </div>

                    <div class="admin-info-item">
                        <span>Payment Terms</span>
                        <strong><?= htmlspecialchars($room["payment_terms"] ?: "Not specified") ?></strong>
                    </div>

                    <div class="admin-info-item">
                        <span>Gender Preference</span>
                        <strong><?= htmlspecialchars($room["gender_preference"]) ?></strong>
                    </div>

                </div>

            </section>

            <section class="admin-room-section">

                <div class="admin-section-heading">
                    <h3>Occupancy Information</h3>
                    <p>Current room occupancy and available spaces.</p>
                </div>

                <div class="admin-info-grid">

                    <div class="admin-info-item">
                        <span>Maximum Capacity</span>
                        <strong><?= $capacity ?> tenants</strong>
                    </div>

                    <div class="admin-info-item">
                        <span>Current Occupants</span>
                        <strong><?= $occupants ?> / <?= $capacity ?></strong>
                    </div>

                    <div class="admin-info-item">
                        <span>Available Slots</span>
                        <strong><?= $availableSlots ?> slot(s)</strong>
                    </div>

                    <div class="admin-info-item">
                        <span>Room Status</span>
                        <strong><?= htmlspecialchars($status) ?></strong>
                    </div>

                </div>

            </section>

            <section class="admin-room-section">

                <div class="admin-section-heading">
                    <h3>Assigned Tenants</h3>
                    <p>List of tenants currently assigned to this room.</p>
                </div>

                <?php if (count($tenants) > 0): ?>

                    <div class="admin-tenant-table-wrapper">

                        <table class="admin-tenant-table">
                            <thead>
                                <tr>
                                    <th>Tenant Name</th>
                                    <th>Contact Number</th>
                                    <th>Email</th>
                                    <th>Move-in Date</th>
                                    <th>Action</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php foreach ($tenants as $tenant): ?>
                                    <tr>
                                        <td>
                                            <strong>
                                                <?= htmlspecialchars($tenant["full_name"]) ?>
                                            </strong>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($tenant["contact_number"]) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($tenant["email"]) ?>
                                        </td>

                                        <td>
                                            <?= !empty($tenant["move_in_date"])
                                                ? date("M d, Y", strtotime($tenant["move_in_date"]))
                                                : "Not specified" ?>
                                        </td>

                                        <td>
                                            <a
                                                href="../tenants/view.php?id=<?= (int)$tenant["tenant_id"] ?>"
                                                class="admin-tenant-view-btn"
                                            >
                                                View
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>

                    </div>

                <?php else: ?>

                    <div class="admin-no-tenants">
                        <h4>No Tenants Assigned</h4>
                        <p>There are currently no tenants assigned to this room.</p>
                    </div>

                <?php endif; ?>

            </section>

            <section class="admin-room-section">

                <div class="admin-section-heading">
                    <h3>Accepted Room Arrangements</h3>
                    <p>Room arrangements accepted for this accommodation.</p>
                </div>

                <?php if (count($roomTypes) > 0): ?>
                    <div class="admin-detail-tags">
                        <?php foreach ($roomTypes as $type): ?>
                            <span><?= htmlspecialchars($type) ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="admin-muted">No room arrangements specified.</p>
                <?php endif; ?>

            </section>

            <section class="admin-room-section">

                <div class="admin-section-heading">
                    <h3>Facilities and Nearby Establishments</h3>
                    <p>Nearby places and facilities around the boarding house.</p>
                </div>

                <?php if (count($facilities) > 0): ?>
                    <ul class="admin-detail-list">
                        <?php foreach ($facilities as $facility): ?>
                            <li><?= htmlspecialchars($facility) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="admin-muted">No nearby facilities specified.</p>
                <?php endif; ?>

            </section>

            <section class="admin-room-section">

                <div class="admin-section-heading">
                    <h3>Utilities and Amenities</h3>
                    <p>Additional room facilities and utility arrangements.</p>
                </div>

                <div class="admin-info-grid">

                    <div class="admin-info-item">
                        <span>Parking Availability</span>
                        <strong>
                            <?= $room["parking_available"] ? "Available" : "Not Available" ?>
                        </strong>
                    </div>

                    <div class="admin-info-item">
                        <span>Water Bill</span>
                        <strong>
                            <?= $room["water_bill_included"] ? "Included" : "Not Included" ?>
                        </strong>
                    </div>

                    <div class="admin-info-item">
                        <span>Electricity Bill</span>
                        <strong>
                            <?= $room["electricity_bill_included"] ? "Included" : "Not Included" ?>
                        </strong>
                    </div>

                </div>

            </section>

        </div>

        <div class="admin-room-footer">
            <a href="index.php" class="back-room-button">
                ← Back to Room Management
            </a>

            <a href="edit.php?id=<?= $roomId ?>" class="admin-room-edit-btn">
                Edit Room Information
            </a>
        </div>

    </div>

</main>

<?php require_once "../includes/footer.php"; ?>

