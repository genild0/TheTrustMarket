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

if(isset($_GET['confirm'])) {
    $transaction_id = (int)$_GET['confirm'];
    mysqli_query($conn, "UPDATE ttm_transactions SET status = 'confirmed' WHERE transaction_id = $transaction_id");
    header("Location: transactions.php");
    exit();
}

if(isset($_GET['cancel'])) {
    $transaction_id = (int)$_GET['cancel'];
    mysqli_query($conn, "UPDATE ttm_transactions SET status = 'cancelled' WHERE transaction_id = $transaction_id");
    header("Location: transactions.php");
    exit();
}

$status_filter = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : '';
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

$sql = "SELECT t.*, l.title, 
        u1.full_name as buyer_name, 
        u2.full_name as seller_name
        FROM ttm_transactions t
        JOIN ttm_listings l ON t.listing_id = l.listing_id
        JOIN ttm_users u1 ON t.buyer_id = u1.user_id
        JOIN ttm_users u2 ON t.seller_id = u2.user_id
        WHERE 1=1";
if($status_filter) $sql .= " AND t.status = '$status_filter'";
if($search) $sql .= " AND (l.title LIKE '%$search%' OR u1.full_name LIKE '%$search%' OR u2.full_name LIKE '%$search%')";
$sql .= " ORDER BY t.created_at DESC";

$transactions = mysqli_query($conn, $sql);
$total = mysqli_num_rows($transactions);

$total_confirmed = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM ttm_transactions WHERE status = 'confirmed'"))['total'];
$total_pending = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM ttm_transactions WHERE status = 'pending'"))['total'];
$total_cancelled = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM ttm_transactions WHERE status = 'cancelled'"))['total'];
$pending_reports = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM ttm_reports WHERE status = 'pending'"))['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transactions - The Trust Market</title>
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
                <a class="nav-link admin-link" href="reports.php">
                    <i class="fas fa-flag me-2"></i> Reports
                    <?php if($pending_reports > 0): ?>
                    <span class="badge bg-danger ms-2"><?php echo $pending_reports; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="nav-item mb-2">
                <a class="nav-link admin-link active" href="transactions.php">
                    <i class="fas fa-exchange-alt me-2"></i> Transactions
                </a>
            </li>
        </ul>
    </div>

    <div class="admin-content p-4 w-100">
        <h3 class="mb-4">Transactions</h3>

        <div class="row g-4 mb-4">
            <div class="col-md-3 col-sm-6">
                <div class="stat-card p-3 text-center">
                    <i class="fas fa-exchange-alt fa-2x mb-2"></i>
                    <h4><?php echo $total; ?></h4>
                    <p class="mb-0">Total</p>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="stat-card p-3 text-center">
                    <i class="fas fa-check-circle fa-2x mb-2"></i>
                    <h4><?php echo $total_confirmed; ?></h4>
                    <p class="mb-0">Confirmed</p>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="stat-card stat-danger p-3 text-center">
                    <i class="fas fa-clock fa-2x mb-2"></i>
                    <h4><?php echo $total_pending; ?></h4>
                    <p class="mb-0">Pending</p>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="stat-card p-3 text-center">
                    <i class="fas fa-times-circle fa-2x mb-2"></i>
                    <h4><?php echo $total_cancelled; ?></h4>
                    <p class="mb-0">Cancelled</p>
                </div>
            </div>
        </div>

        <div class="auth-card mb-4">
            <form method="GET" action="">
                <div class="row g-3">
                    <div class="col-md-5">
                        <input type="text" name="search" class="form-control" placeholder="Search by item, buyer or seller..." value="<?php echo $search; ?>">
                    </div>
                    <div class="col-md-4">
                        <select name="status" class="form-select">
                            <option value="">All Statuses</option>
                            <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="confirmed" <?php echo $status_filter == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                            <option value="cancelled" <?php echo $status_filter == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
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
                            <th>Item</th>
                            <th>Buyer</th>
                            <th>Seller</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($transactions) > 0): ?>
                            <?php while($transaction = mysqli_fetch_assoc($transactions)): ?>
                            <tr>
                                <td><?php echo $transaction['transaction_id']; ?></td>
                                <td><?php echo $transaction['title']; ?></td>
                                <td><?php echo $transaction['buyer_name']; ?></td>
                                <td><?php echo $transaction['seller_name']; ?></td>
                                <td>R <?php echo number_format($transaction['amount'], 2); ?></td>
                                <td>
                                    <span class="badge <?php echo $transaction['status'] == 'confirmed' ? 'bg-success' : ($transaction['status'] == 'pending' ? 'bg-warning text-dark' : 'bg-danger'); ?>">
                                        <?php echo ucfirst($transaction['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('d M Y', strtotime($transaction['created_at'])); ?></td>
                                <td>
                                    <?php if($transaction['status'] == 'pending'): ?>
                                    <a href="transactions.php?confirm=<?php echo $transaction['transaction_id']; ?>" class="btn btn-outline-success btn-sm me-1" onclick="return confirm('Confirm this transaction?')"><i class="fas fa-check"></i></a>
                                    <a href="transactions.php?cancel=<?php echo $transaction['transaction_id']; ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('Cancel this transaction?')"><i class="fas fa-times"></i></a>
                                    <?php else: ?>
                                    <span class="text-muted small">No actions</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted">No transactions found.</td>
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