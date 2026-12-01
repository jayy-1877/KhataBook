<?php

session_start();

include "db.php";

$message = "";

if (isset($_POST['login'])) {

    $username = trim($_POST['username'] ?? "");
    $password = $_POST['password'] ?? "";

    /* Prepared statement: user input can never change the SQL */
    $stmt = mysqli_prepare($conn, "SELECT Id, username, password FROM admin WHERE username = ?");
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    $loginOk = false;

    if ($row) {
        $stored = $row['password'];

        if (password_verify($password, $stored)) {
            /* Normal case: password is already hashed */
            $loginOk = true;
        } elseif (!str_starts_with($stored, '$2y$') && hash_equals($stored, $password)) {
            /* Old account with a plain-text password: allow once, then convert it to a hash */
            $loginOk = true;
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $up = mysqli_prepare($conn, "UPDATE admin SET password = ? WHERE Id = ?");
            mysqli_stmt_bind_param($up, "si", $newHash, $row['Id']);
            mysqli_stmt_execute($up);
            mysqli_stmt_close($up);
        }
    }

    if ($loginOk) {
        session_regenerate_id(true);
        $_SESSION['username'] = $row['username'];
        $_SESSION['admin_id'] = (int) $row['Id'];

        header("Location: dashboard.php");
        exit();
    } else {
        $message = "Invalid username or password";
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - KHATA BOOK</title>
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

    <h3>Admin Login</h3>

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

        <button type="submit" name="login">
            Login
        </button>

    </form>

    <?php if (!empty($message)): ?>
        <div class="msg msg-error">
            <img src="assets/alert.svg" class="msg-icon-svg" alt="" aria-hidden="true">
            <span><?php echo htmlspecialchars($message); ?></span>
        </div>
    <?php endif; ?>

    <p>
        Don't have an account?
        <a href="register.php">Register</a>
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