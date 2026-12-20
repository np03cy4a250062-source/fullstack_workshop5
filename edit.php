<?php
require 'auth_check.php';
require __DIR__ . '/connect.php';

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT ResourceID, Title, ResourceType, MainImage FROM Resource WHERE ResourceID = :id'
);
$stmt->execute(['id' => $id]);
$record = $stmt->fetch();

if (!$record) {
    exit('Record not found.');
}

$title = $record['Title'];
$resourceType = $record['ResourceType'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $resourceType = trim($_POST['resource_type'] ?? '');

    if ($title === '' || mb_strlen($title) > 150) {
        $errors[] = 'Title is required.';
    }
    if ($resourceType === '' || mb_strlen($resourceType) > 50) {
        $errors[] = 'Resource Type is required.';
    }

    $maxSize = 2 * 1024 * 1024; // 2 MB
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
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

    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                'UPDATE Resource 
                 SET Title = :title, 
                     ResourceType = :resource_type, 
                     MainImage = COALESCE(:image, MainImage) 
                 WHERE ResourceID = :id'
            );
            $stmt->execute([
                'title' => $title,
                'resource_type' => $resourceType,
                'image' => $imageFile,
                'id' => $id,
            ]);

            if ($imageFile !== null && !empty($record['MainImage'])) {
                $oldPath = __DIR__ . '/uploads/' . basename($record['MainImage']);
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
            $errors[] = 'The record could not be saved. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Resource | Fullstack Learning</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <header>
        <h1>Fullstack Learning</h1>
        <p>Don't stop learning</p>
    </header>

    <nav>
        <a href="index.php">Home</a>
        <a href="add.php">Add Resource</a>
        <a href="logout.php">Logout</a>
    </nav>

    <div class="page-layout">
        <main>
            <section class="card-box">
                <h2>Edit Resource</h2>

                <?php if ($errors): ?>
                    <ul class="errors">
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <form method="post" enctype="multipart/form-data">
                    <label for="title">Title</label>
                    <input type="text" id="title" name="title"
                           value="<?= htmlspecialchars($title) ?>">

                    <label for="resource_type">Resource Type</label>
                    <input type="text" id="resource_type" name="resource_type"
                           value="<?= htmlspecialchars($resourceType) ?>">

                    <label for="file">Image (JPG, PNG or WEBP, maximum 2 MB)</label>
                    <input type="file" id="file" name="file"
                           accept="image/jpeg,image/png,image/webp">

                    <button type="submit">Save changes</button>
                </form>
            </section>
        </main>
    </div>

    <footer>
        <p>&copy; 2026 Fullstack Learning Platform</p>
    </footer>

</body>
</html>
