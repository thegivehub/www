<?php
// First, require composer's autoloader
require_once __DIR__ . '/vendor/autoload.php';

// Load environment variables
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

// Make sure required environment variables are set
$dotenv->required(['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS']);

// Database connection
try {
    $pdo = new PDO(
        "mysql:host={$_ENV['DB_HOST']};dbname={$_ENV['DB_NAME']};charset=utf8mb4",
        $_ENV['DB_USER'],
        $_ENV['DB_PASS'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Fetch subscribers
try {
    $stmt = $pdo->query("
        SELECT 
            first_name,
            last_name,
            email,
            source,
            status,
            DATE_FORMAT(subscribe_date, '%M %d, %Y') as joined
        FROM newsletter_subscribers 
        WHERE status='subscribed'
        ORDER BY subscribe_date DESC
    ");
    $subscribers = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Query failed: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<meta name="viewport" content="width=device-width, initial-scale=1">
<head>
    <meta charset="utf-8">
    <title>Newsletter Subscribers - The Give Hub</title>
    <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@100..800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --background-color: #fff;
            --text-color: #000;
            --header-background: #666;
            --header-color: #fff;
            --table-border: #ddd;
            --table-header: #f5f5f5;
            --table-hover: #f9f9f9;
            box-sizing: border-box;
            font-family: "Lexend", "Helvetica Neue", "Helvetica", sans-serif;
            font-size: 18px;
        }

        body {
            background-color: var(--background-color);
            color: var(--text-color);
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        header, footer {
            background-color: var(--header-background);
            color: var(--header-color);
            padding: 1rem;
        }

        main {
            flex: 1;
            padding: 2rem;
            max-width: 1200px;
            margin: 0 auto;
            width: 100%;
        }

        .page-title {
            margin-bottom: 2rem;
            font-size: 1.5rem;
            font-weight: 600;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
            font-size: 0.9rem;
        }

        th, td {
            padding: 0.75rem;
            text-align: left;
            border-bottom: 1px solid var(--table-border);
        }

        th {
            background-color: var(--table-header);
            font-weight: 600;
        }

        tr:hover {
            background-color: var(--table-hover);
        }

        .status-badge {
            padding: 0.25rem 0.5rem;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 500;
            background-color: #e8f5e9;
            color: #2e7d32;
        }

        @media (max-width: 768px) {
            :root {
                font-size: 16px;
            }

            table {
                display: block;
                overflow-x: auto;
                white-space: nowrap;
            }

            main {
                padding: 1rem;
            }
        }
    </style>
</head>
<body>
    <main>
        <div class="page-title">
            <i class="fas fa-users"></i> Newsletter Subscribers
        </div>

        <div id="subscribersList">
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Source</th>
                        <th>Status</th>
                        <th>Joined</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($subscribers as $subscriber): ?>
                        <tr>
                            <td><?= htmlspecialchars($subscriber['first_name'] . ' ' . $subscriber['last_name']) ?></td>
                            <td><?= htmlspecialchars(preg_replace_callback("/^([^@]*)@/", function($m) {
                                for ($i=1; $i<strlen($m[1])-1; $i++) {
                                    $m[1][$i] = '*';
                                }
                                return $m[1].'@';
                            }, $subscriber['email'])) ?></td>
                            <td><span class="source"><?= htmlspecialchars($subscriber['source']) ?></span></td>
                            <td><span class="status-badge"><?= htmlspecialchars($subscriber['status']) ?></span></td>
                            <td><?= htmlspecialchars($subscriber['joined']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <h2>Total Subscribers: <?php print count($subscribers); ?></h2>
        </div>
    </main>

<script>
(function() {
    const $ = str => document.querySelector(str);
    const $$ = str => document.querySelectorAll(str);

    const app = {
        data: {},
        state: {
            loaded: false
        },
        init() {
            app.state.loaded = true;
        }
    };
    window.app = app;
    app.init();
})();
</script>
</body>
</html>

