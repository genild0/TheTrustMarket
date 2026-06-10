<?php
include 'includes/db.php';
include 'includes/header.php';

if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if(!isset($_GET['id'])) {
    header("Location: users-search.php");
    exit();
}

$profile_user_id = (int)$_GET['id'];
$current_user_id = $_SESSION['user_id'];

if($profile_user_id == $current_user_id) {
    header("Location: profile.php");
    exit();
}

$user_sql = "SELECT * FROM ttm_users WHERE user_id = $profile_user_id AND role != 'admin'";
$user_result = mysqli_query($conn, $user_sql);
$profile_user = mysqli_fetch_assoc($user_result);

if(!$profile_user) {
    header("Location: users-search.php");
    exit();
}

$avg_sql = "SELECT AVG(rating) as avg_rating, COUNT(*) as total_reviews FROM ttm_reviews WHERE reviewed_id = $profile_user_id";
$avg_data = mysqli_fetch_assoc(mysqli_query($conn, $avg_sql));
$avg_rating = round($avg_data['avg_rating'], 1);
$total_reviews = $avg_data['total_reviews'];

$listings_sql = "SELECT l.*, c.category_name FROM ttm_listings l 
                 JOIN ttm_categories c ON l.category_id = c.category_id 
                 WHERE l.user_id = $profile_user_id AND l.status = 'active' 
                 ORDER BY l.created_at DESC";
$listings_result = mysqli_query($conn, $listings_sql);

$sold_sql = "SELECT l.*, c.category_name FROM ttm_listings l 
             JOIN ttm_categories c ON l.category_id = c.category_id 
             WHERE l.user_id = $profile_user_id AND l.status = 'sold' 
             ORDER BY l.created_at DESC";
$sold_result = mysqli_query($conn, $sold_sql);

$reviews_sql = "SELECT r.*, u.full_name as reviewer_name FROM ttm_reviews r
                JOIN ttm_users u ON r.reviewer_id = u.user_id
                WHERE r.reviewed_id = $profile_user_id
                ORDER BY r.created_at DESC";
$reviews_result = mysqli_query($conn, $reviews_sql);

