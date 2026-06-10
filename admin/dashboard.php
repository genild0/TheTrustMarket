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

$total_users = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM ttm_users WHERE role = 'user'"))['total'];
$total_listings = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM ttm_listings WHERE status = 'active'"))['total'];
$total_transactions = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM ttm_transactions"))['total'];
$pending_reports = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM ttm_reports WHERE status = 'pending'"))['total'];

$recent_users = mysqli_query($conn, "SELECT * FROM ttm_users WHERE role = 'user' ORDER BY created_at DESC LIMIT 5");
$recent_reports = mysqli_query($conn, "SELECT r.*, u1.full_name as reporter_name, u2.full_name as reported_name 
                                       FROM ttm_reports r 
                                       JOIN ttm_users u1 ON r.reporter_id = u1.user_id 
                                       LEFT JOIN ttm_users u2 ON r.reported_user_id = u2.user_id 
                                       WHERE r.status = 'pending' 
                                       ORDER BY r.created_at DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - The Trust Market</title>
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
                <a class="nav-link admin-link active" href="dashboard.php">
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
        <h3 class="mb-4">Dashboard Overview</h3>
        <div class="row g-4 mb-5">
            <div class="col-md-3 col-sm-6">
                <div class="stat-card p-4 text-center">
                    <i class="fas fa-users fa-2x mb-3"></i>
                    <h3><?php echo $total_users; ?></h3>
                    <p class="mb-0">Total Users</p>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="stat-card p-4 text-center">
                    <i class="fas fa-list fa-2x mb-3"></i>
                    <h3><?php echo $total_listings; ?></h3>
                    <p class="mb-0">Active Listings</p>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="stat-card p-4 text-center">
                    <i class="fas fa-exchange-alt fa-2x mb-3"></i>
                    <h3><?php echo $total_transactions; ?></h3>
                    <p class="mb-0">Transactions</p>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="stat-card stat-danger p-4 text-center">
                    <i class="fas fa-flag fa-2x mb-3"></i>
                    <h3><?php echo $pending_reports; ?></h3>
                    <p class="mb-0">Pending Reports</p>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-6">
                <div class="auth-card">
                    <h5 class="mb-4">Recent Users</h5>
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($user = mysqli_fetch_assoc($recent_users)): ?>
                            <tr>
                                <td><?php echo $user['full_name']; ?></td>
                                <td><?php echo $user['email']; ?></td>
                                <td>
                                    <?php if($user['is_suspended']): ?>
                                    <span class="badge bg-warning text-dark">Suspended</span>
                                    <?php else: ?>
                                    <span class="badge bg-success">Active</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                    <a href="users.php" class="btn btn-outline-primary btn-sm">View All Users</a>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="auth-card">
                    <h5 class="mb-4">Pending Reports</h5>
                    <?php if(mysqli_num_rows($recent_reports) > 0): ?>
                        <?php while($report = mysqli_fetch_assoc($recent_reports)): ?>
                        <div class="report-item p-3 mb-3">
                            <div class="d-flex justify-content-between">
                                <strong><?php echo substr($report['reason'], 0, 40) . '...'; ?></strong>
                                <span class="badge bg-warning text-dark">Pending</span>
                            </div>
                            <p class="text-muted small mb-2">Reported by: <?php echo $report['reporter_name']; ?></p>
                            <div class="d-flex gap-2">
                                <a href="reports.php" class="btn btn-success btn-sm">View</a>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="text-muted">No pending reports.</p>
                    <?php endif; ?>
                    <a href="reports.php" class="btn btn-outline-primary btn-sm">View All Reports</a>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="../js/script.js"></script>
</body>
</html>