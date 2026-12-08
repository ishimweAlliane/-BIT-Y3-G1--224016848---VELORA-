<?php
session_start();

require_once __DIR__ . '/../config/database.php';

// Protect the page
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'artist') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch artist profile
$stmt = $pdo->prepare("
    SELECT artist_id, name, genre, bio
    FROM artists
    WHERE user_id = :user_id
");

$stmt->execute([':user_id' => $user_id]);

$artist = $stmt->fetch();

if (!$artist) {
    die("Artist profile not found.");
}

// Count uploaded songs
$countStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM songs
    WHERE artist_id = :artist_id
");

$countStmt->execute([
    ':artist_id' => $artist['artist_id']
]);

$totalSongs = $countStmt->fetchColumn();

function escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Artist Profile | VELORA</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        body {
            background: #10101b;
            color: white;
            font-family: 'DM Sans', sans-serif;
            padding: 35px;
        }

        .profile-container {
            max-width: 800px;
            margin: 40px auto;
            background: #1a1a2b;
            padding: 35px;
            border-radius: 18px;
            border: 1px solid #292940;
        }

        .back {
            color: #b99cff;
            text-decoration: none;
        }

        .avatar {
            width: 90px;
            height: 90px;
            border-radius: 50%;
            background: linear-gradient(135deg, #7455c9, #b99cff);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 38px;
            margin-bottom: 20px;
        }

        h1 {
            margin-bottom: 10px;
        }

        .genre {
            color: #b99cff;
            margin-bottom: 25px;
        }

        .details {
            margin-top: 30px;
            line-height: 1.8;
        }

        .details p {
            color: #bbb;
            margin-bottom: 18px;
        }

        .edit-btn {
            display: inline-block;
            margin-top: 25px;
            padding: 13px 24px;
            background: #8b5cf6;
            color: white;
            text-decoration: none;
            border-radius: 8px;
        }

        .edit-btn:hover {
            background: #7455c9;
        }
    </style>
</head>

<body>

    <a href="dashboard.php" class="back">← Back to Dashboard</a>

    <div class="profile-container">

        <div class="avatar">
            <?= strtoupper(substr($artist['name'], 0, 1)) ?>
        </div>

        <h1><?= escape($artist['name']) ?></h1>

        <p class="genre">
            <?= escape($artist['genre'] ?: 'Independent Artist') ?>
        </p>

        <div class="details">

            <h3>About the Artist</h3>

            <p>
                <?= nl2br(escape(
                    $artist['bio'] ?: 'No artist biography has been added yet.'
                )) ?>
            </p>

            <h3>Music Collection</h3>

            <p>
                Total uploaded songs: <?= (int)$totalSongs ?>
            </p>

        </div>

        <a href="edit_profile.php" class="edit-btn">
            Edit My Profile
        </a>

    </div>

</body>
</html>