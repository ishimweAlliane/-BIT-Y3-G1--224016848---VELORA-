<?php
session_start();


require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/controllers/SongController.php';

$songController = new SongController($pdo);

$userId = $_SESSION['user_id'] ?? null;
$isListener = isset($userId) && ($_SESSION['role'] ?? '') === 'listener';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';
$messageType = 'success';

// SEARCH INPUT
$search = trim($_GET['search'] ?? '');


// ==========================================
// HANDLE ADD TO FAVOURITES
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_favorite'])) {

    if (!$isListener) {
        header("Location: login.php");
        exit;
    }

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die("Invalid request. Please refresh the page and try again.");
    }

    $songId = filter_var($_POST['song_id'] ?? null, FILTER_VALIDATE_INT);

    if (!$songId || $songId < 1) {

        $_SESSION['favorite_message'] = [
            'type' => 'error',
            'text' => 'Invalid song selected.'
        ];

    } else {

        try {

            $checkSong = $pdo->prepare("
                SELECT song_id
                FROM songs
                WHERE song_id = :song_id
            ");

            $checkSong->execute([
                'song_id' => $songId
            ]);

            if (!$checkSong->fetch()) {

                $_SESSION['favorite_message'] = [
                    'type' => 'error',
                    'text' => 'Song not found.'
                ];

            } else {

                $checkFavorite = $pdo->prepare("
                    SELECT song_id
                    FROM favorites
                    WHERE user_id = :user_id
                    AND song_id = :song_id
                ");

                $checkFavorite->execute([
                    'user_id' => $userId,
                    'song_id' => $songId
                ]);

                if ($checkFavorite->fetch()) {

                    $_SESSION['favorite_message'] = [
                        'type' => 'info',
                        'text' => 'This song is already in your favourites.'
                    ];

                } else {

                    $insertFavorite = $pdo->prepare("
                        INSERT INTO favorites (user_id, song_id)
                        VALUES (:user_id, :song_id)
                    ");

                    $insertFavorite->execute([
                        'user_id' => $userId,
                        'song_id' => $songId
                    ]);

                    $_SESSION['favorite_message'] = [
                        'type' => 'success',
                        'text' => 'Song added to your favourites!'
                    ];

                }
            }

        } catch (PDOException $e) {

            error_log($e->getMessage());

            $_SESSION['favorite_message'] = [
                'type' => 'error',
                'text' => 'Unable to add this song right now.'
            ];

        }
    }

    // PRESERVE SEARCH AFTER ADDING FAVOURITE
    $redirect = 'songs.php';

    if ($search !== '') {
        $redirect .= '?search=' . urlencode($search);
    }

    header("Location: " . $redirect);
    exit;
}


// ==========================================
// DISPLAY NOTIFICATIONS
// ==========================================

if (isset($_SESSION['favorite_message'])) {

    $message = $_SESSION['favorite_message']['text'];
    $messageType = $_SESSION['favorite_message']['type'];

    unset($_SESSION['favorite_message']);
}


// ==========================================
// FETCH SONGS USING CONTROLLER
// ==========================================

try {

    $songs = $songController->index($search);

    // GET LISTENER'S FAVOURITES
    $favoriteIds = [];

    if ($isListener) {
        $favoriteIds = $songController->favorites($userId);
    }

} catch (PDOException $e) {

    error_log($e->getMessage());

    $songs = [];
    $favoriteIds = [];

    $error = "Unable to load songs right now.";

}
// ==========================================
// FORMAT SONG DURATION
// ==========================================

function formatDuration($seconds) {

    $minutes = floor($seconds / 60);
    $remainingSeconds = $seconds % 60;

    return $minutes . ":" .
        str_pad($remainingSeconds, 2, "0", STR_PAD_LEFT);

}

?>


<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Explore Music | VELORA</title>

    <link rel="stylesheet" href="assets/css/style.css">

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">


    <style>

        body {
            font-family: 'DM Sans', sans-serif;
            background: #10101c;
            color: #ffffff;
            margin: 0;
        }

        .songs-container {
            max-width: 1200px;
            margin: auto;
            padding: 50px 30px;
        }

        .page-heading {
            margin-bottom: 30px;
        }

        .page-heading h1 {
            font-size: 36px;
            margin-bottom: 10px;
        }

        .page-heading p {
            color: #aaa8bd;
        }


        /* SEARCH BAR */

        .search-form {
            display: flex;
            gap: 12px;
            margin-bottom: 35px;
            max-width: 650px;
            position: relative;
            z-index: 2;
        }

        .search-form input {
            flex: 1;
            min-width: 0;
            padding: 15px 18px;
            border: 1px solid #38334e;
            border-radius: 10px;
            background: #1b1b2b;
            color: white;
            font-size: 15px;
            outline: none;
        }

        .search-form input:focus {
            border-color: #a78bfa;
        }

        .search-form button {
            padding: 14px 22px;
            border: none;
            border-radius: 10px;
            background: #8b5cf6;
            color: white;
            font-weight: 700;
            cursor: pointer;
            transition: 0.3s;
            position: relative;
            z-index: 3;
        }

        .search-form button:hover {
            background: #7c3aed;
        }

        .clear-search {
            align-self: center;
            color: #c4b5fd;
            text-decoration: none;
            font-size: 14px;
        }

        .search-results {
            color: #aaa8bd;
            margin-bottom: 22px;
            font-size: 14px;
        }


        /* SONG GRID */

        .songs-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 25px;
        }

        .song-card {
            background: #1b1b2b;
            padding: 15px;
            border-radius: 15px;
            transition: 0.3s;
        }

        .song-card:hover {
            transform: translateY(-5px);
            background: #25253a;
        }

        .song-cover-link {
            display: block;
            cursor: pointer;
        }

        .song-cover {
            width: 100%;
            height: 190px;
            object-fit: cover;
            border-radius: 10px;
            background: #292940;
            display: block;
        }

        .song-info h3 {
            margin: 15px 0 5px;
            font-size: 18px;
        }

        .song-title-link {
            color: white;
            text-decoration: none;
            transition: 0.3s;
        }

        .song-title-link:hover {
            color: #c4b5fd;
        }

        .song-info p {
            color: #aaa8bd;
            margin: 5px 0;
            font-size: 14px;
        }

        .song-duration {
            color: #a78bfa;
            font-size: 13px;
        }


        /* FAVOURITES */

        .favorite-form {
            margin-top: 15px;
        }

        .favorite-btn {
            width: 100%;
            padding: 11px;
            border: 1px solid #a78bfa;
            border-radius: 9px;
            background: transparent;
            color: #c4b5fd;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
        }

        .favorite-btn:hover {
            background: #a78bfa;
            color: white;
        }

        .favorite-btn.added {
            background: #302447;
            color: #d8b4fe;
            border-color: #a78bfa;
            cursor: default;
        }

        .login-favorite {
            display: block;
            text-align: center;
            margin-top: 15px;
            padding: 11px;
            border: 1px solid #a78bfa;
            border-radius: 9px;
            color: #c4b5fd;
            text-decoration: none;
            font-size: 14px;
        }

        .login-favorite:hover {
            background: #302447;
        }


        /* NOTIFICATIONS */

        .notice {
            padding: 14px 18px;
            border-radius: 10px;
            margin-bottom: 25px;
            font-size: 14px;
        }

        .notice.success {
            background: #183b2d;
            color: #86efac;
        }

        .notice.info {
            background: #302447;
            color: #d8b4fe;
        }

        .notice.error {
            background: #451f2b;
            color: #fca5a5;
        }


        /* EMPTY STATE */

        .empty-state {
            background: #1b1b2b;
            padding: 50px 20px;
            border-radius: 15px;
            text-align: center;
            color: #aaa8bd;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 30px;
            color: #a78bfa;
            text-decoration: none;
        }


        /* RESPONSIVE DESIGN */

        @media (max-width: 600px) {

            .songs-container {
                padding: 30px 18px;
            }

            .page-heading h1 {
                font-size: 28px;
            }

            .search-form {
                flex-wrap: wrap;
            }

            .search-form input {
                flex-basis: 100%;
            }

            .search-form button {
                flex: 1;
            }

        }

    </style>

</head>


<body>

<div class="songs-container">

    <a href="index.php" class="back-link">
        ← Back to VELORA
    </a>


    <!-- PAGE HEADING -->

    <div class="page-heading">

        <h1>Explore Music 🎵</h1>

        <p>
            Discover your next favourite song.
            Music for every moment.
        </p>

    </div>


    <!-- NOTIFICATIONS -->

    <?php if ($message): ?>

        <div class="notice <?= htmlspecialchars($messageType) ?>">

            <?= htmlspecialchars($message) ?>

        </div>

    <?php endif; ?>


    <!-- SEARCH FORM -->

    <form method="GET" action="songs.php" class="search-form">

        <input
            type="text"
            name="search"
            placeholder="Search songs or artists..."
            value="<?= htmlspecialchars($search) ?>"
            aria-label="Search songs or artists"
        >

        <button type="submit">
            🔍 Search
        </button>

        <?php if ($search !== ''): ?>

            <a href="songs.php" class="clear-search">
                Clear
            </a>

        <?php endif; ?>

    </form>


    <!-- SONG RESULTS -->

    <?php if (isset($error)): ?>

        <div class="empty-state">

            <?= htmlspecialchars($error) ?>

        </div>

    <?php else: ?>


        <?php if ($search !== ''): ?>

            <p class="search-results">

                <?= count($songs) ?> result(s) found for
                "<?= htmlspecialchars($search) ?>"

            </p>

        <?php endif; ?>


        <?php if (count($songs) > 0): ?>

            <div class="songs-grid">

                <?php foreach ($songs as $song): ?>

                    <div class="song-card">


                        <!-- CLICKABLE ALBUM COVER -->

                        <a
                            href="song.php?id=<?= (int)$song['song_id'] ?>"
                            class="song-cover-link"
                            aria-label="Open <?= htmlspecialchars($song['title']) ?>"
                        >

                            <?php if (!empty($song['cover_image'])): ?>

                                <img
                                    src="<?= htmlspecialchars($song['cover_image']) ?>"
                                    alt="<?= htmlspecialchars($song['title']) ?> album cover"
                                    class="song-cover"
                                >

                            <?php else: ?>

                                <div class="song-cover"></div>

                            <?php endif; ?>

                        </a>


                        <!-- SONG INFORMATION -->

                        <div class="song-info">

                            <h3>

                                <a
                                    href="song.php?id=<?= (int)$song['song_id'] ?>"
                                    class="song-title-link"
                                >

                                    <?= htmlspecialchars($song['title']) ?>

                                </a>

                            </h3>


                            <p>
                                <?= htmlspecialchars($song['artist_name']) ?>
                            </p>


                            <p>
                                <?= htmlspecialchars($song['album'] ?? 'Single') ?>
                            </p>


                            <span class="song-duration">

                                <?= formatDuration((int)$song['duration_sec']) ?>

                            </span>

                        </div>


                        <!-- FAVOURITES -->

                        <?php if ($isListener): ?>

                            <?php if (in_array((int)$song['song_id'], $favoriteIds, true)): ?>

                                <button class="favorite-btn added" disabled>

                                    ♥ Added to Favourites

                                </button>

                            <?php else: ?>

                                <form method="POST" class="favorite-form">

                                    <input
                                        type="hidden"
                                        name="song_id"
                                        value="<?= (int)$song['song_id'] ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
                                    >

                                    <button
                                        type="submit"
                                        name="add_favorite"
                                        class="favorite-btn"
                                    >

                                        ♡ Add to Favourites

                                    </button>

                                </form>

                            <?php endif; ?>


                        <?php elseif (!$userId): ?>

                            <a href="login.php" class="login-favorite">

                                ♡ Log in to Favourite

                            </a>

                        <?php endif; ?>


                    </div>

                <?php endforeach; ?>

            </div>


        <?php else: ?>

            <div class="empty-state">

                <h2>No songs found 🎧</h2>

                <p>

                    We couldn't find any songs matching
                    "<?= htmlspecialchars($search) ?>".

                </p>

                <p>
                    Try another song title or artist name.
                </p>

            </div>

        <?php endif; ?>


    <?php endif; ?>

</div>

</body>
</html>