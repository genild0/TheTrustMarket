<?php
include 'includes/db.php';
include 'includes/header.php';

if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$error = "";
$success = "";

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $category_id = (int)$_POST['category_id'];
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $price = (float)$_POST['price'];
    $location = mysqli_real_escape_string($conn, $_POST['location']);
    $item_condition = mysqli_real_escape_string($conn, $_POST['item_condition']);
    $user_id = $_SESSION['user_id'];
    $image = "";

    if(empty($title) || empty($description) || empty($price) || empty($category_id) || empty($location) || empty($item_condition)) {
        $error = "Please fill in all fields.";
    } else {
        if(isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $file_ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));

            if(!in_array($file_ext, $allowed)) {
                $error = "Only JPG, JPEG, PNG and GIF images are allowed.";
            } elseif($_FILES['image']['size'] > 5000000) {
                $error = "Image must be less than 5MB.";
            } else {
                $image = uniqid() . '.' . $file_ext;
                move_uploaded_file($_FILES['image']['tmp_name'], 'images/' . $image);
            }
        }

        if(empty($error)) {
            $sql = "INSERT INTO ttm_listings (user_id, category_id, title, description, price, image, location, item_condition, status) 
                    VALUES ($user_id, $category_id, '$title', '$description', $price, '$image', '$location', '$item_condition', 'active')";
            if(mysqli_query($conn, $sql)) {
                $success = "Listing posted successfully!";
            } else {
                $error = "Something went wrong. Please try again.";
            }
        }
    }
}

$categories_result = mysqli_query($conn, "SELECT * FROM ttm_categories");
?>

<section class="listings-header py-4">
    <div class="container">
        <h2>Post a Listing</h2>
        <p style="color: rgba(255,255,255,0.8);">Fill in the details below to list your item for sale</p>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="auth-card">
                    <?php if($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>

                    <?php if($success): ?>
                    <div class="alert alert-success">
                        <?php echo $success; ?>
                        <a href="listings.php" class="btn btn-primary btn-sm ms-3">View Listings</a>
                    </div>
                    <?php endif; ?>

                    <form method="POST" action="" enctype="multipart/form-data" id="listingForm">
                        <div class="mb-3">
                            <label class="form-label">Listing Title</label>
                            <input type="text" name="title" class="form-control" placeholder="e.g. Samsung Galaxy S21 128GB" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Category</label>
                            <select name="category_id" class="form-select" required>
                                <option value="">Select a category</option>
                                <?php while($cat = mysqli_fetch_assoc($categories_result)): ?>
                                <option value="<?php echo $cat['category_id']; ?>"><?php echo $cat['category_name']; ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="4" placeholder="Describe your item in detail. Include condition, any defects, what is included etc." required></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Price (R)</label>
                            <div class="input-group">
                                <span class="input-group-text">R</span>
                                <input type="number" name="price" class="form-control" placeholder="0.00" step="0.01" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Condition</label>
                            <select name="item_condition" class="form-select" required>
                                <option value="">Select condition</option>
                                <option value="Brand New">Brand New</option>
                                <option value="Like New">Like New</option>
                                <option value="Good">Good</option>
                                <option value="Fair">Fair</option>
                                <option value="Poor">Poor</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Location</label>
                            <input type="text" name="location" class="form-control" placeholder="e.g. Cape Town, Western Cape" required>
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Upload Image</label>
                            <input type="file" name="image" class="form-control" accept="image/*">
                            <small class="text-muted">Upload a clear image of your item. Max 5MB.</small>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary btn-lg w-100">Post Listing</button>
                            <a href="listings.php" class="btn btn-outline-secondary btn-lg w-100">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>