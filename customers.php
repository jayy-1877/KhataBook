<?php
session_start();

if (!isset($_SESSION['username'])) {
    header("Location: index.php");
    exit();
}

/* CSRF token used by the delete button */
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once "db.php";

$username = $_SESSION['username'];
$adminId = (int) $_SESSION["admin_id"];

/* Customer summary cards */
$summarySql = "
    SELECT
        COUNT(c.id) AS total_customers,
        COALESCE(SUM(CASE
            WHEN COALESCE(cr.total_credit, 0) > 0 THEN 1
            ELSE 0
        END), 0) AS customers_with_credit,
        COALESCE(SUM(COALESCE(cr.total_credit, 0)), 0) AS total_credit,
        COALESCE(SUM(
            COALESCE(cr.total_credit, 0) - COALESCE(p.total_paid, 0)
        ), 0) AS total_outstanding
    FROM customer c
    LEFT JOIN (
        SELECT customer_id, SUM(amount) AS total_credit
        FROM credit
        GROUP BY customer_id
    ) cr ON c.id = cr.customer_id
    LEFT JOIN (
        SELECT customer_id, SUM(amount) AS total_paid
        FROM payment
        GROUP BY customer_id
    ) p ON c.id = p.customer_id
     WHERE c.admin_id = $adminId
";

$summaryResult = mysqli_query($conn, $summarySql);
$summary = mysqli_fetch_assoc($summaryResult);

/* Customer list */
$customerSql = "
    SELECT
        c.id,
        c.name,
        c.mobile,
        c.address,
        c.created_at,
        COALESCE(cr.total_credit, 0) AS total_credit,
        COALESCE(p.total_paid, 0) AS total_paid
    FROM customer c
    LEFT JOIN (
        SELECT customer_id, SUM(amount) AS total_credit
        FROM credit
        GROUP BY customer_id
    ) cr ON c.id = cr.customer_id
    LEFT JOIN (
        SELECT customer_id, SUM(amount) AS total_paid
        FROM payment
        GROUP BY customer_id
    ) p ON c.id = p.customer_id
     WHERE c.admin_id = $adminId
    ORDER BY c.id DESC
";

$customers = mysqli_query($conn, $customerSql);