$report_success = "";
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['report_user'])) {
    $reason = mysqli_real_escape_string($conn, $_POST['reason']);
    mysqli_query($conn, "INSERT INTO ttm_reports (reporter_id, reported_user_id, reason) 
                         VALUES ($current_user_id, $profile_user_id, '$reason')");
    $report_success = "Report submitted successfully.";
}
?>

<section class="listings-header py-4">
    <div class="container">
        <h2>User Profile</h2>
        <p style="color: rgba(255,255,255,0.8);">View listings and reviews</p>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <?php if($report_success): ?>
        <div class="alert alert-success"><?php echo $report_success; ?></div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-4">
                <div class="auth-card text-center mb-4">
                    <?php if($profile_user['profile_picture']): ?>
                    <img src="/images/<?php echo $profile_user['profile_picture']; ?>" class="rounded-circle mb-3" style="width:100px;height:100px;object-fit:cover;" alt="Profile">
                    <?php else: ?>
                    <i class="fas fa-user-circle fa-5x mb-3" style="color:#1A3C5E;"></i>
                    <?php endif; ?>
                    <h4 class="text-dark"><?php echo $profile_user['full_name']; ?></h4>
                    <div class="mb-2">
                        <?php if($profile_user['is_verified']): ?>
                        <span class="badge bg-success"><i class="fas fa-check-circle"></i> Verified</span>
                        <?php else: ?>
                        <span class="badge bg-warning text-dark">Not Verified</span>
                        <?php endif; ?>
                    </div>
                    <h5 class="mt-2">⭐ <?php echo $avg_rating ? $avg_rating : 'No ratings'; ?> / 5</h5>
                    <p class="text-muted small">Based on <?php echo $total_reviews; ?> reviews</p>
                    <p class="text-muted small">Member since <?php echo date('M Y', strtotime($profile_user['created_at'])); ?></p>
                    <a href="messages.php?receiver_id=<?php echo $profile_user_id; ?>" class="btn w-100 mb-2" style="background-color:#1A3C5E;color:#ffffff;border:none;">
                        <i class="fas fa-envelope"></i> Send Message
                    </a>
                    <?php if($_SESSION['role'] != 'admin'): ?>
                    <button class="btn btn-outline-danger w-100" data-bs-toggle="modal" data-bs-target="#reportUserModal">
                        <i class="fas fa-flag"></i> Report User
                    </button>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-lg-8">
                <ul class="nav nav-tabs mb-4">
                    <li class="nav-item">
                        <a class="nav-link active" href="#activeListings" data-bs-toggle="tab">
                            Active Listings (<?php echo mysqli_num_rows($listings_result); ?>)
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#soldListings" data-bs-toggle="tab">
                            Sold (<?php echo mysqli_num_rows($sold_result); ?>)
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#userReviews" data-bs-toggle="tab">
                            Reviews (<?php echo $total_reviews; ?>)
                        </a>
                    </li>
                </ul>

                <div class="tab-content">
                    <div class="tab-pane fade show active" id="activeListings">
                        <div class="row g-3">
                            <?php if(mysqli_num_rows($listings_result) > 0): ?>
                                <?php while($listing = mysqli_fetch_assoc($listings_result)): ?>
                                <div class="col-md-6">
                                    <div class="listing-card card h-100">
                                        <img src="<?php echo $listing['image'] ? '/images/' . $listing['image'] : 'https://via.placeholder.com/300x150'; ?>" class="card-img-top" style="height:150px;object-fit:contain;background:#f8f9fa;" alt="Listing">
                                        <div class="card-body">
                                            <span class="badge bg-secondary mb-2"><?php echo $listing['category_name']; ?></span>
                                            <h6 class="card-title"><?php echo $listing['title']; ?></h6>
                                            <p class="mb-1 text-muted small"><i class="fas fa-map-marker-alt"></i> <?php echo $listing['location']; ?></p>
                                            <p class="price mb-0">R <?php echo number_format($listing['price'], 2); ?></p>
                                        </div>
                                        <div class="card-footer">
                                            <a href="listing.php?id=<?php echo $listing['listing_id']; ?>" class="btn btn-primary btn-sm w-100">View Listing</a>
                                        </div>
                                    </div>
                                </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <p class="text-muted">No active listings.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="soldListings">
                        <div class="row g-3">
                            <?php if(mysqli_num_rows($sold_result) > 0): ?>
                                <?php while($listing = mysqli_fetch_assoc($sold_result)): ?>
                                <div class="col-md-6">
                                    <div class="listing-card card h-100">
                                        <img src="<?php echo $listing['image'] ? '/images/' . $listing['image'] : 'https://via.placeholder.com/300x150'; ?>" class="card-img-top" style="height:150px;object-fit:contain;background:#f8f9fa;" alt="Listing">
                                        <div class="card-body">
                                            <span class="badge bg-info mb-2">Sold</span>
                                            <h6 class="card-title"><?php echo $listing['title']; ?></h6>
                                            <p class="price mb-0">R <?php echo number_format($listing['price'], 2); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <p class="text-muted">No sold listings.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="userReviews">
                        <?php if(mysqli_num_rows($reviews_result) > 0): ?>
                            <?php while($review = mysqli_fetch_assoc($reviews_result)): ?>
                            <div class="review-card p-3 mb-3">
                                <div class="d-flex justify-content-between">
                                    <strong><?php echo $review['reviewer_name']; ?></strong>
                                    <span><?php echo str_repeat('⭐', $review['rating']); ?></span>
                                </div>
                                <p class="text-muted small mb-1"><?php echo date('M Y', strtotime($review['created_at'])); ?></p>
                                <p><?php echo $review['comment']; ?></p>
                            </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p class="text-muted">No reviews yet.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="modal fade" id="reportUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Report User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <label class="form-label">Reason for reporting</label>
                    <textarea name="reason" class="form-control" rows="4" placeholder="Describe why you are reporting this user..." required></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="report_user" class="btn btn-danger">Submit Report</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>