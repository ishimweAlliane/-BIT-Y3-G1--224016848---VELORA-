<?php

session_start();

require_once __DIR__ . '/../config/database.php';

// Protect the artist page
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'artist') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$success = "";
$error = "";

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Get artist information
$stmt = $pdo->prepare("
    SELECT artist_id, name
    FROM artists
    WHERE user_id = :user_id
");

$stmt->execute([':user_id' => $user_id]);

$artist = $stmt->fetch();

if (!$artist) {
    die("Artist profile not found.");
}

$artist_id = $artist['artist_id'];


// DELETE SONG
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

                // Check that the song belongs to this artist
                $stmt = $pdo->prepare("
                    SELECT file_path, cover_image
                    FROM songs
                    WHERE song_id = :song_id
                    AND artist_id = :artist_id
                ");

                $stmt->execute([
                    ':song_id' => $song_id,
                    ':artist_id' => $artist_id
                ]);

                $song = $stmt->fetch();

                if ($song) {

                    // Delete song from database
                    $stmt = $pdo->prepare("
                        DELETE FROM songs
                        WHERE song_id = :song_id
                        AND artist_id = :artist_id
                    ");

                    $stmt->execute([
                        ':song_id' => $song_id,
                        ':artist_id' => $artist_id
                    ]);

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

                        $fullPath = realpath(__DIR__ . '/../' . $file);

                        if ($fullPath !== false) {

                            foreach ($uploadFolders as $folder) {

                                if (
                                    $folder !== false &&
                                    strpos($fullPath, $folder . DIRECTORY_SEPARATOR) === 0 &&
                                    is_file($fullPath)
                                ) {
                                    unlink($fullPath);
                                    break;
                                }
                            }
                        }
                    }

                    $success = "Song deleted successfully!";

                } else {
                    $error = "Song not found or you do not have permission to delete it.";
                }

            } catch (PDOException $e) {

                error_log($e->getMessage());
                $error = "Something went wrong while deleting the song.";
            }
        }
    }
}


