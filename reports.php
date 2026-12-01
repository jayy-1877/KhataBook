<?php
session_start();

if (!isset($_SESSION['username']) || !isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

require_once "db.php";

$username = $_SESSION['username'];
$adminId  = (int) $_SESSION['admin_id'];

/* ---------- Customers for the filter dropdown ---------- */
$stmt = mysqli_prepare($conn, "SELECT id, name FROM customer WHERE admin_id = ? ORDER BY name");
mysqli_stmt_bind_param($stmt, "i", $adminId);
mysqli_stmt_execute($stmt);
$customerList = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
mysqli_stmt_close($stmt);
$ownedIds = array_column($customerList, "id");

/* ---------- Read and validate filters ---------- */
function validDate($s) {
    $d = DateTime::createFromFormat("Y-m-d", $s);
    return $d && $d->format("Y-m-d") === $s;
}

$fCustomer = (int) ($_GET["customer_id"] ?? 0);
$fType     = $_GET["type"] ?? "";
$fFrom     = trim($_GET["from"] ?? "");
$fTo       = trim($_GET["to"] ?? "");

if (!in_array($fCustomer, $ownedIds)) $fCustomer = 0;
if (!in_array($fType, ["Credit", "Payment"], true)) $fType = "";
if ($fFrom !== "" && !validDate($fFrom)) $fFrom = "";
if ($fTo !== ""   && !validDate($fTo))   $fTo = "";

/* ---------- Build the query ---------- */
$sql = "
    SELECT * FROM (
        SELECT cr.id AS id, c.id AS customer_id, c.name AS customer_name,
               cr.credit_date AS txn_date, 'Credit' AS txn_type,
               cr.amount AS amount, cr.description AS description
        FROM credit cr
        INNER JOIN customer c ON cr.customer_id = c.id
        WHERE c.admin_id = ?

        UNION ALL

        SELECT p.id, c.id, c.name,
               p.payment_date, 'Payment',
               p.amount, 'Payment received'
        FROM payment p
        INNER JOIN customer c ON p.customer_id = c.id
        WHERE c.admin_id = ?
    ) AS t
    WHERE 1 = 1";

$types  = "ii";
$params = [$adminId, $adminId];

if ($fCustomer > 0) { $sql .= " AND customer_id = ?"; $types .= "i"; $params[] = $fCustomer; }
if ($fType !== "")  { $sql .= " AND txn_type = ?";    $types .= "s"; $params[] = $fType; }
if ($fFrom !== "")  { $sql .= " AND txn_date >= ?";   $types .= "s"; $params[] = $fFrom; }
if ($fTo !== "")    { $sql .= " AND txn_date <= ?";   $types .= "s"; $params[] = $fTo; }

$sql .= " ORDER BY txn_date DESC, id DESC";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$rows = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

/* ---------- Totals ---------- */
$totalCredit = 0.0;
$totalPaid   = 0.0;
foreach ($rows as $r) {
    if ($r["txn_type"] === "Credit") $totalCredit += (float) $r["amount"];
    else                             $totalPaid   += (float) $r["amount"];
}
$balance = $totalCredit - $totalPaid;

/* ---------- CSV export (same filters) ---------- */
if (isset($_GET["export"]) && $_GET["export"] === "csv") {
    header("Content-Type: text/csv; charset=utf-8");
    header("Content-Disposition: attachment; filename=udhaar_report_" . date("Y-m-d") . ".csv");
    $out = fopen("php://output", "w");
    fwrite($out, "\xEF\xBB\xBF"); // so Excel reads UTF-8 correctly
    fputcsv($out, ["Date", "Customer", "Type", "Amount", "Description"]);
    foreach ($rows as $r) {
        fputcsv($out, [$r["txn_date"], $r["customer_name"], $r["txn_type"],
                       number_format((float) $r["amount"], 2, ".", ""), $r["description"]]);
    }
    fputcsv($out, []);
    fputcsv($out, ["", "", "Total Credit", number_format($totalCredit, 2, ".", "")]);
    fputcsv($out, ["", "", "Total Paid", number_format($totalPaid, 2, ".", "")]);
    fputcsv($out, ["", "", "Balance", number_format($balance, 2, ".", "")]);
    fclose($out);
    exit();
}

$exportUrl = "reports.php?" . http_build_query(array_merge($_GET, ["export" => "csv"]));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - KHATA BOOK</title>
    <link rel="stylesheet" href="style.css?v=2">
    <style>
        .filter-form { display:flex; flex-wrap:wrap; gap:14px; align-items:flex-end; margin-top:14px; }
        .filter-form .field { display:flex; flex-direction:column; min-width:160px; flex:1; }
        .filter-form label { margin-bottom:6px; color:#c9d7e8; font-size:13px; font-weight:600; }
        .filter-form input, .filter-form select {
            padding:10px 12px; color:white; background:#17283d; border:1px solid #304761;
            border-radius:7px; font:inherit; outline:none;
        }
        .filter-form input:focus, .filter-form select:focus {
            border-color:#1683ff; box-shadow:0 0 0 3px rgba(22,131,255,.2);
        }
        .btn-row { display:flex; gap:10px; flex-wrap:wrap; }
        .rep-btn { padding:10px 16px; border:0; border-radius:7px; color:white; background:#0878ed;
            text-decoration:none; font:inherit; font-weight:600; cursor:pointer; }
        .rep-btn.grey { background:#304761; }
        .rep-btn.green { background:#059669; }
        .totals-row td { font-weight:700; border-top:2px solid #304761; }
        .print-title { display:none; }

        @media print {
            .sidebar, .topbar .user-info, .no-print, footer { display:none !important; }
            .print-title { display:block; margin-bottom:10px; }
            body, .main-content, .panel, .dashboard-container { background:#fff !important; color:#000 !important; box-shadow:none !important; }
            .main-content { margin:0 !important; padding:0 !important; width:100% !important; }
            table, th, td { color:#000 !important; background:#fff !important; border:1px solid #999 !important; }
            .status { color:#000 !important; background:#fff !important; border:1px solid #999 !important; }
            .card { border:1px solid #999 !important; background:#fff !important; color:#000 !important; }
            .card h2, .card p, .card span { color:#000 !important; }
        }
    </style>
</head>
<body>
<div class="dashboard-container">

    <aside class="sidebar">
        <div class="logo">
            <div class="logo-icon"><img src="assets/shop.svg" alt="KHATA BOOK Logo"></div>
            <div>
                <h2>KHATA BOOK</h2>
                <p>Apna Khata, Apni Dukaan</p>
            </div>
        </div>
        <hr>
        <nav>
            <a href="dashboard.php"><img src="assets/home.svg" class="nav-icon" alt=""> Dashboard</a>
            <a href="customers.php"><img src="assets/users.svg" class="nav-icon" alt=""> Customer Management</a>
            <a href="credit.php"><img src="assets/credit.svg" class="nav-icon" alt=""> Credit Entry</a>
            <a href="payment.php"><img src="assets/payment.svg" class="nav-icon" alt=""> Payment Entry</a>
            <a href="reports.php" class="active"><img src="assets/reports.svg" class="nav-icon" alt=""> Reports</a>
            <a href="profile.php"><img src="assets/user.svg" class="nav-icon" alt=""> My Profile</a>
        </nav>
        <div class="sidebar-bottom">
            <a href="logout.php"><img src="assets/logout.svg" class="nav-icon" alt=""> Logout</a>
        </div>
    </aside>

    <main class="main-content">
        <header class="topbar">
            <div>
                <h1>Reports</h1>
                <p>Complete credit and payment history</p>
            </div>
            <div class="user-info">
                <img src="assets/user.svg" alt="">
                Welcome, <?php echo htmlspecialchars($username); ?>
            </div>
        </header>

        <section class="panel no-print">
            <h2>Filter Report</h2>
            <form method="GET" class="filter-form">
                <div class="field">
                    <label for="customer_id">Customer</label>
                    <select name="customer_id" id="customer_id">
                        <option value="0">All customers</option>
                        <?php foreach ($customerList as $c): ?>
                            <option value="<?php echo (int) $c['id']; ?>" <?php echo $fCustomer === (int) $c['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($c['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="type">Type</label>
                    <select name="type" id="type">
                        <option value="">Credit and Payment</option>
                        <option value="Credit"  <?php echo $fType === "Credit"  ? "selected" : ""; ?>>Credit only</option>
                        <option value="Payment" <?php echo $fType === "Payment" ? "selected" : ""; ?>>Payment only</option>
                    </select>
                </div>

                <div class="field">
                    <label for="from">From date</label>
                    <input type="date" name="from" id="from" value="<?php echo htmlspecialchars($fFrom); ?>">
                </div>

                <div class="field">
                    <label for="to">To date</label>
                    <input type="date" name="to" id="to" value="<?php echo htmlspecialchars($fTo); ?>">
                </div>

                <div class="btn-row">
                    <button type="submit" class="rep-btn">Apply</button>
                    <a href="reports.php" class="rep-btn grey">Reset</a>
                </div>
            </form>
        </section>

        <section class="cards">
            <div class="card green">
                <div class="card-icon"><img src="assets/card-credit.svg" alt="Credit"></div>
                <div>
                    <p>Credit Given</p>
                    <h2>₹<?php echo number_format($totalCredit, 2); ?></h2>
                    <span>In selected range</span>
                </div>
            </div>
            <div class="card orange">
                <div class="card-icon"><img src="assets/card-payment.svg" alt="Payments"></div>
                <div>
                    <p>Payments Received</p>
                    <h2>₹<?php echo number_format($totalPaid, 2); ?></h2>
                    <span>In selected range</span>
                </div>
            </div>
            <div class="card purple">
                <div class="card-icon"><img src="assets/card-alert.svg" alt="Balance"></div>
                <div>
                    <p>Net Balance</p>
                    <h2>₹<?php echo number_format($balance, 2); ?></h2>
                    <span>Credit minus payments</span>
                </div>
            </div>
            <div class="card blue">
                <div class="card-icon"><img src="assets/card-users.svg" alt="Entries"></div>
                <div>
                    <p>Transactions</p>
                    <h2><?php echo count($rows); ?></h2>
                    <span>Matching entries</span>
                </div>
            </div>
        </section>

        <section class="panel">
            <div class="search-header">
                <div>
                    <h2>Transaction History</h2>
                    <p class="panel-subtitle">
                        <?php echo $fFrom !== "" ? "From " . date("d M Y", strtotime($fFrom)) : "From the beginning"; ?>
                        <?php echo $fTo   !== "" ? " to "  . date("d M Y", strtotime($fTo))   : " to today"; ?>
                    </p>
                </div>
                <div class="btn-row no-print">
                    <a href="<?php echo htmlspecialchars($exportUrl); ?>" class="rep-btn green">Export CSV</a>
                    <button type="button" class="rep-btn grey" onclick="window.print()">Print</button>
                </div>
            </div>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>#</th><th>Date</th><th>Customer</th><th>Type</th><th>Amount</th><th>Description</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (count($rows) > 0): $n = 1; ?>
                        <?php foreach ($rows as $r): ?>
                            <tr>
                                <td><?php echo $n++; ?></td>
                                <td><?php echo date("d M Y", strtotime($r["txn_date"])); ?></td>
                                <td><?php echo htmlspecialchars($r["customer_name"]); ?></td>
                                <td>
                                    <span class="status <?php echo $r["txn_type"] === "Credit" ? "credit" : "payment"; ?>">
                                        <?php echo htmlspecialchars($r["txn_type"]); ?>
                                    </span>
                                </td>
                                <td>₹<?php echo number_format((float) $r["amount"], 2); ?></td>
                                <td><?php echo htmlspecialchars($r["description"]); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="totals-row">
                            <td colspan="4" style="text-align:right;">Net Balance (Credit − Payments)</td>
                            <td colspan="2">₹<?php echo number_format($balance, 2); ?></td>
                        </tr>
                    <?php else: ?>
                        <tr><td colspan="6" style="text-align:center;">No transactions match these filters.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <footer>© 2026 KHATA BOOK</footer>
    </main>
</div>
</body>
</html>