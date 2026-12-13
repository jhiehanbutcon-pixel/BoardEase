
<aside class="sidebar" id="sidebar">
    <div class="brand">
        <div class="brand-content">
            <h2>BoardEase</h2>
            <p>Boarding House System</p>
        </div>

        <button type="button" class="sidebar-toggle" id="sidebarToggle" aria-label="Toggle sidebar">
            ☰
        </button>
    </div>

    <nav>
        <a href="/BoardEase/dashboard.php">
            <span class="nav-icon">⌂</span>
            <span class="nav-text">Dashboard</span>
        </a>

        <a href="/BoardEase/tenants/index.php">
            <span class="nav-icon">♙</span>
            <span class="nav-text">Tenants</span>
        </a>

        <a href="/BoardEase/rooms/index.php">
            <span class="nav-icon">▦</span>
            <span class="nav-text">Rooms</span>
        </a>
    </nav>

    <div class="sidebar-bottom">
        <form action="/BoardEase/auth/logout.php" method="POST">
            <button type="submit" class="logout-btn">
                <span class="nav-icon">↪</span>
                <span class="nav-text">Logout</span>
            </button>
        </form>
    </div>
</aside>
