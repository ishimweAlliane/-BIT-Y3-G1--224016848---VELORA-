<?php

session_start();

require_once __DIR__ . '/../config/database.php';

// Protect the listener page
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'listener') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Generate CSRF token if one does not exist
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

try {

    // Fetch playlists belonging to the logged-in listener
    $sql = "SELECT
                playlists.playlist_id,
                playlists.name,
                playlists.created_at,
                COUNT(playlist_songs.song_id) AS total_songs
            FROM playlists
            LEFT JOIN playlist_songs
                ON playlists.playlist_id = playlist_songs.playlist_id
            WHERE playlists.user_id = :user_id
            GROUP BY
                playlists.playlist_id,
                playlists.name,
                playlists.created_at
            ORDER BY playlists.created_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':user_id' => $user_id]);

    $playlists = $stmt->fetchAll();

} catch (PDOException $e) {

    error_log($e->getMessage());

    $playlists = [];
    $error = "Unable to load your playlists.";

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Playlists | VELORA</title>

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

        .playlist-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 35px;
        }

        .playlist-header h1 {
            font-size: 34px;
            margin-bottom: 8px;
        }

        .playlist-header p {
            color: #aaa8bd;
        }

        .create-button {
            background: #8b5cf6;
            color: white;
            padding: 13px 22px;
            border-radius: 9px;
            text-decoration: none;
            font-weight: 600;
        }

        .create-button:hover {
            background: #7542e8;
        }

        .playlist-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
            gap: 22px;
        }

        .playlist-card {
            background: #1b1b2b;
            padding: 25px;
            border-radius: 14px;
            transition: 0.3s;
        }

        .playlist-card:hover {
            transform: translateY(-5px);
            background: #25253a;
        }

        .playlist-icon {
            font-size: 38px;
            margin-bottom: 15px;
        }

        .playlist-card h3 {
            margin-bottom: 8px;
        }

        .playlist-card p {
            color: #aaa8bd;
            font-size: 14px;
        }

        .open-button {
            display: inline-block;
            margin-top: 15px;
            color: #a78bfa;
            text-decoration: none;
            font-weight: 600;
        }

        .open-button:hover {
            color: #c4b5fd;
        }

        .delete-button {
            background: #42202b;
            color: #ffb4c0;
            border: none;
            padding: 10px 14px;
            border-radius: 7px;
            cursor: pointer;
            font-family: inherit;
            font-size: 14px;
            font-weight: 600;
            margin-top: 12px;
        }

        .delete-button:hover {
            background: #602b3a;
        }

        .empty-state {
            background: #1b1b2b;
            padding: 55px 20px;
            border-radius: 14px;
            text-align: center;
            color: #aaa8bd;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 15px;
        }

        .empty-state h2 {
            color: white;
            margin: 5px 0;
            line-height: 1.5;
        }

        .empty-state p {
            margin: 0;
            line-height: 1.6;
        }

        .empty-state .create-button {
            display: inline-block;
            margin: 5px 0 0;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 25px;
            color: #a78bfa;
            text-decoration: none;
        }

        .message {
            padding: 13px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .success-message {
            background: #173b2b;
            color: #a7f3c5;
        }

        @media (max-width: 600px) {

            .playlist-header h1 {
                font-size: 27px;
            }

            .playlist-container {
                padding: 25px 16px;
            }

        }

    </style>

</head>

<body>

<div class="playlist-container">

    <a href="dashboard.php" class="back-link">
        ← Back to Dashboard
    </a>

    <div class="playlist-header">

        <div>
            <h1>My Playlists 🎵</h1>
            <p>Your music, your mood, your collection.</p>
        </div>

        <a href="create_playlist.php" class="create-button">
            + Create Playlist
        </a>

    </div>


    <?php if (isset($_GET['created'])): ?>

        <div class="message success-message">
            Playlist created successfully!
        </div>

    <?php endif; ?>


    <?php if (isset($_GET['updated'])): ?>

        <div class="message success-message">
            Playlist updated successfully!
        </div>

    <?php endif; ?>


    <?php if (isset($_GET['deleted'])): ?>

        <div class="message success-message">
            Playlist deleted successfully!
        </div>

    <?php endif; ?>


    <?php if (isset($error)): ?>

        <div class="empty-state">
            <?= htmlspecialchars($error) ?>
        </div>

    <?php elseif (count($playlists) > 0): ?>

        <div class="playlist-grid">

            <?php foreach ($playlists as $playlist): ?>

                <div class="playlist-card">

                    <div class="playlist-icon">🎧</div>

                    <h3>
                        <?= htmlspecialchars($playlist['name']) ?>
                    </h3>

                    <p>
                        <?= (int)$playlist['total_songs'] ?> songs
                    </p>

                    <p>
                        Created:
                        <?= date('d M Y', strtotime($playlist['created_at'])) ?>
                    </p>


                    <!-- Open Playlist -->

                    <a
                        href="view_playlist.php?id=<?= (int)$playlist['playlist_id'] ?>"
                        class="open-button">

                        Open Playlist →

                    </a>

                    <br>


                    <!-- Edit Playlist -->

                    <a
                        href="edit_playlist.php?id=<?= (int)$playlist['playlist_id'] ?>"
                        class="open-button">

                        ✏️ Edit Playlist

                    </a>


                    <!-- Delete Playlist -->

                    <form
                        method="POST"
                        action="delete_playlist.php"
                        onsubmit="return confirm('Are you sure you want to delete this playlist?');">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                        <input
                            type="hidden"
                            name="playlist_id"
                            value="<?= (int)$playlist['playlist_id'] ?>">

                        <button
                            type="submit"
                            class="delete-button">

                            🗑️ Delete Playlist

                        </button>

                    </form>

                </div>

            <?php endforeach; ?>

        </div>

    <?php else: ?>

        <div class="empty-state">

            <div style="font-size: 50px;">🎶</div>

            <h2>Your playlists are waiting!</h2>

            <p>You haven't created a playlist yet.</p>

            <a href="create_playlist.php" class="create-button">
                Create Your First Playlist
            </a>

        </div>

    <?php endif; ?>

</div>

</body>
</html>