<?php
include 'includes/db.php';
include 'includes/header.php';

if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$user_result = mysqli_query($conn, "SELECT * FROM ttm_users WHERE user_id = $user_id");
$user = mysqli_fetch_assoc($user_result);

$error = "";
$success = "";

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    if(isset($_POST['update_profile'])) {
        $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
        $phone = mysqli_real_escape_string($conn, $_POST['phone']);
        $image_name = $user['profile_picture'];

        if(isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] == 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $file_ext = strtolower(pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION));
            if(in_array($file_ext, $allowed) && $_FILES['profile_picture']['size'] <= 5000000) {
                $image_name = uniqid() . '.' . $file_ext;
                move_uploaded_file($_FILES['profile_picture']['tmp_name'], 'images/' . $image_name);
            }
        }

        mysqli_query($conn, "UPDATE ttm_users SET full_name = '$full_name', phone = '$phone', profile_picture = '$image_name' WHERE user_id = $user_id");
        $_SESSION['full_name'] = $full_name;
        $success = "Profile updated successfully!";

        $user_result = mysqli_query($conn, "SELECT * FROM ttm_users WHERE user_id = $user_id");
        $user = mysqli_fetch_assoc($user_result);
    }
}

$listings_sql = "SELECT l.*, c.category_name FROM ttm_listings l 
                 JOIN ttm_categories c ON l.category_id = c.category_id 
                 WHERE l.user_id = $user_id ORDER BY l.created_at DESC";
$listings_result = mysqli_query($conn, $listings_sql);

$transactions_sql = "SELECT t.*, l.title, l.listing_id as lid,
                     CASE WHEN t.buyer_id = $user_id THEN 'Bought' ELSE 'Sold' END as type
                     FROM ttm_transactions t
                     JOIN ttm_listings l ON t.listing_id = l.listing_id
                     WHERE t.buyer_id = $user_id OR t.seller_id = $user_id
                     ORDER BY t.created_at DESC";
$transactions_result = mysqli_query($conn, $transactions_sql);

$reviews_sql = "SELECT r.*, u.full_name as reviewer_name FROM ttm_reviews r
                JOIN ttm_users u ON r.reviewer_id = u.user_id
                WHERE r.reviewed_id = $user_id
                ORDER BY r.created_at DESC";
$reviews_result = mysqli_query($conn, $reviews_sql);

$avg_data = mysqli_fetch_assoc(mysqli_query($conn, "SELECT AVG(rating) as avg_rating, COUNT(*) as total_reviews FROM ttm_reviews WHERE reviewed_id = $user_id"));
$avg_rating = round($avg_data['avg_rating'], 1);
$total_reviews = $avg_data['total_reviews'];

