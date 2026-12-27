<?php
require 'session_config.php';
require 'connect.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // find the user
    $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ?');
    $stmt->execute([trim($_POST['username'] ?? '')]);
    $user = $stmt->fetch();

    // correct password? then log in
    if ($user && password_verify($_POST['password'] ?? '', $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        header('Location: index.php');
        exit;
    }
    $error = 'Incorrect username or password.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - Student Learning Hub</title>
  <link rel="stylesheet" href="CSS/style.css">
</head>
<body>

  <header>
    <h1>Student Learning Hub</h1>
    <nav>
      <ul>
        <li><a href="index.php">Home</a></li>
        <li><a href="login.php">Login</a></li>
        <li><a href="register.php">Register</a></li>
      </ul>
    </nav>
  </header>

  <div class="layout">
    <main>
      <section>
        <h2>Login</h2>

        <?php if ($error): ?>
          <p><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <form method="post">
          <input type="text" name="username" placeholder="Username">
          <input type="password" name="password" placeholder="Password">
          <button type="submit">Login</button>
        </form>
      </section>
    </main>

    <aside>
      <h2>Notice</h2>
      <p>Log in to add, edit and delete courses.</p>
    </aside>
  </div>

  <footer>
    <p>Student Learning Hub</p>
  </footer>

</body>
</html>