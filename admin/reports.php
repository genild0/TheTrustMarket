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

if(isset($_GET['resolve'])) {
    $report_id = (int)$_GET['resolve'];
    mysqli_query($conn, "UPDATE ttm_reports SET status = 'resolved' WHERE report_id = $report_id");
    header("Location: reports.php");
    exit();
}

if(isset($_GET['reviewed'])) {
    $report_id = (int)$_GET['reviewed'];
    mysqli_query($conn, "UPDATE ttm_reports SET status = 'reviewed' WHERE report_id = $report_id");
    header("Location: reports.php");
    exit();
}

if(isset($_GET['suspend_user'])) {
    $user_id = (int)$_GET['suspend_user'];
    $report_id = (int)$_GET['report_id'];
    mysqli_query($conn, "UPDATE ttm_users SET is_suspended = 1 WHERE user_id = $user_id AND role = 'user'");
    mysqli_query($conn, "UPDATE ttm_reports SET status = 'resolved' WHERE report_id = $report_id");
    header("Location: reports.php");
    exit();
}

if(isset($_GET['remove_listing'])) {
    $listing_id = (int)$_GET['remove_listing'];
    $report_id = (int)$_GET['report_id'];
    mysqli_query($conn, "UPDATE ttm_listings SET status = 'removed' WHERE listing_id = $listing_id");
    mysqli_query($conn, "UPDATE ttm_reports SET status = 'resolved' WHERE report_id = $report_id");
    header("Location: reports.php");
    exit();
}

$status_filter = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : '';

$sql = "SELECT r.*, 
        u1.full_name as reporter_name,
        u2.full_name as reported_name,
        l.title as listing_title,
        l.listing_id as lid
        FROM ttm_reports r
        JOIN ttm_users u1 ON r.reporter_id = u1.user_id
        LEFT JOIN ttm_users u2 ON r.reported_user_id = u2.user_id
        LEFT JOIN ttm_listings l ON r.listing_id = l.listing_id
        WHERE 1=1";
if($status_filter) $sql .= " AND r.status = '$status_filter'";
$sql .= " ORDER BY r.created_at DESC";

$reports = mysqli_query($conn, $sql);
$total = mysqli_num_rows($reports);
$pending_reports = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM ttm_reports WHERE status = 'pending'"))['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - The Trust Market</title>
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
                <a class="nav-link admin-link" href="listings.php">
                    <i class="fas fa-list me-2"></i> Manage Listings
                </a>
            </li>
            <li class="nav-item mb-2">
                <a class="nav-link admin-link active" href="reports.php">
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
            <h3>Reports</h3>
            <?php if($pending_reports > 0): ?>
            <span class="badge bg-danger p-2"><?php echo $pending_reports; ?> Pending</span>
            <?php endif; ?>
        </div>

        <div class="auth-card mb-4">
            <form method="GET" action="">
                <div class="row g-3">
                    <div class="col-md-4">
                        <select name="status" class="form-select">
                            <option value="">All Statuses</option>
                            <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="reviewed" <?php echo $status_filter == 'reviewed' ? 'selected' : ''; ?>>Reviewed</option>
                            <option value="resolved" <?php echo $status_filter == 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">Filter</button>
                    </div>
                </div>
            </form>
        </div>

        <div class="auth-card">
            <?php if(mysqli_num_rows($reports) > 0): ?>
                <?php while($report = mysqli_fetch_assoc($reports)): ?>
                <div class="report-item p-3 mb-3">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <strong>Report #<?php echo $report['report_id']; ?></strong>
                            <span class="badge <?php echo $report['status'] == 'pending' ? 'bg-warning text-dark' : ($report['status'] == 'reviewed' ? 'bg-primary' : 'bg-success'); ?> ms-2">
                                <?php echo ucfirst($report['status']); ?>
                            </span>
                        </div>
                        <small class="text-muted"><?php echo date('d M Y', strtotime($report['created_at'])); ?></small>
                    </div>
                    <p class="mt-2 mb-1"><strong>Reason:</strong> <?php echo $report['reason']; ?></p>
                    <p class="mb-1 text-muted small"><strong>Reported by:</strong> <?php echo $report['reporter_name']; ?></p>
                    <?php if($report['reported_name']): ?>
                    <p class="mb-1 text-muted small"><strong>Against user:</strong> <?php echo $report['reported_name']; ?></p>
                    <?php endif; ?>
                    <?php if($report['listing_title']): ?>
                    <p class="mb-2 text-muted small"><strong>Listing:</strong> <?php echo $report['listing_title']; ?></p>
                    <?php endif; ?>

                    <?php if($report['status'] == 'pending' || $report['status'] == 'reviewed'): ?>
                    <div class="d-flex gap-2 flex-wrap mt-2">
                        <a href="reports.php?resolve=<?php echo $report['report_id']; ?>" class="btn btn-success btn-sm">
                            <i class="fas fa-check"></i> Resolve
                        </a>
                        <a href="reports.php?reviewed=<?php echo $report['report_id']; ?>" class="btn btn-primary btn-sm">
                            <i class="fas fa-eye"></i> Mark Reviewed
                        </a>
                        <?php if($report['reported_user_id']): ?>
                        <a href="reports.php?suspend_user=<?php echo $report['reported_user_id']; ?>&report_id=<?php echo $report['report_id']; ?>" class="btn btn-warning btn-sm" onclick="return confirm('Suspend this user?')">
                            <i class="fas fa-ban"></i> Suspend User
                        </a>
                        <?php endif; ?>
                        <?php if($report['lid']): ?>
                        <a href="reports.php?remove_listing=<?php echo $report['lid']; ?>&report_id=<?php echo $report['report_id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Remove this listing?')">
                            <i class="fas fa-trash"></i> Remove Listing
                        </a>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p class="text-muted text-center py-4">No reports found.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="../js/script.js"></script>
</body>
</html>