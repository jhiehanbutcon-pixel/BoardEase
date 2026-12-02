
const API_URL = "http://localhost:8080/api";

document.addEventListener("DOMContentLoaded", () => {
    const navLinks = document.querySelectorAll(".nav-link");

    navLinks.forEach(link => {
        link.addEventListener("click", function (event) {
            event.preventDefault();

            const page = this.dataset.page;
            showPage(page);
        });
    });

    const startingPage = window.location.hash.replace("#", "") || "dashboard";
    showPage(startingPage);
});

function showPage(page) {
    const validPages = ["dashboard", "properties", "tenants", "payments"];

    if (!validPages.includes(page)) {
        page = "dashboard";
    }

    // Hide all pages
    document.querySelectorAll(".page-view").forEach(section => {
        section.classList.add("hidden");
    });

    // Show selected page
    const selectedPage = document.getElementById(page);

    if (selectedPage) {
        selectedPage.classList.remove("hidden");
    }

    // Update active navigation
    document.querySelectorAll(".nav-link").forEach(link => {
        link.classList.remove("active");

        if (link.dataset.page === page) {
            link.classList.add("active");
        }
    });

    // Update page heading
    const titles = {
        dashboard: ["Dashboard", "Welcome to your rental management overview."],
        properties: ["Properties", "Manage your boarding house properties."],
        tenants: ["Tenants", "Manage your registered tenants."],
        payments: ["Payments", "Monitor your rental payments."]
    };

    document.getElementById("pageTitle").textContent = titles[page][0];
    document.getElementById("pageSubtitle").textContent = titles[page][1];

    history.replaceState(null, "", "#" + page);

    // Load selected page data
    if (page === "dashboard") loadDashboard();
    if (page === "properties") loadProperties();
    if (page === "tenants") loadTenants();
    if (page === "payments") loadPayments();
}

async function getData(endpoint) {
    try {
        const response = await fetch(`${API_URL}${endpoint}`);

        if (!response.ok) throw new Error("Server error");

        return await response.json();
    } catch (error) {
        console.error(error);
        return null;
    }
}

async function loadDashboard() {
    const data = await getData("");

    if (!data) return;

    document.getElementById("totalProperties").textContent = data.totalProperties ?? 0;
    document.getElementById("availableRooms").textContent = data.availableRooms ?? 0;
    document.getElementById("totalTenants").textContent = data.totalTenants ?? 0;
    document.getElementById("pendingPayments").textContent = data.pendingPayments ?? 0;
}

async function loadProperties() {
    const properties = await getData("/properties");
    const container = document.getElementById("propertyList");

    if (!properties) {
        container.innerHTML = "<p>Unable to load properties.</p>";
        return;
    }

    container.innerHTML = properties.map(property => `
        <div class="property-card">
            <h3>${escapeHTML(property.name)}</h3>
            <p>📍 ${escapeHTML(property.location)}</p>
            <p>Rooms: ${property.total_rooms}</p>
            <p>Available: ${property.available_rooms}</p>
            <p>Monthly Rent: ₱${property.monthly_rent}</p>
            <button onclick="viewProperty(${property.id})">View Details</button>
        </div>
    `).join("");
}

async function loadTenants() {
    const tenants = await getData("/tenants");
    const tbody = document.getElementById("tenantTableBody");

    if (!tenants) {
        tbody.innerHTML = "<tr><td colspan='5'>Unable to load tenants.</td></tr>";
        return;
    }

    tbody.innerHTML = tenants.map(tenant => `
        <tr>
            <td>${tenant.id}</td>
            <td>${escapeHTML(tenant.full_name)}</td>
            <td>${escapeHTML(tenant.contact_number)}</td>
            <td>${escapeHTML(tenant.room_number)}</td>
            <td>₱${tenant.monthly_rent}</td>
        </tr>
    `).join("");
}

async function loadPayments() {
    const payments = await getData("/payments");
    const tbody = document.getElementById("paymentTableBody");

    if (!payments) {
        tbody.innerHTML = "<tr><td colspan='5'>Unable to load payments.</td></tr>";
        return;
    }

    tbody.innerHTML = payments.map(payment => `
        <tr>
            <td>${payment.id}</td>
            <td>${payment.tenant_id}</td>
            <td>₱${payment.amount}</td>
            <td>${escapeHTML(payment.payment_date)}</td>
            <td class="${payment.status === "Paid" ? "status-paid" : "status-pending"}">
                ${escapeHTML(payment.status)}
            </td>
        </tr>
    `).join("");
}

async function addProperty() {
    const name = prompt("Enter property name:");
    if (!name) return;

    const location = prompt("Enter property location:");
    const totalRooms = Number(prompt("Enter total rooms:"));
    const rent = Number(prompt("Enter monthly rent:"));

    if (!location || !Number.isInteger(totalRooms) || totalRooms < 1 ||
        !Number.isFinite(rent) || rent <= 0) {
        alert("Please enter valid property details.");
        return;
    }

    const response = await sendData("/properties", {
        name,
        location,
        total_rooms: totalRooms,
        monthly_rent: rent
    });

    if (response) {
        alert("Property added successfully!");
        loadProperties();
        loadDashboard();
    }
}

async function addTenant() {
    const fullName = prompt("Enter tenant full name:");
    if (!fullName) return;

    const contact = prompt("Enter contact number:");
    const room = prompt("Enter room number:");
    const rent = Number(prompt("Enter monthly rent:"));
    const propertyId = Number(prompt("Enter property ID:"));

    if (!contact || !room || !Number.isFinite(rent) || rent <= 0 ||
        !Number.isInteger(propertyId) || propertyId < 1) {
        alert("Please enter valid tenant details.");
        return;
    }

    const response = await sendData("/tenants", {
        full_name: fullName,
        contact_number: contact,
        room_number: room,
        monthly_rent: rent,
        property_id: propertyId
    });

    if (response) {
        alert("Tenant added successfully!");
        loadTenants();
        loadDashboard();
    }
}

async function addPayment() {
    const tenantId = Number(prompt("Enter tenant ID:"));
    const amount = Number(prompt("Enter payment amount:"));
    const date = prompt("Enter payment date (YYYY-MM-DD):");

    if (!Number.isInteger(tenantId) || tenantId < 1 ||
        !Number.isFinite(amount) || amount <= 0 ||
        !date || !/^\d{4}-\d{2}-\d{2}$/.test(date)) {
        alert("Please enter valid payment details.");
        return;
    }

    const response = await sendData("/payments", {
        tenant_id: tenantId,
        amount,
        payment_date: date,
        status: "Paid"
    });

    if (response) {
        alert("Payment added successfully!");
        loadPayments();
        loadDashboard();
    }
}

async function sendData(endpoint, data) {
    try {
        const response = await fetch(`${API_URL}${endpoint}`, {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify(data)
        });

        if (!response.ok) throw new Error("Unable to save data.");

        return await response.json();
    } catch (error) {
        alert("Error connecting to backend.");
        console.error(error);
        return null;
    }
}

function viewProperty(id) {
    alert("Property ID: " + id);
}

function escapeHTML(value) {
    return String(value ?? "").replace(/[&<>"']/g, char => ({
        "&": "&amp;",
        "<": "&lt;",
        ">": "&gt;",
        '"': "&quot;",
        "'": "&#39;"
    })[char]);
}
