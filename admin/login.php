<?php
require_once '../config.php';

// If admins table is empty, create a default admin (username: admin, password: admin123)
$check = $mysqli->query("SELECT COUNT(*) AS c FROM admins")->fetch_assoc();
if ($check['c'] == 0) {
    $pw = password_hash('admin123', PASSWORD_DEFAULT);
    $ins = $mysqli->prepare("INSERT INTO admins (username, password, name) VALUES (?, ?, ?)");
    $user = 'admin'; $name = 'Administrator';
    $ins->bind_param('sss', $user, $pw, $name);
    $ins->execute();
    $ins->close();
    // convenient note: default admin created
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') $errors[] = "Fill username and password.";
    if (empty($errors)) {
        $stmt = $mysqli->prepare("SELECT id, password, name FROM admins WHERE username = ?");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res && $adm = $res->fetch_assoc()) {
            if (password_verify($password, $adm['password'])) {
                $_SESSION['admin_id'] = $adm['id'];
                $_SESSION['admin_name'] = $adm['name'];
                header('Location: index.php');
                exit;
            } else $errors[] = "Wrong credentials.";
        } else $errors[] = "Admin not found.";
        $stmt->close();
    }
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Admin Login</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="admin-auth">
    <h2>Admin Login</h2>
    <?php if($errors): ?><div class="errors"><ul><?php foreach($errors as $err) echo '<li>'.e($err).'</li>'; ?></ul></div><?php endif; ?>
    <form method="post">
      <label>Username</label>
      <input type="text" name="username" value="<?php echo e($_POST['username'] ?? ''); ?>">
      <label>Password</label>
      <input type="password" name="password">
      <button type="submit">Login</button>
    </form>
    <p>Default admin (if none): <strong>admin / admin123</strong></p>
  </div>
</body>
</html>
