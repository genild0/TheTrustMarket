<?php
include 'includes/db.php';
include 'includes/header.php';

if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$is_admin = $_SESSION['role'] == 'admin';
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

$sql = "SELECT * FROM ttm_users WHERE 1=1";

if(!$is_admin) {
    $sql .= " AND role != 'admin'";
}

$sql .= " AND user_id != $user_id";

if($search) {
    $sql .= " AND full_name LIKE '%$search%'";
}

$sql .= " ORDER BY full_name ASC";
$users = mysqli_query($conn, $sql);
$total = mysqli_num_rows($users);
?>

<section class="listings-header py-4">
    <div class="container">
        <h2>Find Users</h2>
        <p style="color: rgba(255,255,255,0.8);">Search and connect with buyers and sellers</p>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <div class="row justify-content-center mb-4">
            <div class="col-lg-6">
                <form method="GET" action="">
                    <div class="input-group">
                        <input type="text" name="search" class="form-control form-control-lg" placeholder="Search users by name..." value="<?php echo $search; ?>">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Search</button>
                    </div>
                </form>
            </div>
        </div>

        <?php if($search): ?>
        <p class="text-muted mb-4">Found <?php echo $total; ?> user(s) for "<?php echo $search; ?>"</p>
        <?php endif; ?>

        <div class="row g-4">
            <?php if($total > 0): ?>
                <?php while($user = mysqli_fetch_assoc($users)): ?>
                <div class="col-lg-3 col-md-4 col-sm-6">
                    <div class="user-card text-center p-4">
                        <?php if($user['profile_picture']): ?>
                        <img src="/images/<?php echo $user['profile_picture']; ?>" class="rounded-circle mb-3" style="width:80px;height:80px;object-fit:cover;" alt="Profile">
                        <?php else: ?>
                        <i class="fas fa-user-circle fa-4x mb-3" style="color:#1A3C5E;"></i>
                        <?php endif; ?>
                        <h6><?php echo $user['full_name']; ?></h6>
                        <?php if($user['is_verified']): ?>
                        <span class="badge bg-success mb-2"><i class="fas fa-check-circle"></i> Verified</span>
                        <?php else: ?>
                        <span class="badge bg-warning text-dark mb-2">Not Verified</span>
                        <?php endif; ?>
                        <?php if($user['is_suspended']): ?>
                        <span class="badge bg-danger mb-2">Suspended</span>
                        <?php endif; ?>
                        <div class="mt-2">
                            <a href="user-profile.php?id=<?php echo $user['user_id']; ?>" class="btn btn-primary btn-sm w-100 mb-2">View Profile</a>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12 text-center py-5">
                    <i class="fas fa-user-slash fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">No users found</h5>
                    <p class="text-muted">Try a different search term</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>