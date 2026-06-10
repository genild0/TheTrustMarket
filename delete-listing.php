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
    header("Location: profile.php");
    exit();
}

$listing_id = (int)$_GET['id'];
$user_id = $_SESSION['user_id'];

$check = mysqli_query($conn, "SELECT * FROM ttm_listings WHERE listing_id = $listing_id AND user_id = $user_id");

if(mysqli_num_rows($check) == 0) {
    header("Location: profile.php");
    exit();
}

mysqli_query($conn, "UPDATE ttm_listings SET status = 'removed' WHERE listing_id = $listing_id AND user_id = $user_id");

header("Location: profile.php");
exit();
?>