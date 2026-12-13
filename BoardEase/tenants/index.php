
<?php
require_once "../includes/auth_check.php";
require_once "../db_connect.php";

$search = trim($_GET["search"] ?? "");

if ($search !== "") {
    $stmt = $pdo->prepare(
        "SELECT tenants.*, rooms.room_number
         FROM tenants
         INNER JOIN rooms ON tenants.room_id = rooms.room_id
         WHERE tenants.full_name LIKE ?
            OR tenants.contact_number LIKE ?
            OR tenants.email LIKE ?
            OR rooms.room_number LIKE ?
         ORDER BY tenants.tenant_id DESC"
    );

    $keyword = "%" . $search . "%";

    $stmt->execute([
        $keyword,
        $keyword,
        $keyword,
        $keyword
    ]);
} else {
    $stmt = $pdo->query(
        "SELECT tenants.*, rooms.room_number
         FROM tenants
         INNER JOIN rooms ON tenants.room_id = rooms.room_id
         ORDER BY tenants.tenant_id DESC"
    );
}

$tenants = $stmt->fetchAll();
?>

<?php include "../includes/header.php"; ?>
<?php include "../includes/sidebar.php"; ?>

<main class="main-content">

    <header class="topbar">
        <div>
            <h1>Tenant Management</h1>
            <p>Manage your boarding house tenants.</p>
        </div>
    </header>

    <section class="recent-section">

        <div class="tenant-header">
            <h2>Tenant List</h2>
            <a href="add.php" class="add-btn">+ Add Tenant</a>
        </div>

        <?php if (isset($_GET["success"]) && $_GET["success"] === "deleted"): ?>
            <p class="success-message">Tenant deleted successfully!</p>
        <?php elseif (isset($_GET["error"])): ?>
            <p class="error-message">Unable to delete tenant. Please try again.</p>
        <?php endif; ?>

        <form method="GET" class="search-form">
            <input
                type="text"
                name="search"
                placeholder="Search by name, contact, email, or room..."
                value="<?php echo htmlspecialchars($search); ?>"
            >

            <button type="submit" class="save-btn">Search</button>

            <a href="index.php" class="cancel-btn">Clear</a>
        </form>

        <table>
            <thead>
                <tr>
                    <th>Full Name</th>
                    <th>Contact Number</th>
                    <th>Email</th>
                    <th>Room</th>
                    <th>Move-in Date</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>
                <?php if (count($tenants) > 0): ?>

                    <?php foreach ($tenants as $tenant): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($tenant["full_name"]); ?></td>
                            <td><?php echo htmlspecialchars($tenant["contact_number"]); ?></td>
                            <td><?php echo htmlspecialchars($tenant["email"]); ?></td>
                            <td><?php echo htmlspecialchars($tenant["room_number"]); ?></td>
                            <td><?php echo htmlspecialchars($tenant["move_in_date"]); ?></td>

                            <td>
                                <a href="view.php?id=<?php echo (int)$tenant["tenant_id"]; ?>">View</a>

                                <a href="edit.php?id=<?php echo (int)$tenant["tenant_id"]; ?>">Edit</a>

                                <form action="delete.php" method="POST" class="delete-form"
                                      onsubmit="return confirmDelete()">

                                    <input type="hidden" name="tenant_id"
                                           value="<?php echo (int)$tenant["tenant_id"]; ?>">

                                    <button type="submit" class="delete-btn">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php else: ?>
                    <tr>
                        <td colspan="6">
                            <?php echo $search !== "" ? "No matching tenants found." : "No tenants registered yet."; ?>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <p>
            Total results: <?php echo count($tenants); ?>
        </p>

    </section>

</main>

<?php include "../includes/footer.php"; ?>
