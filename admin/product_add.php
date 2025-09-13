<?php
require_once '../config.php';
requireAdmin();

// fetch categories
$cats = $mysqli->query("SELECT * FROM categories ORDER BY name")->fetch_all(MYSQLI_ASSOC);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);
    $desc = trim($_POST['description'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $stock = (int)($_POST['stock'] ?? 0);

    // Validation
    if ($name === '') $errors[] = "Product name is required.";
    if ($category_id <= 0) $errors[] = "Please select a valid category.";
    if ($price <= 0) $errors[] = "Price must be greater than zero.";
    if ($stock < 0) $errors[] = "Stock cannot be negative.";

    $image_name = null;
    if (!empty($_FILES['image']['name'])) {
        $f = $_FILES['image'];
        $allowed = ['image/jpeg','image/png','image/webp','image/jpg'];
        if ($f['error'] === 0 && in_array($f['type'], $allowed)) {
            $ext = pathinfo($f['name'], PATHINFO_EXTENSION);
            $image_name = time().'_'.bin2hex(random_bytes(4)).'.'.$ext;

            $target = __DIR__ . '/../uploads/'.$image_name;

            if(move_uploaded_file($f['tmp_name'], $target)) {
                // successsudo chown -R www-data:www-data .

            } else {
                $errors[] = "Failed to upload image. Check folder permissions.";
            }
        } else {
            $errors[] = "Invalid image type or upload error.";
        }
    }

    if (empty($errors)) {
        $ins = $mysqli->prepare("INSERT INTO products (category_id, name, description, price, image, stock) VALUES (?, ?, ?, ?, ?, ?)");
        $ins->bind_param('issdsi', $category_id, $name, $desc, $price, $image_name, $stock);
        if ($ins->execute()) {
            header('Location: products.php');
            exit;
        } else {
            $errors[] = "Database error: " . $mysqli->error;
        }
    }
}

?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Add Product</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="admin-top">
    <h1>Add Product</h1>
    <a href="products.php">Back to products</a>
</header>
<main class="admin-container">

    <?php if($errors): ?>
        <div class="errors">
            <ul>
                <?php foreach($errors as $err) echo '<li>'.e($err).'</li>'; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="admin-form">
        <label>Name</label>
        <input type="text" name="name" value="<?php echo e($_POST['name'] ?? ''); ?>">

        <label>Category</label>
        <select name="category_id" required>
            <option value="">-- Select --</option>
            <?php foreach($cats as $c): ?>
                <option value="<?php echo $c['id']; ?>" <?php if(isset($_POST['category_id']) && $_POST['category_id']==$c['id']) echo 'selected'; ?>>
                    <?php echo e($c['name']); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Description</label>
        <textarea name="description"><?php echo e($_POST['description'] ?? ''); ?></textarea>

        <label>Price</label>
        <input type="number" step="0.01" name="price" value="<?php echo e($_POST['price'] ?? '0.00'); ?>">

        <label>Stock</label>
        <input type="number" name="stock" value="<?php echo e($_POST['stock'] ?? '0'); ?>">

        <label>Image</label>
        <input type="file" name="image" accept="image/*">

        <button type="submit">Add Product</button>
    </form>
</main>
</body>
</html>
