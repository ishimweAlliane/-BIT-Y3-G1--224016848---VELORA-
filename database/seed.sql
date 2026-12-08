-- ==========================================
-- VELORA SAMPLE DATA
-- Database: music_streaming
-- ==========================================

USE music_streaming;

-- ==========================================
-- 1. USERS
-- Demo password for all accounts: VeloraDemo123!
-- Passwords are hashed using PHP password_hash()
-- ==========================================

INSERT INTO users
(user_id, username, email, password_hash, role)
VALUES
(1, 'velora_listener', 'listener@velora.com',
 '$2y$10$PYU88MxzZEI12Ghs/k0wAeuvWHZKZxtd28hPKmiEpBZUnu98EIRC.',
 'listener'),

(2, 'velora_artist', 'artist@velora.com',
 '$2y$10$PYU88MxzZEI12Ghs/k0wAeuvWHZKZxtd28hPKmiEpBZUnu98EIRC.',
 'artist'),

(3, 'velora_admin', 'admin@velora.com',
 '$2y$10$PYU88MxzZEI12Ghs/k0wAeuvWHZKZxtd28hPKmiEpBZUnu98EIRC.',
 'admin');


-- ==========================================
-- 2. ARTISTS
-- ==========================================

INSERT INTO artists
(artist_id, user_id, name, genre, bio)
VALUES
(1, 2, 'Amara Keys', 'Afrobeat',
 'An emerging artist bringing fresh Afrobeat sounds to the world.');


-- ==========================================
-- 3. SONGS
-- File paths are sample paths.
-- Replace them with actual uploaded audio files
-- when preparing a playable demo installation.
-- ==========================================

INSERT INTO songs
(song_id, artist_id, title, album, duration_sec, file_path, cover_image)
VALUES
(1, 1, 'Golden Nights', 'First Light', 210,
 'uploads/songs/golden-nights.mp3',
 'uploads/covers/golden-nights.jpg'),

(2, 1, 'Beyond the Sky', 'First Light', 185,
 'uploads/songs/beyond-the-sky.mp3',
 'uploads/covers/beyond-the-sky.jpg'),

(3, 1, 'Rhythm of Life', 'First Light', 240,
 'uploads/songs/rhythm-of-life.mp3',
 'uploads/covers/rhythm-of-life.jpg');


-- ==========================================
-- 4. PLAYLISTS
-- ==========================================

INSERT INTO playlists
(playlist_id, user_id, name)
VALUES
(1, 1, 'My Favourite Vibes');


-- ==========================================
-- 5. PLAYLIST SONGS
-- ==========================================

INSERT INTO playlist_songs
(playlist_id, song_id)
VALUES
(1, 1),
(1, 2);


-- ==========================================
-- 6. FAVORITES
-- ==========================================

INSERT INTO favorites
(user_id, song_id)
VALUES
(1, 1),
(1, 3);