<?php
include 'includes/db.php';
include 'includes/header.php';

$error = "";
$success = "";
$show_reset_form = false;
$user_email = "";

if($_SERVER['REQUEST_METHOD'] == 'POST') {

    if(isset($_POST['check_email'])) {
        $email = mysqli_real_escape_string($conn, $_POST['email']);

        if(empty($email)) {
            $error = "Please enter your email address.";
        } elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address.";
        } else {
            $check = mysqli_query($conn, "SELECT * FROM ttm_users WHERE email = '$email'");
            if(mysqli_num_rows($check) == 0) {
                $error = "No account found with that email address.";
            } else {
                $user = mysqli_fetch_assoc($check);
                if($user['is_suspended']) {
                    $error = "This account has been suspended. Please contact admin@trustmarket.com";
                } else {
                    $show_reset_form = true;
                    $user_email = $email;
                }
            }
        }
    }

    if(isset($_POST['reset_password'])) {
        $email = mysqli_real_escape_string($conn, $_POST['email']);
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        if(empty($new_password) || empty($confirm_password)) {
            $error = "Please fill in all fields.";
            $show_reset_form = true;
            $user_email = $email;
        } elseif(strlen($new_password) < 6) {
            $error = "Password must be at least 6 characters.";
            $show_reset_form = true;
            $user_email = $email;
        } elseif($new_password !== $confirm_password) {
            $error = "Passwords do not match.";
            $show_reset_form = true;
            $user_email = $email;
        } else {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            mysqli_query($conn, "UPDATE ttm_users SET password = '$hashed_password' WHERE email = '$email'");
            $success = "Password reset successfully! You can now login with your new password.";
        }
    }
}
?>

<section class="auth-section">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="auth-card">
                    <div class="text-center mb-4">
                        <span class="ttm-logo-lg">TTM</span>
                        <h2 class="mt-3">Reset Password</h2>
                        <p class="text-muted">Enter your registered email to reset your password</p>
                    </div>

                    <?php if($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>

                    <?php if($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                    <div class="text-center mt-3">
                        <a href="login.php" class="btn btn-primary w-100">Go to Login</a>
                    </div>

                    <?php elseif($show_reset_form): ?>
                    <form method="POST" action="">
                        <input type="hidden" name="email" value="<?php echo $user_email; ?>">
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i> Account found! Please set your new password.
                        </div>
                        <div class="mb-3">
                            <label class="form-label">New Password</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                <input type="password" name="new_password" class="form-control" placeholder="Enter new password (min 6 characters)" required>
                            </div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Confirm New Password</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                <input type="password" name="confirm_password" class="form-control" placeholder="Confirm new password" required>
                            </div>
                        </div>
                        <button type="submit" name="reset_password" class="btn btn-primary w-100 btn-lg">Reset Password</button>
                        <p class="text-center mt-3"><a href="forgot-password.php">Use different email</a></p>
                    </form>

                    <?php else: ?>
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label class="form-label">Email Address</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                <input type="email" name="email" class="form-control" placeholder="Enter your registered email" required>
                            </div>
                        </div>
                        <button type="submit" name="check_email" class="btn btn-primary w-100 btn-lg">Find My Account</button>
                        <p class="text-center mt-3"><a href="login.php">Back to Login</a></p>
                    </form>
                    <?php endif; ?>

                    <hr>
                    <p class="text-center text-muted small">
                        <i class="fas fa-info-circle"></i>
                        Still having issues? Contact <a href="mailto:admin@trustmarket.com">admin@trustmarket.com</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>