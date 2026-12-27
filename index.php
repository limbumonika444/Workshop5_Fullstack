<?php
require __DIR__ . '/session_config.php';
require __DIR__ . '/connect.php';

// ----- Search, filter and pagination -----
$search = trim($_GET['q'] ?? '');
$filter = trim($_GET['filter'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 3; // small number so page 2 is easy to show

$where = [];
$params = [];

if ($search !== '') {
    $where[] = 'c.title LIKE :search';
    $params['search'] = '%' . $search . '%';
}
if ($filter !== '') {
    $where[] = 'c.level_id = :filter';
    $params['filter'] = $filter;
}

$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$fromSql = ' FROM course c INNER JOIN course_level l ON c.level_id = l.level_id';

$count = $pdo->prepare('SELECT COUNT(*)' . $fromSql . $whereSql);
$count->execute($params);
$totalRecords = (int) $count->fetchColumn();
$totalPages = max(1, (int) ceil($totalRecords / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$sql = 'SELECT c.course_id, c.title, c.description, c.image, c.alt,
               c.duration_weeks, c.course_image, l.level_name'
     . $fromSql . $whereSql
     . ' ORDER BY c.course_id DESC LIMIT :limit OFFSET :offset';
$stmt = $pdo->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue(':' . $key, $value);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll();

// Levels for the filter drop-down
$lv = $pdo->prepare('SELECT level_id, level_name FROM course_level ORDER BY level_id');
$lv->execute();
$levels = $lv->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Student Learning Hub</title>
  <link rel="stylesheet" href="CSS/style.css">
</head>
<body>

  <header>
    <h1>Student Learning Hub</h1>
    <nav>
      <ul>
        <li><a href="#modules">Modules</a></li>
        <li><a href="#media">Media</a></li>
        <li><a href="#tips">Tips</a></li>
        <li><a href="add.php">Add Course</a></li>
        <?php if (isset($_SESSION['user_id'])): ?>
          <li><a href="logout.php">Logout</a></li>
        <?php else: ?>
          <li><a href="login.php">Login</a></li>
          <li><a href="register.php">Register</a></li>
        <?php endif; ?>
      </ul>
    </nav>
  </header>

  <div class="layout">
    <main>

      <section id="modules">
        <h2>Learning Modules</h2>

        <form method="get" action="index.php">
          <input type="search" name="q" placeholder="Search by title"
                 value="<?= htmlspecialchars($search) ?>">
          <select name="filter">
            <option value="">All levels</option>
            <?php foreach ($levels as $level): ?>
              <option value="<?= (int) $level['level_id'] ?>"
                <?= (string) $level['level_id'] === $filter ? 'selected' : '' ?>>
                <?= htmlspecialchars($level['level_name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <button type="submit">Search</button>
          <a href="index.php">Reset</a>
        </form>

        <div class="cards">
          <?php if (!$rows): ?>
            <p>No records found.</p>
          <?php endif; ?>

          <?php foreach ($rows as $row): ?>
            <article class="card">
              <?php if (!empty($row['course_image'])): ?>
                <img src="uploads/<?= rawurlencode($row['course_image']) ?>"
                     alt="<?= htmlspecialchars($row['alt'] ?? '') ?>">
              <?php elseif (!empty($row['image'])): ?>
                <img src="<?= htmlspecialchars($row['image']) ?>"
                     alt="<?= htmlspecialchars($row['alt'] ?? '') ?>">
              <?php endif; ?>
              <h3><?= htmlspecialchars($row['title']) ?></h3>
              <p><?= htmlspecialchars($row['description'] ?? '') ?></p>
              <span><?= htmlspecialchars($row['level_name']) ?> | <?= (int) $row['duration_weeks'] ?> weeks</span>
              <p>
                <a href="edit.php?id=<?= (int) $row['course_id'] ?>">Edit</a> |
                <a href="delete.php?id=<?= (int) $row['course_id'] ?>">Delete</a>
              </p>
            </article>
          <?php endforeach; ?>
        </div>

        <p class="pagination">
          <?php
          for ($i = 1; $i <= $totalPages; $i++) {
              $linkParams = ['page' => $i];
              if ($search !== '') {
                  $linkParams['q'] = $search;
              }
              if ($filter !== '') {
                  $linkParams['filter'] = $filter;
              }
              $url = 'index.php?' . http_build_query($linkParams);
              if ($i === $page) {
                  echo '<strong>' . $i . '</strong> ';
              } else {
                  echo '<a href="' . htmlspecialchars($url) . '">' . $i . '</a> ';
              }
          }
          ?>
        </p>
      </section>

      <section id="media">
        <h2>Media Examples</h2>
        <figure>
          <img src="Images/Student.jpg" alt="Student studying">
          <figcaption>Figure 1: A student studying.</figcaption>
        </figure>

        <video controls width="280">
          <source src="Media/1395943-hd_1920_1080_30fps.mp4" type="video/mp4">
          Your browser does not support video.
        </video>

        <audio controls>
          <source src="Media/study_audio.mp3" type="audio/mpeg">
          Your browser does not support audio.
        </audio>
      </section>

      <section id="tips">
        <h2>Study Checklist</h2>
        <ul>
          <li>Save files with Ctrl + S</li>
          <li>Check page in browser</li>
        </ul>
      </section>

    </main>

    <aside>
      <h2>Notice</h2>
      <p>Week 4 workshop: PHP and MySQL.</p>
      <a href="https://developer.mozilla.org/" target="_blank" rel="noopener">MDN Reference</a>
    </aside>
  </div>

  <footer>
    <p>Student Learning Hub</p>
  </footer>

</body>
</html>