// GET ALL SONGS BELONGING TO THIS ARTIST
$stmt = $pdo->prepare("
    SELECT *
    FROM songs
    WHERE artist_id = :artist_id
    ORDER BY uploaded_at DESC
");

$stmt->execute([':artist_id' => $artist_id]);

$songs = $stmt->fetchAll();


// Format song duration
function formatDuration($seconds) {

    $minutes = floor($seconds / 60);
    $remainingSeconds = $seconds % 60;

    return $minutes . ':' . str_pad($remainingSeconds, 2, '0', STR_PAD_LEFT);
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Songs | VELORA</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>

        body {
            background: #10101a;
            color: #ffffff;
            font-family: 'DM Sans', sans-serif;
        }

        .songs-container {
            max-width: 1150px;
            margin: 50px auto;
            padding: 25px;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 35px;
        }

        .page-header h1 {
            font-size: 32px;
            margin-bottom: 8px;
        }

        .page-header p {
            color: #aaa;
        }

        .upload-btn {
            background: #9b6dff;
            color: white;
            text-decoration: none;
            padding: 12px 22px;
            border-radius: 9px;
            font-weight: 600;
        }

        .upload-btn:hover {
            background: #8050e8;
        }

        .message {
            padding: 14px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .success {
            background: #183b2b;
            color: #78e6a5;
        }

        .error {
            background: #421f29;
            color: #ff8c9c;
        }

        .songs-table {
            width: 100%;
            border-collapse: collapse;
            background: #191927;
            border-radius: 12px;
            overflow: hidden;
        }

        .songs-table th,
        .songs-table td {
            padding: 17px;
            text-align: left;
            border-bottom: 1px solid #303044;
        }

        .songs-table th {
            color: #b9a1ff;
            font-size: 13px;
            text-transform: uppercase;
        }

        .songs-table td {
            color: #ddd;
        }

        .song-info {
            display: flex;
            align-items: center;
            gap: 13px;
        }

        .song-cover {
            width: 55px;
            height: 55px;
            border-radius: 8px;
            object-fit: cover;
            background: #29293b;
        }

        .song-title {
            color: white;
            font-weight: 600;
        }

        .song-album {
            color: #999;
            font-size: 13px;
            margin-top: 5px;
        }

        .delete-btn {
            background: #542632;
            color: #ff9baa;
            border: none;
            padding: 9px 14px;
            border-radius: 7px;
            cursor: pointer;
        }

        .delete-btn:hover {
            background: #783444;
        }

        .empty-state {
            background: #191927;
            padding: 55px 20px;
            text-align: center;
            border-radius: 12px;
        }

        .empty-state h2 {
            margin-bottom: 12px;
        }

        .empty-state p {
            color: #aaa;
            margin-bottom: 25px;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 25px;
            color: #b9a1ff;
            text-decoration: none;
        }

        @media (max-width: 700px) {

            .songs-container {
                padding: 15px;
            }

            .songs-table th,
            .songs-table td {
                padding: 10px;
            }

            .songs-table {
                font-size: 12px;
            }

            .song-cover {
                width: 40px;
                height: 40px;
            }

        }

    </style>

</head>

<body>

<div class="songs-container">

    <a href="dashboard.php" class="back-link">
        ← Back to Dashboard
    </a>

    <div class="page-header">

        <div>
            <h1>My Songs 🎵</h1>

            <p>
                Welcome, <?= htmlspecialchars($artist['name']) ?>.
                Manage your uploaded music here.
            </p>
        </div>

        <a href="upload_song.php" class="upload-btn">
            + Upload New Song
        </a>

    </div>


    <?php if ($success): ?>

        <div class="message success">
            <?= htmlspecialchars($success) ?>
        </div>

    <?php endif; ?>


    <?php if ($error): ?>

        <div class="message error">
            <?= htmlspecialchars($error) ?>
        </div>

    <?php endif; ?>


    <?php if (count($songs) > 0): ?>

        <table class="songs-table">

            <thead>

                <tr>
                    <th>Song</th>
                    <th>Duration</th>
                    <th>Uploaded</th>
                    <th>Action</th>
                </tr>

            </thead>

            <tbody>

                <?php foreach ($songs as $song): ?>

                    <tr>

                        <td>

                            <div class="song-info">

                                <?php if (!empty($song['cover_image'])): ?>

                                    <img
                                        src="../<?= htmlspecialchars($song['cover_image']) ?>"
                                        class="song-cover"
                                        alt="Album cover"
                                    >

                                <?php else: ?>

                                    <div class="song-cover"></div>

                                <?php endif; ?>


                                <div>

                                    <div class="song-title">
                                        <?= htmlspecialchars($song['title']) ?>
                                    </div>

                                    <div class="song-album">
                                        <?= htmlspecialchars($song['album'] ?: 'Single') ?>
                                    </div>

                                </div>

                            </div>

                        </td>


                        <td>
                            <?= formatDuration((int)$song['duration_sec']) ?>
                        </td>


                        <td>
                            <?= date('d M Y', strtotime($song['uploaded_at'])) ?>
                        </td>


                       <td>

    <div style="display: flex; gap: 8px; align-items: center;">

        <a
            href="edit_song.php?id=<?= (int)$song['song_id'] ?>"
            style="
                background: #30254d;
                color: #c6a8ff;
                padding: 9px 14px;
                border-radius: 7px;
                text-decoration: none;
            "
        >
            Edit
        </a>

        <form method="POST"
              onsubmit="return confirm('Are you sure you want to delete this song?');">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
            >

            <input
                type="hidden"
                name="song_id"
                value="<?= (int)$song['song_id'] ?>"
            >

            <button
                type="submit"
                name="delete_song"
                class="delete-btn"
            >
                Delete
            </button>

        </form>

    </div>

</td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    <?php else: ?>

        <div class="empty-state">

            <h2>Your music library is empty 🎧</h2>

            <p>You haven't uploaded any songs yet.</p>

            <a href="upload_song.php" class="upload-btn">
                Upload Your First Song
            </a>

        </div>

    <?php endif; ?>

</div>

</body>
</html>