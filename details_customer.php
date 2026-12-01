<?php
session_start();

if (!isset($_SESSION['username']) || !isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

require_once "db.php";

$username   = $_SESSION['username'];
$adminId    = (int) $_SESSION['admin_id'];
$customerId = (int) ($_GET["id"] ?? 0);

/* Load the customer, but only if it belongs to this admin */
$stmt = mysqli_prepare(
    $conn,
    "SELECT id, name, mobile, address, created_at
     FROM customer
     WHERE id = ? AND admin_id = ?"
);
mysqli_stmt_bind_param($stmt, "ii", $customerId, $adminId);
mysqli_stmt_execute($stmt);
$customer = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$customer) {
    header("Location: customers.php");
    exit();
}

/* Full history of this customer, oldest first */
$stmt = mysqli_prepare(
    $conn,
    "SELECT * FROM (
        SELECT cr.id AS id, cr.credit_date AS txn_date, 'Credit' AS txn_type,
               cr.amount AS amount, cr.description AS description, 1 AS ord
        FROM credit cr
        WHERE cr.customer_id = ?

        UNION ALL

        SELECT p.id, p.payment_date, 'Payment',
               p.amount, 'Payment received', 2
        FROM payment p
        WHERE p.customer_id = ?
    ) AS t
    ORDER BY txn_date ASC, ord ASC, id ASC"
);
mysqli_stmt_bind_param($stmt, "ii", $customerId, $customerId);
mysqli_stmt_execute($stmt);
$rows = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

