<?php

session_start();

require_once __DIR__ . '/../config/database.php';

// Protect the page
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'artist') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$message = "";
$error = "";

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Get artist ID using PDO
$stmt = $pdo->prepare(
    "SELECT artist_id FROM artists WHERE user_id = :user_id"
);

$stmt->execute([
    ':user_id' => $user_id
]);

$artist = $stmt->fetch();

if (!$artist) {
    die("Artist profile not found.");
}

$artist_id = $artist['artist_id'];

// Process upload
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Verify CSRF token
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $error = "Invalid form submission. Please refresh and try again.";

    } else {

        $title = trim($_POST['title'] ?? '');
        $album = trim($_POST['album'] ?? '');

        $duration = filter_var(
            $_POST['duration_sec'] ?? '',
            FILTER_VALIDATE_INT
        );

        if (empty($title) || $duration === false || $duration < 1) {

            $error = "Please enter a song title and a valid duration.";

        } elseif (
            !isset($_FILES['song_file']) ||
            $_FILES['song_file']['error'] !== UPLOAD_ERR_OK
        ) {

            $error = "Please select a valid audio file.";

        } elseif (
            !isset($_FILES['cover_image']) ||
            $_FILES['cover_image']['error'] !== UPLOAD_ERR_OK
        ) {

            $error = "Please select an album cover.";

        } else {

            // Validate audio file
            $audioTypes = [
    'audio/mpeg' => 'mp3',
    'audio/mp3' => 'mp3',
    'audio/mp4' => 'm4a',
    'audio/x-m4a' => 'm4a',
    'audio/aac' => 'aac',
    'audio/wav' => 'wav',
    'audio/x-wav' => 'wav',
    'audio/vnd.wave' => 'wav',
    'audio/ogg' => 'ogg',
    'audio/flac' => 'flac',

            ];

            // Validate image file
            $imageTypes = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            $audioMime = mime_content_type($_FILES['song_file']['tmp_name']);

$audioExtension = strtolower(
    pathinfo($_FILES['song_file']['name'], PATHINFO_EXTENSION)
);

if ($audioExtension === 'm4a' && $audioMime === 'video/mp4') {
    $audioMime = 'audio/mp4';
}
            
            $imageMime = mime_content_type($_FILES['cover_image']['tmp_name']);

            if (!isset($audioTypes[$audioMime])) {

                $error = "Unsupported audio format. Use MP3, M4A or WAV.";

            } elseif (!isset($imageTypes[$imageMime])) {

                $error = "Unsupported cover format. Use JPG, PNG or WEBP.";

            } elseif ($_FILES['song_file']['size'] > 15 * 1024 * 1024) {

                $error = "Audio file must not exceed 15 MB.";

            } elseif ($_FILES['cover_image']['size'] > 3 * 1024 * 1024) {

                $error = "Album cover must not exceed 3 MB.";

            } else {

                $songFolder = __DIR__ . '/../uploads/songs/';
                $coverFolder = __DIR__ . '/../uploads/album_covers/';

                // Generate unique filenames
                $songFilename = bin2hex(random_bytes(16)) . '.' . $audioTypes[$audioMime];

                $coverFilename = bin2hex(random_bytes(16)) . '.' . $imageTypes[$imageMime];

                $songPath = $songFolder . $songFilename;
                $coverPath = $coverFolder . $coverFilename;

                // Paths stored in database
                $songDatabasePath = 'uploads/songs/' . $songFilename;

                $coverDatabasePath = 'uploads/album_covers/' . $coverFilename;

                $songUploaded = false;
                $coverUploaded = false;

                // Move uploaded files
                if (move_uploaded_file($_FILES['song_file']['tmp_name'], $songPath)) {

                    $songUploaded = true;

                    if (move_uploaded_file($_FILES['cover_image']['tmp_name'], $coverPath)) {

                        $coverUploaded = true;

                        try {

                            // Insert song using PDO
                            $insert = $pdo->prepare(
                                "INSERT INTO songs
                                (artist_id, title, album, duration_sec, file_path, cover_image)
                                VALUES
                                (:artist_id, :title, :album, :duration, :file_path, :cover_image)"
                            );

                            $insert->execute([
                                ':artist_id' => $artist_id,
                                ':title' => $title,
                                ':album' => $album !== '' ? $album : null,
                                ':duration' => $duration,
                                ':file_path' => $songDatabasePath,
                                ':cover_image' => $coverDatabasePath
                            ]);

                            $message = "Your song has been uploaded successfully!";

                            // Generate a fresh token after successful submission
                            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                        } catch (PDOException $e) {

                            // Log technical error
                            error_log("VELORA song upload error: " . $e->getMessage());

                            // Remove files if database insertion fails
                            if (file_exists($songPath)) {
                                unlink($songPath);
                            }

                            if (file_exists($coverPath)) {
                                unlink($coverPath);
                            }

                            $error = "Unable to save your song. Please try again.";

                        }

                    } else {

                        if (file_exists($songPath)) {
                            unlink($songPath);
                        }

                        $error = "Album cover upload failed. Please try again.";

                    }

                } else {

                    $error = "Audio upload failed. Please try again.";

                }

            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Upload Music | VELORA</title>

    <link rel="stylesheet" href="../assets/css/style.css?v=3">

</head>

<body class="artist-dashboard">

    <main class="artist-main">

        <div class="artist-section-heading">

            <div>
                <p class="artist-small-text">ARTIST WORKSPACE</p>
                <h2>Upload New Music</h2>
                <p>Share your sound with the VELORA community.</p>
            </div>

            <a href="dashboard.php">← Back to Dashboard</a>

        </div>

        <div class="artist-library">

            <?php if ($message): ?>

                <div class="message success-message">
                    <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
                </div>

            <?php endif; ?>

            <?php if ($error): ?>

                <div class="message error-message">
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </div>

            <?php endif; ?>

            <form action="upload_song.php" method="POST" enctype="multipart/form-data">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
                >

                <div class="form-group">

                    <label>Song Title</label>

                    <input
                        type="text"
                        name="title"
                        placeholder="Enter song title"
                        required
                    >

                </div>

                <div class="form-group">

                    <label>Album Name</label>

                    <input
                        type="text"
                        name="album"
                        placeholder="Enter album name"
                    >

                </div>

                <div class="form-group">

                    <label>Duration (Seconds)</label>

                    <input
                        type="number"
                        name="duration_sec"
                        min="1"
                        placeholder="Example: 210"
                        required
                    >

                </div>

                <div class="form-group">

                    <label>Audio File (MP3, M4A or WAV)</label>

                    <input
                        type="file"
                        name="song_file"
                        accept=".mp3,.m4a,.wav"
                        required
                    >

                </div>

                <div class="form-group">

                    <label>Album Cover (JPG, PNG or WEBP)</label>

                    <input
                        type="file"
                        name="cover_image"
                        accept=".jpg,.jpeg,.png,.webp"
                        required
                    >

                </div>

                <button type="submit" class="artist-upload-btn">
                    Upload Song
                </button>

            </form>

        </div>

    </main>

</body>

</html>