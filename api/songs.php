<?php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/database.php';

try {

    $stmt = $pdo->prepare("
        SELECT
            songs.song_id,
            songs.title,
            songs.album,
            songs.duration_sec,
            songs.cover_image,
            songs.file_path,
            artists.name AS artist_name,
            artists.genre

        FROM songs

        INNER JOIN artists
            ON songs.artist_id = artists.artist_id

        ORDER BY songs.uploaded_at DESC

    ");

    $stmt->execute();

    $songs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'count' => count($songs),
        'songs' => $songs
    ]);

} catch (PDOException $e) {

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Unable to retrieve songs.'
    ]);

}

?>