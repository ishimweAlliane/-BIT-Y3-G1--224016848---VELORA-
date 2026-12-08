<?php

session_start();

require_once __DIR__ . '/../config/database.php';

// Protect listener dashboard
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'listener') {
    header("Location: ../login.php");
    exit();
}

$username = htmlspecialchars($_SESSION['username']);

// Count total songs
$stmt = $pdo->query("SELECT COUNT(*) FROM songs");
$totalSongs = $stmt->fetchColumn();

// Count total artists
$stmt = $pdo->query("SELECT COUNT(*) FROM artists");
$totalArtists = $stmt->fetchColumn();

// Get recently uploaded songs
$stmt = $pdo->query("
    SELECT songs.*, artists.name AS artist_name
    FROM songs
    JOIN artists ON songs.artist_id = artists.artist_id
    ORDER BY songs.uploaded_at DESC
    LIMIT 6
");

$recentSongs = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Listener Dashboard | VELORA</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>

        body {
            background: #10101a;
            color: #ffffff;
            font-family: 'DM Sans', sans-serif;
            margin: 0;
        }

        .dashboard {
            max-width: 1200px;
            margin: auto;
            padding: 40px 25px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 45px;
            flex-wrap: wrap;
            gap: 20px;
        }

        .logo {
            color: white;
            font-size: 27px;
            font-weight: 800;
            text-decoration: none;
        }

        .logo span {
            color: #a47aff;
        }

        .top-links {
            display: flex;
            gap: 20px;
            align-items: center;
        }

        .top-links a {
            color: #c9c5d8;
            text-decoration: none;
            font-size: 14px;
        }

        .top-links a:hover {
            color: #a47aff;
        }

        .welcome {
            background: linear-gradient(120deg, #30204f, #17172a);
            padding: 45px;
            border-radius: 20px;
            margin-bottom: 35px;
        }

        .welcome h1 {
            font-size: 36px;
            margin-bottom: 12px;
        }

        .welcome p {
            color: #c7bddb;
            font-size: 16px;
        }

        .explore-btn {
            display: inline-block;
            margin-top: 20px;
            background: #9b6dff;
            color: white;
            padding: 13px 24px;
            border-radius: 9px;
            text-decoration: none;
            font-weight: 700;
        }

        .explore-btn:hover {
            background: #8050e8;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 45px;
        }

        .stat-card {
            background: #191927;
            padding: 25px;
            border-radius: 14px;
        }

        .stat-card h3 {
            color: #aaa;
            font-size: 14px;
            font-weight: 500;
        }

        .stat-card h2 {
            font-size: 32px;
            color: #b99aff;
        }

        .section-title {
            font-size: 24px;
            margin-bottom: 22px;
        }

        .songs-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 22px;
        }

        .song-card {
            background: #191927;
            padding: 15px;
            border-radius: 14px;
            transition: transform 0.2s;
        }

        .song-card:hover {
            transform: translateY(-5px);
        }

        .song-cover {
            width: 100%;
            height: 170px;
            object-fit: cover;
            border-radius: 10px;
            background: #29293b;
        }

        .song-card h3 {
            font-size: 16px;
            margin: 13px 0 5px;
        }

        .song-card p {
            color: #aaa;
            font-size: 13px;
            margin: 0;
        }

        .empty-state {
            background: #191927;
            padding: 35px;
            border-radius: 14px;
            color: #aaa;
            text-align: center;
        }

        .quick-links {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 45px;
        }

        .quick-card {
            background: #191927;
            padding: 25px;
            border-radius: 14px;
            text-decoration: none;
            color: white;
        }

        .quick-card:hover {
            background: #25253a;
        }

        .quick-card h3 {
            color: #b99aff;
            margin-bottom: 8px;
        }

        .quick-card p {
            color: #aaa;
            font-size: 13px;
        }

        .footer {
            text-align: center;
            padding: 35px;
            color: #777;
            font-size: 13px;
        }

        @media(max-width: 600px) {

            .dashboard {
                padding: 20px 15px;
            }

            .welcome {
                padding: 28px;
            }

            .welcome h1 {
                font-size: 27px;
            }

            .stats {
                grid-template-columns: 1fr;
            }

        }

    </style>

</head>

<body>

<div class="dashboard">

    <!-- TOP NAVIGATION -->

    <header class="topbar">

        <a href="../index.php" class="logo">
            VELORA<span>.</span>
        </a>

        <nav class="top-links">

            <a href="../index.php">Home</a>

            <a href="../songs.php">Explore Music</a>

            <a href="my_playlists.php">My Playlists</a>

            <a href="../logout.php">Logout</a>

        </nav>

    </header>


    <!-- WELCOME SECTION -->

    <section class="welcome">

        <h1>Welcome back, <?= $username ?>! 🎧</h1>

        <p>
            Your music journey starts here.
            Discover new sounds, explore artists and enjoy every beat.
        </p>

        <a href="../songs.php" class="explore-btn">
            Explore Music →
        </a>

    </section>


    <!-- STATISTICS -->

    <section class="stats">

        <div class="stat-card">

            <h3>Available Songs</h3>

            <h2><?= (int)$totalSongs ?></h2>

        </div>


        <div class="stat-card">

            <h3>Registered Artists</h3>

            <h2><?= (int)$totalArtists ?></h2>

        </div>

    </section>


    <!-- RECENTLY ADDED SONGS -->

    <section>

        <h2 class="section-title">
            Recently Added 🎵
        </h2>

        <?php if (count($recentSongs) > 0): ?>

            <div class="songs-grid">

                <?php foreach ($recentSongs as $song): ?>

                    <div class="song-card">

                        <?php if (!empty($song['cover_image'])): ?>

                            <img
                                src="../<?= htmlspecialchars($song['cover_image']) ?>"
                                class="song-cover"
                                alt="Album cover"
                            >

                        <?php else: ?>

                            <div class="song-cover"></div>

                        <?php endif; ?>


                        <h3>
                            <?= htmlspecialchars($song['title']) ?>
                        </h3>

                        <p>
                            <?= htmlspecialchars($song['artist_name']) ?>
                        </p>

                        <p style="margin-top: 7px;">
                            <?= htmlspecialchars($song['album'] ?: 'Single') ?>
                        </p>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="empty-state">

                <h3>No songs available yet.</h3>

                <p>Check back later for new music!</p>

            </div>

        <?php endif; ?>

    </section>


    <!-- QUICK LINKS -->

    <section class="quick-links">

        <a href="../songs.php" class="quick-card">

            <h3>🎵 Explore Music</h3>

            <p>Discover music uploaded by VELORA artists.</p>

        </a>


        <a href="../artists.php" class="quick-card">

            <h3>🎤 Discover Artists</h3>

            <p>Explore artists and their music.</p>

        </a>


        <a href="my_playlists.php" class="quick-card">

            <h3>💜 My Playlists</h3>

            <p>Organize your favourite songs.</p>

        </a>


        <a href="create_playlist.php" class="quick-card">

            <h3>＋ Create Playlist</h3>

            <p>Create a playlist for every mood.</p>

        </a>

    </section>


    <!-- FOOTER -->

    <footer class="footer">

        © <?= date('Y') ?> VELORA. Discover your sound.

    </footer>

</div>

</body>

</html>