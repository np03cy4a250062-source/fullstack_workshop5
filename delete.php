<?php
require 'auth_check.php';
require __DIR__ . '/connect.php';

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare('SELECT ResourceID, Title, MainImage FROM Resource WHERE ResourceID = :id');
$stmt->execute(['id' => $id]);
$record = $stmt->fetch();

if (!$record) {
    exit('Record not found.');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $del = $pdo->prepare('DELETE FROM Resource WHERE ResourceID = :id');
        $del->execute(['id' => $id]);

        if (!empty($record['MainImage'])) {
            $path = __DIR__ . '/uploads/' . basename($record['MainImage']);
            if (is_file($path)) {
                unlink($path);
            }
        }

        header('Location: index.php');
        exit;
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $error = 'This record could not be deleted.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Resource | Fullstack Learning</title>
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
                <h2>Delete Resource</h2>

                <?php if ($error): ?>
                    <p class="error"><?= htmlspecialchars($error) ?></p>
                <?php endif; ?>

                <p>Are you sure you want to delete
                   <strong><?= htmlspecialchars($record['Title']) ?></strong>?</p>

                <form method="post">
                    <button type="submit">Yes, delete</button>
                    <a href="index.php">Cancel</a>
                </form>
            </section>
        </main>
    </div>

    <footer>
        <p>&copy; 2026 Fullstack Learning Platform</p>
    </footer>

</body>
</html>
