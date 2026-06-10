<?php
include 'includes/db.php';

if(session_status() == PHP_SESSION_NONE) {
    session_start();
}

if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if(!isset($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$transaction_id = (int)$_GET['id'];
$user_id = $_SESSION['user_id'];

$check = mysqli_query($conn, "SELECT * FROM ttm_transactions WHERE transaction_id = $transaction_id AND seller_id = $user_id");

if(mysqli_num_rows($check) == 0) {
    header("Location: index.php");
    exit();
}

$transaction = mysqli_fetch_assoc($check);
mysqli_query($conn, "UPDATE ttm_transactions SET payment_confirmed = 1, status = 'confirmed' WHERE transaction_id = $transaction_id");

header("Location: listing.php?id={$transaction['listing_id']}&payment=confirmed");
exit();
?>