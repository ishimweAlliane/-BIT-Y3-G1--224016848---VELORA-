// ==========================================
// VELORA MUSIC PLAYER
// ==========================================

// PLAYER ELEMENTS
const playButton = document.getElementById("play-btn");
const previousButton = document.getElementById("previous-btn");
const nextButton = document.getElementById("next-btn");

const playerTitle = document.getElementById("player-title");
const playerArtist = document.getElementById("player-artist");

const progressFill = document.querySelector(".progress-fill");
const progressArea = document.querySelector(".progress-bar");

const volumeSlider = document.querySelector(".volume-control input");

const currentTimeLabel = document.getElementById("current-time");
const totalDurationLabel = document.getElementById("total-duration");

const cardButtons = document.querySelectorAll(".card-play");


// PLAYER VARIABLES
let currentSongIndex = -1;
let isPlaying = false;


// CREATE AUDIO PLAYER
const audio = new Audio();

audio.preload = "metadata";


// ==========================================
// GET SONGS FROM FEATURED CARDS
// ==========================================

// ==========================================
// GET SONGS FROM JSON API USING FETCH
// ==========================================

let songs = [];

fetch("api/songs.php")
    .then(response => {

        if (!response.ok) {
            throw new Error("Unable to fetch songs");
        }

        return response.json();

    })
    .then(data => {

        if (data.success) {

            songs = data.songs.map(song => {

                return {
                    title: song.title,
                    artist: song.artist_name,
                    file: song.file_path || ""
                };

            });

        }

    })
    .catch(error => {

        console.error("Fetch error:", error);

    });


// ==========================================
// FORMAT TIME
// ==========================================

function formatTime(seconds) {

    if (!Number.isFinite(seconds)) {
        return "0:00";
    }

    const minutes = Math.floor(seconds / 60);

    const remainingSeconds = Math.floor(seconds % 60);

    return `${minutes}:${String(remainingSeconds).padStart(2, "0")}`;

}


// ==========================================
// RESET TIME DISPLAY
// ==========================================

function resetPlayerTime() {

    if (currentTimeLabel) {
        currentTimeLabel.textContent = "0:00";
    }

    if (totalDurationLabel) {
        totalDurationLabel.textContent = "0:00";
    }

    if (progressFill) {
        progressFill.style.width = "0%";
    }

}


// ==========================================
// SELECT AND PLAY A SONG
// ==========================================

function selectSong(index) {

    if (index < 0 || index >= songs.length) return;

    const song = songs[index];

    if (!song.file) {

        playerTitle.textContent = song.title;
        playerArtist.textContent = song.artist;

        alert("This featured song does not have an audio file connected yet.");

        return;

    }

    currentSongIndex = index;

    audio.src = song.file;

    playerTitle.textContent = song.title;
    playerArtist.textContent = song.artist;

    resetPlayerTime();

    audio.play()

        .then(() => {

            isPlaying = true;

            playButton.textContent = "Ⅱ";

        })

        .catch(() => {

            isPlaying = false;

            playButton.textContent = "▶";

            alert("Unable to play this song. Please check its audio file.");

        });

}


// ==========================================
// FEATURED SONG BUTTONS
// ==========================================

cardButtons.forEach((button, index) => {

    button.addEventListener("click", function (event) {

        event.preventDefault();

        selectSong(index);

    });

});


// ==========================================
// PLAY AND PAUSE
// ==========================================

playButton.addEventListener("click", function () {

    if (!audio.src) {

        if (songs.length > 0) {
            selectSong(0);
        }

        return;

    }

    if (audio.paused) {

        audio.play()

            .then(() => {

                isPlaying = true;

                playButton.textContent = "Ⅱ";

            })

            .catch(() => {

                playButton.textContent = "▶";

            });

    } else {

        audio.pause();

        isPlaying = false;

        playButton.textContent = "▶";

    }

});


// ==========================================
// NEXT SONG
// ==========================================

nextButton.addEventListener("click", function () {

    if (songs.length === 0) return;

    const nextIndex = currentSongIndex < 0
        ? 0
        : (currentSongIndex + 1) % songs.length;

    selectSong(nextIndex);

});


// ==========================================
// PREVIOUS SONG
// ==========================================

previousButton.addEventListener("click", function () {

    if (songs.length === 0) return;

    const previousIndex = currentSongIndex < 0
        ? 0
        : (currentSongIndex - 1 + songs.length) % songs.length;

    selectSong(previousIndex);

});


// ==========================================
// LOAD SONG DURATION
// ==========================================

audio.addEventListener("loadedmetadata", function () {

    if (totalDurationLabel) {

        totalDurationLabel.textContent = formatTime(audio.duration);

    }

});


// ==========================================
// UPDATE PLAYBACK TIME AND PROGRESS BAR
// ==========================================

audio.addEventListener("timeupdate", function () {

    if (!Number.isFinite(audio.duration)) return;

    // Calculate playback progress
    const progress = (audio.currentTime / audio.duration) * 100;

    // Update progress bar
    if (progressFill) {

        progressFill.style.width = progress + "%";

    }

    // Update current playback time
    if (currentTimeLabel) {

        currentTimeLabel.textContent = formatTime(audio.currentTime);

    }

    // Update total duration
    if (totalDurationLabel) {

        totalDurationLabel.textContent = formatTime(audio.duration);

    }

});


// ==========================================
// CLICK PROGRESS BAR TO SEEK
// ==========================================

if (progressArea) {

    progressArea.addEventListener("click", function (event) {

        if (!Number.isFinite(audio.duration)) return;

        const rect = this.getBoundingClientRect();

        const clickPosition = event.clientX - rect.left;

        const percentage = clickPosition / rect.width;

        audio.currentTime = percentage * audio.duration;

    });

}


// ==========================================
// VOLUME CONTROL
// ==========================================

if (volumeSlider) {

    audio.volume = volumeSlider.value / 100;

    volumeSlider.addEventListener("input", function () {

        audio.volume = this.value / 100;

    });

}


// ==========================================
// AUTOMATICALLY PLAY NEXT SONG
// ==========================================

audio.addEventListener("ended", function () {

    if (songs.length > 0) {

        const nextIndex = (currentSongIndex + 1) % songs.length;

        selectSong(nextIndex);

    }

});


// ==========================================
// RESET PLAYER WHEN AUDIO CANNOT LOAD
// ==========================================

audio.addEventListener("error", function () {

    isPlaying = false;

    playButton.textContent = "▶";

    resetPlayerTime();

});


// ==========================================
// UPDATE BUTTON WHEN AUDIO PAUSES
// ==========================================

audio.addEventListener("pause", function () {

    isPlaying = false;

    playButton.textContent = "▶";

});


// ==========================================
// UPDATE BUTTON WHEN AUDIO PLAYS
// ==========================================

audio.addEventListener("play", function () {

    isPlaying = true;

    playButton.textContent = "Ⅱ";

});

 