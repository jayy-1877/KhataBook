<?php
session_start();

if (!isset($_SESSION['username']) || !isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

require_once "db.php";

$username = $_SESSION['username'];
$adminId  = (int) $_SESSION['admin_id'];

/* CSRF token */
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/* Works for hashed passwords and for any old plain-text one */
function passwordMatches($input, $stored) {
    if (password_verify($input, $stored)) {
        return true;
    }
    return !str_starts_with($stored, '$2y$') && hash_equals($stored, $input);
}

/* Load this admin */
$stmt = mysqli_prepare($conn, "SELECT Id, username, password FROM admin WHERE Id = ?");
mysqli_stmt_bind_param($stmt, "i", $adminId);
mysqli_stmt_execute($stmt);
$admin = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$admin) {
    session_destroy();
    header("Location: index.php");
    exit();
}

$errorUser = "";
$errorPass = "";
$errorGeneral = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $tokenOk = hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? "");
    $action  = $_POST['action'] ?? "";

    if (!$tokenOk) {

        $errorGeneral = "Session expired. Please try again.";

    } elseif ($action === "username") {

        $newUsername = trim($_POST['new_username'] ?? "");
        $current     = $_POST['current_password'] ?? "";

        if (mb_strlen($newUsername) < 3 || mb_strlen($newUsername) > 50) {
            $errorUser = "Username must be 3 to 50 characters.";
        } elseif (!passwordMatches($current, $admin['password'])) {
            $errorUser = "Current password is incorrect.";
        } elseif ($newUsername === trim($admin['username'])) {
            $errorUser = "This is already your username.";
        } else {
            $stmt = mysqli_prepare($conn, "SELECT Id FROM admin WHERE username = ? AND Id <> ?");
            mysqli_stmt_bind_param($stmt, "si", $newUsername, $adminId);
            mysqli_stmt_execute($stmt);
            $taken = mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0;
            mysqli_stmt_close($stmt);

            if ($taken) {
                $errorUser = "That username is already taken.";
            } else {
                $stmt = mysqli_prepare($conn, "UPDATE admin SET username = ? WHERE Id = ?");
                mysqli_stmt_bind_param($stmt, "si", $newUsername, $adminId);

                if (mysqli_stmt_execute($stmt)) {
                    mysqli_stmt_close($stmt);
                    $_SESSION['username'] = $newUsername;
                    header("Location: profile.php?updated=username");
                    exit();
                }
                mysqli_stmt_close($stmt);
                $errorUser = "Username could not be changed. Please try again.";
            }
        }

    } elseif ($action === "password") {

        $current = $_POST['current_password'] ?? "";
        $new     = $_POST['new_password'] ?? "";
        $confirm = $_POST['confirm_password'] ?? "";

        if (!passwordMatches($current, $admin['password'])) {
            $errorPass = "Current password is incorrect.";
        } elseif (strlen($new) < 6) {
            $errorPass = "New password must be at least 6 characters.";
        } elseif ($new !== $confirm) {
            $errorPass = "New password and confirm password do not match.";
        } elseif ($new === $current) {
            $errorPass = "New password must be different from the current one.";
        } else {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, "UPDATE admin SET password = ? WHERE Id = ?");
            mysqli_stmt_bind_param($stmt, "si", $hash, $adminId);

            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                session_regenerate_id(true);
                header("Location: profile.php?updated=password");
                exit();
            }
            mysqli_stmt_close($stmt);
            $errorPass = "Password could not be changed. Please try again.";
        }
    }
}

