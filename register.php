<?php
require_once 'config.php';

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';

    if ($name === '') $errors[] = "Name is required.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Valid email is required.";
    if (strlen($password) < 6) $errors[] = "Password must be at least 6 characters.";
    if ($password !== $password_confirm) $errors[] = "Password confirmation does not match.";

    if (empty($errors)) {
        $stmt = $mysqli->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $errors[] = "Email already registered.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins = $mysqli->prepare("INSERT INTO users (name,email,password) VALUES (?,?,?)");
            $ins->bind_param('sss', $name, $email, $hash);
            if ($ins->execute()) {
                header('Location: login.php');
                exit;
            } else {
                $errors[] = "Database error: " . $mysqli->error;
            }
        }
        $stmt->close();
    }
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Register - Mobile Shop</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
  <div class="auth">
    <h2>Register</h2>
    <?php if($errors): ?>
      <div class="errors"><ul><?php foreach($errors as $err) echo '<li>'.e($err).'</li>'; ?></ul></div>
    <?php endif; ?>
    <form method="post">
      <label>Name</label>
      <input type="text" name="name" value="<?php echo e($_POST['name'] ?? '') ?>">
      <label>Email</label>
      <input type="email" name="email" value="<?php echo e($_POST['email'] ?? '') ?>">
      <label>Password</label>
      <input type="password" name="password">
      <label>Confirm Password</label>
      <input type="password" name="password_confirm">
      <button type="submit">Register</button>
    </form>
    <p>Already registered? <a href="login.php">Login here</a>.</p>
  </div>

  <footer class="footer">
    <p>&copy; 2025 Mobile Shop</p>
  </footer>
</body>
</html>
    