/* Running balance and totals */
$totalCredit = 0.0;
$totalPaid   = 0.0;
$balance     = 0.0;
foreach ($rows as $i => $r) {
    $amt = (float) $r["amount"];
    if ($r["txn_type"] === "Credit") {
        $totalCredit += $amt;
        $balance     += $amt;
    } else {
        $totalPaid += $amt;
        $balance   -= $amt;
    }
    $rows[$i]["balance"] = $balance;
}
$outstanding = $totalCredit - $totalPaid;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($customer["name"]); ?> - Ledger - KHATA BOOK</title>
    <link rel="stylesheet" href="style.css?v=2">
    <style>
        .profile { display:flex; flex-wrap:wrap; gap:28px; margin-top:12px; }
        .profile div small { display:block; color:#8fa3bd; font-size:12px; margin-bottom:3px; }
        .profile div strong { font-size:16px; }
        .btn-row { display:flex; gap:10px; flex-wrap:wrap; }
        .rep-btn { padding:10px 16px; border:0; border-radius:7px; color:white; background:#0878ed;
            text-decoration:none; font:inherit; font-weight:600; cursor:pointer; }
        .rep-btn.grey { background:#304761; }
        .rep-btn.green { background:#059669; }
        .rep-btn.orange { background:#d97706; }
        .totals-row td { font-weight:700; border-top:2px solid #304761; }
        @media print {
            .sidebar, .topbar .user-info, .no-print, footer { display:none !important; }
            body, .main-content, .panel, .dashboard-container { background:#fff !important; color:#000 !important; box-shadow:none !important; }
            .main-content { margin:0 !important; padding:0 !important; width:100% !important; }
            table, th, td { color:#000 !important; background:#fff !important; border:1px solid #999 !important; }
            .status { color:#000 !important; background:#fff !important; border:1px solid #999 !important; }
            .card { border:1px solid #999 !important; background:#fff !important; color:#000 !important; }
            .card h2, .card p, .card span { color:#000 !important; }
            .profile div small { color:#444 !important; }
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
            <a href="customers.php" class="active"><img src="assets/users.svg" class="nav-icon" alt=""> Customer Management</a>
            <a href="credit.php"><img src="assets/credit.svg" class="nav-icon" alt=""> Credit Entry</a>
            <a href="payment.php"><img src="assets/payment.svg" class="nav-icon" alt=""> Payment Entry</a>
            <a href="reports.php"><img src="assets/reports.svg" class="nav-icon" alt=""> Reports</a>
            <a href="profile.php"><img src="assets/user.svg" class="nav-icon" alt=""> My Profile</a>
        </nav>
        <div class="sidebar-bottom">
            <a href="logout.php"><img src="assets/logout.svg" class="nav-icon" alt=""> Logout</a>
        </div>
    </aside>

    <main class="main-content">
        <header class="topbar">
            <div>
                <h1>Customer Ledger</h1>
                <p>Complete account of <?php echo htmlspecialchars($customer["name"]); ?></p>
            </div>
            <div class="user-info">
                <img src="assets/user.svg" alt="">
                Welcome, <?php echo htmlspecialchars($username); ?>
            </div>
        </header>

        <section class="panel">
            <div class="search-header">
                <div>
                    <h2><?php echo htmlspecialchars($customer["name"]); ?></h2>
                    <div class="profile">
                        <div><small>Mobile</small><strong><?php echo htmlspecialchars($customer["mobile"]); ?></strong></div>
                        <div><small>Address</small><strong><?php echo htmlspecialchars($customer["address"]); ?></strong></div>
                        <div><small>Customer since</small><strong><?php echo date("d M Y", strtotime($customer["created_at"])); ?></strong></div>
                    </div>
                </div>
                <div class="btn-row no-print">
                    <a href="credit.php?customer_id=<?php echo (int) $customer['id']; ?>" class="rep-btn green">+ Add Credit</a>
                    <a href="payment.php?customer_id=<?php echo (int) $customer['id']; ?>" class="rep-btn orange">Record Payment</a>
                    <button type="button" class="rep-btn grey" onclick="window.print()">Print</button>
                    <a href="customers.php" class="rep-btn grey">← Back</a>
                </div>
            </div>
        </section>

        <section class="cards">
            <div class="card green">
                <div class="card-icon"><img src="assets/card-credit.svg" alt="Credit"></div>
                <div>
                    <p>Total Credit</p>
                    <h2>₹<?php echo number_format($totalCredit, 2); ?></h2>
                    <span>Given to customer</span>
                </div>
            </div>
            <div class="card orange">
                <div class="card-icon"><img src="assets/card-payment.svg" alt="Paid"></div>
                <div>
                    <p>Total Paid</p>
                    <h2>₹<?php echo number_format($totalPaid, 2); ?></h2>
                    <span>Received so far</span>
                </div>
            </div>
            <div class="card purple">
                <div class="card-icon"><img src="assets/card-alert.svg" alt="Due"></div>
                <div>
                    <p>Outstanding</p>
                    <h2>₹<?php echo number_format($outstanding, 2); ?></h2>
                    <span><?php echo $outstanding > 0 ? "Amount due" : "Account clear"; ?></span>
                </div>
            </div>
            <div class="card blue">
                <div class="card-icon"><img src="assets/card-users.svg" alt="Entries"></div>
                <div>
                    <p>Transactions</p>
                    <h2><?php echo count($rows); ?></h2>
                    <span>Total entries</span>
                </div>
            </div>
        </section>

        <section class="panel">
            <h2>Transaction History</h2>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>#</th><th>Date</th><th>Type</th><th>Description</th>
                            <th>Credit</th><th>Payment</th><th>Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (count($rows) > 0): $n = 1; ?>
                        <?php foreach ($rows as $r): $isCredit = $r["txn_type"] === "Credit"; ?>
                            <tr>
                                <td><?php echo $n++; ?></td>
                                <td><?php echo date("d M Y", strtotime($r["txn_date"])); ?></td>
                                <td>
                                    <span class="status <?php echo $isCredit ? "credit" : "payment"; ?>">
                                        <?php echo htmlspecialchars($r["txn_type"]); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($r["description"]); ?></td>
                                <td><?php echo $isCredit ? "₹" . number_format((float) $r["amount"], 2) : "-"; ?></td>
                                <td><?php echo !$isCredit ? "₹" . number_format((float) $r["amount"], 2) : "-"; ?></td>
                                <td><strong>₹<?php echo number_format($r["balance"], 2); ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="totals-row">
                            <td colspan="4" style="text-align:right;">Total</td>
                            <td>₹<?php echo number_format($totalCredit, 2); ?></td>
                            <td>₹<?php echo number_format($totalPaid, 2); ?></td>
                            <td>₹<?php echo number_format($outstanding, 2); ?></td>
                        </tr>
                    <?php else: ?>
                        <tr><td colspan="7" style="text-align:center;">No transactions yet for this customer.</td></tr>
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