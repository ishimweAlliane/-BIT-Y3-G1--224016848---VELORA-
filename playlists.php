<?php
session_start();

require_once __DIR__ . '/config/database.php';

// Fetch playlists and their owners
$stmt = $pdo->query("
    SELECT
        playlists.playlist_id,
        playlists.name,
        playlists.created_at,
        users.username,
        COUNT(playlist_songs.song_id) AS total_songs
    FROM playlists
    INNER JOIN users
        ON playlists.user_id = users.user_id
    LEFT JOIN playlist_songs
        ON playlists.playlist_id = playlist_songs.playlist_id
    GROUP BY
        playlists.playlist_id,
        playlists.name,
        playlists.created_at,
        users.username
    ORDER BY playlists.created_at DESC
");

$playlists = $stmt->fetchAll();

function escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Playlists | VELORA</title>

    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        body {
            background: #10101b;
            color: white;
            font-family: 'DM Sans', sans-serif;
            padding: 35px;
        }

        .container {
            max-width: 1150px;
            margin: auto;
        }

        .back {
            color: #b99cff;
            text-decoration: none;
        }

        h1 {
            font-size: 34px;
            margin-top: 25px;
            margin-bottom: 8px;
        }

        .subtitle {
            color: #aaa;
            margin-bottom: 30px;
        }

        .playlist-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 22px;
        }

        .playlist-card {
            background: #1a1a2b;
            padding: 25px;
            border-radius: 16px;
            border: 1px solid #292940;
            transition: 0.3s;
        }

        .playlist-card:hover {
            transform: translateY(-5px);
            border-color: #9b78e8;
        }

        .playlist-icon {
            width: 65px;
            height: 65px;
            border-radius: 15px;
            background: linear-gradient(135deg, #7455c9, #b99cff);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            margin-bottom: 18px;
        }

        .playlist-card h2 {
            font-size: 21px;
            margin-bottom: 10px;
        }

        .owner {
            color: #aaa;
            font-size: 14px;
        }

        .song-count {
            display: inline-block;
            margin-top: 18px;
            background: #30264c;
            color: #cbb5ff;
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 12px;
        }

        .date {
            color: #777;
            font-size: 12px;
            margin-top: 15px;
        }

        .empty {
            background: #1a1a2b;
            padding: 45px 20px;
            border-radius: 16px;
            text-align: center;
            color: #aaa;
            grid-column: 1 / -1;
        }

        @media(max-width: 600px) {
            body {
                padding: 18px;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <a href="index.php" class="back">← Back to Home</a>

    <h1>Discover Playlists</h1>

    <p class="subtitle">
        Explore music collections created by the VELORA community.
    </p>

    <div class="playlist-grid">

        <?php if (!empty($playlists)): ?>

            <?php foreach ($playlists as $playlist): ?>

                <div class="playlist-card">

                    <div class="playlist-icon">♫</div>

                    <h2><?= escape($playlist['name']) ?></h2>

                    <p class="owner">
                        Created by <?= escape($playlist['username']) ?>
                    </p>

                    <span class="song-count">
                        <?= (int)$playlist['total_songs'] ?>
                        <?= (int)$playlist['total_songs'] === 1 ? 'Song' : 'Songs' ?>
                    </span>

                    <p class="date">
                        Created <?= escape(date(
                            'd M Y',
                            strtotime($playlist['created_at'])
                        )) ?>
                    </p>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="empty">
                <h2>No playlists yet</h2>
                <p>Be the first to create a playlist on VELORA!</p>
            </div>

        <?php endif; ?>

    </div>

</div>

</body>
</html>
