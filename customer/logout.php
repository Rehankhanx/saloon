<?php
session_start();
unset($_SESSION['customer_id']);
unset($_SESSION['customer_name']);
if (isset($_SESSION['role']) && $_SESSION['role'] === 'customer') {
    unset($_SESSION['role']);
}
header("Location: ../index.php");
exit();
?>
