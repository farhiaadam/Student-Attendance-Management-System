<?php
require_once __DIR__ . "/includes/connection.php";

function e($text) { return htmlspecialchars((string) $text, ENT_QUOTES, "UTF-8"); }

// Group rows by section / U qaybi section
$site = ["header"=>[], "nav"=>[], "sidebar"=>[], "content"=>[], "footer"=>[]];
foreach ($conn->query("SELECT * FROM pages ORDER BY page_id") as $row) {
    $site[$row["section"]][] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($site["header"][0]["title"] ?? "Home") ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header>
        <?php foreach ($site["header"] as $row): ?><h1><?= e($row["title"]) ?></h1><?php endforeach; ?>
    </header>
    <nav>
        <?php foreach ($site["nav"] as $row): ?><a href="<?= e($row["content"]) ?>"><?= e($row["title"]) ?></a><?php endforeach; ?>
    </nav>
    <div class="layout">
        <aside>
            <?php foreach ($site["sidebar"] as $row): ?><a href="<?= e($row["content"]) ?>"><?= e($row["title"]) ?></a><?php endforeach; ?>
        </aside>
        <main>
            <?php foreach ($site["content"] as $row): ?>
                <section class="card">
                    <h2><?= e($row["title"]) ?></h2>
                    <p><?= nl2br(e($row["content"])) ?></p>
                </section>
            <?php endforeach; ?>
        </main>
    </div>
    <footer>
        <?php foreach ($site["footer"] as $row): ?><p><?= e($row["title"]) ?></p><?php endforeach; ?>
    </footer>
</body>
</html>