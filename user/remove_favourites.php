<?php
session_start();

require_once __DIR__ . '/../config/database.php';

// Check listener authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'listener') {
    header("Location: ../login.php");
    exit;
}

// Accept POST requests only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: favourites.php");
    exit;
}

// Verify CSRF token
if (
    !isset($_POST['csrf_token']) ||
    !isset($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    $_SESSION['favorite_message'] = "Invalid request. Please try again.";
    $_SESSION['favorite_message_type'] = "error";

    header("Location: favourites.php");
    exit;
}

// Validate song ID
$songId = filter_input(INPUT_POST, 'song_id', FILTER_VALIDATE_INT);

if (!$songId || $songId <= 0) {
    $_SESSION['favorite_message'] = "Invalid song selected.";
    $_SESSION['favorite_message_type'] = "error";

    header("Location: favourites.php");
    exit;
}

$userId = $_SESSION['user_id'];

try {

    // Delete this user's favourite song
    $stmt = $pdo->prepare("
        DELETE FROM favorites
        WHERE user_id = :user_id
        AND song_id = :song_id
    ");

    $stmt->execute([
        'user_id' => $userId,
        'song_id' => $songId
    ]);

    if ($stmt->rowCount() > 0) {
        $_SESSION['favorite_message'] = "Song removed from your favourites successfully!";
        $_SESSION['favorite_message_type'] = "success";
    } else {
        $_SESSION['favorite_message'] = "This song was not in your favourites.";
        $_SESSION['favorite_message_type'] = "error";
    }

} catch (PDOException $e) {

    $_SESSION['favorite_message'] = "Something went wrong. Please try again.";
    $_SESSION['favorite_message_type'] = "error";
}

header("Location: favourites.php");
exit;
