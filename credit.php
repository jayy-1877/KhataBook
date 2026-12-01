<?php
session_start();

if (!isset($_SESSION['username']) || !isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

require_once "db.php";

/* CSRF token */
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$username = $_SESSION['username'];
$adminId  = (int) $_SESSION['admin_id'];
$error    = "";

/* Customers of this admin */
$stmt = mysqli_prepare($conn, "SELECT id, name, mobile FROM customer WHERE admin_id = ? ORDER BY name");
mysqli_stmt_bind_param($stmt, "i", $adminId);
mysqli_stmt_execute($stmt);
$customerList = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

$ownedIds = array_column($customerList, "id");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $customerId  = (int) ($_POST["customer_id"] ?? 0);
    $amountRaw   = trim($_POST["amount"] ?? "");
    $creditDate  = trim($_POST["credit_date"] ?? "");
    $description = trim($_POST["description"] ?? "");

    $d = DateTime::createFromFormat("Y-m-d", $creditDate);
    $validDate = $d && $d->format("Y-m-d") === $creditDate;

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? "")) {
        $error = "Session expired. Please try again.";
    } elseif (!in_array($customerId, $ownedIds)) {
        $error = "Please select a valid customer.";
    } elseif (!is_numeric($amountRaw) || (float) $amountRaw <= 0 || (float) $amountRaw > 99999999.99) {
        $error = "Enter a valid amount greater than 0.";
    } elseif (!$validDate) {
        $error = "Please select a valid date.";
    } elseif ($creditDate > date("Y-m-d")) {
        $error = "Credit date cannot be in the future.";
    } elseif ($description === "" || mb_strlen($description) > 200) {
        $error = "Description is required (max 200 characters).";
    } else {
        $amount = round((float) $amountRaw, 2);

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO credit (customer_id, amount, credit_date, description) VALUES (?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param($stmt, "idss", $customerId, $amount, $creditDate, $description);

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            header("Location: credit.php?added=1");
            exit();
        }
        $error = "Credit could not be saved. Please try again.";
        mysqli_stmt_close($stmt);
    }
}

/* Recent credit entries */
$stmt = mysqli_prepare(
    $conn,
    "SELECT cr.id, cr.amount, cr.credit_date, cr.description, c.name
     FROM credit cr
     INNER JOIN customer c ON cr.customer_id = c.id
     WHERE c.admin_id = ?
     ORDER BY cr.credit_date DESC, cr.id DESC
     LIMIT 20"
);
mysqli_stmt_bind_param($stmt, "i", $adminId);
mysqli_stmt_execute($stmt);
$recent = mysqli_stmt_get_result($stmt);

$selected = (int) ($_POST["customer_id"] ?? $_GET["customer_id"] ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Credit Entry - KHATA BOOK</title>
    <link rel="stylesheet" href="style.css?v=2">
    <style>
        .entry-form { max-width: 650px; }
        .entry-form label { display:block; margin:16px 0 7px; color:#c9d7e8; font-size:14px; font-weight:600; }
        .entry-form input, .entry-form textarea, .entry-form select {
            width:100%; padding:12px 14px; color:white; background:#17283d;
            border:1px solid #304761; border-radius:7px; font:inherit; outline:none;
        }
        .entry-form textarea { min-height:80px; resize:vertical; }
        .entry-form input:focus, .entry-form textarea:focus, .entry-form select:focus {
            border-color:#1683ff; box-shadow:0 0 0 3px rgba(22,131,255,.2);
        }
        .form-actions { display:flex; gap:12px; margin-top:22px; }
        .save-btn, .cancel-btn { padding:12px 18px; border:0; border-radius:7px; color:white;
            text-decoration:none; font:inherit; font-weight:600; cursor:pointer; }
        .save-btn { background:#0878ed; }
        .cancel-btn { background:#304761; }
        .form-error { margin-top:15px; padding:12px; color:#fca5a5;
            background:rgba(239,68,68,.14); border:1px solid rgba(239,68,68,.35); border-radius:7px; }
        .form-success { margin-top:15px; padding:12px; color:#6ee7b7;
            background:rgba(16,185,129,.14); border:1px solid rgba(16,185,129,.35); border-radius:7px; }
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
            <a href="credit.php" class="active"><img src="assets/credit.svg" class="nav-icon" alt=""> Credit Entry</a>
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
                <h1>Credit Entry</h1>
                <p>Record goods or money given on credit</p>
            </div>
            <div class="user-info">
                <img src="assets/user.svg" alt="">
                Welcome, <?php echo htmlspecialchars($username); ?>
            </div>
        </header>

        <section class="panel entry-form">
            <h2>Add Credit</h2>

            <?php if (isset($_GET["added"])): ?>
                <div class="form-success">Credit entry saved successfully.</div>
            <?php endif; ?>

            <?php if ($error !== ""): ?>
                <div class="form-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <?php if (count($customerList) === 0): ?>
                <p>No customers yet. <a href="add_customer.php">Add a customer</a> first.</p>
            <?php else: ?>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <label for="customer_id">Customer</label>
                <select id="customer_id" name="customer_id" required>
                    <option value="">-- Select customer --</option>
                    <?php foreach ($customerList as $c): ?>
                        <option value="<?php echo (int) $c['id']; ?>" <?php echo $selected === (int) $c['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($c['name'] . " (" . $c['mobile'] . ")"); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label for="amount">Amount (₹)</label>
                <input type="number" id="amount" name="amount" step="0.01" min="0.01"
                       value="<?php echo htmlspecialchars($_POST['amount'] ?? ''); ?>"
                       placeholder="Enter amount" required>

                <label for="credit_date">Date</label>
                <input type="date" id="credit_date" name="credit_date"
                       max="<?php echo date('Y-m-d'); ?>"
                       value="<?php echo htmlspecialchars($_POST['credit_date'] ?? date('Y-m-d')); ?>" required>

                <label for="description">Description</label>
                <textarea id="description" name="description" maxlength="200"
                          placeholder="e.g. Groceries, 5 kg rice" required><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>

                <div class="form-actions">
                    <button type="submit" class="save-btn">Save Credit</button>
                    <a href="dashboard.php" class="cancel-btn">Cancel</a>
                </div>
            </form>
            <?php endif; ?>
        </section>

        <section class="panel">
            <h2>Recent Credit Entries</h2>
            <div class="table-container">
                <table>
                    <thead>
                        <tr><th>#</th><th>Date</th><th>Customer</th><th>Amount</th><th>Description</th></tr>
                    </thead>
                    <tbody>
                    <?php if (mysqli_num_rows($recent) > 0): $n = 1; ?>
                        <?php while ($r = mysqli_fetch_assoc($recent)): ?>
                            <tr>
                                <td><?php echo $n++; ?></td>
                                <td><?php echo date("d M Y", strtotime($r["credit_date"])); ?></td>
                                <td><?php echo htmlspecialchars($r["name"]); ?></td>
                                <td>₹<?php echo number_format($r["amount"], 2); ?></td>
                                <td><?php echo htmlspecialchars($r["description"]); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" style="text-align:center;">No credit entries yet.</td></tr>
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