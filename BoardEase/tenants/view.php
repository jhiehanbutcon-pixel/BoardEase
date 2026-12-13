
<?php
require_once "../includes/auth_check.php";
require_once "../db_connect.php";

$tenant_id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$tenant_id || $tenant_id <= 0) {
    header("Location: index.php");
    exit;
}

$stmt = $pdo->prepare(
    "SELECT tenants.*, rooms.room_number,
            rooms.room_type, rooms.monthly_rent
     FROM tenants
     INNER JOIN rooms ON tenants.room_id = rooms.room_id
     WHERE tenants.tenant_id = ?"
);

$stmt->execute([$tenant_id]);
$tenant = $stmt->fetch();

if (!$tenant) {
    header("Location: index.php");
    exit;
}
?>

<?php include "../includes/header.php"; ?>
<?php include "../includes/sidebar.php"; ?>

<main class="main-content">

    <header class="topbar">
        <h1>Tenant Details</h1>
        <p>View complete tenant information.</p>
    </header>

    <section class="recent-section">

        <h2><?php echo htmlspecialchars($tenant["full_name"]); ?></h2>

        <div class="details-list">

            <p><strong>Tenant ID:</strong>
                <?php echo $tenant["tenant_id"]; ?></p>

            <p><strong>Full Name:</strong>
                <?php echo htmlspecialchars($tenant["full_name"]); ?></p>

            <p><strong>Contact Number:</strong>
                <?php echo htmlspecialchars($tenant["contact_number"]); ?></p>

            <p><strong>Email Address:</strong>
                <?php echo htmlspecialchars($tenant["email"]); ?></p>

            <p><strong>Room Number:</strong>
                <?php echo htmlspecialchars($tenant["room_number"]); ?></p>

            <p><strong>Room Type:</strong>
                <?php echo htmlspecialchars($tenant["room_type"]); ?></p>

            <p><strong>Monthly Rent:</strong>
                ₱<?php echo number_format($tenant["monthly_rent"], 2); ?></p>

            <p><strong>Move-in Date:</strong>
                <?php echo htmlspecialchars($tenant["move_in_date"]); ?></p>

        </div>

        <div class="form-buttons">
            <a href="edit.php?id=<?php echo $tenant["tenant_id"]; ?>"
               class="add-btn">Edit Tenant</a>

            <a href="index.php" class="cancel-btn">Back to List</a>
        </div>

    </section>

</main>

<?php include "../includes/footer.php"; ?>
