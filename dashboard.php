<?php
session_start();

date_default_timezone_set("Asia/Kolkata");

if (!isset($_SESSION['username'])) {
    header("Location: index.php");
    exit();
}

require_once "db.php";

$username = $_SESSION['username'];
$adminId = (int) $_SESSION["admin_id"];

/* Dashboard summary */
$summarySql = "
    SELECT
        (
            SELECT COUNT(*)
            FROM customer
            WHERE admin_id = $adminId
        ) AS total_customers,

        (
            SELECT COALESCE(SUM(cr.amount), 0)
            FROM credit cr
            INNER JOIN customer c ON cr.customer_id = c.id
            WHERE c.admin_id = $adminId
        ) AS total_credit,

        (
            SELECT COALESCE(SUM(p.amount), 0)
            FROM payment p
            INNER JOIN customer c ON p.customer_id = c.id
            WHERE c.admin_id = $adminId
        ) AS total_payments
";

$summaryResult = mysqli_query($conn, $summarySql);
$summary = mysqli_fetch_assoc($summaryResult);

$totalOutstanding =
    $summary["total_credit"] - $summary["total_payments"];

/* Shop name of the logged-in admin */
$stmt = mysqli_prepare($conn, "SELECT shop_name FROM admin WHERE Id = ?");
mysqli_stmt_bind_param($stmt, "i", $adminId);
mysqli_stmt_execute($stmt);
$adminRow = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);
$shopName = trim($adminRow["shop_name"] ?? "");

/* Greeting */
$hour = (int) date("G");
$greeting = $hour < 12 ? "Good Morning" : ($hour < 17 ? "Good Afternoon" : "Good Evening");

/* Customers having outstanding due */
$dueSql = "
    SELECT
        c.id,
        c.name,
        (
            COALESCE(cr.total_credit, 0) -
            COALESCE(p.total_paid, 0)
        ) AS total_due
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
    AND (
        COALESCE(cr.total_credit, 0) -
        COALESCE(p.total_paid, 0)
    ) > 0
    ORDER BY total_due DESC
    LIMIT 5
";

$dueCustomers = mysqli_query($conn, $dueSql);

/* Latest credit and payment transactions */
$transactionSql = "
    SELECT * FROM (
        SELECT
            c.name AS customer_name,
            cr.credit_date AS transaction_date,
            'Credit' AS transaction_type,
            cr.amount AS amount,
            cr.description AS description
        FROM credit cr
        INNER JOIN customer c ON cr.customer_id = c.id
        WHERE c.admin_id = $adminId

        UNION ALL

        SELECT
            c.name AS customer_name,
            p.payment_date AS transaction_date,
            'Payment' AS transaction_type,
            p.amount AS amount,
            'Payment received' AS description
        FROM payment p
        INNER JOIN customer c ON p.customer_id = c.id
        WHERE c.admin_id = $adminId
    ) AS transactions
    ORDER BY transaction_date DESC
    LIMIT 5
";

