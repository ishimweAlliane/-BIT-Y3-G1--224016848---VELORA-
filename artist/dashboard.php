<?php

session_start();

require_once __DIR__ . '/../config/database.php';

// Protect the artist dashboard
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'artist') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$username = htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8');

// Get artist information using PDO
$stmt = $pdo->prepare(
    "SELECT artist_id, name, genre
     FROM artists
     WHERE user_id = :user_id"
);

$stmt->execute([
    ':user_id' => $user_id
]);

$artist = $stmt->fetch();

if (!$artist) {
    die("Artist profile not found. Please contact the administrator.");
}

$artist_id = $artist['artist_id'];
$artist_name = htmlspecialchars($artist['name'], ENT_QUOTES, 'UTF-8');
$genre = htmlspecialchars($artist['genre'] ?? 'Not specified', ENT_QUOTES, 'UTF-8');

// Count uploaded songs
$countStmt = $pdo->prepare(
    "SELECT COUNT(*) AS total
     FROM songs
     WHERE artist_id = :artist_id"
);

$countStmt->execute([
    ':artist_id' => $artist_id
]);

$totalSongs = $countStmt->fetch()['total'];

// Get recently uploaded songs
$songStmt = $pdo->prepare(
    "SELECT title, album, uploaded_at
     FROM songs
     WHERE artist_id = :artist_id
     ORDER BY uploaded_at DESC
     LIMIT 5"
);

$songStmt->execute([
    ':artist_id' => $artist_id
]);

$recentSongs = $songStmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Artist Dashboard | VELORA</title>

    <link rel="stylesheet" href="../assets/css/style.css?v=2">

</head>

<body class="artist-dashboard">

    <aside class="artist-sidebar">

        <a href="../index.php" class="artist-logo">
            VELORA<span>.</span>
        </a>

        <p class="sidebar-label">ARTIST MENU</p>

           <nav>
    <a href="dashboard.php" class="active">⌂ Dashboard</a>

    <a href="profile.php">♙ My Profile</a>

    <a href="my_songs.php">♫ My Music</a>

    <a href="upload_song.php">＋ Upload Music</a>

    <a href="../index.php">◈ Explore VELORA</a>
       </nav>

        <div class="sidebar-bottom">
            <a href="../logout.php">↪ Log Out</a>
        </div>

    </aside>


    <main class="artist-main">

        <header class="artist-topbar">

            <div>
                <p class="artist-small-text">ARTIST WORKSPACE</p>
                <h2>Dashboard</h2>
            </div>

            <div class="artist-profile">

                <div class="artist-avatar">
                    <?= strtoupper(substr($artist_name, 0, 1)) ?>
                </div>

                <span><?= $artist_name ?></span>

            </div>

        </header>


        <section class="artist-welcome">

            <div>

                <p class="artist-small-text">WELCOME BACK</p>

                <h1>Hello, <?= $artist_name ?>! 🎵</h1>

                <p>
                    Your music deserves to be heard.
                    Manage your releases and share your sound with the world.
                </p>

            </div>

            <a href="upload_song.php" class="artist-upload-btn">
                + Upload New Song
            </a>

        </section>


        <section class="artist-stats">

            <div class="artist-stat-card">

                <span>♫</span>

                <p>Total Songs</p>

                <h2><?= $totalSongs ?></h2>

            </div>

            <div class="artist-stat-card">

                <span>🎤</span>

                <p>Artist Name</p>

                <h2><?= $artist_name ?></h2>

            </div>

            <div class="artist-stat-card">

                <span>♪</span>

                <p>Music Genre</p>

                <h2><?= $genre ?></h2>

            </div>

        </section>


        <section class="artist-library">

            <div class="artist-section-heading">

                <div>
                    <h2>Recently Uploaded</h2>
                    <p>Your latest music releases.</p>
                </div>

                <a href="my_songs.php">View All →</a>

            </div>


            <div class="artist-table">

                <table>

                    <thead>
                        <tr>
                            <th>SONG TITLE</th>
                            <th>ALBUM</th>
                            <th>UPLOAD DATE</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (count($recentSongs) > 0): ?>

                            <?php foreach ($recentSongs as $song): ?>

                                <tr>

                                    <td>
                                        <?= htmlspecialchars($song['title'], ENT_QUOTES, 'UTF-8') ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($song['album'] ?? 'Single', ENT_QUOTES, 'UTF-8') ?>
                                    </td>

                                    <td>
                                        <?= date('d M Y', strtotime($song['uploaded_at'])) ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="3" class="empty-songs">
                                    You haven't uploaded any songs yet.
                                    Your music journey starts here!
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

    </main>

</body>

</html>