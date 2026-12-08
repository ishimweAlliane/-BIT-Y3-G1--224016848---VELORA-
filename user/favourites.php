<?php
session_start();

require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'listener') {
    header("Location: ../login.php");
    exit;
}

$userId = $_SESSION['user_id'];

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Retrieve flash message
$message = $_SESSION['favorite_message'] ?? '';
$messageType = $_SESSION['favorite_message_type'] ?? '';

unset($_SESSION['favorite_message']);
unset($_SESSION['favorite_message_type']);

// Fetch favourite songs
$stmt = $pdo->prepare("
    SELECT
        songs.song_id,
        songs.title,
        songs.album,
        songs.duration_sec,
        songs.file_path,
        songs.cover_image,
        artists.name AS artist_name,
        favorites.added_at
    FROM favorites
    INNER JOIN songs ON favorites.song_id = songs.song_id
    INNER JOIN artists ON songs.artist_id = artists.artist_id
    WHERE favorites.user_id = :user_id
    ORDER BY favorites.added_at DESC
");

$stmt->execute(['user_id' => $userId]);
$favourites = $stmt->fetchAll();

function escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function formatDuration($seconds) {
    return floor($seconds / 60) . ':' .
        str_pad($seconds % 60, 2, '0', STR_PAD_LEFT);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Favourite Songs | VELORA</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        body {
            background: #0d0d18;
            color: #fff;
            font-family: 'DM Sans', sans-serif;
        }

        .favourites-container {
            max-width: 1200px;
            margin: 50px auto;
            padding: 25px;
        }

        .favourites-container h1 {
            font-size: 32px;
            margin-bottom: 10px;
        }

        .favourites-container p {
            color: #aaa;
        }

        .favourites-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
            gap: 25px;
            margin-top: 35px;
        }

        .favourite-card {
            background: #191929;
            padding: 18px;
            border-radius: 15px;
        }

        .favourite-card img {
            width: 100%;
            height: 190px;
            object-fit: cover;
            border-radius: 10px;
        }

        .favourite-card h3 {
            margin: 15px 0 5px;
        }

        .favourite-card .artist {
            color: #aaa;
            font-size: 14px;
        }

        .favourite-card audio {
            width: 100%;
            margin-top: 15px;
        }

        .remove-btn {
            display: inline-block;
            margin-top: 15px;
            padding: 10px 15px;
            background: #38234f;
            color: #d8b4fe;
            border: none;
            border-radius: 8px;
            cursor: pointer;
        }

        .remove-btn:hover {
            background: #563477;
        }

        .message {
            padding: 13px 18px;
            margin-top: 25px;
            border-radius: 8px;
        }

        .message.success {
            background: #173b2b;
            color: #86efac;
        }

        .message.error {
            background: #451f2b;
            color: #fda4af;
        }

        .empty-state {
            text-align: center;
            padding: 70px 20px;
            background: #191929;
            border-radius: 15px;
            margin-top: 30px;
        }

        .empty-state h2 {
            margin-bottom: 10px;
        }

        .empty-state a {
            display: inline-block;
            margin-top: 20px;
            padding: 12px 20px;
            background: #a855f7;
            color: white;
            text-decoration: none;
            border-radius: 8px;
        }

        @media (max-width: 600px) {
            .favourites-container {
                margin: 20px auto;
                padding: 15px;
            }
        }
    </style>
</head>

<body>

<div class="favourites-container">

    <h1>♥ Favourite Songs</h1>

    <p>Your personal collection of favourite music.</p>

    <?php if ($message): ?>
        <div class="message <?= escape($messageType) ?>">
            <?= escape($message) ?>
        </div>
    <?php endif; ?>

    <?php if (count($favourites) > 0): ?>

        <div class="favourites-grid">

            <?php foreach ($favourites as $song): ?>

                <div class="favourite-card">

                    <img
                        src="../<?= escape($song['cover_image'] ?: 'assets/images/default-cover.png') ?>"
                        alt="Album cover"
                    >

                    <h3><?= escape($song['title']) ?></h3>

                    <p class="artist">
                        <?= escape($song['artist_name']) ?>
                    </p>

                    <p>
                        <?= escape($song['album'] ?: 'Single') ?>
                        · <?= formatDuration((int)$song['duration_sec']) ?>
                    </p>

                    <audio controls preload="none">
                        <source src="../<?= escape($song['file_path']) ?>">
                        Your browser does not support audio playback.
                    </audio>

                    <form action="remove_favourites.php" method="POST">

                        <input
                            type="hidden"
                            name="song_id"
                            value="<?= (int)$song['song_id'] ?>"
                        >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= escape($_SESSION['csrf_token']) ?>"
                        >

                        <button type="submit" class="remove-btn">
                            Remove from Favourites
                        </button>

                    </form>

                </div>

            <?php endforeach; ?>

        </div>

    <?php else: ?>

        <div class="empty-state">

            <h2>No Favourite Songs Yet</h2>

            <p>
                Discover music and add your favourite songs
                to your personal collection.
            </p>

            <a href="../songs.php">Explore Music</a>

        </div>

    <?php endif; ?>

</div>

</body>
</html>
