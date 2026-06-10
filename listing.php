<?php
include 'includes/db.php';
include 'includes/header.php';

if(!isset($_GET['id'])) {
    header("Location: listings.php");
    exit();
}

$listing_id = (int)$_GET['id'];

$sql = "SELECT l.*, c.category_name, u.full_name, u.user_id as seller_id, u.is_verified, u.profile_picture
        FROM ttm_listings l
        JOIN ttm_categories c ON l.category_id = c.category_id
        JOIN ttm_users u ON l.user_id = u.user_id
        WHERE l.listing_id = $listing_id";
$result = mysqli_query($conn, $sql);
$listing = mysqli_fetch_assoc($result);

if(!$listing) {
    header("Location: listings.php");
    exit();
}

$reviews_sql = "SELECT r.*, u.full_name 
                FROM ttm_reviews r
                JOIN ttm_users u ON r.reviewer_id = u.user_id
                WHERE r.reviewed_id = {$listing['seller_id']}
                ORDER BY r.created_at DESC";
$reviews_result = mysqli_query($conn, $reviews_sql);

$avg_sql = "SELECT AVG(rating) as avg_rating, COUNT(*) as total_reviews 
            FROM ttm_reviews WHERE reviewed_id = {$listing['seller_id']}";
$avg_data = mysqli_fetch_assoc(mysqli_query($conn, $avg_sql));
$avg_rating = round($avg_data['avg_rating'], 1);
$total_reviews = $avg_data['total_reviews'];

