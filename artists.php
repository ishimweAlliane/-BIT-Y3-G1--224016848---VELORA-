<?php
session_start();

require_once __DIR__ . '/config/database.php';

// Fetch all artists and their uploaded song counts
$stmt = $pdo->query("
    SELECT
        artists.artist_id,
        artists.name,
        artists.genre,
        artists.bio,
        COUNT(songs.song_id) AS total_songs
    FROM artists
    LEFT JOIN songs
        ON artists.artist_id = songs.artist_id
    GROUP BY
        artists.artist_id,
        artists.name,
        artists.genre,
        artists.bio
    ORDER BY artists.name ASC
");

$artists = $stmt->fetchAll();

function escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Artists | VELORA</title>

    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        body {
            background: #10101b;
            color: white;
            font-family: 'DM Sans', sans-serif;
            padding: 35px;
        }

        .artists-container {
            max-width: 1200px;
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
            margin-bottom: 35px;
        }

        .artists-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
            gap: 22px;
        }

        .artist-card {
            background: #1a1a2b;
            padding: 25px;
            border-radius: 16px;
            border: 1px solid #292940;
            transition: 0.3s;
        }

        .artist-card:hover {
            transform: translateY(-5px);
            border-color: #9b78e8;
        }

        .artist-icon {
            width: 75px;
            height: 75px;
            border-radius: 50%;
            background: linear-gradient(135deg, #7455c9, #b99cff);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 30px;
            margin-bottom: 18px;
        }

        .artist-card h2 {
            font-size: 21px;
            margin-bottom: 8px;
        }

        .genre {
            color: #b99cff;
            font-size: 13px;
            margin-bottom: 12px;
        }

        .bio {
            color: #aaa;
            font-size: 14px;
            line-height: 1.6;
            min-height: 45px;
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

<div class="artists-container">

    <a href="index.php" class="back">← Back to Home</a>

    <h1>Discover Artists</h1>

    <p class="subtitle">
        Meet the talented creators behind the music you love.
    </p>

    <div class="artists-grid">

        <?php if (!empty($artists)): ?>

            <?php foreach ($artists as $artist): ?>

                <div class="artist-card">

                    <div class="artist-icon">♫</div>

                    <h2><?= escape($artist['name']) ?></h2>

                    <div class="genre">
                        <?= escape($artist['genre'] ?: 'Independent Artist') ?>
                    </div>

                    <p class="bio">
                        <?= escape(
                            $artist['bio'] ?: 'Discover music from this artist on VELORA.'
                        ) ?>
                    </p>

                    <span class="song-count">
                        <?= (int)$artist['total_songs'] ?>
                        <?= (int)$artist['total_songs'] === 1 ? 'Song' : 'Songs' ?>
                    </span>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="empty">
                <h2>No artists yet</h2>
                <p>Artists will appear here when they join VELORA.</p>
            </div>

        <?php endif; ?>

    </div>

</div>

</body>
</html>
