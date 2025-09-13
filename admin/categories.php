<?php
require_once '../config.php';
requireAdmin();

$errors = [];
if (isset($_POST['add'])) {
    $name = trim($_POST['name'] ?? '');
    if ($name === '') $errors[] = "Category name required.";
    if (empty($errors)) {
        $ins = $mysqli->prepare("INSERT INTO categories (name) VALUES (?)");
        $ins->bind_param('s', $name);
        $ins->execute();
        header('Location: categories.php');
        exit;
    }
}

if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $del = $mysqli->prepare("DELETE FROM categories WHERE id = ?");
    $del->bind_param('i', $id);
    $del->execute();
    header('Location: categories.php');
    exit;
}

$cats = $mysqli->query("SELECT * FROM categories ORDER BY name")->fetch_all(MYSQLI_ASSOC);
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Categories</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <header class="admin-top"><h1>Categories</h1><a href="index.php">Dashboard</a></header>
  <main class="admin-container">
    <?php if($errors): ?><div class="errors"><ul><?php foreach($errors as $err) echo '<li>'.e($err).'</li>'; ?></ul></div><?php endif; ?>
    <form method="post" class="admin-form-inline">
      <input type="text" name="name" placeholder="New category name">
      <button type="submit" name="add">Add</button>
    </form>

    <table class="admin-table">
      <thead><tr><th>ID</th><th>Name</th><th>Action</th></tr></thead>
      <tbody>
        <?php foreach($cats as $c): ?>
          <tr>
            <td><?php echo $c['id']; ?></td>
            <td><?php echo e($c['name']); ?></td>
            <td><a href="categories.php?action=delete&id=<?php echo $c['id']; ?>" onclick="return confirm('Delete category?')">Delete</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </main>
</body>
</html>
