<?php
require_once "../includes/auth_check.php";
require_once "../db_connect.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $room_number = trim($_POST["room_number"] ?? "");
    $room_type = trim($_POST["room_type"] ?? "");
    $monthly_rent = $_POST["monthly_rent"] ?? "";
    $capacity = $_POST["capacity"] ?? "";
    $gender_preference = $_POST["gender_preference"] ?? "";
    $accepted_room_types = trim($_POST["accepted_room_types"] ?? "");
    $nearby_facilities = trim($_POST["nearby_facilities"] ?? "");

    $image_path = null;
    $uploaded_file = null;

    if (
        $room_number === "" ||
        $room_type === "" ||
        $monthly_rent === "" ||
        $capacity === "" ||
        $gender_preference === "" ||
        $accepted_room_types === "" ||
        $nearby_facilities === ""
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
    } elseif (
        !isset($_FILES["room_image"]) ||
        $_FILES["room_image"]["error"] !== UPLOAD_ERR_OK
    ) {
        $error = "Please select a room image.";
    } elseif ($_FILES["room_image"]["size"] > 5 * 1024 * 1024) {
        $error = "Image size must not exceed 5MB.";
    } else {
        $upload_directory = __DIR__ . "/../images/";

        $allowed_types = [
            "image/jpeg" => "jpg",
            "image/png" => "png",
            "image/webp" => "webp"
        ];

        if (!is_dir($upload_directory)) {
            mkdir($upload_directory, 0755, true);
        }

        $file_info = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file(
            $file_info,
            $_FILES["room_image"]["tmp_name"]
        );
        finfo_close($file_info);

        if (!isset($allowed_types[$mime_type])) {
            $error = "Only JPG, PNG, and WEBP images are allowed.";
        } elseif (
            getimagesize($_FILES["room_image"]["tmp_name"]) === false
        ) {
            $error = "The uploaded file is not a valid image.";
        } elseif (
            !is_dir($upload_directory) ||
            !is_writable($upload_directory)
        ) {
            $error = "The images folder is not writable.";
        } else {
            $filename = bin2hex(random_bytes(16)) . "." . $allowed_types[$mime_type];
            $destination = $upload_directory . $filename;

            if (
                move_uploaded_file(
                    $_FILES["room_image"]["tmp_name"],
                    $destination
                )
            ) {
                $image_path = "images/" . $filename;
                $uploaded_file = $destination;

                try {
                    $stmt = $pdo->prepare("
                        INSERT INTO rooms
                        (
                            room_number,
                            room_type,
                            monthly_rent,
                            capacity,
                            gender_preference,
                            image_path,
                            accepted_room_types,
                            nearby_facilities,
                            room_status
                        )
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Available')
                    ");

                    $stmt->execute([
                        $room_number,
                        $room_type,
                        $monthly_rent,
                        $capacity,
                        $gender_preference,
                        $image_path,
                        $accepted_room_types,
                        $nearby_facilities
                    ]);

                    header("Location: index.php?success=added");
                    exit;

                } catch (PDOException $e) {
                    if ($uploaded_file && file_exists($uploaded_file)) {
                        unlink($uploaded_file);
                    }

                    if ($e->getCode() === "23000") {
                        $error = "Room number already exists.";
                    } else {
                        error_log($e->getMessage());
                        $error = "Unable to add room. Please try again.";
                    }
                }
            } else {
                $error = "Unable to upload the room image. Please try again.";
            }
        }
    }
}
?>

<?php require_once "../includes/header.php"; ?>
<?php require_once "../includes/sidebar.php"; ?>

<main class="main-content">

    <header class="topbar">
        <h1>Add Room</h1>
        <p>Register a new boarding house room.</p>
    </header>

    <section class="recent-section">

        <h2>Room Information</h2>

        <?php if ($error !== ""): ?>
            <p class="error-message">
                <?= htmlspecialchars($error) ?>
            </p>
        <?php endif; ?>

        <form
            method="POST"
            class="tenant-form"
            enctype="multipart/form-data"
        >

            <label>Room Number</label>
            <input
                type="text"
                name="room_number"
                maxlength="20"
                required
                value="<?= htmlspecialchars($_POST["room_number"] ?? "") ?>"
            >

            <label>Room Type</label>
            <select name="room_type" required>
                <option value="">Select Room Type</option>
                <option value="Single Room" <?= ($_POST["room_type"] ?? "") === "Single Room" ? "selected" : "" ?>>
                    Single Room
                </option>
                <option value="Shared Room" <?= ($_POST["room_type"] ?? "") === "Shared Room" ? "selected" : "" ?>>
                    Shared Room
                </option>
                <option value="Family Room" <?= ($_POST["room_type"] ?? "") === "Family Room" ? "selected" : "" ?>>
                    Family Room
                </option>
            </select>

            <label>Monthly Rent (₱)</label>
            <input
                type="number"
                name="monthly_rent"
                min="0.01"
                step="0.01"
                required
                value="<?= htmlspecialchars($_POST["monthly_rent"] ?? "") ?>"
            >

            <label>Room Capacity</label>
            <input
                type="number"
                name="capacity"
                min="1"
                step="1"
                required
                value="<?= htmlspecialchars($_POST["capacity"] ?? "") ?>"
            >

            <label>Gender Preference</label>
            <select name="gender_preference" required>
                <option value="">Select Gender Preference</option>
                <option value="Male" <?= ($_POST["gender_preference"] ?? "") === "Male" ? "selected" : "" ?>>
                    Male
                </option>
                <option value="Female" <?= ($_POST["gender_preference"] ?? "") === "Female" ? "selected" : "" ?>>
                    Female
                </option>
                <option value="Male/Female" <?= ($_POST["gender_preference"] ?? "") === "Male/Female" ? "selected" : "" ?>>
                    Male / Female
                </option>
            </select>

            <label>Accepted Room Arrangements</label>
            <textarea
                name="accepted_room_types"
                rows="3"
                placeholder="Example: Solo&#10;Double&#10;Shared"
                required
            ><?= htmlspecialchars($_POST["accepted_room_types"] ?? "") ?></textarea>

            <small>
                Enter the room arrangements accepted for this accommodation.
                You can put each arrangement on a separate line.
            </small>

            <label>Facilities and Nearby Establishments</label>
            <textarea
                name="nearby_facilities"
                rows="4"
                placeholder="Example: Near USM Main Gate&#10;Near USM Avenue&#10;Near 7-Eleven"
                required
            ><?= htmlspecialchars($_POST["nearby_facilities"] ?? "") ?></textarea>

            <small>
                Enter nearby establishments and facilities.
                Put each item on a separate line.
            </small>

            <label>Room Image</label>
            <input
                type="file"
                name="room_image"
                accept=".jpg,.jpeg,.png,.webp"
                required
            >

            <small>
                Accepted formats: JPG, PNG, WEBP. Maximum size: 5MB.
            </small>

            <div class="form-buttons">
                <button type="submit" class="save-btn">
                    Save Room
                </button>

                <a href="index.php" class="cancel-btn">
                    Cancel
                </a>
            </div>

        </form>

    </section>

</main>

<?php require_once "../includes/footer.php"; ?>
