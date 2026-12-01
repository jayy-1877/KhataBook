<?php
session_start();

if (!isset($_SESSION['username']) || !isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

require_once "db.php";

$username   = $_SESSION['username'];
$adminId    = (int) $_SESSION['admin_id'];
$customerId = (int) ($_GET["id"] ?? $_POST["customer_id"] ?? 0);

/* CSRF token (same key that delete_customer.php uses) */
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/* Load the customer, but only if it belongs to this admin */
$stmt = mysqli_prepare(
    $conn,
    "SELECT id, name, mobile, address FROM customer WHERE id = ? AND admin_id = ?"
);
mysqli_stmt_bind_param($stmt, "ii", $customerId, $adminId);
mysqli_stmt_execute($stmt);
$customer = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$customer) {
    header("Location: customers.php");
    exit();
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name    = trim($_POST["name"] ?? "");
    $mobile  = trim($_POST["mobile"] ?? "");
    $address = trim($_POST["address"] ?? "");
    $tokenOk = hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? "");

    if (!$tokenOk) {
        $error = "Session expired. Please try again.";
    } elseif ($name === "" || $mobile === "" || $address === "") {
        $error = "Please fill all fields.";
    } elseif (mb_strlen($name) > 100 || mb_strlen($address) > 200) {
        $error = "Name (max 100) or address (max 200) is too long.";
    } elseif (!preg_match("/^[0-9]{10}$/", $mobile)) {
        $error = "Mobile number must contain exactly 10 digits.";
    } else {
        /* Same mobile must not belong to another customer of this admin */
        $stmt = mysqli_prepare(
            $conn,
            "SELECT id FROM customer WHERE admin_id = ? AND mobile = ? AND id <> ?"
        );
        mysqli_stmt_bind_param($stmt, "isi", $adminId, $mobile, $customerId);
        mysqli_stmt_execute($stmt);
        $duplicate = mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0;
        mysqli_stmt_close($stmt);

        if ($duplicate) {
            $error = "Another customer already has this mobile number.";
        } else {
            $stmt = mysqli_prepare(
                $conn,
                "UPDATE customer SET name = ?, mobile = ?, address = ?
                 WHERE id = ? AND admin_id = ?"
            );
            mysqli_stmt_bind_param($stmt, "sssii", $name, $mobile, $address, $customerId, $adminId);

            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                header("Location: customers.php?updated=1");
                exit();
            }
            mysqli_stmt_close($stmt);
            $error = "Customer could not be updated. Please try again.";
        }
    }

    /* Keep what the user typed if there was an error */
    $customer["name"]    = $name;
    $customer["mobile"]  = $mobile;
    $customer["address"] = $address;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Customer - KHATA BOOK</title>
    <link rel="stylesheet" href="style.css?v=2">

    <style>
        .customer-form { max-width: 650px; }
        .customer-form label { display:block; margin:16px 0 7px; color:#c9d7e8; font-size:14px; font-weight:600; }
        .customer-form input, .customer-form textarea {
            width:100%; padding:12px 14px; color:white; background:#17283d;
            border:1px solid #304761; border-radius:7px; font:inherit; outline:none;
        }
        .customer-form textarea { min-height:100px; resize:vertical; }
        .customer-form input:focus, .customer-form textarea:focus {
            border-color:#1683ff; box-shadow:0 0 0 3px rgba(22,131,255,.2);
        }
        .form-actions { display:flex; gap:12px; margin-top:22px; }
        .save-btn, .cancel-btn { padding:12px 18px; border:0; border-radius:7px; color:white;
            text-decoration:none; font:inherit; font-weight:600; cursor:pointer; }
        .save-btn { background:#0878ed; }
        .cancel-btn { background:#304761; }
        .form-error { margin-top:15px; padding:12px; color:#fca5a5;
            background:rgba(239,68,68,.14); border:1px solid rgba(239,68,68,.35); border-radius:7px; }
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
                <h1>Edit Customer</h1>
                <p>Update the details of an existing customer</p>
            </div>
            <div class="user-info">
                <img src="assets/user.svg" alt="">
                Welcome, <?php echo htmlspecialchars($username); ?>
            </div>
        </header>

        <section class="panel customer-form">
            <h2>Edit Customer Details</h2>

            <?php if ($error !== ""): ?>
                <div class="form-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <input type="hidden" name="customer_id" value="<?php echo (int) $customer['id']; ?>">

                <label for="name">Customer Name</label>
                <input type="text" id="name" name="name" maxlength="100"
                       value="<?php echo htmlspecialchars($customer['name']); ?>"
                       placeholder="Enter customer name" required>

                <label for="mobile">Mobile Number</label>
                <input type="tel" id="mobile" name="mobile"
                       value="<?php echo htmlspecialchars($customer['mobile']); ?>"
                       placeholder="Enter 10-digit mobile number"
                       minlength="10" maxlength="10" pattern="[0-9]{10}" inputmode="numeric"
                       title="Mobile number must contain exactly 10 digits."
                       oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10);"
                       required>

                <label for="address">Address</label>
                <textarea id="address" name="address" maxlength="200"
                          placeholder="Enter customer address" required><?php echo htmlspecialchars($customer['address']); ?></textarea>

                <div class="form-actions">
                    <button type="submit" class="save-btn">Update Customer</button>
                    <a href="customers.php" class="cancel-btn">Cancel</a>
                </div>
            </form>
        </section>

        <footer>© 2026 KHATA BOOK</footer>
    </main>
</div>
</body>
</html>