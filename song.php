<?php
session_start();

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/controllers/SongController.php';

$songController = new SongController($pdo);

// GET SONG ID
$songId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$songId || $songId < 1) {
    header("Location: songs.php");
    exit;
}


// FETCH SELECTED SONG USING CONTROLLER
$song = $songController->show($songId);

if (!$song) {
    http_response_code(404);
    die("Song not found.");
}

// FETCH MORE SONGS USING CONTROLLER
$moreSongs = $songController->moreSongsByArtist(
    $song['artist_id'],
    $songId
);
// FORMAT DURATION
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

    <title>
        <?= htmlspecialchars($song['title']) ?> | VELORA
    </title>

    <link rel="stylesheet" href="assets/css/style.css">

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">


    <style>

        body {
            margin: 0;
            background: #10101c;
            color: white;
            font-family: 'DM Sans', sans-serif;
        }

        .song-page {
            max-width: 1100px;
            margin: auto;
            padding: 45px 30px;
        }

        .back-link {
            display: inline-block;
            color: #c4b5fd;
            text-decoration: none;
            margin-bottom: 30px;
        }

        .song-hero {
            display: flex;
            align-items: center;
            gap: 35px;
            padding: 35px;
            border-radius: 18px;
            background: linear-gradient(135deg, #35265d, #17172a);
        }

        .hero-cover {
            width: 260px;
            height: 260px;
            object-fit: cover;
            border-radius: 12px;
            background: #292940;
            box-shadow: 0 15px 40px rgba(0,0,0,0.35);
        }

        .hero-info {
            flex: 1;
            min-width: 0;
        }

        .hero-info .label {
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        .hero-info h1 {
            font-size: 42px;
            margin: 15px 0;
            overflow-wrap: anywhere;
        }

        .hero-info p {
            color: #d1c9e7;
            margin: 8px 0;
        }


        /* MUSIC PLAYER */

        .music-controls {
            margin-top: 30px;
            padding: 22px;
            background: rgba(16, 16, 28, 0.65);
            border-radius: 15px;
        }

        .play-controls {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 22px;
            margin-bottom: 25px;
        }

        .control-button {
            border: none;
            background: transparent;
            color: white;
            font-size: 22px;
            cursor: pointer;
        }

        .main-play {
            width: 58px;
            height: 58px;
            border: none;
            border-radius: 50%;
            background: #a78bfa;
            color: white;
            font-size: 23px;
            cursor: pointer;
            transition: 0.3s;
        }

        .main-play:hover {
            transform: scale(1.08);
            background: #8b5cf6;
        }

        .progress-container {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .time-display {
            color: #d1c9e7;
            font-size: 12px;
            min-width: 38px;
            text-align: center;
        }

        .progress-bar {
            flex: 1;
            height: 6px;
            background: #454255;
            border-radius: 10px;
            cursor: pointer;
            overflow: hidden;
        }

        .progress-fill {
            width: 0%;
            height: 100%;
            background: #a78bfa;
            border-radius: 10px;
        }

        .volume-container {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 12px;
            margin-top: 20px;
        }

        .volume-container span {
            color: #c4b5fd;
        }

        .volume-container input {
            width: 110px;
            accent-color: #a78bfa;
            cursor: pointer;
        }

        .player-status {
            text-align: center;
            color: #aaa8bd;
            font-size: 12px;
            margin-top: 15px;
        }


        /* TRACK SECTION */

        .track-section {
            margin-top: 45px;
        }

        .track-section h2 {
            font-size: 24px;
            margin-bottom: 20px;
        }

        .track-row {
            display: flex;
            align-items: center;
            gap: 18px;
            padding: 15px;
            background: #1b1b2b;
            border-radius: 12px;
        }

        .track-row img {
            width: 65px;
            height: 65px;
            object-fit: cover;
            border-radius: 8px;
        }

        .track-details {
            flex: 1;
        }

        .track-details h3 {
            margin: 0 0 6px;
            font-size: 16px;
        }

        .track-details p {
            color: #aaa8bd;
            margin: 0;
            font-size: 13px;
        }

        .track-duration {
            color: #c4b5fd;
            font-size: 14px;
        }


        /* MORE SONGS */

        .more-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: 20px;
        }

        .more-card {
            padding: 15px;
            background: #1b1b2b;
            border-radius: 12px;
            color: white;
            text-decoration: none;
            transition: 0.3s;
        }

        .more-card:hover {
            background: #292940;
            transform: translateY(-4px);
        }

        .more-card img {
            width: 100%;
            aspect-ratio: 1;
            object-fit: cover;
            border-radius: 9px;
        }

        .more-card h3 {
            font-size: 15px;
            margin-bottom: 5px;
        }

        .more-card p {
            font-size: 13px;
            color: #aaa8bd;
        }

        .empty-cover {
            width: 100%;
            aspect-ratio: 1;
            background: #302447;
            border-radius: 9px;
        }


        /* RESPONSIVE */

        @media (max-width: 650px) {

            .song-hero {
                flex-direction: column;
                align-items: flex-start;
                padding: 22px;
            }

            .hero-cover {
                width: 100%;
                height: auto;
                aspect-ratio: 1;
            }

            .hero-info h1 {
                font-size: 34px;
            }

            .song-page {
                padding: 25px 18px;
            }

            .music-controls {
                padding: 15px;
            }

        }

    </style>

</head>


<body>

<div class="song-page">

    <a href="songs.php" class="back-link">
        ← Back to Explore Music
    </a>


    <!-- SONG HEADER -->

    <section class="song-hero">

        <?php if (!empty($song['cover_image'])): ?>

            <img
                src="<?= htmlspecialchars($song['cover_image']) ?>"
                alt="Album cover"
                class="hero-cover"
            >

        <?php else: ?>

            <div class="hero-cover"></div>

        <?php endif; ?>


        <div class="hero-info">

            <span class="label">VELORA SONG</span>

            <h1>
                <?= htmlspecialchars($song['title']) ?>
            </h1>

            <p>
                <?= htmlspecialchars($song['artist_name']) ?>
            </p>

            <p>
                <?= htmlspecialchars($song['album'] ?? 'Single') ?>
            </p>

            <p>
                <?= htmlspecialchars($song['genre'] ?? '') ?>
            </p>


            <!-- MUSIC CONTROLS -->

            <div class="music-controls">

              <div class="play-controls">

    <button
        type="button"
        class="control-button"
        id="previous-song"
        aria-label="Previous song"
    >
        |◀
    </button>

    <button
        type="button"
        class="main-play"
        id="song-play"
        aria-label="Play song"
    >
        ▶
    </button>

    <button
        type="button"
        class="control-button"
        id="next-song"
        aria-label="Next song"
    >
        ▶|
    </button>

</div>


                <!-- PROGRESS BAR -->

                <div class="progress-container">

                    <span class="time-display" id="current-time">
                        0:00
                    </span>

                    <div class="progress-bar" id="progress-bar">

                        <div
                            class="progress-fill"
                            id="progress-fill"
                        ></div>

                    </div>

                    <span class="time-display" id="total-time">
                        0:00
                    </span>

                </div>


                <!-- VOLUME -->

                <div class="volume-container">

                    <span>♫</span>

                    <input
                        type="range"
                        id="volume-slider"
                        min="0"
                        max="100"
                        value="70"
                    >

                </div>


                <p class="player-status" id="player-status">
                    Ready to play
                </p>

            </div>

        </div>

    </section>


    <!-- TRACK LIST -->

    <section class="track-section">

        <h2>Song</h2>

        <div class="track-row">

            <?php if (!empty($song['cover_image'])): ?>

                <img
                    src="<?= htmlspecialchars($song['cover_image']) ?>"
                    alt="Song cover"
                >

            <?php endif; ?>


            <div class="track-details">

                <h3>
                    <?= htmlspecialchars($song['title']) ?>
                </h3>

                <p>
                    <?= htmlspecialchars($song['artist_name']) ?>
                </p>

            </div>


            <span class="track-duration">

                <?= formatDuration((int)$song['duration_sec']) ?>

            </span>

        </div>

    </section>


    <!-- MORE BY ARTIST -->

    <?php if (count($moreSongs) > 0): ?>

        <section class="track-section">

            <h2>
                More by <?= htmlspecialchars($song['artist_name']) ?>
            </h2>

            <div class="more-grid">

                <?php foreach ($moreSongs as $more): ?>

                    <a
                        href="song.php?id=<?= (int)$more['song_id'] ?>"
                        class="more-card"
                    >

                        <?php if (!empty($more['cover_image'])): ?>

                            <img
                                src="<?= htmlspecialchars($more['cover_image']) ?>"
                                alt="Album cover"
                            >

                        <?php else: ?>

                            <div class="empty-cover"></div>

                        <?php endif; ?>


                        <h3>
                            <?= htmlspecialchars($more['title']) ?>
                        </h3>

                        <p>
                            <?= formatDuration((int)$more['duration_sec']) ?>
                        </p>

                    </a>

                <?php endforeach; ?>

            </div>

        </section>

    <?php endif; ?>

</div>


<!-- AUDIO FILE -->

<audio id="song-audio" preload="metadata">

    <source
        src="<?= htmlspecialchars($song['file_path']) ?>"
    >

</audio>


<!-- JAVASCRIPT -->

<script>

const audio = document.getElementById("song-audio");

const playButton = document.getElementById("song-play");

const progressBar = document.getElementById("progress-bar");

const progressFill = document.getElementById("progress-fill");

const currentTimeDisplay = document.getElementById("current-time");

const totalTimeDisplay = document.getElementById("total-time");

const volumeSlider = document.getElementById("volume-slider");

const playerStatus = document.getElementById("player-status");
// PREVIOUS SONG
document.getElementById("previous-song").addEventListener("click", function () {

    window.location.href = "song.php?id=<?= (int)$songId - 1 ?>";

});


// NEXT SONG
document.getElementById("next-song").addEventListener("click", function () {

    window.location.href = "song.php?id=<?= (int)$songId + 1 ?>";

});

// FORMAT TIME
function formatTime(seconds) {

    if (!Number.isFinite(seconds)) {
        return "0:00";
    }

    const minutes = Math.floor(seconds / 60);

    const remainingSeconds = Math.floor(seconds % 60);

    return minutes + ":" +
        String(remainingSeconds).padStart(2, "0");

}


// PLAY AND PAUSE
playButton.addEventListener("click", function () {

    if (audio.paused) {

        audio.play()
            .then(() => {

                playButton.textContent = "Ⅱ";

                playerStatus.textContent = "Now playing";

            })
            .catch(() => {

                playerStatus.textContent = "Unable to play this song.";

            });

    } else {

        audio.pause();

        playButton.textContent = "▶";

        playerStatus.textContent = "Paused";

    }

});


// UPDATE TOTAL DURATION
audio.addEventListener("loadedmetadata", function () {

    totalTimeDisplay.textContent = formatTime(audio.duration);

});


// UPDATE CURRENT TIME AND PROGRESS BAR
audio.addEventListener("timeupdate", function () {

    if (!Number.isFinite(audio.duration) || audio.duration <= 0) {
        return;
    }

    const progress = (audio.currentTime / audio.duration) * 100;

    progressFill.style.width = progress + "%";

    currentTimeDisplay.textContent = formatTime(audio.currentTime);

    totalTimeDisplay.textContent = formatTime(audio.duration);

});


// CLICK PROGRESS BAR TO SKIP
progressBar.addEventListener("click", function (event) {

    if (!Number.isFinite(audio.duration) || audio.duration <= 0) {
        return;
    }

    const rect = progressBar.getBoundingClientRect();

    const clickPosition = event.clientX - rect.left;

    const percentage = clickPosition / rect.width;

    audio.currentTime = percentage * audio.duration;

});


// VOLUME CONTROL
audio.volume = 0.7;

volumeSlider.addEventListener("input", function () {

    audio.volume = this.value / 100;

});


// WHEN SONG STARTS
audio.addEventListener("play", function () {

    playButton.textContent = "Ⅱ";

    playerStatus.textContent = "Now playing";

});


// WHEN SONG PAUSES
audio.addEventListener("pause", function () {

    playButton.textContent = "▶";

});


// WHEN SONG ENDS

audio.addEventListener("ended", function () {

    playButton.textContent = "▶";

    progressFill.style.width = "0%";

    currentTimeDisplay.textContent = "0:00";

    if (nextSongId !== null) {

        playerStatus.textContent = "Playing next song...";

        window.location.href = "song.php?id=" + nextSongId;

    } else {

        audio.currentTime = 0;

        playerStatus.textContent = "You've reached the end of VELORA's music collection.";

    }

});


// AUDIO ERROR
audio.addEventListener("error", function () {

    playerStatus.textContent = "Unable to load this audio file.";

});


// AUTOPLAY ATTEMPT
window.addEventListener("load", function () {

    audio.play()
        .then(() => {

            playButton.textContent = "Ⅱ";

            playerStatus.textContent = "Now playing";

        })
        .catch(() => {

            playerStatus.textContent = "Press play to listen";

        });

});

</script>

</body>
</html>


