<?php
require 'auth_check.php';
require __DIR__ . '/connect.php';

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare('SELECT course_id, title, course_image FROM course WHERE course_id = :id');
$stmt->execute(['id' => $id]);
$record = $stmt->fetch();
if (!$record) {
    exit('Record not found.');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $del = $pdo->prepare('DELETE FROM course WHERE course_id = :id');
        $del->execute(['id' => $id]);

        // Remove the image file after the DELETE
        if (!empty($record['course_image'])) {
            $path = __DIR__ . '/uploads/'
                . basename($record['course_image']);
            if (is_file($path)) {
                unlink($path);
            }
        }

        header('Location: index.php');
        exit;
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $error = 'This record could not be deleted. It may still have resources linked to it.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Delete Course - Student Learning Hub</title>
  <link rel="stylesheet" href="CSS/style.css">
</head>
<body>

  <header>
    <h1>Student Learning Hub</h1>
    <nav>
      <ul>
        <li><a href="index.php">Home</a></li>
        <li><a href="add.php">Add Course</a></li>
        <li><a href="logout.php">Logout</a></li>
      </ul>
    </nav>
  </header>

  <div class="layout">
    <main>
      <section>
        <h2>Delete Course</h2>

        <?php if ($error): ?>
          <p class="error"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <p>Are you sure you want to delete
           <strong><?= htmlspecialchars($record['title']) ?></strong>?</p>

        <form method="post">
          <button type="submit">Yes, delete</button>
          <a href="index.php">Cancel</a>
        </form>
      </section>
    </main>

    <aside>
      <h2>Notice</h2>
      <p>Deleting a course cannot be undone.</p>
    </aside>
  </div>

  <footer>
    <p>Student Learning Hub</p>
  </footer>

</body>
</html>