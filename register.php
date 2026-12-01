<?php

include "db.php";

$message = "";

if (isset($_POST['register'])) {

    $username = trim($_POST['username'] ?? "");
    $shopName = trim($_POST['shop_name'] ?? "");
    $mobile   = trim($_POST['mobile'] ?? "");
    $password = $_POST['password'] ?? "";
    $confirmPassword = $_POST['confirm_password'] ?? "";

    if (mb_strlen($username) < 3 || mb_strlen($username) > 50) {

        $message = "Username must be 3 to 50 characters";

    } elseif (mb_strlen($shopName) < 2 || mb_strlen($shopName) > 100) {

        $message = "Shop name must be 2 to 100 characters";

    } elseif (!preg_match("/^[0-9]{10}$/", $mobile)) {

        $message = "Mobile number must contain exactly 10 digits";

    } elseif (strlen($password) < 6) {

        $message = "Password must be at least 6 characters";

    } elseif ($password !== $confirmPassword) {

        $message = "Passwords do not match";

    } else {

        $stmt = mysqli_prepare($conn, "SELECT Id FROM admin WHERE username = ?");
        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);
        $exists = mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0;
        mysqli_stmt_close($stmt);

        if ($exists) {

            $message = "Username already exists";

        } else {

            $hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO admin (username, password, shop_name, mobile) VALUES (?, ?, ?, ?)"
            );
            mysqli_stmt_bind_param($stmt, "ssss", $username, $hash, $shopName, $mobile);

            if (mysqli_stmt_execute($stmt)) {
                $message = "Registration successful";
            } else {
                $message = "Registration failed";
            }
            mysqli_stmt_close($stmt);
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - KHATA BOOK</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="auth.css">
</head>

<body class="auth-body">

<div class="floaters" aria-hidden="true">
    <span>₹</span><span>₹</span><span>₹</span><span>₹</span><span>₹</span><span>₹</span>
</div>

<div class="box">

    <div class="brand-panel" aria-hidden="true">
        <div class="brand-logo"><img src="assets/shop.svg" alt=""></div>
        <div class="brand-name">KHATA BOOK</div>
        <div class="brand-tag">Track every udhaar, simply</div>

        <ul class="brand-features">
            <li>Track credit &amp; payments</li>
            <li>Instant reports &amp; CSV export</li>
            <li>Secure admin login</li>
        </ul>
    </div>


    <h2>KHATA BOOK</h2>

    <h3>Create Admin Account</h3>

    <form method="POST" autocomplete="off">

        <div class="input-group">
            <img src="assets/user.svg" class="input-icon" alt="" aria-hidden="true">
            <input type="text"
                   name="username"
                   placeholder="Enter Username"
                   value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                   required
                   autofocus>
        </div>

        <div class="input-group">
            <img src="assets/store.svg" class="input-icon" alt="" aria-hidden="true">
            <input type="text"
                   name="shop_name"
                   placeholder="Enter Shop Name"
                   maxlength="100"
                   value="<?php echo isset($_POST['shop_name']) ? htmlspecialchars($_POST['shop_name']) : ''; ?>"
                   required>
        </div>

        <div class="input-group">
            <img src="assets/phone.svg" class="input-icon" alt="" aria-hidden="true">
            <input type="tel"
                   name="mobile"
                   placeholder="Enter 10-digit Mobile Number"
                   minlength="10"
                   maxlength="10"
                   pattern="[0-9]{10}"
                   inputmode="numeric"
                   title="Mobile number must contain exactly 10 digits."
                   oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10);"
                   value="<?php echo isset($_POST['mobile']) ? htmlspecialchars($_POST['mobile']) : ''; ?>"
                   required>
        </div>

        <div class="input-group password-field">
            <img src="assets/lock.svg" class="input-icon" alt="" aria-hidden="true">
            <input type="password"
                   id="password"
                   name="password"
                   placeholder="Enter Password"
                   required>
            <button type="button"
                    class="password-toggle"
                    onclick="togglePassword('password', this)"
                    aria-label="Toggle password visibility"
                    title="Show/Hide Password">
                <img src="assets/eye.svg" width="18" height="18" alt="Show password">
            </button>
        </div>

        <div class="input-group password-field">
            <img src="assets/lock.svg" class="input-icon" alt="" aria-hidden="true">
            <input type="password"
                   id="confirm_password"
                   name="confirm_password"
                   placeholder="Confirm Password"
                   required>
            <button type="button"
                    class="password-toggle"
                    onclick="togglePassword('confirm_password', this)"
                    aria-label="Toggle confirm password visibility"
                    title="Show/Hide Password">
                <img src="assets/eye.svg" width="18" height="18" alt="Show password">
            </button>
        </div>

        <button type="submit" name="register">
            Register
        </button>

    </form>

    <?php if (!empty($message)): ?>
        <div class="msg <?php echo ($message === 'Registration successful') ? 'msg-success' : 'msg-error'; ?>">
            <img src="assets/<?php echo ($message === 'Registration successful') ? 'check.svg' : 'alert.svg'; ?>" class="msg-icon-svg" alt="" aria-hidden="true">
            <span><?php echo htmlspecialchars($message); ?></span>
        </div>
    <?php endif; ?>

    <p>
        Already have an account?
        <a href="index.php">Login</a>
    </p>

</div>

<script>
function togglePassword(inputId, btn) {
    const input = document.getElementById(inputId);
    const isPassword = input.type === 'password';
    input.type = isPassword ? 'text' : 'password';
    const icon = btn.querySelector('img');
    if (icon) {
        icon.src = isPassword ? 'assets/eye-off.svg' : 'assets/eye.svg';
        icon.alt = isPassword ? 'Hide password' : 'Show password';
    }
}
</script>

</body>
</html>