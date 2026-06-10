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

if(isset($_GET['suspend'])) {
    $suspend_id = (int)$_GET['suspend'];
    mysqli_query($conn, "UPDATE ttm_users SET is_suspended = 1 WHERE user_id = $suspend_id AND role = 'user'");
    header("Location: users.php");
    exit();
}

if(isset($_GET['unsuspend'])) {
    $unsuspend_id = (int)$_GET['unsuspend'];
    mysqli_query($conn, "UPDATE ttm_users SET is_suspended = 0 WHERE user_id = $unsuspend_id");
    header("Location: users.php");
    exit();
}

if(isset($_GET['verify'])) {
    $verify_id = (int)$_GET['verify'];
    mysqli_query($conn, "UPDATE ttm_users SET is_verified = 1 WHERE user_id = $verify_id");
    header("Location: users.php");
    exit();
}

if(isset($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    mysqli_query($conn, "DELETE FROM ttm_users WHERE user_id = $delete_id AND role = 'user'");
    header("Location: users.php");
    exit();
}

$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$role_filter = isset($_GET['role']) ? mysqli_real_escape_string($conn, $_GET['role']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

$sql = "SELECT * FROM ttm_users WHERE 1=1";
if($search) $sql .= " AND (full_name LIKE '%$search%' OR email LIKE '%$search%')";
if($role_filter) $sql .= " AND role = '$role_filter'";
if($status_filter == 'active') $sql .= " AND is_suspended = 0";
if($status_filter == 'suspended') $sql .= " AND is_suspended = 1";
$sql .= " ORDER BY created_at DESC";

$users = mysqli_query($conn, $sql);
$total = mysqli_num_rows($users);

$pending_reports = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM ttm_reports WHERE status = 'pending'"))['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - The Trust Market</title>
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
                <a class="nav-link admin-link active" href="users.php">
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
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3>Manage Users</h3>
            <span class="badge bg-primary p-2"><?php echo $total; ?> Users</span>
        </div>

        <div class="auth-card mb-4">
            <form method="GET" action="">
                <div class="row g-3">
                    <div class="col-md-5">
                        <input type="text" name="search" class="form-control" placeholder="Search by name or email..." value="<?php echo $search; ?>">
                    </div>
                    <div class="col-md-2">
                        <select name="role" class="form-select">
                            <option value="">All Roles</option>
                            <option value="user" <?php echo $role_filter == 'user' ? 'selected' : ''; ?>>User</option>
                            <option value="admin" <?php echo $role_filter == 'admin' ? 'selected' : ''; ?>>Admin</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select name="status" class="form-select">
                            <option value="">All Statuses</option>
                            <option value="active" <?php echo $status_filter == 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="suspended" <?php echo $status_filter == 'suspended' ? 'selected' : ''; ?>>Suspended</option>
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
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Role</th>
                            <th>Verified</th>
                            <th>Status</th>
                            <th>Joined</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($users) > 0): ?>
                            <?php while($user = mysqli_fetch_assoc($users)): ?>
                            <tr>
                                <td><?php echo $user['user_id']; ?></td>
                                <td><?php echo $user['full_name']; ?></td>
                                <td><?php echo $user['email']; ?></td>
                                <td><?php echo $user['phone']; ?></td>
                                <td><span class="badge <?php echo $user['role'] == 'admin' ? 'bg-primary' : 'bg-secondary'; ?>"><?php echo ucfirst($user['role']); ?></span></td>
                                <td>
                                    <?php if($user['is_verified']): ?>
                                    <span class="badge bg-success">Yes</span>
                                    <?php else: ?>
                                    <a href="users.php?verify=<?php echo $user['user_id']; ?>" class="badge bg-warning text-dark text-decoration-none">Verify</a>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if($user['is_suspended']): ?>
                                    <span class="badge bg-warning text-dark">Suspended</span>
                                    <?php else: ?>
                                    <span class="badge bg-success">Active</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('d M Y', strtotime($user['created_at'])); ?></td>
                                <td>
                                    <?php if($user['role'] != 'admin'): ?>
                                        <?php if($user['is_suspended']): ?>
                                        <a href="users.php?unsuspend=<?php echo $user['user_id']; ?>" class="btn btn-outline-success btn-sm me-1" title="Unsuspend"><i class="fas fa-check"></i></a>
                                        <?php else: ?>
                                        <a href="users.php?suspend=<?php echo $user['user_id']; ?>" class="btn btn-outline-warning btn-sm me-1" title="Suspend" onclick="return confirm('Suspend this user?')"><i class="fas fa-ban"></i></a>
                                        <?php endif; ?>
                                        <a href="users.php?delete=<?php echo $user['user_id']; ?>" class="btn btn-outline-danger btn-sm" title="Delete" onclick="return confirm('Delete this user? This cannot be undone.')"><i class="fas fa-trash"></i></a>
                                    <?php else: ?>
                                        <span class="text-muted small">Admin</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" class="text-center text-muted">No users found.</td>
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