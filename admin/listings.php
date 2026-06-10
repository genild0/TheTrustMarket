<?php
include '../includes/db.php';
/** @var mysqli $conn */

if(session_status() == PHP_SESSION_NONE) {
    session_start();
}

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

if(isset($_GET['remove'])) {
    $remove_id = (int)$_GET['remove'];
    mysqli_query($conn, "UPDATE ttm_listings SET status = 'removed' WHERE listing_id = $remove_id");
    header("Location: listings.php");
    exit();
}

if(isset($_GET['restore'])) {
    $restore_id = (int)$_GET['restore'];
    mysqli_query($conn, "UPDATE ttm_listings SET status = 'active' WHERE listing_id = $restore_id");
    header("Location: listings.php");
    exit();
}

$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$category_filter = isset($_GET['category']) ? mysqli_real_escape_string($conn, $_GET['category']) : '';
$status_filter = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : '';

$sql = "SELECT l.*, c.category_name, u.full_name 
        FROM ttm_listings l 
        JOIN ttm_categories c ON l.category_id = c.category_id 
        JOIN ttm_users u ON l.user_id = u.user_id 
        WHERE 1=1";
if($search) $sql .= " AND l.title LIKE '%$search%'";
if($category_filter) $sql .= " AND c.category_name = '$category_filter'";
if($status_filter) $sql .= " AND l.status = '$status_filter'";
$sql .= " ORDER BY l.created_at DESC";

$listings = mysqli_query($conn, $sql);
$total = mysqli_num_rows($listings);

$categories = mysqli_query($conn, "SELECT * FROM ttm_categories");
$pending_reports = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM ttm_reports WHERE status = 'pending'"))['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Listings - The Trust Market</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container-fluid">
        <a class="navbar-brand" href="dashboard.php">
            <span class="ttm-logo">TTM</span> Admin Panel
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link" href="../index.php"><i class="fas fa-external-link-alt"></i> View Site</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<div class="d-md-none p-2" style="background: #1A3C5E;">
    <button class="btn btn-sm" style="background: #F4A620; color: #1A3C5E;" id="sidebarToggle">
        <i class="fas fa-bars"></i> Menu
    </button>
</div>

<div class="d-flex">
    <div class="admin-sidebar">
        <ul class="nav flex-column p-3">
            <li class="nav-item mb-2">
                <a class="nav-link admin-link" href="dashboard.php">
                    <i class="fas fa-tachometer-alt me-2"></i> Dashboard
                </a>
            </li>
            <li class="nav-item mb-2">
                <a class="nav-link admin-link" href="users.php">
                    <i class="fas fa-users me-2"></i> Manage Users
                </a>
            </li>
            <li class="nav-item mb-2">
                <a class="nav-link admin-link active" href="listings.php">
                    <i class="fas fa-list me-2"></i> Manage Listings
                </a>
            </li>
            <li class="nav-item mb-2">
                <a class="nav-link admin-link" href="reports.php">
                    <i class="fas fa-flag me-2"></i> Reports
                    <?php if($pending_reports > 0): ?>
                    <span class="badge bg-danger ms-2"><?php echo $pending_reports; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="nav-item mb-2">
                <a class="nav-link admin-link" href="transactions.php">
                    <i class="fas fa-exchange-alt me-2"></i> Transactions
                </a>
            </li>
        </ul>
    </div>

    <div class="admin-content p-4 w-100">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3>Manage Listings</h3>
            <span class="badge bg-primary p-2"><?php echo $total; ?> Listings</span>
        </div>

        <div class="auth-card mb-4">
            <form method="GET" action="">
                <div class="row g-3">
                    <div class="col-md-4">
                        <input type="text" name="search" class="form-control" placeholder="Search by title..." value="<?php echo $search; ?>">
                    </div>
                    <div class="col-md-3">
                        <select name="category" class="form-select">
                            <option value="">All Categories</option>
                            <?php while($cat = mysqli_fetch_assoc($categories)): ?>
                            <option value="<?php echo $cat['category_name']; ?>" <?php echo $category_filter == $cat['category_name'] ? 'selected' : ''; ?>><?php echo $cat['category_name']; ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select name="status" class="form-select">
                            <option value="">All Statuses</option>
                            <option value="active" <?php echo $status_filter == 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="sold" <?php echo $status_filter == 'sold' ? 'selected' : ''; ?>>Sold</option>
                            <option value="removed" <?php echo $status_filter == 'removed' ? 'selected' : ''; ?>>Removed</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-primary w-100">Search</button>
                    </div>
                </div>
            </form>
        </div>

        <div class="auth-card">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Image</th>
                            <th>Title</th>
                            <th>Seller</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Location</th>
                            <th>Status</th>
                            <th>Posted</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($listings) > 0): ?>
                            <?php while($listing = mysqli_fetch_assoc($listings)): ?>
                            <tr>
                                <td><?php echo $listing['listing_id']; ?></td>
                                <td>
                                    <img src="<?php echo $listing['image'] ? '../images/' . $listing['image'] : 'https://via.placeholder.com/50x40'; ?>" style="width:50px;height:40px;object-fit:contain;" class="rounded" alt="item">
                                </td>
                                <td><?php echo $listing['title']; ?></td>
                                <td><?php echo $listing['full_name']; ?></td>
                                <td><?php echo $listing['category_name']; ?></td>
                                <td>R <?php echo number_format($listing['price'], 2); ?></td>
                                <td><?php echo $listing['location']; ?></td>
                                <td>
                                    <span class="badge <?php echo $listing['status'] == 'active' ? 'bg-success' : ($listing['status'] == 'sold' ? 'bg-info' : 'bg-danger'); ?>">
                                        <?php echo ucfirst($listing['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('d M Y', strtotime($listing['created_at'])); ?></td>
                                <td>
                                    <a href="../listing.php?id=<?php echo $listing['listing_id']; ?>" class="btn btn-outline-primary btn-sm me-1" target="_blank"><i class="fas fa-eye"></i></a>
                                    <?php if($listing['status'] == 'active'): ?>
                                    <a href="listings.php?remove=<?php echo $listing['listing_id']; ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('Remove this listing?')"><i class="fas fa-trash"></i></a>
                                    <?php elseif($listing['status'] == 'removed'): ?>
                                    <a href="listings.php?restore=<?php echo $listing['listing_id']; ?>" class="btn btn-outline-success btn-sm"><i class="fas fa-undo"></i></a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="10" class="text-center text-muted">No listings found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="../js/script.js"></script>
</body>
</html>