$transactions = mysqli_query($conn, $transactionSql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard - KHATA BOOK</title>

    <link rel="stylesheet" href="style.css">

    <style>
        .welcome-banner { display:flex; justify-content:space-between; align-items:center; gap:20px; flex-wrap:wrap;
            margin-bottom:22px; padding:26px 30px; color:#fff; border-radius:16px;
            background: linear-gradient(135deg, #0b5ed7 0%, #1d4ed8 55%, #6d28d9 100%);
            box-shadow: 0 10px 30px rgba(29,78,216,.25); }
        .banner-tag { display:inline-block; padding:4px 12px; font-size:12px; font-weight:600; letter-spacing:.08em;
            text-transform:uppercase; background:rgba(255,255,255,.18); border-radius:999px; }
        .welcome-banner h1 { margin:10px 0 6px; font-size:38px; line-height:1.15; }
        .welcome-banner p { margin:0; font-size:14px; opacity:.85; }
        .banner-date { text-align:center; padding:12px 20px; background:rgba(255,255,255,.14);
            border:1px solid rgba(255,255,255,.2); border-radius:12px; }
        .banner-date strong { display:block; font-size:20px; }
        .banner-date span { font-size:13px; opacity:.85; }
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

            <a href="dashboard.php" class="active">
                <img src="assets/home.svg" class="nav-icon" alt=""> Dashboard
            </a>

            <a href="customers.php">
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

        <section class="welcome-banner">
            <div>
                <span class="banner-tag">Dashboard</span>
                <h1><?php echo $shopName !== "" ? htmlspecialchars($shopName) : "KHATA BOOK"; ?></h1>
                <p>
                    <img src="assets/user.svg" alt="" style="width:16px;height:16px;vertical-align:-3px;filter:brightness(2.2);">
                    <?php echo $greeting; ?>, <?php echo htmlspecialchars($username); ?>
                </p>
            </div>

            <div class="banner-date">
                <strong><?php echo date("d M Y"); ?></strong>
                <span><?php echo date("l"); ?></span>
            </div>
        </section>

        <section class="cards">

            <div class="card blue">
                <div class="card-icon">
                    <img src="assets/card-users.svg" alt="Customers">
                </div>

                <div>
                    <p>Total Customers</p>
                    <h2><?php echo $summary["total_customers"]; ?></h2>
                    <a href="customers.php">View Customers →</a>
                </div>
            </div>

            <div class="card green">
                <div class="card-icon">
                    <img src="assets/card-credit.svg" alt="Credit">
                </div>

                <div>
                    <p>Total Credit Given</p>
                    <h2>₹<?php echo number_format($summary["total_credit"], 2); ?></h2>
                    <a href="credit.php">View Credit →</a>
                </div>
            </div>

            <div class="card orange">
                <div class="card-icon">
                    <img src="assets/card-payment.svg" alt="Payments">
                </div>

                <div>
                    <p>Total Payments Received</p>
                    <h2>₹<?php echo number_format($summary["total_payments"], 2); ?></h2>
                    <a href="payment.php">View Payments →</a>
                </div>
            </div>

            <div class="card purple">
                <div class="card-icon">
                    <img src="assets/card-alert.svg" alt="Due">
                </div>

                <div>
                    <p>Total Outstanding Due</p>
                    <h2>₹<?php echo number_format($totalOutstanding, 2); ?></h2>
                    <span>Amount to receive</span>
                </div>
            </div>

        </section>

        <section class="dashboard-grid">

            <div class="panel">

                <div class="panel-header">
                    <h2>
                        <img src="assets/bell.svg" alt="">
                        Recent Due Customers
                    </h2>
                </div>

                <table>

                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Customer Name</th>
                            <th>Total Due</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (mysqli_num_rows($dueCustomers) > 0): ?>

                            <?php while ($customer = mysqli_fetch_assoc($dueCustomers)): ?>

                                <tr>
                                    <td><?php echo $customer["id"]; ?></td>

                                    <td>
                                        <?php echo htmlspecialchars($customer["name"]); ?>
                                    </td>

                                    <td>
                                        ₹<?php echo number_format($customer["total_due"], 2); ?>
                                    </td>

                                    <td>
                                        <span class="status due">Due</span>
                                    </td>
                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="4" style="text-align: center;">
                                    No due customers found.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <div class="panel">

                <div class="panel-header">
                    <h2>
                        <img src="assets/zap.svg" alt="">
                        Quick Actions
                    </h2>
                </div>

                <div class="quick-actions">

                    <a href="add_customer.php" class="action blue-action">
                        <span>
                            <img src="assets/user-plus.svg" alt="">
                        </span>

                        <strong>Add Customer</strong>
                        <small>Add new customer</small>
                    </a>

                    <a href="credit.php" class="action green-action">
                        <span>
                            <img src="assets/card-credit.svg" alt="">
                        </span>

                        <strong>Add Credit</strong>
                        <small>Record new credit</small>
                    </a>

                    <a href="payment.php" class="action orange-action">
                        <span>
                            <img src="assets/card-payment.svg" alt="">
                        </span>

                        <strong>Record Payment</strong>
                        <small>Payment received</small>
                    </a>

                    <a href="reports.php" class="action purple-action">
                        <span>
                            <img src="assets/reports.svg" alt="">
                        </span>

                        <strong>View Reports</strong>
                        <small>Check reports</small>
                    </a>

                </div>

            </div>

        </section>

        <section class="panel">

            <div class="panel-header">
                <h2>
                    <img src="assets/receipt.svg" alt="">
                    Latest Transactions
                </h2>

                <a href="reports.php">View All →</a>
            </div>

            <table>

                <thead>
                    <tr>
                        <th>#</th>
                        <th>Date</th>
                        <th>Customer</th>
                        <th>Type</th>
                        <th>Amount</th>
                        <th>Description</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (mysqli_num_rows($transactions) > 0): ?>

                        <?php $number = 1; ?>

                        <?php while ($transaction = mysqli_fetch_assoc($transactions)): ?>

                            <?php
                                $typeClass =
                                    $transaction["transaction_type"] === "Credit"
                                    ? "credit"
                                    : "payment";
                            ?>

                            <tr>
                                <td><?php echo $number++; ?></td>

                                <td>
                                    <?php
                                        echo date(
                                            "d M Y",
                                            strtotime($transaction["transaction_date"])
                                        );
                                    ?>
                                </td>

                                <td>
                                    <?php
                                        echo htmlspecialchars(
                                            $transaction["customer_name"]
                                        );
                                    ?>
                                </td>

                                <td>
                                    <span class="status <?php echo $typeClass; ?>">
                                        <?php
                                            echo htmlspecialchars(
                                                $transaction["transaction_type"]
                                            );
                                        ?>
                                    </span>
                                </td>

                                <td>
                                    ₹<?php
                                        echo number_format(
                                            $transaction["amount"],
                                            2
                                        );
                                    ?>
                                </td>

                                <td>
                                    <?php
                                        echo htmlspecialchars(
                                            $transaction["description"]
                                        );
                                    ?>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" style="text-align: center;">
                                No transactions found.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </section>

        <footer>
            © 2026 KHATA BOOK
        </footer>

    </main>

</div>

</body>
</html>