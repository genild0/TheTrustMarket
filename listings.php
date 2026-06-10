<?php
include 'includes/db.php';
include 'includes/header.php';

$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$category = isset($_GET['category']) ? mysqli_real_escape_string($conn, $_GET['category']) : '';
$min_price = isset($_GET['min_price']) ? (float)$_GET['min_price'] : 0;
$max_price = isset($_GET['max_price']) ? (float)$_GET['max_price'] : 999999;
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';

$sql = "SELECT l.*, c.category_name, u.full_name 
        FROM ttm_listings l 
        JOIN ttm_categories c ON l.category_id = c.category_id 
        JOIN ttm_users u ON l.user_id = u.user_id 
        WHERE l.status = 'active'";

if($search) $sql .= " AND l.title LIKE '%$search%'";
if($category) $sql .= " AND c.category_name = '$category'";
$sql .= " AND l.price BETWEEN $min_price AND $max_price";

if($sort == 'price_low') $sql .= " ORDER BY l.price ASC";
elseif($sort == 'price_high') $sql .= " ORDER BY l.price DESC";
else $sql .= " ORDER BY l.created_at DESC";

$result = mysqli_query($conn, $sql);
$total = mysqli_num_rows($result);

$categories_result = mysqli_query($conn, "SELECT * FROM ttm_categories");
?>

<section class="listings-header py-4">
    <div class="container">
        <h2>Browse Listings</h2>
        <p style="color: rgba(255,255,255,0.8);">Find great deals from verified sellers across South Africa</p>
    </div>
</section>

<section class="py-4">
    <div class="container">
        <div class="row">
            <div class="col-lg-3 mb-4">
                <div class="filter-card p-3">
                    <h5 class="mb-3">Filter Listings</h5>
                    <form method="GET" action="">
                        <div class="mb-3">
                            <label class="form-label">Search</label>
                            <input type="text" name="search" class="form-control" placeholder="Search listings..." value="<?php echo $search; ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Category</label>
                            <select name="category" class="form-select">
                                <option value="">All Categories</option>
                                <?php while($cat = mysqli_fetch_assoc($categories_result)): ?>
                                <option value="<?php echo $cat['category_name']; ?>" <?php echo $category == $cat['category_name'] ? 'selected' : ''; ?>>
                                    <?php echo $cat['category_name']; ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Min Price (R)</label>
                            <input type="number" name="min_price" class="form-control" placeholder="0" value="<?php echo $min_price; ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Max Price (R)</label>
                            <input type="number" name="max_price" class="form-control" placeholder="10000" value="<?php echo $max_price; ?>">
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Apply Filters</button>
                        <a href="listings.php" class="btn btn-outline-secondary w-100 mt-2">Clear Filters</a>
                    </form>
                </div>
            </div>

            <div class="col-lg-9">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <p class="text-muted mb-0">Showing <?php echo $total; ?> listings</p>
                    <form method="GET" action="">
                        <input type="hidden" name="search" value="<?php echo $search; ?>">
                        <input type="hidden" name="category" value="<?php echo $category; ?>">
                        <select name="sort" class="form-select w-auto" onchange="this.form.submit()">
                            <option value="newest" <?php echo $sort == 'newest' ? 'selected' : ''; ?>>Newest First</option>
                            <option value="price_low" <?php echo $sort == 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                            <option value="price_high" <?php echo $sort == 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                        </select>
                    </form>
                </div>

                <div class="row g-4">
                    <?php if($total > 0): ?>
                        <?php while($listing = mysqli_fetch_assoc($result)): ?>
                        <div class="col-md-4 col-sm-6">
                            <div class="listing-card card h-100">
                               <img src="<?php echo $listing['image'] ? '/images/' . $listing['image'] : 'https://via.placeholder.com/300x200'; ?>" class="card-img-top" alt="Listing">
                                <div class="card-body">
                                    <span class="badge bg-secondary mb-2"><?php echo $listing['category_name']; ?></span>
                                    <h5 class="card-title"><?php echo $listing['title']; ?></h5>
                                    <p class="card-text"><?php echo substr($listing['description'], 0, 80) . '...'; ?></p>
                                    <p class="price">R <?php echo number_format($listing['price'], 2); ?></p>
                                    <small class="text-muted"><i class="fas fa-user"></i> <?php echo $listing['full_name']; ?></small>
                                    <small class="text-muted"><i class="fas fa-map-marker-alt"></i> <?php echo $listing['location']; ?></small>
                                </div>
                                <div class="card-footer">
                                    <a href="listing.php?id=<?php echo $listing['listing_id']; ?>" class="btn btn-primary w-100">View Listing</a>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="col-12 text-center py-5">
                            <i class="fas fa-search fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No listings found</h5>
                            <p class="text-muted">Try adjusting your filters or search terms</p>
                            <a href="listings.php" class="btn btn-primary">View All Listings</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>