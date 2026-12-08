<?php

require_once __DIR__ . '/../models/Song.php';

class SongController
{
    private $songModel;

    public function __construct($pdo)
    {
        $this->songModel = new Song($pdo);
    }

    // DISPLAY ALL SONGS OR SEARCH RESULTS
    public function index($search = '')
    {
        if ($search !== '') {
            return $this->songModel->searchSongs($search);
        }

        return $this->songModel->getAllSongs();
    }

    // DISPLAY A SINGLE SONG
    public function show($songId)
    {
        return $this->songModel->getSongById($songId);
    }

    // DISPLAY USER'S FAVOURITES
    public function favorites($userId)
    {
        return $this->songModel->getFavoriteSongs($userId);
    }
    // GET MORE SONGS BY THE SAME ARTIST
public function moreSongsByArtist($artistId, $songId)
{
    return $this->songModel->getMoreSongsByArtist($artistId, $songId);
}
}