<?php
include 'includes/db.php';
include 'includes/header.php';

if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if(!isset($_GET['id'])) {
    header("Location: listings.php");
    exit();
}

$listing_id = (int)$_GET['id'];
$buyer_id = $_SESSION['user_id'];

$sql = "SELECT l.*, u.full_name as seller_name, u.user_id as seller_id 
        FROM ttm_listings l 
        JOIN ttm_users u ON l.user_id = u.user_id 
        WHERE l.listing_id = $listing_id AND l.status = 'active'";
$result = mysqli_query($conn, $sql);
$listing = mysqli_fetch_assoc($result);

if(!$listing) {
    header("Location: listings.php");
    exit();
}

if($listing['seller_id'] == $buyer_id) {
    header("Location: listing.php?id=$listing_id");
    exit();
}

$error = "";
$success = "";

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    $city = mysqli_real_escape_string($conn, $_POST['city']);
    $payment_method = mysqli_real_escape_string($conn, $_POST['payment_method']);

    if(empty($full_name) || empty($phone) || empty($address) || empty($city)) {
        $error = "Please fill in all delivery details.";
    } else {
        $amount = $listing['price'];
        $seller_id = $listing['seller_id'];

        $transaction_sql = "INSERT INTO ttm_transactions (listing_id, buyer_id, seller_id, amount, status) 
                            VALUES ($listing_id, $buyer_id, $seller_id, $amount, 'pending')";

        if(mysqli_query($conn, $transaction_sql)) {
            mysqli_query($conn, "UPDATE ttm_listings SET status = 'sold' WHERE listing_id = $listing_id");
            $success = "Purchase request submitted successfully! A transaction record has been created and is awaiting seller confirmation. Please contact the seller to arrange payment and delivery or collection.";
        } else {
            $error = "Something went wrong. Please try again.";
        }
    }
}
?>

<section class="listings-header py-4">
    <div class="container">
        <h2>Checkout</h2>
        <p style="color: rgba(255,255,255,0.8);">Review your order and confirm purchase</p>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <?php if($success): ?>
        <div class="alert alert-success text-center p-4">
            <i class="fas fa-check-circle fa-3x mb-3 text-success"></i>
            <h4><?php echo $success; ?></h4>
            <a href="profile.php" class="btn btn-primary mt-2">View My Transactions</a>
            <a href="listings.php" class="btn btn-outline-primary mt-2 ms-2">Continue Browsing</a>
        </div>
        <?php else: ?>
        <div class="row g-4">
            <div class="col-lg-7">
                <div class="auth-card mb-4">
                    <h5 class="mb-4">Order Summary</h5>
                    <div class="d-flex align-items-center mb-3">
                        <img src="<?php echo $listing['image'] ? '/images/' . $listing['image'] : 'https://via.placeholder.com/100x80'; ?>" class="rounded me-3" style="width:100px;height:80px;object-fit:contain;background:#f8f9fa;" alt="Item">
                        <div>
                            <h6 class="mb-0"><?php echo $listing['title']; ?></h6>
                            <p class="mb-0 text-muted">Seller: <?php echo $listing['seller_name']; ?></p>
                        </div>
                        <p class="price ms-auto">R <?php echo number_format($listing['price'], 2); ?></p>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Item Price</span>
                        <span>R <?php echo number_format($listing['price'], 2); ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Platform Fee</span>
                        <span>R 0.00</span>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between">
                        <strong>Total</strong>
                        <strong class="price">R <?php echo number_format($listing['price'], 2); ?></strong>
                    </div>
                </div>

                <div class="auth-card">
                    <h5 class="mb-4">Delivery Details</h5>
                    <?php if($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label class="form-label">Full Name</label>
                            <input type="text" name="full_name" class="form-control" placeholder="Enter your full name" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Phone Number</label>
                            <input type="tel" name="phone" class="form-control" placeholder="Enter your phone number" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Delivery Address</label>
                            <textarea name="address" class="form-control" rows="3" placeholder="Enter your delivery address or collection point" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">City</label>
                            <input type="text" name="city" class="form-control" placeholder="Enter your city" required>
                        </div>

                        <h5 class="mb-3 mt-4">Payment Method</h5>
                        <div class="payment-option mb-3 p-3 active-payment">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="payment_method" value="EFT" id="eft" checked>
                                <label class="form-check-label" for="eft">
                                    <strong>EFT / Bank Transfer</strong>
                                    <p class="text-muted small mb-0">Transfer directly to seller's account</p>
                                </label>
                            </div>
                        </div>
                        <div class="payment-option mb-3 p-3">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="payment_method" value="Cash" id="cash">
                                <label class="form-check-label" for="cash">
                                    <strong>Cash on Delivery</strong>
                                    <p class="text-muted small mb-0">Pay when you receive the item</p>
                                </label>
                            </div>
                        </div>
                        <div class="payment-option mb-3 p-3">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="payment_method" value="Collection" id="collection">
                                <label class="form-check-label" for="collection">
                                    <strong>Collection / Pickup</strong>
                                    <p class="text-muted small mb-0">Arrange to collect the item directly from the seller</p>
                                </label>
                            </div>
                        </div>

                        <div class="transaction-status mb-3 p-3">
                            <h6><i class="fas fa-info-circle text-primary"></i> Transaction Protection</h6>
                            <p class="small text-muted mb-0">Your transaction will be tracked on The Trust Market. Status will update from <span class="badge bg-warning text-dark">Pending</span> to <span class="badge bg-success">Confirmed</span> once payment is verified.</p>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 btn-lg mb-2">Confirm Purchase</button>
                        <a href="listing.php?id=<?php echo $listing_id; ?>" class="btn btn-outline-secondary w-100">Cancel</a>
                    </form>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
