<?php

session_start();

require_once __DIR__ . '/../config/database.php';

// Protect artist page
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'artist') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$success = "";
$error = "";

// CSRF protection
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Get artist ID
$stmt = $pdo->prepare("
    SELECT artist_id
    FROM artists
    WHERE user_id = :user_id
");

$stmt->execute([':user_id' => $user_id]);
$artist = $stmt->fetch();

if (!$artist) {
    die("Artist profile not found.");
}

$artist_id = $artist['artist_id'];

// Get song ID
$song_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $song_id = filter_input(INPUT_POST, 'song_id', FILTER_VALIDATE_INT);
}

if (!$song_id) {
    die("Invalid song selected.");
}

// Get selected song
$stmt = $pdo->prepare("
    SELECT *
    FROM songs
    WHERE song_id = :song_id
    AND artist_id = :artist_id
");

$stmt->execute([
    ':song_id' => $song_id,
    ':artist_id' => $artist_id
]);

$song = $stmt->fetch();

if (!$song) {
    die("Song not found or you do not have permission to edit it.");
}
// Initialize form values with the existing song details
$title = $song['title'];
$album = $song['album'] ?? '';
$duration = (int)$song['duration_sec'];

// UPDATE SONG
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $error = "Invalid request. Please try again.";

    } else {

        $title = trim($_POST['title'] ?? '');
        $album = trim($_POST['album'] ?? '');
        $duration = filter_var(
            $_POST['duration_sec'] ?? '',
            FILTER_VALIDATE_INT
        );

        if ($title === '' || strlen($title) > 200) {
            $error = "Please enter a valid song title.";

        } elseif (strlen($album) > 200) {
            $error = "Album name is too long.";

        } elseif ($duration === false || $duration < 1) {
            $error = "Please enter a valid song duration.";

        } else {

            $newCover = $song['cover_image'];
            $coverUploaded = false;
            $newCoverPath = null;

            // Handle optional cover replacement
            if (
                isset($_FILES['cover_image']) &&
                $_FILES['cover_image']['error'] !== UPLOAD_ERR_NO_FILE
            ) {

                $cover = $_FILES['cover_image'];

                if ($cover['error'] !== UPLOAD_ERR_OK) {
                    $error = "There was a problem uploading the cover.";

                } elseif ($cover['size'] > 3 * 1024 * 1024) {
                    $error = "Cover image must be smaller than 3 MB.";

                } else {

                    $imageInfo = getimagesize($cover['tmp_name']);

                    if ($imageInfo === false) {
                        $error = "Please upload a valid image.";

                    } else {

                        $allowedImages = [
                            'image/jpeg' => 'jpg',
                            'image/png' => 'png',
                            'image/webp' => 'webp'
                        ];

                        $imageMime = $imageInfo['mime'];

                        if (!isset($allowedImages[$imageMime])) {
                            $error = "Only JPG, PNG and WEBP images are allowed.";

                        } else {

                            $extension = $allowedImages[$imageMime];

                            $fileName = bin2hex(random_bytes(16)) . '.' . $extension;

                            $uploadDirectory = __DIR__ . '/../uploads/album_covers/';

                            $newCoverPath = 'uploads/album_covers/' . $fileName;

                            if (!is_dir($uploadDirectory) || !is_writable($uploadDirectory)) {
                                $error = "Cover upload directory is unavailable.";

                            } elseif (
                                move_uploaded_file(
                                    $cover['tmp_name'],
                                    $uploadDirectory . $fileName
                                )
                            ) {
                                $newCover = $newCoverPath;
                                $coverUploaded = true;

                            } else {
                                $error = "Could not save the new cover image.";
                            }
                        }
                    }
                }
            }

            // Save changes
            if ($error === '') {

                try {

                    $stmt = $pdo->prepare("
                        UPDATE songs
                        SET title = :title,
                            album = :album,
                            duration_sec = :duration,
                            cover_image = :cover
                        WHERE song_id = :song_id
                        AND artist_id = :artist_id
                    ");

                    $stmt->execute([
                        ':title' => $title,
                        ':album' => $album !== '' ? $album : null,
                        ':duration' => $duration,
                        ':cover' => $newCover,
                        ':song_id' => $song_id,
                        ':artist_id' => $artist_id
                    ]);

                    // Remove previous cover after successful update
                    if (
                        $coverUploaded &&
                        !empty($song['cover_image'])
                    ) {

                        $oldPath = realpath(
                            __DIR__ . '/../' . $song['cover_image']
                        );

                        $coverFolder = realpath(
                            __DIR__ . '/../uploads/album_covers'
                        );

                        if (
                            $oldPath !== false &&
                            $coverFolder !== false &&
                            strpos(
                                $oldPath,
                                $coverFolder . DIRECTORY_SEPARATOR
                            ) === 0 &&
                            is_file($oldPath)
                        ) {
                            unlink($oldPath);
                        }
                    }

                    header("Location: my_songs.php?updated=1");
                    exit();

                } catch (PDOException $e) {

                    // Remove newly uploaded cover if database update fails
                    if ($coverUploaded && $newCoverPath !== null) {
                        $newFullPath = __DIR__ . '/../' . $newCoverPath;

                        if (is_file($newFullPath)) {
                            unlink($newFullPath);
                        }
                    }

                    error_log($e->getMessage());
                    $error = "Something went wrong while updating the song.";
                }
            }
        }
    }

    // Refresh displayed values if validation fails
    $song['title'] = $title;
    $song['album'] = $album;
    $song['duration_sec'] = $duration !== false ? $duration : $song['duration_sec'];
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Song | VELORA</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>

        body {
            background: #10101a;
            color: white;
            font-family: 'DM Sans', sans-serif;
        }

        .edit-container {
            max-width: 650px;
            margin: 50px auto;
            padding: 30px;
        }

        .edit-card {
            background: #191927;
            padding: 30px;
            border-radius: 15px;
        }

        h1 {
            margin-bottom: 10px;
        }

        .subtitle {
            color: #aaa;
            margin-bottom: 30px;
        }

        .form-group {
            margin-bottom: 22px;
        }

        label {
            display: block;
            margin-bottom: 9px;
            font-weight: 600;
        }

        input {
            width: 100%;
            padding: 13px;
            border-radius: 8px;
            border: 1px solid #343448;
            background: #10101a;
            color: white;
            box-sizing: border-box;
        }

        input:focus {
            outline: none;
            border-color: #9b6dff;
        }

        .current-cover {
            width: 120px;
            height: 120px;
            object-fit: cover;
            border-radius: 10px;
            margin-bottom: 12px;
        }

        .save-btn {
            width: 100%;
            padding: 14px;
            background: #9b6dff;
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
        }

        .save-btn:hover {
            background: #8050e8;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 25px;
            color: #b9a1ff;
            text-decoration: none;
        }

        .message {
            padding: 13px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .error {
            background: #421f29;
            color: #ff9baa;
        }

        small {
            color: #aaa;
        }

    </style>

</head>

<body>

<div class="edit-container">

    <a href="my_songs.php" class="back-link">
        ← Back to My Songs
    </a>

    <div class="edit-card">

        <h1>Edit Song ✏️</h1>

        <p class="subtitle">
            Update your song information.
        </p>

        <?php if ($error): ?>

            <div class="message error">
                <?= htmlspecialchars($error) ?>
            </div>

        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">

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

            <div class="form-group">

                <label>Song Title</label>

                <input
                    type="text"
                    name="title"
                    maxlength="200"
                    value="<?= htmlspecialchars($song['title']) ?>"
                    required
                >

            </div>

            <div class="form-group">

                <label>Album Name</label>

                <input
                    type="text"
                    name="album"
                    maxlength="200"
                    value="<?= htmlspecialchars($song['album'] ?? '') ?>"
                >

            </div>

            <div class="form-group">

                <label>Duration (seconds)</label>

                <input
                    type="number"
                    name="duration_sec"
                    min="1"
                    value="<?= (int)$song['duration_sec'] ?>"
                    required
                >

                <small>Example: 210 seconds = 3 minutes 30 seconds.</small>

            </div>

            <div class="form-group">

                <label>Current Album Cover</label>

                <?php if (!empty($song['cover_image'])): ?>

                    <br>

                    <img
                        src="../<?= htmlspecialchars($song['cover_image']) ?>"
                        class="current-cover"
                        alt="Current album cover"
                    >

                <?php else: ?>

                    <p>No cover image uploaded.</p>

                <?php endif; ?>

            </div>

            <div class="form-group">

                <label>Replace Album Cover (Optional)</label>

                <input
                    type="file"
                    name="cover_image"
                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                >

                <small>JPG, PNG or WEBP. Maximum size: 3 MB.</small>

            </div>

            <button type="submit" class="save-btn">
                Save Changes
            </button>

        </form>

    </div>

</div>

</body>
</html>