<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: index.php");
    exit();
}

/* Only accept a real form submit that carries the correct CSRF token */
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: customers.php");
    exit();
}

$token = $_POST["csrf_token"] ?? "";

if (empty($_SESSION["csrf_token"]) || !hash_equals($_SESSION["csrf_token"], $token)) {
    header("Location: customers.php?deleted=0");
    exit();
}

require_once "db.php";

$adminId = (int) $_SESSION["admin_id"];
$customerId = (int) ($_POST["customer_id"] ?? 0);

if ($customerId > 0) {

    $stmt = mysqli_prepare(
        $conn,
        "DELETE FROM customer
         WHERE id = ? AND admin_id = ?"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "ii",
        $customerId,
        $adminId
    );

    mysqli_stmt_execute($stmt);

    if (mysqli_stmt_affected_rows($stmt) > 0) {
        header("Location: customers.php?deleted=1");
    } else {
        header("Location: customers.php?deleted=0");
    }

    mysqli_stmt_close($stmt);

} else {
    header("Location: customers.php?deleted=0");
}

exit();
?>