$updated = $_GET["updated"] ?? "";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - KHATA BOOK</title>
    <link rel="stylesheet" href="style.css?v=2">
    <style>
        .entry-form { max-width: 650px; }
        .entry-form label { display:block; margin:16px 0 7px; color:#c9d7e8; font-size:14px; font-weight:600; }
        .entry-form input {
            width:100%; padding:12px 14px; color:white; background:#17283d;
            border:1px solid #304761; border-radius:7px; font:inherit; outline:none;
        }
        .entry-form input:focus { border-color:#1683ff; box-shadow:0 0 0 3px rgba(22,131,255,.2); }
        .current-box { margin-top:10px; padding:12px 14px; background:#17283d; border:1px solid #304761; border-radius:7px; }
        .current-box small { display:block; color:#8fa3bd; font-size:12px; margin-bottom:3px; }
        .form-actions { display:flex; gap:12px; margin-top:22px; }
        .save-btn { padding:12px 18px; border:0; border-radius:7px; color:white; background:#0878ed;
            font:inherit; font-weight:600; cursor:pointer; }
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
            <a href="credit.php"><img src="assets/credit.svg" class="nav-icon" alt=""> Credit Entry</a>
            <a href="payment.php"><img src="assets/payment.svg" class="nav-icon" alt=""> Payment Entry</a>
            <a href="reports.php"><img src="assets/reports.svg" class="nav-icon" alt=""> Reports</a>
            <a href="profile.php" class="active"><img src="assets/user.svg" class="nav-icon" alt=""> My Profile</a>
        </nav>
        <div class="sidebar-bottom">
            <a href="logout.php"><img src="assets/logout.svg" class="nav-icon" alt=""> Logout</a>
        </div>
    </aside>

    <main class="main-content">
        <header class="topbar">
            <div>
                <h1>My Profile</h1>
                <p>Change your username and password</p>
            </div>
            <div class="user-info">
                <img src="assets/user.svg" alt="">
                Welcome, <?php echo htmlspecialchars($username); ?>
            </div>
        </header>

        <?php if ($errorGeneral !== ""): ?>
            <section class="panel"><div class="form-error"><?php echo htmlspecialchars($errorGeneral); ?></div></section>
        <?php endif; ?>

        <section class="panel entry-form">
            <h2>Change Username</h2>

            <div class="current-box">
                <small>Current username</small>
                <strong><?php echo htmlspecialchars(trim($admin['username'])); ?></strong>
            </div>

            <?php if ($updated === "username"): ?>
                <div class="form-success">Username changed successfully. Use the new username next time you log in.</div>
            <?php endif; ?>
            <?php if ($errorUser !== ""): ?>
                <div class="form-error"><?php echo htmlspecialchars($errorUser); ?></div>
            <?php endif; ?>

            <form method="POST" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <input type="hidden" name="action" value="username">

                <label for="new_username">New Username</label>
                <input type="text" id="new_username" name="new_username" minlength="3" maxlength="50"
                       value="<?php echo htmlspecialchars($_POST['new_username'] ?? ''); ?>"
                       placeholder="Enter new username" required>

                <label for="current_password_u">Current Password (to confirm it is you)</label>
                <input type="password" id="current_password_u" name="current_password"
                       placeholder="Enter current password" required>

                <div class="form-actions">
                    <button type="submit" class="save-btn">Change Username</button>
                </div>
            </form>
        </section>

        <section class="panel entry-form">
            <h2>Change Password</h2>

            <?php if ($updated === "password"): ?>
                <div class="form-success">Password changed successfully.</div>
            <?php endif; ?>
            <?php if ($errorPass !== ""): ?>
                <div class="form-error"><?php echo htmlspecialchars($errorPass); ?></div>
            <?php endif; ?>

            <form method="POST" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <input type="hidden" name="action" value="password">

                <label for="current_password_p">Current Password</label>
                <input type="password" id="current_password_p" name="current_password"
                       placeholder="Enter current password" required>

                <label for="new_password">New Password</label>
                <input type="password" id="new_password" name="new_password" minlength="6"
                       placeholder="At least 6 characters" required>

                <label for="confirm_password">Confirm New Password</label>
                <input type="password" id="confirm_password" name="confirm_password" minlength="6"
                       placeholder="Type the new password again" required>

                <div class="form-actions">
                    <button type="submit" class="save-btn">Change Password</button>
                </div>
            </form>
        </section>

        <footer>© 2026 KHATA BOOK</footer>
    </main>
</div>
</body>
</html>