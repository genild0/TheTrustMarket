<?php
include 'includes/db.php';
include 'includes/header.php';

if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if(!isset($_GET['id'])) {
    header("Location: profile.php");
    exit();
}

$listing_id = (int)$_GET['id'];
$user_id = $_SESSION['user_id'];

$listing_result = mysqli_query($conn, "SELECT l.*, c.category_name FROM ttm_listings l 
                                       JOIN ttm_categories c ON l.category_id = c.category_id 
                                       WHERE l.listing_id = $listing_id AND l.user_id = $user_id");

if(mysqli_num_rows($listing_result) == 0) {
    header("Location: profile.php");
    exit();
}

$listing = mysqli_fetch_assoc($listing_result);
$categories_result = mysqli_query($conn, "SELECT * FROM ttm_categories");

$error = "";
$success = "";

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $category_id = (int)$_POST['category_id'];
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $price = (float)$_POST['price'];
    $location = mysqli_real_escape_string($conn, $_POST['location']);
    $item_condition = mysqli_real_escape_string($conn, $_POST['item_condition']);
    $image = $listing['image'];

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
            mysqli_query($conn, "UPDATE ttm_listings SET 
                title = '$title',
                category_id = $category_id,
                description = '$description',
                price = $price,
                location = '$location',
                item_condition = '$item_condition',
                image = '$image'
                WHERE listing_id = $listing_id AND user_id = $user_id");
            $success = "Listing updated successfully!";
            $listing_result = mysqli_query($conn, "SELECT l.*, c.category_name FROM ttm_listings l 
                                                   JOIN ttm_categories c ON l.category_id = c.category_id 
                                                   WHERE l.listing_id = $listing_id");
            $listing = mysqli_fetch_assoc($listing_result);
        }
    }
}
?>

<section class="listings-header py-4">
    <div class="container">
        <h2>Edit Listing</h2>
        <p style="color: rgba(255,255,255,0.8);">Update your listing details below</p>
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
                        <a href="listing.php?id=<?php echo $listing_id; ?>" class="btn btn-primary btn-sm ms-3">View Listing</a>
                    </div>
                    <?php endif; ?>

                    <form method="POST" action="" enctype="multipart/form-data" id="listingForm">
                        <div class="mb-3">
                            <label class="form-label">Listing Title</label>
                            <input type="text" name="title" class="form-control" value="<?php echo $listing['title']; ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Category</label>
                            <select name="category_id" class="form-select" required>
                                <option value="">Select a category</option>
                                <?php 
                                mysqli_data_seek($categories_result, 0);
                                while($cat = mysqli_fetch_assoc($categories_result)): ?>
                                <option value="<?php echo $cat['category_id']; ?>" <?php echo $listing['category_id'] == $cat['category_id'] ? 'selected' : ''; ?>>
                                    <?php echo $cat['category_name']; ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="4" required><?php echo $listing['description']; ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Price (R)</label>
                            <div class="input-group">
                                <span class="input-group-text">R</span>
                                <input type="number" name="price" class="form-control" value="<?php echo $listing['price']; ?>" step="0.01" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Condition</label>
                            <select name="item_condition" class="form-select" required>
                                <option value="">Select condition</option>
                                <?php foreach(['Brand New', 'Like New', 'Good', 'Fair', 'Poor'] as $condition): ?>
                                <option value="<?php echo $condition; ?>" <?php echo $listing['item_condition'] == $condition ? 'selected' : ''; ?>>
                                    <?php echo $condition; ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Location</label>
                            <input type="text" name="location" class="form-control" value="<?php echo $listing['location']; ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Current Image</label>
                            <?php if($listing['image']): ?>
                            <div class="mb-2">
                                <img src="/TheTrustMarket/images/<?php echo $listing['image']; ?>" style="max-height:150px;object-fit:contain;background:#f8f9fa;border-radius:8px;" class="img-fluid" alt="Current Image">
                            </div>
                            <?php else: ?>
                            <p class="text-muted small">No image uploaded</p>
                            <?php endif; ?>
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Upload New Image (optional)</label>
                            <input type="file" name="image" class="form-control" accept="image/*">
                            <small class="text-muted">Leave empty to keep current image. Max 5MB.</small>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary btn-lg w-100">Update Listing</button>
                            <a href="profile.php" class="btn btn-outline-secondary btn-lg w-100">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>