<?php

class Song
{
    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    // GET ALL SONGS
    public function getAllSongs()
    {
        $stmt = $this->pdo->prepare("
            SELECT
                songs.song_id,
                songs.title,
                songs.album,
                songs.duration_sec,
                songs.file_path,
                songs.cover_image,
                artists.name AS artist_name
            FROM songs
            INNER JOIN artists
                ON songs.artist_id = artists.artist_id
            ORDER BY songs.uploaded_at DESC
        ");

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // SEARCH SONGS BY TITLE OR ARTIST
    public function searchSongs($search)
    {
        $stmt = $this->pdo->prepare("
            SELECT
                songs.song_id,
                songs.title,
                songs.album,
                songs.duration_sec,
                songs.file_path,
                songs.cover_image,
                artists.name AS artist_name
            FROM songs
            INNER JOIN artists
                ON songs.artist_id = artists.artist_id
            WHERE songs.title LIKE :search_title
               OR artists.name LIKE :search_artist
            ORDER BY songs.uploaded_at DESC
        ");

        $searchTerm = '%' . $search . '%';

        $stmt->execute([
            'search_title' => $searchTerm,
            'search_artist' => $searchTerm
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // GET A SINGLE SONG BY ID
    public function getSongById($songId)
    {
        $stmt = $this->pdo->prepare("
            SELECT
                songs.*,
                artists.name AS artist_name,
                artists.genre
            FROM songs
            INNER JOIN artists
                ON songs.artist_id = artists.artist_id
            WHERE songs.song_id = :song_id
        ");

        $stmt->execute([
            'song_id' => $songId
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // GET USER'S FAVOURITE SONGS
    public function getFavoriteSongs($userId)
    {
        $stmt = $this->pdo->prepare("
            SELECT song_id
            FROM favorites
            WHERE user_id = :user_id
        ");

        $stmt->execute([
            'user_id' => $userId
        ]);

        return array_map(
            'intval',
            array_column(
                $stmt->fetchAll(PDO::FETCH_ASSOC),
                'song_id'
            )
        );
    }
    // GET MORE SONGS BY THE SAME ARTIST
public function getMoreSongsByArtist($artistId, $songId)
{
    $stmt = $this->pdo->prepare("
        SELECT
            song_id,
            title,
            duration_sec,
            cover_image
        FROM songs
        WHERE artist_id = :artist_id
        AND song_id != :song_id
        ORDER BY uploaded_at DESC
    ");

    $stmt->execute([
        'artist_id' => $artistId,
        'song_id' => $songId
    ]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
}