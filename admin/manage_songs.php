<?php
session_start();

require_once __DIR__ . '/../config/database.php';

// Protect admin page
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// CSRF protection
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";
$error = "";

// Delete song
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_song'])) {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $error = "Invalid request. Please try again.";
    } else {

        $song_id = filter_input(INPUT_POST, 'song_id', FILTER_VALIDATE_INT);

        if (!$song_id) {
            $error = "Invalid song selected.";
        } else {
            try {
                $check = $pdo->prepare("
                    SELECT song_id, file_path, cover_image
                    FROM songs
                    WHERE song_id = :song_id
                ");

                $check->execute([':song_id' => $song_id]);
                $song = $check->fetch();

                if (!$song) {
                    $error = "Song not found.";
                } else {

                    $delete = $pdo->prepare("
                        DELETE FROM songs
                        WHERE song_id = :song_id
                    ");

                    $delete->execute([':song_id' => $song_id]);

                    // Safely remove uploaded files
                    $uploadFolders = [
                        realpath(__DIR__ . '/../uploads/songs'),
                        realpath(__DIR__ . '/../uploads/album_covers')
                    ];

                    $files = [
                        $song['file_path'],
                        $song['cover_image']
                    ];

                    foreach ($files as $file) {

                        if (empty($file)) {
                            continue;
                        }

                        $fullPath = realpath(
                            __DIR__ . '/../' . $file
                        );

                        if ($fullPath === false) {
                            continue;
                        }

                        foreach ($uploadFolders as $folder) {

                            if (
                                $folder !== false &&
                                strpos(
                                    $fullPath,
                                    $folder . DIRECTORY_SEPARATOR
                                ) === 0 &&
                                is_file($fullPath)
                            ) {
                                unlink($fullPath);
                                break;
                            }
                        }
                    }

                    $message = "Song deleted successfully.";
                }

            } catch (PDOException $e) {
                error_log($e->getMessage());
                $error = "Something went wrong while deleting the song.";
            }
        }
    }
}

// Fetch all songs
$stmt = $pdo->query("
    SELECT
        songs.song_id,
        songs.title,
        songs.album,
        songs.duration_sec,
        songs.file_path,
        songs.cover_image,
        songs.uploaded_at,
        artists.name AS artist_name
    FROM songs
    INNER JOIN artists
        ON songs.artist_id = artists.artist_id
    ORDER BY songs.uploaded_at DESC
");

$songs = $stmt->fetchAll();

function escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function formatDuration($seconds) {
    $minutes = floor($seconds / 60);
    $remainingSeconds = $seconds % 60;

    return sprintf("%d:%02d", $minutes, $remainingSeconds);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Songs | VELORA</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>

        body {
            background: #10101b;
            color: white;
            font-family: 'DM Sans', sans-serif;
            padding: 35px;
        }

        .container {
            max-width: 1200px;
            margin: auto;
        }

        .back {
            color: #b99cff;
            text-decoration: none;
        }

        h1 {
            margin-top: 25px;
            font-size: 32px;
        }

        .subtitle {
            color: #aaa;
            margin-bottom: 30px;
        }

        .message {
            background: #173d30;
            color: #8ff0c1;
            padding: 14px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .error {
            background: #4a2029;
            color: #ffaaaa;
            padding: 14px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .table-box {
            background: #1a1a2b;
            padding: 22px;
            border-radius: 16px;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
        }

        th, td {
            padding: 15px 12px;
            text-align: left;
            border-bottom: 1px solid #303047;
        }

        th {
            color: #b99cff;
        }

        td {
            color: #ddd;
        }

        .song-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .cover {
            width: 55px;
            height: 55px;
            border-radius: 9px;
            object-fit: cover;
            background: #292943;
        }

        .song-title {
            font-weight: bold;
            color: white;
        }

        .song-album {
            color: #999;
            font-size: 12px;
            margin-top: 5px;
        }

        audio {
            width: 190px;
            height: 38px;
        }

        .delete-btn {
            background: #8e3045;
            color: white;
            border: none;
            padding: 9px 14px;
            border-radius: 8px;
            cursor: pointer;
        }

        .delete-btn:hover {
            background: #b43e58;
        }

        .empty {
            text-align: center;
            padding: 35px;
            color: #aaa;
        }

        @media(max-width: 600px) {
            body {
                padding: 15px;
            }
        }

    </style>

</head>

<body>

<div class="container">

    <a href="dashboard.php" class="back">
        ← Back to Dashboard
    </a>

    <h1>Manage Songs</h1>

    <p class="subtitle">
        View, listen to and manage all songs uploaded to VELORA.
    </p>

    <?php if ($message): ?>
        <div class="message">
            <?= escape($message) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="error">
            <?= escape($error) ?>
        </div>
    <?php endif; ?>

    <div class="table-box">

        <table>

            <thead>
                <tr>
                    <th>Song</th>
                    <th>Artist</th>
                    <th>Duration</th>
                    <th>Uploaded</th>
                    <th>Listen</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

            <?php if (count($songs) > 0): ?>

                <?php foreach ($songs as $song): ?>

                    <tr>

                        <td>
                            <div class="song-info">

                                <?php if (!empty($song['cover_image'])): ?>

                                    <img
                                        src="../<?= escape($song['cover_image']) ?>"
                                        class="cover"
                                        alt="Album cover"
                                    >

                                <?php else: ?>

                                    <div class="cover"></div>

                                <?php endif; ?>

                                <div>

                                    <div class="song-title">
                                        <?= escape($song['title']) ?>
                                    </div>

                                    <div class="song-album">
                                        <?= escape($song['album'] ?: 'Single') ?>
                                    </div>

                                </div>

                            </div>
                        </td>

                        <td>
                            <?= escape($song['artist_name']) ?>
                        </td>

                        <td>
                            <?= formatDuration((int)$song['duration_sec']) ?>
                        </td>

                        <td>
                            <?= escape(date(
                                'd M Y',
                                strtotime($song['uploaded_at'])
                            )) ?>
                        </td>

                        <td>

                            <audio controls preload="none">
                                <source
                                    src="../<?= escape($song['file_path']) ?>"
                                >
                                Your browser does not support audio playback.
                            </audio>

                        </td>

                        <td>

                            <form method="POST"
                                onsubmit="return confirm('Are you sure you want to delete this song?');">

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= escape($_SESSION['csrf_token']) ?>"
                                >

                                <input
                                    type="hidden"
                                    name="song_id"
                                    value="<?= escape($song['song_id']) ?>"
                                >

                                <button
                                    type="submit"
                                    name="delete_song"
                                    class="delete-btn"
                                >
                                    Delete
                                </button>

                            </form>

                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="6" class="empty">
                        No songs have been uploaded yet.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

</body>
</html>
