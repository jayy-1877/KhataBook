<?php
session_start();

if (!isset($_SESSION['username']) || !isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

require_once "db.php";
$adminId = (int) $_SESSION["admin_id"];

/* CSRF token */
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/* True if this admin already has a customer with this mobile number */
function mobileExists($conn, $adminId, $mobile) {
    $stmt = mysqli_prepare($conn, "SELECT id FROM customer WHERE admin_id = ? AND mobile = ?");
    mysqli_stmt_bind_param($stmt, "is", $adminId, $mobile);
    mysqli_stmt_execute($stmt);
    $found = mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0;
    mysqli_stmt_close($stmt);
    return $found;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["name"] ?? "");
    $mobile = trim($_POST["mobile"] ?? "");
    $address = trim($_POST["address"] ?? "");

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? "")) {
        $error = "Session expired. Please try again.";
    } elseif ($name === "" || $mobile === "" || $address === "") {
        $error = "Please fill all fields.";
    } elseif (!preg_match("/^[0-9]{10}$/", $mobile)) {
      $error = "Mobile number must contain exactly 10 digits.";
    } elseif (mobileExists($conn, $adminId, $mobile)) {
        $error = "A customer with this mobile number already exists.";
    } else {
        $stmt = mysqli_prepare(
    $conn,
    "INSERT INTO customer (admin_id, name, mobile, address, created_at)
     VALUES (?, ?, ?, ?, CURDATE())"
);

mysqli_stmt_bind_param(
    $stmt,
    "isss",
    $adminId,
    $name,
    $mobile,
    $address
);

        if (mysqli_stmt_execute($stmt)) {
            header("Location: customers.php?added=1");
            exit();
        } else {
            $error = "Customer could not be added. Please try again.";
        }

        mysqli_stmt_close($stmt);
    }
}

$username = $_SESSION["username"];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Customer - KHATA BOOK</title>
    <link rel="stylesheet" href="style.css">

    <style>
        .customer-form {
            max-width: 650px;
        }

        .customer-form label {
            display: block;
            margin: 16px 0 7px;
            color: #c9d7e8;
            font-size: 14px;
            font-weight: 600;
        }

        .customer-form input,
        .customer-form textarea {
            width: 100%;
            padding: 12px 14px;
            color: white;
            background: #17283d;
            border: 1px solid #304761;
            border-radius: 7px;
            font: inherit;
            outline: none;
        }

        .customer-form textarea {
            min-height: 100px;
            resize: vertical;
        }

        .customer-form input:focus,
        .customer-form textarea:focus {
            border-color: #1683ff;
            box-shadow: 0 0 0 3px rgba(22, 131, 255, .2);
        }

        .form-actions {
            display: flex;
            gap: 12px;
            margin-top: 22px;
        }

        .save-btn, .cancel-btn {
            padding: 12px 18px;
            border: 0;
            border-radius: 7px;
            color: white;
            text-decoration: none;
            font: inherit;
            font-weight: 600;
            cursor: pointer;
        }

        .save-btn {
            background: #0878ed;
        }

        .cancel-btn {
            background: #304761;
        }

        .form-error {
            margin-top: 15px;
            padding: 12px;
            color: #fca5a5;
            background: rgba(239, 68, 68, .14);
            border: 1px solid rgba(239, 68, 68, .35);
            border-radius: 7px;
        }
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
                <h1>Add Customer</h1>
                <p>Add a new customer to your Udhaar records</p>
            </div>

            <div class="user-info">
                <img src="assets/user.svg" alt="">
                Welcome, <?php echo htmlspecialchars($username); ?>
            </div>
        </header>

        <section class="panel customer-form">
            <h2>Add Customer Details</h2>

            <?php if ($error !== ""): ?>
                <div class="form-error">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <label for="name">Customer Name</label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>"
                    placeholder="Enter customer name"
                    required
                >

                <label for="mobile">Mobile Number</label>
                <input
                     type="tel"
                    id="mobile"
                    name="mobile"
                    value="<?php echo htmlspecialchars($_POST['mobile'] ?? ''); ?>"
                    placeholder="Enter 10-digit mobile number"
                    minlength="10"
                    maxlength="10"
                    pattern="[0-9]{10}"
                    inputmode="numeric"
                    title="Mobile number must contain exactly 10 digits."
                    oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10);"
                     required
                >

                <label for="address">Address</label>
                <textarea
                    id="address"
                    name="address"
                    placeholder="Enter customer address"
                    required
                ><?php echo htmlspecialchars($_POST['address'] ?? ''); ?></textarea>

                <div class="form-actions">
                    <button type="submit" class="save-btn">Save Customer</button>
                    <a href="customers.php" class="cancel-btn">Cancel</a>
                </div>
            </form>
        </section>
    </main>
</div>
</body>
</html>