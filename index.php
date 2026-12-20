<?php
require 'session_config.php';
require __DIR__ . '/connect.php';

$search = trim($_GET['q'] ?? '');
$filter = trim($_GET['filter'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;

$where = [];
$params = [];

if ($search !== '') {
    $where[] = 'm.Title LIKE :search';
    $params['search'] = '%' . $search . '%';
}

if ($filter !== '') {
    $where[] = 'm.ResourceType = :filter';
    $params['filter'] = $filter;
}

$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$fromSql = ' FROM Resource m';

$count = $pdo->prepare('SELECT COUNT(*)' . $fromSql . $whereSql);
$count->execute($params);
$totalRecords = (int) $count->fetchColumn();
$totalPages = max(1, (int) ceil($totalRecords / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$sql = 'SELECT m.ResourceID, m.Title, m.ResourceType, m.MainImage'
     . $fromSql . $whereSql
     . ' ORDER BY m.ResourceID DESC LIMIT :limit OFFSET :offset';

$stmt = $pdo->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue(':' . $key, $value);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll();

$typesStmt = $pdo->query("SELECT DISTINCT ResourceType FROM Resource WHERE ResourceType <> '' ORDER BY ResourceType");
$resourceTypes = $typesStmt->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fullstack Learning | Student Resource Hub</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <header>
        <h1>Fullstack Learning</h1>
        <p>Don't stop learning</p>
    </header>

    <nav>
        <a href="#home">Home</a>
        <a href="#courses">Courses</a>
        <a href="#multimedia">Tutorials</a>
        <a href="#support">Support</a>
        <a href="add.php">Add Resource</a>
        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="logout.php">Logout</a>
        <?php else: ?>
            <a href="login.php">Login</a>
            <a href="register.php">Register</a>
        <?php endif; ?>
    </nav>

    <div class="page-layout">
        <main>
            <section id="home" class="card-box">
                <h2>Welcome to Our Learning Website</h2>
                <p>This platform helps third-semester students learn Fullstack development and basic Cybersecurity concepts for free. Explore structured modules, watch quick tutorials, and access helpful study guides.</p>
            </section>

            <section id="courses" class="card-box">
                <h2>Available Courses</h2>
                <p>Select a module below to advance your technical skills:</p>

                <form method="get" action="index.php">
                    <input type="search" name="q" placeholder="Search"
                           value="<?= htmlspecialchars($search) ?>">

                    <select name="filter">
                        <option value="">All</option>
                        <?php foreach ($resourceTypes as $type): ?>
                            <option value="<?= htmlspecialchars($type) ?>" <?= ($filter === $type) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($type) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <button type="submit">Search</button>
                    <a href="index.php">Reset</a>
                </form>

                <div class="course-grid">
                    <?php if (!$rows): ?>
                        <p>No records found.</p>
                    <?php endif; ?>

                    <?php foreach ($rows as $row): ?>
                        <article class="course-card">
                            <?php if (!empty($row['MainImage'])): ?>
                                <img src="uploads/<?= rawurlencode($row['MainImage']) ?>" alt="">
                            <?php endif; ?>
                            <h3><?= htmlspecialchars($row['Title']) ?></h3>
                            <p><?= htmlspecialchars($row['ResourceType'] ?? '') ?></p>
                            <a href="edit.php?id=<?= (int) $row['ResourceID'] ?>">Edit</a>
                            <a href="delete.php?id=<?= (int) $row['ResourceID'] ?>">Delete</a>
                        </article>
                    <?php endforeach; ?>
                </div>

                <div class="pagination">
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
                        echo '<a href="' . htmlspecialchars($url) . '">' . $i . '</a> ';
                    }
                    ?>
                </div>
            </section>

            <section id="multimedia" class="video">
                <h2>Multimedia Study Materials</h2>
                <p>Watch the quick intro video or listen to the study podcast while revising.</p>

                <div class="media-container">
                    <div class="media-item">
                        <h3>Video Tutorial: HTML BASICS</h3>
                        <video controls width="10%">
                            <source src="https://wikimedia.org" type="video/webm">
                            Your browser does not support the video tag.
                        </video>
                    </div>

                    <div class="media-item">
                        <h3>Audio Lecture: Password Security Tips</h3>
                        <audio controls>
                            <source src="https://wikimedia.org" type="audio/webm">
                            Your browser does not support the audio element.
                        </audio>
                    </div>
                </div>
            </section>
        </main>

        <aside>
            <div id="support" class="sidebar-box">
                <h3>Student Support</h3>
                <p>Need help debugging your code? Email your lab instructor at <b>support@fullstacklearn.edu</b>.</p>
            </div>
        </aside>
    </div>

    <footer>
        <p>&copy; 2026 Fullstack Learning Platform</p>
    </footer>

</body>
</html>
