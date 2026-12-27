<?php
require 'auth_check.php';
require __DIR__ . '/connect.php';

// Get course ID
$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);

if ($id === false || $id < 1) {
    header('Location: index.php');
    exit;
}

// Load levels for dropdown
$stmt = $pdo->prepare(
    'SELECT level_id, level_name FROM course_level ORDER BY level_id'
);
$stmt->execute();
$levels = $stmt->fetchAll();
$levelIds = array_column($levels, 'level_id');

// Load existing course
$stmt = $pdo->prepare(
    'SELECT course_id, title, description, alt, duration_weeks, level_id, course_image
     FROM course
     WHERE course_id = :id'
);
$stmt->execute(['id' => $id]);
$record = $stmt->fetch();

if (!$record) {
    exit('Record not found.');
}

// Fill form with existing values
$title = $record['title'];
$description = $record['description'] ?? '';
$alt = $record['alt'] ?? '';
$weeks = $record['duration_weeks'];
$levelId = $record['level_id'];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $alt = trim($_POST['alt'] ?? '');
    $weeks = trim($_POST['duration_weeks'] ?? '');
    $levelId = trim($_POST['level_id'] ?? '');

    // Validate title
    if ($title === '' || mb_strlen($title) > 100) {
        $errors[] = 'Title is required and must be 100 characters or fewer.';
    }

    // Validate description
    if (mb_strlen($description) > 255) {
        $errors[] = 'Description must be 255 characters or fewer.';
    }

    // Validate alt text
    if (mb_strlen($alt) > 150) {
        $errors[] = 'Image description must be 150 characters or fewer.';
    }

    // Validate duration
    $weeksInt = filter_var($weeks, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 52],
    ]);

    if ($weeksInt === false) {
        $errors[] = 'Duration must be a whole number from 1 to 52.';
    }

    // Validate level
    $levelInt = filter_var($levelId, FILTER_VALIDATE_INT);

    if ($levelInt === false || !in_array($levelInt, $levelIds)) {
        $errors[] = 'Please choose a valid level.';
    }

    // ----- Secure image upload -----
    $maxSize = 2 * 1024 * 1024; // 2 MB
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    $imageFile = null;
    $imagePath = null;
    $mime = null;

    $file = $_FILES['file'] ?? null;
    if ($file !== null && $file['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'The upload failed. Please try again.';
        } elseif ($file['size'] > $maxSize) {
            $errors[] = 'File is too large (maximum 2 MB).';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);
            if (!isset($allowed[$mime])) {
                $errors[] = 'Only JPG, PNG or WEBP images are allowed.';
                $mime = null;
            }
        }
    }

    if (!$errors && $mime !== null) {
        $imageFile = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
        $imagePath = __DIR__ . '/uploads/' . $imageFile;
        if (!move_uploaded_file($file['tmp_name'], $imagePath)) {
            $errors[] = 'The image could not be saved.';
            $imageFile = null;
            $imagePath = null;
        }
    }

    // Update database
    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                'UPDATE course
                 SET title = :title,
                     description = :description,
                     alt = :alt,
                     duration_weeks = :weeks,
                     level_id = :level,
                     course_image = COALESCE(:image, course_image)
                 WHERE course_id = :id'
            );

            $stmt->execute([
                'title' => $title,
                'description' => $description === '' ? null : $description,
                'alt' => $alt === '' ? null : $alt,
                'weeks' => $weeksInt,
                'level' => $levelInt,
                'image' => $imageFile, // NULL keeps the current image
                'id' => $id,
            ]);

            // Remove the old file after the new one is saved
            if ($imageFile !== null && !empty($record['course_image'])) {
                $oldPath = __DIR__ . '/uploads/'
                    . basename($record['course_image']);
                if (is_file($oldPath)) {
                    unlink($oldPath);
                }
            }

            header('Location: index.php');
            exit;

        } catch (PDOException $e) {
            if ($imagePath !== null && is_file($imagePath)) {
                unlink($imagePath);
            }
            error_log($e->getMessage());
            $errors[] = 'The record could not be updated. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Course - Student Learning Hub</title>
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
            <h2>Edit Course</h2>

            <?php if ($errors): ?>
                <ul class="errors">
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <form method="post" enctype="multipart/form-data">

                <p>
                    <label for="title">Title</label><br>
                    <input type="text" id="title" name="title"
                        value="<?= htmlspecialchars($title) ?>">
                </p>

                <p>
                    <label for="description">Description</label><br>
                    <textarea id="description" name="description"
                        rows="3" cols="40"><?= htmlspecialchars($description) ?></textarea>
                </p>

                <p>
                    <label for="alt">Image description (alt text)</label><br>
                    <input type="text" id="alt" name="alt"
                        value="<?= htmlspecialchars($alt) ?>">
                </p>

                <p>
                    <label for="duration_weeks">Duration (weeks)</label><br>
                    <input type="number" id="duration_weeks"
                        name="duration_weeks" min="1" max="52"
                        value="<?= htmlspecialchars((string) $weeks) ?>">
                </p>

                <p>
                    <label for="level_id">Level</label><br>
                    <select id="level_id" name="level_id">
                        <option value="">Choose a level</option>

                        <?php foreach ($levels as $level): ?>
                            <option value="<?= (int) $level['level_id'] ?>"
                                <?= (string) $level['level_id'] === (string) $levelId ? 'selected' : '' ?>>
                                <?= htmlspecialchars($level['level_name']) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </p>

                <?php if (!empty($record['course_image'])): ?>
                    <p>
                        Current image:<br>
                        <img src="uploads/<?= rawurlencode($record['course_image']) ?>"
                             alt="<?= htmlspecialchars($alt) ?>" width="150">
                    </p>
                <?php endif; ?>

                <p>
                    <label for="file">Image (JPG, PNG or WEBP, maximum 2 MB)</label><br>
                    <input type="file" id="file" name="file"
                           accept="image/jpeg,image/png,image/webp">
                </p>

                <button type="submit">Save Changes</button>
                <a href="index.php">Cancel</a>

            </form>
        </section>
    </main>

    <aside>
        <h2>Notice</h2>
        <p>Edit the course details and save your changes.</p>
    </aside>
</div>

<footer>
    <p>Student Learning Hub</p>
</footer>

</body>
</html>