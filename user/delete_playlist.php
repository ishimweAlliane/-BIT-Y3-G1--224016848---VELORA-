<?php

session_start();

require_once __DIR__ . '/../config/database.php';

// Protect listener page
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'listener') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: my_playlists.php");
    exit();
}

// Verify CSRF token
$csrf_token = $_POST['csrf_token'] ?? '';

if (
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $csrf_token)
) {
    die("Invalid request. Please try again.");
}

// Validate playlist ID
$playlist_id = filter_input(INPUT_POST, 'playlist_id', FILTER_VALIDATE_INT);

if (!$playlist_id || $playlist_id < 1) {
    header("Location: my_playlists.php");
    exit();
}

try {

    // Verify playlist ownership
    $stmt = $pdo->prepare("
        SELECT playlist_id
        FROM playlists
        WHERE playlist_id = :playlist_id
        AND user_id = :user_id
    ");

    $stmt->execute([
        ':playlist_id' => $playlist_id,
        ':user_id' => $user_id
    ]);

    if (!$stmt->fetch()) {
        header("Location: my_playlists.php");
        exit();
    }

    // Start database transaction
    $pdo->beginTransaction();

    // Delete playlist-song associations only
    $stmt = $pdo->prepare("
        DELETE FROM playlist_songs
        WHERE playlist_id = :playlist_id
    ");

    $stmt->execute([
        ':playlist_id' => $playlist_id
    ]);

    // Delete the selected playlist
    $stmt = $pdo->prepare("
        DELETE FROM playlists
        WHERE playlist_id = :playlist_id
        AND user_id = :user_id
    ");

    $stmt->execute([
        ':playlist_id' => $playlist_id,
        ':user_id' => $user_id
    ]);

    // Confirm exactly one playlist was deleted
    if ($stmt->rowCount() !== 1) {
        throw new RuntimeException("Playlist deletion failed.");
    }

    // Commit transaction
    $pdo->commit();

    // Generate a new CSRF token
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    // Redirect after successful deletion
    header("Location: my_playlists.php?deleted=1");
    exit();

} catch (Throwable $e) {

    // Roll back if an error occurs
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    die("Unable to delete the playlist. Please try again.");

}

?>