$report_success = "";
$review_success = "";
$error = "";

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    if(!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit();
    }

    if(isset($_POST['report'])) {
        $reason = mysqli_real_escape_string($conn, $_POST['reason']);
        $reporter_id = $_SESSION['user_id'];
        $reported_user_id = $listing['seller_id'];
        mysqli_query($conn, "INSERT INTO ttm_reports (reporter_id, reported_user_id, listing_id, reason) 
                             VALUES ($reporter_id, $reported_user_id, $listing_id, '$reason')");
        $report_success = "Report submitted successfully. Our team will review it.";
    }

    if(isset($_POST['submit_review'])) {
        $rating = (int)$_POST['rating'];
        $comment = mysqli_real_escape_string($conn, $_POST['comment']);
        $reviewer_id = $_SESSION['user_id'];
        $reviewed_id = $listing['seller_id'];

        $check_transaction = mysqli_query($conn, "SELECT * FROM ttm_transactions 
                                                  WHERE buyer_id = $reviewer_id 
                                                  AND listing_id = $listing_id 
                                                  AND status = 'confirmed'");
        if(mysqli_num_rows($check_transaction) == 0) {
            $error = "You can only review after a confirmed transaction.";
        } else {
            $check_review = mysqli_query($conn, "SELECT * FROM ttm_reviews 
                                                 WHERE reviewer_id = $reviewer_id 
                                                 AND reviewed_id = $reviewed_id");
            if(mysqli_num_rows($check_review) > 0) {
                $error = "You have already reviewed this seller.";
            } else {
                $transaction = mysqli_fetch_assoc($check_transaction);
                mysqli_query($conn, "INSERT INTO ttm_reviews (reviewer_id, reviewed_id, transaction_id, rating, comment) 
                                     VALUES ($reviewer_id, $reviewed_id, {$transaction['transaction_id']}, $rating, '$comment')");
                $review_success = "Review submitted successfully!";
            }
        }
    }
}

$user_transaction = null;
$seller_transaction = null;

if(isset($_SESSION['user_id'])) {
    $trans_check = mysqli_query($conn, "SELECT * FROM ttm_transactions 
                                        WHERE buyer_id = {$_SESSION['user_id']} 
                                        AND listing_id = $listing_id 
                                        ORDER BY created_at DESC LIMIT 1");
    if(mysqli_num_rows($trans_check) > 0) {
        $user_transaction = mysqli_fetch_assoc($trans_check);
    }

    if($_SESSION['user_id'] == $listing['seller_id']) {
        $seller_trans_check = mysqli_query($conn, "SELECT * FROM ttm_transactions 
                                                    WHERE seller_id = {$_SESSION['user_id']} 
                                                    AND listing_id = $listing_id 
                                                    ORDER BY created_at DESC LIMIT 1");
        if(mysqli_num_rows($seller_trans_check) > 0) {
            $seller_transaction = mysqli_fetch_assoc($seller_trans_check);
        }
    }
}

$already_reviewed = false;
if(isset($_SESSION['user_id']) && $user_transaction) {
    $review_check = mysqli_query($conn, "SELECT * FROM ttm_reviews 
                                         WHERE reviewer_id = {$_SESSION['user_id']} 
                                         AND reviewed_id = {$listing['seller_id']}");
    $already_reviewed = mysqli_num_rows($review_check) > 0;
}
?>

<section class="py-5">
    <div class="container">
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item"><a href="listings.php">Listings</a></li>
                <li class="breadcrumb-item active"><?php echo $listing['title']; ?></li>
            </ol>
        </nav>

        <?php if(isset($_GET['payment']) && $_GET['payment'] == 'confirmed'): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle"></i> Payment confirmed successfully! The buyer can now confirm delivery.</div>
        <?php endif; ?>

        <?php if(isset($_GET['delivery']) && $_GET['delivery'] == 'confirmed'): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle"></i> Delivery confirmed! The transaction is now complete. You can now leave a review.</div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-7">
                <img src="<?php echo $listing['image'] ? '/images/' . $listing['image'] : 'https://via.placeholder.com/600x400'; ?>" class="img-fluid rounded" style="width:100%;height:400px;object-fit:contain;background:#f8f9fa;" alt="Listing Image">
            </div>
            <div class="col-lg-5">
                <div class="listing-detail-card p-4">
                    <span class="badge bg-secondary mb-2"><?php echo $listing['category_name']; ?></span>
                    <span class="badge <?php echo $listing['status'] == 'active' ? 'bg-success' : ($listing['status'] == 'sold' ? 'bg-info' : 'bg-danger'); ?> mb-2">
                        <?php echo ucfirst($listing['status']); ?>
                    </span>
                    <h2><?php echo $listing['title']; ?></h2>
                    <p class="price-lg">R <?php echo number_format($listing['price'], 2); ?></p>
                    <hr>
                    <p><?php echo $listing['description']; ?></p>
                    <hr>
                    <div class="seller-info mb-3">
                        <h6>Seller Information</h6>
                        <div class="d-flex align-items-center">
                            <a href="user-profile.php?id=<?php echo $listing['seller_id']; ?>" class="me-3">
                                <?php if($listing['profile_picture']): ?>
                                <img src="/images/<?php echo $listing['profile_picture']; ?>" class="rounded-circle" style="width:50px;height:50px;object-fit:cover;" alt="Seller">
                                <?php else: ?>
                                <i class="fas fa-user-circle fa-3x" style="color:#1A3C5E;"></i>
                                <?php endif; ?>
                            </a>
                            <div>
                                <p class="mb-0"><strong><?php echo $listing['full_name']; ?></strong></p>
                                <p class="mb-0 text-muted">⭐ <?php echo $avg_rating ? $avg_rating : 'No ratings yet'; ?> (<?php echo $total_reviews; ?> reviews)</p>
                                <?php if($listing['is_verified']): ?>
                                <p class="mb-0"><i class="fas fa-check-circle text-success"></i> Verified Seller</p>
                                <?php else: ?>
                                <p class="mb-0"><i class="fas fa-times-circle text-danger"></i> Not Verified</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <hr>
                    <div class="mb-3">
                        <p class="mb-1"><i class="fas fa-calendar text-muted"></i> Posted: <?php echo date('d M Y', strtotime($listing['created_at'])); ?></p>
                        <p class="mb-1"><i class="fas fa-map-marker-alt text-muted"></i> Location: <?php echo $listing['location']; ?></p>
                        <p class="mb-1"><i class="fas fa-tag text-muted"></i> Condition: <?php echo $listing['item_condition']; ?></p>
                    </div>

                    <?php if($report_success): ?>
                    <div class="alert alert-success"><?php echo $report_success; ?></div>
                    <?php endif; ?>

                    <?php if($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>

                    <?php if($review_success): ?>
                    <div class="alert alert-success"><?php echo $review_success; ?></div>
                    <?php endif; ?>

                    <?php if(!isset($_SESSION['user_id'])): ?>
                        <a href="login.php" class="btn btn-primary w-100 btn-lg mb-2">Login to Buy</a>

                    <?php elseif(isset($_SESSION['user_id']) && $_SESSION['role'] == 'admin'): ?>
                        <div class="alert alert-info">You are viewing as admin.</div>
                        <a href="messages.php?listing_id=<?php echo $listing_id; ?>&receiver_id=<?php echo $listing['seller_id']; ?>" class="btn btn-outline-primary w-100 btn-lg mb-2">Message Seller</a>

                    <?php elseif($_SESSION['user_id'] == $listing['seller_id']): ?>
                        <div class="alert alert-info">This is your listing.</div>
                        <?php if($seller_transaction && !$seller_transaction['payment_confirmed']): ?>
                        <div class="transaction-status p-3 mb-3">
                            <h6><i class="fas fa-exchange-alt text-primary"></i> Pending Transaction</h6>
                            <p class="small text-muted mb-2">Buyer: transaction is waiting for your payment confirmation.</p>
                            <p class="mb-1">Status: <span class="badge bg-warning text-dark">Pending</span></p>
                        </div>
                        <a href="confirm-payment.php?id=<?php echo $seller_transaction['transaction_id']; ?>" class="btn btn-success w-100 mb-2" onclick="return confirm('Confirm you received payment from the buyer?')">
                            <i class="fas fa-check-circle"></i> Confirm Payment Received
                        </a>
                        <?php elseif($seller_transaction && $seller_transaction['payment_confirmed'] && !$seller_transaction['delivery_confirmed']): ?>
                        <div class="transaction-status p-3 mb-2">
                            <h6><i class="fas fa-exchange-alt text-success"></i> Payment Confirmed</h6>
                            <p class="small text-muted mb-0">Waiting for buyer to confirm delivery.</p>
                        </div>
                        <?php elseif($seller_transaction && $seller_transaction['delivery_confirmed']): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i> Transaction complete! Buyer confirmed delivery.
                        </div>
                        <?php endif; ?>

                    <?php else: ?>
                        <?php if($listing['status'] == 'active'): ?>
                        <a href="checkout.php?id=<?php echo $listing_id; ?>" class="btn btn-primary w-100 btn-lg mb-2">Buy Now</a>
                        <?php endif; ?>
                        <a href="messages.php?listing_id=<?php echo $listing_id; ?>&receiver_id=<?php echo $listing['seller_id']; ?>" class="btn btn-outline-primary w-100 btn-lg mb-2">Message Seller</a>
                        <button class="btn btn-outline-danger w-100 mb-2" data-bs-toggle="modal" data-bs-target="#reportModal">
                            <i class="fas fa-flag"></i> Report Listing
                        </button>

                        <?php if($user_transaction): ?>
                        <div class="transaction-status p-3 mt-2 mb-3">
                            <h6><i class="fas fa-exchange-alt text-primary"></i> Your Transaction</h6>
                            <p class="mb-1 small">Status: <span class="badge <?php echo $user_transaction['status'] == 'confirmed' ? 'bg-success' : ($user_transaction['status'] == 'pending' ? 'bg-warning text-dark' : 'bg-danger'); ?>"><?php echo ucfirst($user_transaction['status']); ?></span></p>
                            <p class="mb-1 small">Payment: <span class="badge <?php echo $user_transaction['payment_confirmed'] ? 'bg-success' : 'bg-warning text-dark'; ?>"><?php echo $user_transaction['payment_confirmed'] ? 'Confirmed by seller' : 'Awaiting seller confirmation'; ?></span></p>
                            <p class="mb-1 small">Delivery: <span class="badge <?php echo $user_transaction['delivery_confirmed'] ? 'bg-success' : 'bg-warning text-dark'; ?>"><?php echo $user_transaction['delivery_confirmed'] ? 'Confirmed' : 'Pending'; ?></span></p>

                            <?php if($user_transaction['payment_confirmed'] && !$user_transaction['delivery_confirmed']): ?>
                            <a href="confirm-delivery.php?id=<?php echo $user_transaction['transaction_id']; ?>" class="btn btn-success btn-sm w-100 mt-2" onclick="return confirm('Confirm you have received the item?')">
                                <i class="fas fa-box-check"></i> Confirm Delivery Received
                            </a>
                            <?php endif; ?>
                        </div>

                        <?php if($user_transaction['delivery_confirmed'] && !$already_reviewed): ?>
                        <button class="btn btn-warning w-100" data-bs-toggle="modal" data-bs-target="#reviewModal" style="color:#1A3C5E;">
                            <i class="fas fa-star"></i> Leave a Review
                        </button>
                        <?php elseif($already_reviewed): ?>
                        <div class="alert alert-info mt-2">You have already reviewed this seller.</div>
                        <?php endif; ?>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="row mt-5">
            <div class="col-12">
                <h4 class="mb-4">Seller Reviews (<?php echo $total_reviews; ?>)</h4>
                <?php if(mysqli_num_rows($reviews_result) > 0): ?>
                    <?php while($review = mysqli_fetch_assoc($reviews_result)): ?>
                    <div class="review-card p-3 mb-3">
                        <div class="d-flex justify-content-between">
                            <strong><?php echo $review['full_name']; ?></strong>
                            <span><?php echo str_repeat('⭐', $review['rating']); ?></span>
                        </div>
                        <p class="text-muted mb-1"><?php echo date('d M Y', strtotime($review['created_at'])); ?></p>
                        <p class="mb-0"><?php echo $review['comment']; ?></p>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="text-muted">No reviews yet for this seller.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<div class="modal fade" id="reportModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Report Listing</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <label class="form-label">Reason for reporting</label>
                    <textarea name="reason" class="form-control" rows="4" placeholder="Describe why you are reporting this listing..." required></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="report" class="btn btn-danger">Submit Report</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="reviewModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Leave a Review for <?php echo $listing['full_name']; ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Rating</label>
                        <select name="rating" class="form-select" required>
                            <option value="">Select rating</option>
                            <option value="5">⭐⭐⭐⭐⭐ Excellent</option>
                            <option value="4">⭐⭐⭐⭐ Good</option>
                            <option value="3">⭐⭐⭐ Average</option>
                            <option value="2">⭐⭐ Poor</option>
                            <option value="1">⭐ Very Poor</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Comment</label>
                        <textarea name="comment" class="form-control" rows="4" placeholder="Share your experience — was the item as described? Was the seller responsive and honest?" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="submit_review" class="btn btn-primary">Submit Review</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?> imh