/* Counts for the filter chips */
$dueCount = 0;
$clearCount = 0;
while ($tmp = mysqli_fetch_assoc($customers)) {
    if ($tmp["total_credit"] - $tmp["total_paid"] > 0) { $dueCount++; } else { $clearCount++; }
}
mysqli_data_seek($customers, 0);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Customers - KHATA BOOK</title>

   <link rel="stylesheet" href="style.css?v=2">

    <style>
        .toast { margin-bottom: 18px; padding: 12px 16px; color: #6ee7b7; background: rgba(16,185,129,.14);
            border: 1px solid rgba(16,185,129,.35); border-radius: 8px; transition: opacity .4s; }
        .toast-error { color: #fca5a5; background: rgba(239,68,68,.14); border-color: rgba(239,68,68,.35); }

        .list-head { display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap; }
        .add-compact { padding: 10px 18px; color: #fff; background: #0878ed; border-radius: 8px;
            text-decoration: none; font-weight: 600; white-space: nowrap; transition: transform .15s, box-shadow .15s; }
        .add-compact:hover { transform: translateY(-1px); box-shadow: 0 6px 16px rgba(8,120,237,.35); }

        .list-tools { display: flex; justify-content: space-between; align-items: center; gap: 16px;
            flex-wrap: wrap; margin: 18px 0 6px; }
        .chips { display: flex; gap: 8px; flex-wrap: wrap; }
        .chip { padding: 8px 14px; color: #c9d7e8; background: #17283d; border: 1px solid #304761;
            border-radius: 999px; font: inherit; font-size: 14px; font-weight: 600; cursor: pointer; }
        .chip span { margin-left: 6px; padding: 1px 8px; background: rgba(255,255,255,.1); border-radius: 999px; font-size: 12px; }
        .chip:hover { border-color: #1683ff; }
        .chip.active { color: #fff; background: #0878ed; border-color: #0878ed; }

        .cust-cell { display: flex; align-items: center; gap: 12px; }
        .cust-cell small { display: block; color: #8fa3bd; font-size: 12px; margin-top: 2px; }
        .avatar { display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;
            width: 38px; height: 38px; color: #fff; font-weight: 700; border-radius: 50%; }

        .mini-bar { width: 110px; height: 5px; margin-top: 6px; background: #304761; border-radius: 999px; overflow: hidden; }
        .mini-bar span { display: block; height: 100%; background: #10b981; border-radius: 999px; }
        .bar-label { display: block; margin-top: 3px; color: #8fa3bd; font-size: 11px; }

        .edit-btn { display: inline-block; padding: 7px 12px; background: #d97706; color: #fff;
            text-decoration: none; border-radius: 5px; font-size: 12px; }
        .edit-btn:hover { background: #b45309; }

        #customerTable tbody tr { transition: background .15s; }
        #customerTable tbody tr:hover { background: rgba(22,131,255,.07); }
    </style>
</head>

<body>

<div class="dashboard-container">

    <aside class="sidebar">

        <div class="logo">
            <div class="logo-icon">
                <img src="assets/shop.svg" alt="KHATA BOOK Logo">
            </div>

            <div>
                <h2>KHATA BOOK</h2>
                <p>Apna Khata, Apni Dukaan</p>
            </div>
        </div>

        <hr>

        <nav>
            <a href="dashboard.php">
                <img src="assets/home.svg" class="nav-icon" alt=""> Dashboard
            </a>

            <a href="customers.php" class="active">
                <img src="assets/users.svg" class="nav-icon" alt=""> Customer Management
            </a>

            <a href="credit.php">
                <img src="assets/credit.svg" class="nav-icon" alt=""> Credit Entry
            </a>

            <a href="payment.php">
                <img src="assets/payment.svg" class="nav-icon" alt=""> Payment Entry
            </a>

            <a href="reports.php">
                <img src="assets/reports.svg" class="nav-icon" alt=""> Reports
            </a>
            <a href="profile.php"><img src="assets/user.svg" class="nav-icon" alt=""> My Profile</a>
        </nav>

        <div class="sidebar-bottom">
            <a href="logout.php">
                <img src="assets/logout.svg" class="nav-icon" alt=""> Logout
            </a>
        </div>

    </aside>

    <main class="main-content">

        <header class="topbar">

            <div>
                <h1>Customer Management</h1>
                <p>Manage your customers and their credit information</p>
            </div>

            <div class="user-info">
                <img src="assets/user.svg" alt="">
                Welcome, <?php echo htmlspecialchars($username); ?>
            </div>

        </header>

        <?php
    $toast = "";
    if (isset($_GET["added"])) { $toast = "Customer added successfully."; }
    if (isset($_GET["updated"])) { $toast = "Customer updated successfully."; }
    if (isset($_GET["deleted"]) && $_GET["deleted"] == "1") { $toast = "Customer deleted successfully."; }
    $toastError = (isset($_GET["deleted"]) && $_GET["deleted"] == "0");
?>
        <?php if ($toast !== ""): ?>
            <div class="toast" id="toast"><?php echo htmlspecialchars($toast); ?></div>
        <?php elseif ($toastError): ?>
            <div class="toast toast-error" id="toast">Customer could not be deleted.</div>
        <?php endif; ?>

        <section class="cards">

            <div class="card blue">
                <div class="card-icon">
                    <img src="assets/card-users.svg" alt="Customers">
                </div>

                <div>
                    <p>Total Customers</p>
                    <h2><?php echo $summary["total_customers"]; ?></h2>
                    <span>Registered customers</span>
                </div>
            </div>

            <div class="card green">
                <div class="card-icon">
                    <img src="assets/card-credit.svg" alt="Credit">
                </div>

                <div>
                    <p>Customers With Credit</p>
                    <h2><?php echo $summary["customers_with_credit"]; ?></h2>
                    <span>Active credit accounts</span>
                </div>
            </div>

            <div class="card orange">
                <div class="card-icon">
                    <img src="assets/card-payment.svg" alt="Payments">
                </div>

                <div>
                    <p>Total Credit</p>
                    <h2>₹<?php echo number_format($summary["total_credit"], 2); ?></h2>
                    <span>Credit given</span>
                </div>
            </div>

            <div class="card purple">
                <div class="card-icon">
                    <img src="assets/card-alert.svg" alt="Due">
                </div>

                <div>
                    <p>Total Outstanding</p>
                    <h2>₹<?php echo number_format($summary["total_outstanding"], 2); ?></h2>
                    <span>Amount due</span>
                </div>
            </div>

        </section>

        <section class="panel">

            <div class="list-head">

                <div>
                    <h2>Customer List</h2>
                    <p class="panel-subtitle">Tap a filter or search by name or phone</p>
                </div>

                <a href="add_customer.php" class="add-compact">+ Add Customer</a>

            </div>

            <div class="list-tools">

                <div class="chips">
                    <button type="button" class="chip active" data-filter="all" onclick="setFilter('all', this)">
                        All <span><?php echo $dueCount + $clearCount; ?></span>
                    </button>
                    <button type="button" class="chip" data-filter="due" onclick="setFilter('due', this)">
                        Due <span><?php echo $dueCount; ?></span>
                    </button>
                    <button type="button" class="chip" data-filter="clear" onclick="setFilter('clear', this)">
                        Clear <span><?php echo $clearCount; ?></span>
                    </button>
                </div>

                <div class="customer-search">
                    <input
                        type="text"
                        id="customerSearch"
                        placeholder="Search customer..."
                        onkeyup="applyFilters()"
                    >
                </div>

            </div>

            <div class="table-container">

                <table id="customerTable">

                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Customer</th>
                            <th>Total Credit</th>
                            <th>Total Paid</th>
                            <th>Outstanding</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (mysqli_num_rows($customers) > 0): ?>

                            <?php $number = 1; ?>

                            <?php while ($customer = mysqli_fetch_assoc($customers)): ?>

                                <?php
                                    $outstanding =
                                        $customer["total_credit"] -
                                        $customer["total_paid"];

                                    if ($outstanding > 0) {
                                        $status = "Due";
                                        $statusClass = "due";
                                    } else {
                                        $status = "Clear";
                                        $statusClass = "payment";
                                    }
                                ?>

                                <?php
                                    $initial = mb_strtoupper(mb_substr(trim($customer["name"]), 0, 1));
                                    $hue = ((int) $customer["id"] * 47) % 360;
                                    $paidPct = $customer["total_credit"] > 0
                                        ? min(100, round($customer["total_paid"] / $customer["total_credit"] * 100))
                                        : 0;
                                ?>

                                <tr data-status="<?php echo $outstanding > 0 ? 'due' : 'clear'; ?>">
                                    <td><?php echo $number++; ?></td>

                                    <td>
                                        <div class="cust-cell">
                                            <span class="avatar" style="background: hsl(<?php echo $hue; ?>, 60%, 45%);">
                                                <?php echo htmlspecialchars($initial); ?>
                                            </span>
                                            <div>
                                                <strong><?php echo htmlspecialchars($customer["name"]); ?></strong>
                                                <small><?php echo htmlspecialchars($customer["mobile"]); ?></small>
                                            </div>
                                        </div>
                                    </td>

                                    <td>₹<?php echo number_format($customer["total_credit"], 2); ?></td>

                                    <td>₹<?php echo number_format($customer["total_paid"], 2); ?></td>

                                    <td>
                                        <strong class="<?php echo $outstanding > 0 ? 'amount-due' : ''; ?>">
                                            ₹<?php echo number_format($outstanding, 2); ?>
                                        </strong>
                                        <div class="mini-bar"><span style="width: <?php echo $paidPct; ?>%;"></span></div>
                                        <small class="bar-label"><?php echo $paidPct; ?>% paid</small>
                                    </td>

                                    <td>
                                        <span class="status <?php echo $statusClass; ?>">
                                            <?php echo $status; ?>
                                        </span>
                                    </td>

                                    <td>
                                        <div class="customer-actions">

                                            <a href="details_customer.php?id=<?php echo (int) $customer['id']; ?>" class="view-btn">View</a>

                                            <a href="edit_customer.php?id=<?php echo (int) $customer['id']; ?>" class="edit-btn">Edit</a>

                                            <form
                                                action="delete_customer.php"
                                                method="POST"
                                                onsubmit="return confirm('Delete this customer? All their credit and payment history will also be deleted. This cannot be undone.');"
                                            >
                                                <input type="hidden" name="customer_id" value="<?php echo (int) $customer['id']; ?>">
                                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                                                <button type="submit" class="delete-btn">Delete</button>
                                            </form>

                                        </div>
                                    </td>
                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="7" style="text-align: center;">
                                    No customers found. Click “Add Customer” to add one.
                                </td>
                            </tr>

                        <?php endif; ?>

                        <tr id="noMatch" style="display: none;">
                            <td colspan="7" style="text-align: center;">No customers match your filter.</td>
                        </tr>

                    </tbody>

                </table>

            </div>

        </section>

        <footer>
            © 2026 KHATA BOOK
        </footer>

    </main>

</div>

<script>

let currentFilter = "all";

function setFilter(filter, btn) {
    currentFilter = filter;
    document.querySelectorAll(".chip").forEach(c => c.classList.remove("active"));
    btn.classList.add("active");
    applyFilters();
}

function applyFilters() {
    const text = document.getElementById("customerSearch").value.toLowerCase();
    const rows = document.querySelectorAll("#customerTable tbody tr[data-status]");
    let visible = 0;

    rows.forEach(row => {
        const matchText = row.textContent.toLowerCase().includes(text);
        const matchFilter = currentFilter === "all" || row.dataset.status === currentFilter;
        const show = matchText && matchFilter;
        row.style.display = show ? "" : "none";
        if (show) visible++;
    });

    const empty = document.getElementById("noMatch");
    if (empty) empty.style.display = (rows.length > 0 && visible === 0) ? "" : "none";
}

const toast = document.getElementById("toast");
if (toast) {
    setTimeout(() => {
        toast.style.opacity = "0";
        setTimeout(() => toast.remove(), 400);
    }, 3000);
}

</script>

</body>
</html>