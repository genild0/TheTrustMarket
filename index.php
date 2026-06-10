<?php include 'includes/db.php'; ?>
<?php include 'includes/header.php'; ?>

<section class="hero">
    <div class="container text-center">
        <h1>Buy and Sell with <span>Trust</span></h1>
        <p>South Africa's most secure C2C marketplace. Buy and sell goods safely with verified users.</p>
        <?php if(isset($_SESSION['user_id'])): ?>
        <a href="listings.php" class="btn btn-light btn-lg me-2">Browse Listings</a>
        <a href="post-listing.php" class="btn btn-outline-light btn-lg">Post a Listing</a>
        <?php else: ?>
        <a href="listings.php" class="btn btn-light btn-lg me-2">Browse Listings</a>
        <a href="register.php" class="btn btn-outline-light btn-lg">Start Selling</a>
        <?php endif; ?>
    </div>
</section>

<section class="features py-5">
    <div class="container">
        <h2 class="text-center mb-5 fw-bold">Why Choose The Trust Market?</h2>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="feature-card text-center p-4">
                    <i class="fas fa-lock fa-3x mb-3"></i>
                    <h4>Secure Transactions</h4>
                    <p>Every transaction is tracked and traceable. No more fake proof of payments.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-card text-center p-4">
                    <i class="fas fa-id-card fa-3x mb-3"></i>
                    <h4>Verified Users</h4>
                    <p>All users are verified by our admin team. Fake accounts are detected and removed.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-card text-center p-4">
                    <i class="fas fa-handshake fa-3x mb-3"></i>
                    <h4>Trusted Ratings</h4>
                    <p>Buy and sell with confidence using our buyer and seller rating system.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="latest-listings py-5 bg-light">
    <div class="container">
        <h2 class="text-center mb-5 fw-bold">Latest Listings</h2>
        <div class="row g-4">
            <?php
            $sql = "SELECT l.*, c.category_name, u.full_name 
                    FROM ttm_listings l 
                    JOIN ttm_categories c ON l.category_id = c.category_id 
                    JOIN ttm_users u ON l.user_id = u.user_id 
                    WHERE l.status = 'active' 
                    ORDER BY l.created_at DESC 
                    LIMIT 3";
            $result = mysqli_query($conn, $sql);

            if(mysqli_num_rows($result) > 0):
                while($listing = mysqli_fetch_assoc($result)):
            ?>
            <div class="col-md-4 col-sm-6">
                <div class="listing-card card h-100">
                    <img src="<?php echo $listing['image'] ? '/images/' . $listing['image'] : 'https://via.placeholder.com/300x200'; ?>" class="card-img-top" style="height:200px;object-fit:contain;background:#f8f9fa;" alt="Listing">
                    <div class="card-body">
                        <span class="badge bg-secondary mb-2"><?php echo $listing['category_name']; ?></span>
                        <h5 class="card-title"><?php echo $listing['title']; ?></h5>
                        <p class="card-text text-muted small"><?php echo substr($listing['description'], 0, 80) . '...'; ?></p>
                        <p class="price">R <?php echo number_format($listing['price'], 2); ?></p>
                        <small class="text-muted"><i class="fas fa-user"></i> <?php echo $listing['full_name']; ?></small>
                    </div>
                    <div class="card-footer">
                        <a href="listing.php?id=<?php echo $listing['listing_id']; ?>" class="btn btn-primary w-100">View Listing</a>
                    </div>
                </div>
            </div>
            <?php 
                endwhile;
            else:
            ?>
            <div class="col-12 text-center py-5">
                <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
                <p class="text-muted">No listings yet. Be the first to post one!</p>
                <a href="<?php echo isset($_SESSION['user_id']) ? 'post-listing.php' : 'register.php'; ?>" class="btn btn-primary">
                    <?php echo isset($_SESSION['user_id']) ? 'Post a Listing' : 'Get Started'; ?>
                </a>
            </div>
            <?php endif; ?>
        </div>
        <div class="text-center mt-4">
            <a href="listings.php" class="btn btn-outline-primary btn-lg">View All Listings</a>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>