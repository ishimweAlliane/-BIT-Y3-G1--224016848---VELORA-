<?php
require_once __DIR__ . '/config/database.php';

// FORMAT SONG DURATION
function formatDuration($seconds) {
    $minutes = floor($seconds / 60);
    $remainingSeconds = $seconds % 60;

    return $minutes . ":" .
        str_pad($remainingSeconds, 2, "0", STR_PAD_LEFT);
}

// INITIALIZE ARRAYS
$featuredSongs = [];
$popularArtists = [];
$recentSongs = [];

try {

    // FEATURED MUSIC: FOUR LATEST SONGS
    $featuredStmt = $pdo->prepare("
        SELECT
            songs.song_id,
            songs.title,
            songs.album,
            songs.cover_image,
            songs.file_path,
            artists.name AS artist_name
        FROM songs
        INNER JOIN artists
            ON songs.artist_id = artists.artist_id
        ORDER BY songs.uploaded_at DESC
        LIMIT 4
    ");

    $featuredStmt->execute();
    $featuredSongs = $featuredStmt->fetchAll();


    // POPULAR ARTISTS: RANKED BY NUMBER OF SONGS
    $artistStmt = $pdo->prepare("
        SELECT
            artists.artist_id,
            artists.name,
            artists.genre,
            COUNT(songs.song_id) AS song_count
        FROM artists
        INNER JOIN songs
            ON artists.artist_id = songs.artist_id
        GROUP BY
            artists.artist_id,
            artists.name,
            artists.genre
        ORDER BY song_count DESC, artists.name ASC
        LIMIT 4
    ");

    $artistStmt->execute();
    $popularArtists = $artistStmt->fetchAll();


    // RECENTLY ADDED: THREE LATEST SONGS
    $recentStmt = $pdo->prepare("
        SELECT
            songs.song_id,
            songs.title,
            songs.duration_sec,
            songs.cover_image,
            artists.name AS artist_name,
            artists.genre
        FROM songs
        INNER JOIN artists
            ON songs.artist_id = artists.artist_id
        ORDER BY songs.uploaded_at DESC
        LIMIT 3
    ");

    $recentStmt->execute();
    $recentSongs = $recentStmt->fetchAll();

} catch (PDOException $e) {

    error_log($e->getMessage());

    $databaseError = true;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>VELORA | Where Music Becomes an Experience</title>

    <link rel="stylesheet" href="assets/css/style.css">

    <script src="assets/js/script.js" defer></script>

    <style>

        /* DYNAMIC HOMEPAGE CONTENT */

        .dynamic-cover {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: inherit;
        }

        .artist-card {
            text-decoration: none;
            color: inherit;
        }

        .artist-card h3 {
            margin-top: 12px;
        }

        .artist-card p {
            color: #aaa8bd;
        }

        .empty-home {
            color: #aaa8bd;
            padding: 25px;
            background: #1b1b2b;
            border-radius: 12px;
            text-align: center;
            grid-column: 1 / -1;
        }

        .recent-cover {
            width: 55px;
            height: 55px;
            object-fit: cover;
            border-radius: 9px;
        }

        .recent-item {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .recent-item .track-info {
            flex: 1;
            min-width: 0;
        }

        .recent-item .track-info h4 {
            margin-bottom: 5px;
        }

        .recent-item .track-info p {
            margin: 0;
        }

        @media (max-width: 600px) {

            .recent-item {
                flex-wrap: wrap;
            }

        }

    </style>

</head>

<body>

<div class="app-container">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <div class="logo">
            <span>♫</span> VELORA
        </div>

        <div class="nav-section">

            <h3>MENU</h3>

            <a href="index.php" class="nav-link active">
                <span>⌂</span> Home
            </a>

            <a href="songs.php" class="nav-link">
                <span>♫</span> Explore Music
            </a>

            <a href="artists.php" class="nav-link">
                <span>♙</span> Artists
            </a>

            <a href="playlists.php" class="nav-link">
                <span>▤</span> Playlists
            </a>

        </div>

        <div class="nav-section library">

            <h3>YOUR LIBRARY</h3>

            <a href="user/favourites.php" class="nav-link">
                <span>♥</span> Favourite Songs
            </a>

            <a href="user/create_playlist.php" class="nav-link">
                <span>＋</span> Create Playlist
            </a>

        </div>

        <div class="sidebar-bottom">

            <p>Music for every moment.</p>
            <span>© 2026 VELORA</span>

        </div>

    </aside>


    <!-- MAIN CONTENT -->
    <main class="main-content">

        <!-- TOP BAR -->
        <header class="topbar">

            <form action="songs.php" method="GET" class="search-box">

                <button
                    type="submit"
                    aria-label="Search music"
                    style="background:transparent;border:none;color:inherit;cursor:pointer;font:inherit;padding:0;"
                >
                    ⌕
                </button>

                <input
                    type="text"
                    name="search"
                    placeholder="Search songs, artists, albums..."
                >

            </form>

            <div class="user-actions">

                <a href="login.php" class="login-btn">Log in</a>

                <a href="register.php" class="signup-btn">Sign up</a>

            </div>

        </header>


        <!-- WELCOME SECTION -->
        <section class="welcome-section">

            <div>

                <p class="eyebrow">YOUR MUSIC. YOUR WORLD.</p>

                <h1>
                    Feel every beat.<br>
                    <span>Discover your sound.</span>
                </h1>

                <p class="welcome-text">
                    Explore new music, discover incredible artists
                    and create playlists that match your mood.
                </p>

                <a href="songs.php" class="primary-btn">
                    Explore Music →
                </a>

            </div>

        </section>


        <!-- FEATURED MUSIC -->
        <section class="content-section">

            <div class="section-heading">

                <div>

                    <p class="eyebrow">HANDPICKED FOR YOU</p>

                    <h2>Featured Music</h2>

                </div>

                <a href="songs.php" class="view-all">
                    View all →
                </a>

            </div>


            <div class="music-grid">

                <?php if (!empty($featuredSongs)): ?>

                    <?php foreach ($featuredSongs as $index => $song): ?>

                        <div class="music-card">

                            <div class="album-art art-one">

                                <?php if (!empty($song['cover_image'])): ?>

                                    <img
                                        src="<?= htmlspecialchars($song['cover_image']) ?>"
                                        alt="Album cover"
                                        class="dynamic-cover"
                                    >

                                <?php else: ?>

                                    <span>
                                        <?= str_pad($index + 1, 2, "0", STR_PAD_LEFT) ?>
                                    </span>

                                <?php endif; ?>

                               <button
                          type="button"
                             class="card-play"
                         data-title="<?= htmlspecialchars($song['title']) ?>"
                         data-artist="<?= htmlspecialchars($song['artist_name']) ?>"
                         data-file="<?= htmlspecialchars($song['file_path']) ?>"
>
    ▶
</button>

                            </div>

                            <h3>
                                <?= htmlspecialchars($song['title']) ?>
                            </h3>

                            <p>
                                <?= htmlspecialchars($song['artist_name']) ?>
                            </p>

                        </div>

                    <?php endforeach; ?>

                <?php else: ?>

                    <div class="empty-home">
                        No music uploaded yet. Check back soon!
                    </div>

                <?php endif; ?>

            </div>

        </section>


        <!-- POPULAR ARTISTS -->
        <section class="content-section">

            <div class="section-heading">

                <div>

                    <p class="eyebrow">MEET THE CREATORS</p>

                    <h2>Popular Artists</h2>

                </div>

                <a href="artists.php" class="view-all">
                    View all →
                </a>

            </div>


            <div class="artist-grid">

                <?php if (!empty($popularArtists)): ?>

                    <?php foreach ($popularArtists as $index => $artist): ?>

                        <a
                            href="artists.php"
                            class="artist-card"
                        >

                            <div class="artist-avatar avatar-one">

                                <?= htmlspecialchars(
                                    strtoupper(substr($artist['name'], 0, 1))
                                ) ?>

                            </div>

                            <h3>
                                <?= htmlspecialchars($artist['name']) ?>
                            </h3>

                            <p>
                                <?= htmlspecialchars($artist['genre'] ?? 'Music Artist') ?>
                            </p>

                            <small>
                                <?= (int)$artist['song_count'] ?>
                                uploaded song(s)
                            </small>

                        </a>

                    <?php endforeach; ?>

                <?php else: ?>

                    <div class="empty-home">
                        No artists have uploaded songs yet.
                    </div>

                <?php endif; ?>

            </div>

        </section>


        <!-- RECENTLY ADDED -->
        <section class="content-section recent-section">

            <div class="section-heading">

                <div>

                    <p class="eyebrow">FRESH SOUNDS</p>

                    <h2>Recently Added</h2>

                </div>

                <a href="songs.php" class="view-all">
                    View all →
                </a>

            </div>


            <div class="recent-list">

                <?php if (!empty($recentSongs)): ?>

                    <?php foreach ($recentSongs as $index => $song): ?>

                        <a
    href="song.php?id=<?= (int)$song['song_id'] ?>"
    class="recent-item"
      >

                            <?php if (!empty($song['cover_image'])): ?>

                                <img
                                    src="<?= htmlspecialchars($song['cover_image']) ?>"
                                    alt="Album cover"
                                    class="recent-cover"
                                >

                            <?php else: ?>

                                <div class="small-art art-one">
                                    <?= str_pad($index + 1, 2, "0", STR_PAD_LEFT) ?>
                                </div>

                            <?php endif; ?>


                            <div class="track-info">

                                <h4>
                                    <?= htmlspecialchars($song['title']) ?>
                                </h4>

                                <p>
                                    <?= htmlspecialchars($song['artist_name']) ?>
                                </p>

                            </div>


                            <span>
                                <?= htmlspecialchars($song['genre'] ?? 'Music') ?>
                            </span>


                            <span>
                                <?= formatDuration((int)$song['duration_sec']) ?>
                            </span>

                        </div>

                    <?php endforeach; ?>

                <?php else: ?>

                    <div class="empty-home">
                        Recently uploaded songs will appear here.
                    </div>

                <?php endif; ?>

            </div>

        </section>

    </main>

</div>


<!-- MUSIC PLAYER -->
<footer class="music-player">

    <div class="now-playing">

        <div class="player-art art-one"></div>

        <div>
            <h4 id="player-title">Choose a song</h4>
            <p id="player-artist">VELORA Music</p>
        </div>

    </div>


    <div class="player-controls">

         <button type="button" id="previous-btn">|◀</button>

        <button type="button" id="play-btn" class="main-play">▶</button>

        <button type="button" id="next-btn">▶|</button>

        <div class="progress-area">

            <span id="current-time">0:00</span>

            <div class="progress-bar">
                <div class="progress-fill"></div>
            </div>

            <span id="total-duration">0:00</span>

        </div>

    </div>


    <div class="volume-control">

        <span>♫</span>

        <input
            type="range"
            min="0"
            max="100"
            value="70"
        >

    </div>

</footer>

</body>
</html>