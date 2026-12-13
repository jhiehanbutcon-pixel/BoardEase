<?php
require_once "includes/auth_check.php";
require_once "db_connect.php";

$totalTenants = $pdo->query(
    "SELECT COUNT(*) FROM tenants"
)->fetchColumn();

$roomSummary = $pdo->query(
    "SELECT
        COUNT(*) AS total_rooms,
        COALESCE(SUM(
            CASE
                WHEN COALESCE(t.occupants, 0) < r.capacity THEN 1
                ELSE 0
            END
        ), 0) AS available_rooms,
        COALESCE(SUM(
            CASE
                WHEN COALESCE(t.occupants, 0) >= r.capacity THEN 1
                ELSE 0
            END
        ), 0) AS occupied_rooms,
        COALESCE(SUM(
            CASE
                WHEN COALESCE(t.occupants, 0) > 0 THEN r.monthly_rent
                ELSE 0
            END
        ), 0) AS estimated_monthly_rent
    FROM rooms r
    LEFT JOIN (
        SELECT room_id, COUNT(*) AS occupants
        FROM tenants
        GROUP BY room_id
    ) t ON r.room_id = t.room_id"
)->fetch();

$totalRooms = (int)$roomSummary["total_rooms"];
$availableRooms = (int)$roomSummary["available_rooms"];
$occupiedRooms = (int)$roomSummary["occupied_rooms"];
$estimatedMonthlyRent = (float)$roomSummary["estimated_monthly_rent"];

$recentTenants = $pdo->query(
    "SELECT full_name, email, move_in_date
     FROM tenants
     ORDER BY tenant_id DESC
     LIMIT 5"
)->fetchAll();
?>

<?php include "includes/header.php"; ?>
<?php include "includes/sidebar.php"; ?>

<main class="main-content">

    <header class="topbar">
        <div>
            <h1>Dashboard</h1>
            <p>Welcome back, <?php echo htmlspecialchars($_SESSION["admin_username"]); ?>!</p>
        </div>
    </header>

    <section class="dashboard-cards">

        <div class="stat-card">
            <h3>Total Tenants</h3>
            <p><?php echo $totalTenants; ?></p>
        </div>

        <div class="stat-card">
            <h3>Total Rooms</h3>
            <p><?php echo $totalRooms; ?></p>
        </div>

        <div class="stat-card">
            <h3>Available Rooms</h3>
            <p><?php echo $availableRooms; ?></p>
        </div>

        <div class="stat-card">
            <h3>Occupied Rooms</h3>
            <p><?php echo $occupiedRooms; ?></p>
        </div>

        <div class="stat-card">
            <h3>Estimated Monthly Rental Value</h3>
            <p>₱<?php echo number_format($estimatedMonthlyRent, 2); ?></p>
        </div>

    </section>

    <section class="recent-section">

        <h2>Recent Tenants</h2>

        <table>
            <thead>
                <tr>
                    <th>Tenant Name</th>
                    <th>Email</th>
                    <th>Move-in Date</th>
                </tr>
            </thead>

            <tbody>
                <?php if (count($recentTenants) > 0): ?>
                    <?php foreach ($recentTenants as $tenant): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($tenant["full_name"]); ?></td>
                            <td><?php echo htmlspecialchars($tenant["email"]); ?></td>
                            <td><?php echo htmlspecialchars($tenant["move_in_date"]); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="3">No tenants registered yet.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

    </section>

</main>

<?php include "includes/footer.php"; ?>
