
<?php
require_once "../includes/auth_check.php";
require_once "../db_connect.php";

$error = "";

$room_id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$room_id) {
    header("Location: index.php");
    exit;
}

$stmt = $pdo->prepare("
    SELECT r.*, COUNT(t.tenant_id) AS occupants
    FROM rooms r
    LEFT JOIN tenants t ON r.room_id = t.room_id
    WHERE r.room_id = ?
    GROUP BY r.room_id
");
$stmt->execute([$room_id]);
$room = $stmt->fetch();

if (!$room) {
    header("Location: index.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $room_number = trim($_POST["room_number"] ?? "");
    $room_type = trim($_POST["room_type"] ?? "");
    $monthly_rent = $_POST["monthly_rent"] ?? "";
    $capacity = $_POST["capacity"] ?? "";
    $gender_preference = $_POST["gender_preference"] ?? "";
    $image_path = $room["image_path"];

    if (
        $room_number === "" ||
        $room_type === "" ||
        $monthly_rent === "" ||
        $capacity === "" ||
        $gender_preference === ""
    ) {
        $error = "Please complete all required fields.";
    } elseif (
        strlen($room_number) > 20 ||
        strlen($room_type) > 50
    ) {
        $error = "Room information exceeds the allowed length.";
    } elseif (
        !is_numeric($monthly_rent) ||
        !is_numeric($capacity) ||
        (float)$monthly_rent <= 0 ||
        (int)$capacity <= 0 ||
        (string)(int)$capacity !== (string)$capacity
    ) {
        $error = "Please enter a valid rent and room capacity.";
    } elseif (
        !in_array($gender_preference, ["Male", "Female", "Male/Female"], true)
    ) {
        $error = "Please select a valid gender preference.";
    } elseif ((int)$capacity < (int)$room["occupants"]) {
        $error = "Capacity cannot be lower than the current number of occupants.";
    } else {
        $new_image_file = null;
        $old_image_file = null;

        if (
            isset($_FILES["room_image"]) &&
            $_FILES["room_image"]["error"] !== UPLOAD_ERR_NO_FILE
        ) {
            if ($_FILES["room_image"]["error"] !== UPLOAD_ERR_OK) {
                $error = "Unable to upload the image. Please try again.";
            } elseif ($_FILES["room_image"]["size"] > 5 * 1024 * 1024) {
                $error = "Image size must not exceed 5MB.";
            } else {
                $upload_directory = __DIR__ . "/../images/";

                $allowed_types = [
                    "image/jpeg" => "jpg",
                    "image/png" => "png",
                    "image/webp" => "webp"
                ];

                $file_info = finfo_open(FILEINFO_MIME_TYPE);
                $mime_type = finfo_file($file_info, $_FILES["room_image"]["tmp_name"]);
                finfo_close($file_info);

                if (!isset($allowed_types[$mime_type])) {
                    $error = "Only JPG, PNG, and WEBP images are allowed.";
                } elseif (getimagesize($_FILES["room_image"]["tmp_name"]) === false) {
                    $error = "The uploaded file is not a valid image.";
                } elseif (!is_dir($upload_directory) || !is_writable($upload_directory)) {
                    $error = "The images folder is missing or not writable.";
                } else {
                    $filename = bin2hex(random_bytes(16)) . "." . $allowed_types[$mime_type];
                    $destination = $upload_directory . $filename;

                    if (move_uploaded_file($_FILES["room_image"]["tmp_name"], $destination)) {
                        $new_image_file = $destination;
                        $image_path = "images/" . $filename;
                    } else {
                        $error = "Unable to save the new room image.";
                    }
                }
            }
        }

        if ($error === "") {
            try {
                $stmt = $pdo->prepare("
                    UPDATE rooms
                    SET room_number = ?,
                        room_type = ?,
                        monthly_rent = ?,
                        capacity = ?,
                        gender_preference = ?,
                        image_path = ?
                    WHERE room_id = ?
                ");

                $stmt->execute([
                    $room_number,
                    $room_type,
                    $monthly_rent,
                    $capacity,
                    $gender_preference,
                    $image_path,
                    $room_id
                ]);

                if ($new_image_file !== null && !empty($room["image_path"])) {
                    $old_image_file = __DIR__ . "/../" . $room["image_path"];

                    if (
                        is_file($old_image_file) &&
                        realpath(dirname($old_image_file)) === realpath(__DIR__ . "/../images")
                    ) {
                        unlink($old_image_file);
                    }
                }

                header("Location: index.php?success=updated");
                exit;

            } catch (PDOException $e) {
                if ($new_image_file !== null && file_exists($new_image_file)) {
                    unlink($new_image_file);
                }

                if ($e->getCode() === "23000") {
                    $error = "Room number already exists.";
                } else {
                    error_log($e->getMessage());
                    $error = "Unable to update room. Please try again.";
                }
            }
        }
    }

    $room["room_number"] = $room_number;
    $room["room_type"] = $room_type;
    $room["monthly_rent"] = $monthly_rent;
    $room["capacity"] = $capacity;
    $room["gender_preference"] = $gender_preference;
}
?>

<?php include "../includes/header.php"; ?>
<?php include "../includes/sidebar.php"; ?>

<main class="main-content">

    <header class="topbar">
        <h1>Edit Room</h1>
        <p>Update the room information.</p>
    </header>

    <section class="recent-section">

        <h2>Room Information</h2>

        <?php if ($error !== ""): ?>
            <p class="error-message">
                <?php echo htmlspecialchars($error); ?>
            </p>
        <?php endif; ?>

        <form method="POST" class="tenant-form" enctype="multipart/form-data">

            <label>Room Number</label>
            <input
                type="text"
                name="room_number"
                maxlength="20"
                required
                value="<?php echo htmlspecialchars($room["room_number"]); ?>"
            >

            <label>Room Type</label>
            <select name="room_type" required>
                <option value="Single Room" <?php echo $room["room_type"] === "Single Room" ? "selected" : ""; ?>>Single Room</option>
                <option value="Shared Room" <?php echo $room["room_type"] === "Shared Room" ? "selected" : ""; ?>>Shared Room</option>
                <option value="Family Room" <?php echo $room["room_type"] === "Family Room" ? "selected" : ""; ?>>Family Room</option>
            </select>

            <label>Monthly Rent (₱)</label>
            <input
                type="number"
                name="monthly_rent"
                min="0.01"
                step="0.01"
                required
                value="<?php echo htmlspecialchars((string)$room["monthly_rent"]); ?>"
            >

            <label>Room Capacity</label>
            <input
                type="number"
                name="capacity"
                min="1"
                step="1"
                required
                value="<?php echo htmlspecialchars((string)$room["capacity"]); ?>"
            >

            <label>Gender Preference</label>
            <select name="gender_preference" required>
                <option value="Male" <?php echo $room["gender_preference"] === "Male" ? "selected" : ""; ?>>Male</option>
                <option value="Female" <?php echo $room["gender_preference"] === "Female" ? "selected" : ""; ?>>Female</option>
                <option value="Male/Female" <?php echo $room["gender_preference"] === "Male/Female" ? "selected" : ""; ?>>Male / Female</option>
            </select>

            <label>Current Room Image</label>

            <?php if (!empty($room["image_path"])): ?>
                <img
                    src="../<?php echo htmlspecialchars($room["image_path"]); ?>"
                    alt="Current room image"
                    style="width: 220px; height: 150px; object-fit: cover; border-radius: 10px;"
                >
            <?php else: ?>
                <p>No room image uploaded.</p>
            <?php endif; ?>

            <label>Upload New Image (Optional)</label>
            <input
                type="file"
                name="room_image"
                accept=".jpg,.jpeg,.png,.webp"
            >
            <small>Accepted formats: JPG, PNG, WEBP. Maximum size: 5MB. Leave empty to keep the current image.</small>

            <div class="form-buttons">
                <button type="submit" class="save-btn">Update Room</button>
                <a href="index.php" class="cancel-btn">Cancel</a>
            </div>

        </form>

    </section>

</main>

<?php include "../includes/footer.php"; ?>