$stats = mysqli_fetch_assoc(mysqli_query($conn, "SELECT 
    (SELECT COUNT(*) FROM ttm_listings WHERE user_id = $user_id) as total_listings,
    (SELECT COUNT(*) FROM ttm_listings WHERE user_id = $user_id AND status = 'active') as active_listings,
    (SELECT COUNT(*) FROM ttm_transactions WHERE seller_id = $user_id AND status = 'confirmed') as items_sold,
    (SELECT COUNT(*) FROM ttm_transactions WHERE buyer_id = $user_id) as items_bought"));

$pending_sales = mysqli_query($conn, "SELECT t.*, l.title, l.listing_id as lid
                                      FROM ttm_transactions t
                                      JOIN ttm_listings l ON t.listing_id = l.listing_id
                                      WHERE t.seller_id = $user_id AND t.payment_confirmed = 0
                                      ORDER BY t.created_at DESC");
$pending_sales_count = mysqli_num_rows($pending_sales);
?>

<section class="listings-header py-4">
    <div class="container">
        <h2>My Profile</h2>
        <p style="color: rgba(255,255,255,0.8);">Manage your account and listings</p>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <?php if($error): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        <?php if($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <?php if($pending_sales_count > 0): ?>
        <div class="alert alert-warning">
            <i class="fas fa-bell"></i> <strong>Action Required!</strong> You have <?php echo $pending_sales_count; ?> pending sale(s) waiting for your payment confirmation.
            <a href="#myTransactions" data-bs-toggle="tab" class="btn btn-warning btn-sm ms-2" style="color:#1A3C5E;">View Pending Sales</a>
        </div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-4">
                <div class="auth-card text-center mb-4">
                    <?php if($user['profile_picture']): ?>
                    <img src="/images/<?php echo $user['profile_picture']; ?>" class="rounded-circle mb-3" style="width:100px;height:100px;object-fit:cover;" alt="Profile">
                    <?php else: ?>
                    <i class="fas fa-user-circle fa-5x mb-3" style="color: #1A3C5E;"></i>
                    <?php endif; ?>
                    <h4><?php echo $user['full_name']; ?></h4>
                    <p class="text-muted"><?php echo $user['email']; ?></p>
                    <p class="text-muted"><i class="fas fa-phone"></i> <?php echo $user['phone']; ?></p>
                    <div class="mb-3">
                        <?php if($user['is_verified']): ?>
                        <span class="badge bg-success"><i class="fas fa-check-circle"></i> Verified Account</span>
                        <?php else: ?>
                        <span class="badge bg-warning text-dark"><i class="fas fa-exclamation-circle"></i> Not Verified</span>
                        <?php endif; ?>
                    </div>
                    <div class="rating-summary mb-3">
                        <h5>⭐ <?php echo $avg_rating ? $avg_rating : 'No ratings'; ?> / 5</h5>
                        <p class="text-muted small">Based on <?php echo $total_reviews; ?> reviews</p>
                    </div>
                    <button class="btn btn-outline-primary w-100 mb-2" data-bs-toggle="modal" data-bs-target="#editProfileModal">Edit Profile</button>
                    <a href="logout.php" class="btn btn-outline-danger w-100">Logout</a>
                </div>

                <div class="auth-card">
                    <h6 class="mb-3">Account Stats</h6>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Total Listings</span>
                        <strong><?php echo $stats['total_listings']; ?></strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Active Listings</span>
                        <strong><?php echo $stats['active_listings']; ?></strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Items Sold</span>
                        <strong><?php echo $stats['items_sold']; ?></strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Items Bought</span>
                        <strong><?php echo $stats['items_bought']; ?></strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span>Member Since</span>
                        <strong><?php echo date('M Y', strtotime($user['created_at'])); ?></strong>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <ul class="nav nav-tabs mb-4" id="profileTabs">
                    <li class="nav-item">
                        <a class="nav-link active" href="#myListings" data-bs-toggle="tab">My Listings</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#myTransactions" data-bs-toggle="tab">
                            Transactions
                            <?php if($pending_sales_count > 0): ?>
                            <span class="badge bg-danger"><?php echo $pending_sales_count; ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#myReviews" data-bs-toggle="tab">Reviews</a>
                    </li>
                </ul>

                <div class="tab-content">
                    <div class="tab-pane fade show active" id="myListings">
                        <div class="row g-3">
                            <?php if(mysqli_num_rows($listings_result) > 0): ?>
                                <?php while($listing = mysqli_fetch_assoc($listings_result)): ?>
                                <div class="col-md-6">
                                    <div class="listing-card card h-100">
                                        <img src="<?php echo $listing['image'] ? '/images/' . $listing['image'] : 'https://via.placeholder.com/300x150'; ?>" class="card-img-top" style="height:150px;object-fit:contain;background:#f8f9fa;" alt="Listing">
                                        <div class="card-body">
                                            <span class="badge <?php echo $listing['status'] == 'active' ? 'bg-success' : ($listing['status'] == 'sold' ? 'bg-info' : 'bg-danger'); ?> mb-2">
                                                <?php echo ucfirst($listing['status']); ?>
                                            </span>
                                            <h6 class="card-title"><?php echo $listing['title']; ?></h6>
                                            <p class="mb-1 text-muted small"><i class="fas fa-map-marker-alt"></i> <?php echo $listing['location']; ?></p>
                                            <p class="mb-1 text-muted small"><i class="fas fa-tag"></i> <?php echo $listing['item_condition']; ?></p>
                                            <p class="price mb-0">R <?php echo number_format($listing['price'], 2); ?></p>
                                        </div>
                                        <div class="card-footer d-flex gap-2">
                                            <a href="listing.php?id=<?php echo $listing['listing_id']; ?>" class="btn btn-outline-primary btn-sm w-100">View</a>
                                            <a href="edit-listing.php?id=<?php echo $listing['listing_id']; ?>" class="btn btn-outline-warning btn-sm w-100">Edit</a>
                                            <a href="delete-listing.php?id=<?php echo $listing['listing_id']; ?>" class="btn btn-outline-danger btn-sm w-100" onclick="return confirm('Are you sure you want to delete this listing?')">Delete</a>
                                        </div>
                                    </div>
                                </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <div class="col-12 text-center py-4">
                                    <p class="text-muted">You have no listings yet.</p>
                                    <a href="post-listing.php" class="btn btn-primary">Post a Listing</a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="myTransactions">
                        <?php if($pending_sales_count > 0): ?>
                        <div class="alert alert-warning mb-3">
                            <i class="fas fa-exclamation-triangle"></i> <strong><?php echo $pending_sales_count; ?> pending sale(s)</strong> — click View Listing to confirm payment received.
                        </div>
                        <?php endif; ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>Item</th>
                                        <th>Amount</th>
                                        <th>Type</th>
                                        <th>Payment</th>
                                        <th>Delivery</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(mysqli_num_rows($transactions_result) > 0): ?>
                                        <?php while($transaction = mysqli_fetch_assoc($transactions_result)): ?>
                                        <tr <?php echo (!$transaction['payment_confirmed'] && $transaction['type'] == 'Sold') ? 'class="table-warning"' : ''; ?>>
                                            <td><?php echo $transaction['title']; ?></td>
                                            <td>R <?php echo number_format($transaction['amount'], 2); ?></td>
                                            <td>
                                                <span class="badge <?php echo $transaction['type'] == 'Bought' ? 'bg-info' : 'bg-primary'; ?>">
                                                    <?php echo $transaction['type']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge <?php echo $transaction['payment_confirmed'] ? 'bg-success' : 'bg-warning text-dark'; ?>">
                                                    <?php echo $transaction['payment_confirmed'] ? 'Confirmed' : 'Pending'; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge <?php echo $transaction['delivery_confirmed'] ? 'bg-success' : 'bg-warning text-dark'; ?>">
                                                    <?php echo $transaction['delivery_confirmed'] ? 'Confirmed' : 'Pending'; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge <?php echo $transaction['status'] == 'confirmed' ? 'bg-success' : ($transaction['status'] == 'pending' ? 'bg-warning text-dark' : 'bg-danger'); ?>">
                                                    <?php echo ucfirst($transaction['status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('d M Y', strtotime($transaction['created_at'])); ?></td>
                                            <td>
                                                <a href="listing.php?id=<?php echo $transaction['lid']; ?>" class="btn btn-primary btn-sm">
                                                    <?php if(!$transaction['payment_confirmed'] && $transaction['type'] == 'Sold'): ?>
                                                    <i class="fas fa-check"></i> Confirm Payment
                                                    <?php elseif(!$transaction['delivery_confirmed'] && $transaction['type'] == 'Bought' && $transaction['payment_confirmed']): ?>
                                                    <i class="fas fa-box"></i> Confirm Delivery
                                                    <?php else: ?>
                                                    <i class="fas fa-eye"></i> View
                                                    <?php endif; ?>
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="8" class="text-center text-muted">No transactions yet.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="myReviews">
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
                            <p class="text-muted text-center py-4">No reviews yet.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="modal fade" id="editProfileModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Profile</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="full_name" class="form-control" value="<?php echo $user['full_name']; ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Phone Number</label>
                        <input type="tel" name="phone" class="form-control" value="<?php echo $user['phone']; ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Profile Picture</label>
                        <input type="file" name="profile_picture" class="form-control" accept="image/*">
                        <small class="text-muted">Max 5MB. Leave empty to keep current picture.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="update_profile" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>