-- ==========================================
-- VELORA MUSIC STREAMING DATABASE
-- Database: music_streaming
-- ==========================================

CREATE DATABASE IF NOT EXISTS music_streaming;

USE music_streaming;

-- ==========================================
-- 1. USERS TABLE
-- ==========================================

CREATE TABLE users (
    user_id INT(11) NOT NULL AUTO_INCREMENT,
    username VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('listener', 'artist', 'admin') NOT NULL DEFAULT 'listener',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (user_id),
    UNIQUE KEY email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- ==========================================
-- 2. ARTISTS TABLE
-- ==========================================

CREATE TABLE artists (
    artist_id INT(11) NOT NULL AUTO_INCREMENT,
    user_id INT(11) NOT NULL,
    name VARCHAR(150) NOT NULL,
    genre VARCHAR(100) DEFAULT NULL,
    bio TEXT DEFAULT NULL,

    PRIMARY KEY (artist_id),
    UNIQUE KEY user_id (user_id),

    CONSTRAINT artists_ibfk_1
        FOREIGN KEY (user_id)
        REFERENCES users(user_id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- ==========================================
-- 3. SONGS TABLE
-- ==========================================

CREATE TABLE songs (
    song_id INT(11) NOT NULL AUTO_INCREMENT,
    artist_id INT(11) NOT NULL,
    title VARCHAR(200) NOT NULL,
    album VARCHAR(200) DEFAULT NULL,
    duration_sec INT(11) NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    cover_image VARCHAR(255) DEFAULT NULL,
    uploaded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (song_id),
    KEY artist_id (artist_id),

    CONSTRAINT songs_ibfk_1
        FOREIGN KEY (artist_id)
        REFERENCES artists(artist_id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- ==========================================
-- 4. PLAYLISTS TABLE
-- ==========================================

CREATE TABLE playlists (
    playlist_id INT(11) NOT NULL AUTO_INCREMENT,
    user_id INT(11) NOT NULL,
    name VARCHAR(150) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (playlist_id),
    KEY user_id (user_id),

    CONSTRAINT playlists_ibfk_1
        FOREIGN KEY (user_id)
        REFERENCES users(user_id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- ==========================================
-- 5. PLAYLIST_SONGS TABLE
-- ==========================================

CREATE TABLE playlist_songs (
    playlist_id INT(11) NOT NULL,
    song_id INT(11) NOT NULL,
    added_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (playlist_id, song_id),
    KEY song_id (song_id),

    CONSTRAINT playlist_songs_ibfk_1
        FOREIGN KEY (playlist_id)
        REFERENCES playlists(playlist_id)
        ON DELETE CASCADE,

    CONSTRAINT playlist_songs_ibfk_2
        FOREIGN KEY (song_id)
        REFERENCES songs(song_id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- ==========================================
-- 6. FAVORITES TABLE
-- ==========================================

CREATE TABLE favorites (
    user_id INT(11) NOT NULL,
    song_id INT(11) NOT NULL,
    added_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (user_id, song_id),
    KEY song_id (song_id),

    CONSTRAINT favorites_ibfk_1
        FOREIGN KEY (user_id)
        REFERENCES users(user_id)
        ON DELETE CASCADE,

    CONSTRAINT favorites_ibfk_2
        FOREIGN KEY (song_id)
        REFERENCES songs(song_id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;