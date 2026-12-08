<?php

session_start();

require_once __DIR__ . '/../config/database.php';

// Protect the listener page
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'listener') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$playlist_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$playlist_id) {
    header("Location: my_playlists.php");
    exit();
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = "";
$success = "";

// Verify that this playlist belongs to the logged-in listener
$stmt = $pdo->prepare("
    SELECT playlist_id, name
    FROM playlists
    WHERE playlist_id = :playlist_id
    AND user_id = :user_id
");

$stmt->execute([
    ':playlist_id' => $playlist_id,
    ':user_id' => $user_id
]);

$playlist = $stmt->fetch();

if (!$playlist) {
    header("Location: my_playlists.php");
    exit();
}

// Handle adding and removing songs
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $csrf_token = $_POST['csrf_token'] ?? '';
    $action = $_POST['action'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $csrf_token)) {

        $error = "Invalid request. Please refresh the page.";

    } else {

        try {

            // ADD SONG
            if ($action === 'add') {

                $song_id = filter_input(INPUT_POST, 'song_id', FILTER_VALIDATE_INT);

                if (!$song_id) {

                    $error = "Please select a valid song.";

                } else {

                    // Check whether the song exists
                    $stmt = $pdo->prepare("
                        SELECT song_id
                        FROM songs
                        WHERE song_id = :song_id
                    ");

                    $stmt->execute([':song_id' => $song_id]);

                    if (!$stmt->fetch()) {

                        $error = "The selected song does not exist.";

                    } else {

                        // Check whether the song is already in the playlist
                        $stmt = $pdo->prepare("
                            SELECT song_id
                            FROM playlist_songs
                            WHERE playlist_id = :playlist_id
                            AND song_id = :song_id
                        ");

                        $stmt->execute([
                            ':playlist_id' => $playlist_id,
                            ':song_id' => $song_id
                        ]);

                        if ($stmt->fetch()) {

                            $error = "This song is already in your playlist.";

                        } else {

                            $stmt = $pdo->prepare("
                                INSERT INTO playlist_songs
                                (playlist_id, song_id)
                                VALUES (:playlist_id, :song_id)
                            ");

                            $stmt->execute([
                                ':playlist_id' => $playlist_id,
                                ':song_id' => $song_id
                            ]);

                            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                            header("Location: view_playlist.php?id=" . $playlist_id . "&added=1");
                            exit();
                        }
                    }
                }
            }

            // REMOVE SONG
            elseif ($action === 'remove') {

                $song_id = filter_input(INPUT_POST, 'song_id', FILTER_VALIDATE_INT);

                if (!$song_id) {

                    $error = "Invalid song selection.";

                } else {

                    $stmt = $pdo->prepare("
                        DELETE FROM playlist_songs
                        WHERE playlist_id = :playlist_id
                        AND song_id = :song_id
                    ");

                    $stmt->execute([
                        ':playlist_id' => $playlist_id,
                        ':song_id' => $song_id
                    ]);

                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                    header("Location: view_playlist.php?id=" . $playlist_id . "&removed=1");
                    exit();
                }
            }

        } catch (PDOException $e) {

            error_log($e->getMessage());
            $error = "Something went wrong. Please try again.";
        }
    }
}

// Success messages
if (isset($_GET['added'])) {
    $success = "Song successfully added to your playlist!";
}

if (isset($_GET['removed'])) {
    $success = "Song removed from your playlist.";
}

// Fetch songs inside this playlist
$stmt = $pdo->prepare("
    SELECT
        songs.song_id,
        songs.title,
        songs.album,
        songs.duration_sec,
        songs.file_path,
        songs.cover_image,
        artists.name AS artist_name
    FROM playlist_songs
    INNER JOIN songs
        ON playlist_songs.song_id = songs.song_id
    INNER JOIN artists
        ON songs.artist_id = artists.artist_id
    WHERE playlist_songs.playlist_id = :playlist_id
    ORDER BY playlist_songs.added_at DESC
");

$stmt->execute([':playlist_id' => $playlist_id]);

$playlist_songs = $stmt->fetchAll();

// Fetch songs that are not already in this playlist
$stmt = $pdo->prepare("
    SELECT
        songs.song_id,
        songs.title,
        artists.name AS artist_name
    FROM songs
    INNER JOIN artists
        ON songs.artist_id = artists.artist_id
    WHERE songs.song_id NOT IN (
        SELECT song_id
        FROM playlist_songs
        WHERE playlist_id = :playlist_id
    )
    ORDER BY songs.title ASC
");

$stmt->execute([':playlist_id' => $playlist_id]);

$available_songs = $stmt->fetchAll();

// Format duration
function formatDuration($seconds) {
    $minutes = floor($seconds / 60);
    $remainingSeconds = $seconds % 60;

    return $minutes . ":" . str_pad($remainingSeconds, 2, "0", STR_PAD_LEFT);
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($playlist['name']) ?> | VELORA</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>

        body {
            background: #10101c;
            color: white;
            font-family: 'DM Sans', sans-serif;
        }

        .playlist-container {
            max-width: 1100px;
            margin: auto;
            padding: 45px 25px;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 30px;
            color: #a78bfa;
            text-decoration: none;
        }

        .playlist-heading {
            margin-bottom: 35px;
        }

        .playlist-heading h1 {
            font-size: 35px;
            margin-bottom: 10px;
        }

        .playlist-heading p {
            color: #aaa8bd;
        }

        .add-section {
            background: #1b1b2b;
            padding: 25px;
            border-radius: 14px;
            margin-bottom: 35px;
        }

        .add-section h2 {
            margin-top: 0;
        }

        .add-form {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .add-form select {
            flex: 1;
            min-width: 200px;
            padding: 13px;
            border-radius: 8px;
            background: #10101c;
            color: white;
            border: 1px solid #39394f;
            font-family: inherit;
        }

        .add-button {
            padding: 13px 22px;
            background: #8b5cf6;
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
        }

        .songs-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .song-card {
            background: #1b1b2b;
            padding: 18px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            gap: 18px;
            flex-wrap: wrap;
        }

        .song-cover {
            width: 75px;
            height: 75px;
            object-fit: cover;
            border-radius: 9px;
            background: #292940;
            flex-shrink: 0;
        }

        .song-details {
            flex: 1;
            min-width: 150px;
        }

        .song-details h3 {
            margin: 0 0 6px;
        }

        .song-details p {
            color: #aaa8bd;
            font-size: 14px;
            margin: 5px 0;
        }

        .song-duration {
            color: #a78bfa;
            font-size: 13px;
        }

        .song-card audio {
            max-width: 260px;
            width: 100%;
        }

        .remove-button {
            background: #42202b;
            color: #ffb4c0;
            border: none;
            padding: 10px 14px;
            border-radius: 7px;
            cursor: pointer;
        }

        .empty-state {
            background: #1b1b2b;
            padding: 45px 20px;
            border-radius: 14px;
            text-align: center;
            color: #aaa8bd;
        }

        .message {
            padding: 14px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .success-message {
            background: #183b30;
            color: #a7f3d0;
        }

        .error-message {
            background: #42202b;
            color: #ffb4c0;
        }

        @media (max-width: 650px) {

            .playlist-heading h1 {
                font-size: 27px;
            }

            .song-card {
                align-items: flex-start;
            }

            .song-card audio {
                max-width: 100%;
            }

        }

    </style>

</head>

<body>

<div class="playlist-container">

    <a href="my_playlists.php" class="back-link">
        ← Back to My Playlists
    </a>

    <div class="playlist-heading">

        <h1>🎧 <?= htmlspecialchars($playlist['name']) ?></h1>

        <p>
            <?= count($playlist_songs) ?> songs in this playlist
        </p>

    </div>

    <?php if ($error): ?>

        <div class="message error-message">
            <?= htmlspecialchars($error) ?>
        </div>

    <?php endif; ?>

    <?php if ($success): ?>

        <div class="message success-message">
            <?= htmlspecialchars($success) ?>
        </div>

    <?php endif; ?>

    <div class="add-section">

        <h2>+ Add Music</h2>

        <?php if (count($available_songs) > 0): ?>

            <form method="POST" class="add-form">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
                >

                <input type="hidden" name="action" value="add">

                <select name="song_id" required>

                    <option value="">Choose a song...</option>

                    <?php foreach ($available_songs as $song): ?>

                        <option value="<?= (int)$song['song_id'] ?>">
                            <?= htmlspecialchars($song['title']) ?>
                            — <?= htmlspecialchars($song['artist_name']) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

                <button type="submit" class="add-button">
                    Add Song
                </button>

            </form>

        <?php else: ?>

            <p style="color:#aaa8bd;">
                All available songs are already in this playlist, or no songs have been uploaded yet.
            </p>

        <?php endif; ?>

    </div>

    <h2>Playlist Songs 🎵</h2>

    <?php if (count($playlist_songs) > 0): ?>

        <div class="songs-list">

            <?php foreach ($playlist_songs as $song): ?>

                <div class="song-card">

                    <?php if (!empty($song['cover_image'])): ?>

                        <img
                            src="../<?= htmlspecialchars($song['cover_image']) ?>"
                            alt="Album cover"
                            class="song-cover"
                        >

                    <?php else: ?>

                        <div class="song-cover"></div>

                    <?php endif; ?>

                    <div class="song-details">

                        <h3><?= htmlspecialchars($song['title']) ?></h3>

                        <p><?= htmlspecialchars($song['artist_name']) ?></p>

                        <p><?= htmlspecialchars($song['album'] ?? 'Single') ?></p>

                        <span class="song-duration">
                            <?= formatDuration((int)$song['duration_sec']) ?>
                        </span>

                    </div>

                    <audio controls preload="none">
                        <source src="../<?= htmlspecialchars($song['file_path']) ?>">
                        Your browser does not support audio playback.
                    </audio>

                    <form method="POST" onsubmit="return confirm('Remove this song from your playlist?');">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
                        >

                        <input type="hidden" name="action" value="remove">

                        <input
                            type="hidden"
                            name="song_id"
                            value="<?= (int)$song['song_id'] ?>"
                        >

                        <button type="submit" class="remove-button">
                            Remove
                        </button>

                    </form>

                </div>

            <?php endforeach; ?>

        </div>

    <?php else: ?>

        <div class="empty-state">

            <h2>Your playlist is empty 🎶</h2>

            <p>Add some songs above to start building your collection.</p>

        </div>

    <?php endif; ?>

</div>

</body>
</html>