<?php
require_once '../config.php';
requireAdmin();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = $mysqli->prepare("SELECT * FROM products WHERE id = ?");
$stmt->bind_param('i', $id); $stmt->execute();
$res = $stmt->get_result();
if (!$res || $res->num_rows === 0) {
    header('Location: products.php'); exit;
}
$product = $res->fetch_assoc();
$stmt->close();

$cats = $mysqli->query("SELECT * FROM categories ORDER BY name")->fetch_all(MYSQLI_ASSOC);
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);
    $desc = trim($_POST['description'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $stock = (int)($_POST['stock'] ?? 0);

    if ($name === '') $errors[] = "Name required.";

    $image_name = $product['image'];
    if (!empty($_FILES['image']['name'])) {
        $f = $_FILES['image'];
        $allowed = ['image/jpeg','image/png','image/webp','image/jpg'];
        if ($f['error'] === 0 && in_array($f['type'], $allowed)) {
            $ext = pathinfo($f['name'], PATHINFO_EXTENSION);
            $image_name = time().'_'.bin2hex(random_bytes(4)).'.'.$ext;
            move_uploaded_file($f['tmp_name'], '../uploads/'.$image_name);
            if ($product['image'] && file_exists('../uploads/'.$product['image'])) unlink('../uploads/'.$product['image']);
        } else {
            $errors[] = "Invalid image or upload error.";
        }
    }

    if (empty($errors)) {
        $upd = $mysqli->prepare("UPDATE products SET category_id=?, name=?, description=?, price=?, image=?, stock=? WHERE id=?");
        $upd->bind_param('issdsii', $category_id, $name, $desc, $price, $image_name, $stock, $id);
        if ($upd->execute()) {
            header('Location: products.php');
            exit;
        } else $errors[] = "DB error: ".$mysqli->error;
    }
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Edit Product</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <header class="admin-top"><h1>Edit Product</h1><a href="products.php">Back</a></header>
  <main class="admin-container">
    <?php if($errors): ?><div class="errors"><ul><?php foreach($errors as $err) echo '<li>'.e($err).'</li>'; ?></ul></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data" class="admin-form">
      <label>Name</label><input type="text" name="name" value="<?php echo e($_POST['name'] ?? $product['name']); ?>">
      <label>Category</label>
      <select name="category_id">
        <option value="">-- Select --</option>
        <?php foreach($cats as $c): ?>
          <option value="<?php echo $c['id']; ?>" <?php if((isset($_POST['category_id']) && $_POST['category_id']==$c['id']) || (!isset($_POST['category_id']) && $product['category_id']==$c['id'])) echo 'selected'; ?>><?php echo e($c['name']); ?></option>
        <?php endforeach; ?>
      </select>
      <label>Description</label><textarea name="description"><?php echo e($_POST['description'] ?? $product['description']); ?></textarea>
      <label>Price</label><input type="number" step="0.01" name="price" value="<?php echo e($_POST['price'] ?? $product['price']); ?>">
      <label>Stock</label><input type="number" name="stock" value="<?php echo e($_POST['stock'] ?? $product['stock']); ?>">
      <label>Image</label>
      <?php if($product['image'] && file_exists('../uploads/'.$product['image'])): ?>
        <img src="../uploads/<?php echo e($product['image']); ?>" style="max-width:120px;"><br>
      <?php endif; ?>
      <input type="file" name="image" accept="image/*">
      <button type="submit">Update Product</button>
    </form>
  </main>
</body>
</html>
