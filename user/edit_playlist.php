<?php

session_start();

require_once __DIR__ . '/../config/database.php';

// Protect listener page
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'listener') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = "";

// Get playlist ID
$playlist_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $playlist_id = filter_input(INPUT_POST, 'playlist_id', FILTER_VALIDATE_INT);
}

if (!$playlist_id || $playlist_id < 1) {
    header("Location: my_playlists.php");
    exit();
}

// Fetch playlist belonging to this user
$stmt = $pdo->prepare("
    SELECT playlist_id, name
    FROM playlists
    WHERE playlist_id = :playlist_id
    AND user_id = :user_id
");

$stmt->execute([
    ':playlist_id' => $playlist_id,
    ':user_id' => $user_id
]);

$playlist = $stmt->fetch();

if (!$playlist) {
    header("Location: my_playlists.php");
    exit();
}

$playlist_name = $playlist['name'];

// Update playlist
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $csrf_token)) {

        $error = "Invalid request. Please try again.";

    } else {

        $playlist_name = trim($_POST['playlist_name'] ?? '');

        if ($playlist_name === '') {

            $error = "Please enter a playlist name.";

        }  elseif (mb_strlen($playlist_name, 'UTF-8') > 150)  {

            $error = "Playlist name cannot exceed 150 characters.";

        } else {

            try {

                $stmt = $pdo->prepare("
                    UPDATE playlists
                    SET name = :name
                    WHERE playlist_id = :playlist_id
                    AND user_id = :user_id
                ");

                $stmt->execute([
                    ':name' => $playlist_name,
                    ':playlist_id' => $playlist_id,
                    ':user_id' => $user_id
                ]);

                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                header("Location: my_playlists.php?updated=1");
                exit();

            } catch (PDOException $e) {

                error_log($e->getMessage());
                $error = "Unable to update your playlist.";

            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Playlist | VELORA</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>

        body {
            background: #10101c;
            color: white;
            font-family: 'DM Sans', sans-serif;
        }

        .container {
            max-width: 600px;
            margin: 70px auto;
            padding: 25px;
        }

        .card {
            background: #1b1b2b;
            padding: 35px;
            border-radius: 15px;
        }

        h1 {
            margin-bottom: 12px;
        }

        p {
            color: #aaa8bd;
        }

        label {
            display: block;
            margin: 25px 0 10px;
            font-weight: 600;
        }

        input {
            width: 100%;
            padding: 14px;
            box-sizing: border-box;
            border: 1px solid #39394f;
            border-radius: 9px;
            background: #10101c;
            color: white;
        }

        button {
            width: 100%;
            padding: 14px;
            margin-top: 22px;
            background: #8b5cf6;
            color: white;
            border: none;
            border-radius: 9px;
            font-weight: bold;
            cursor: pointer;
        }

        button:hover {
            background: #7542e8;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 25px;
            color: #a78bfa;
            text-decoration: none;
        }

        .error {
            background: #42202b;
            color: #ffb4c0;
            padding: 13px;
            border-radius: 8px;
        }

    </style>

</head>

<body>

<div class="container">

    <a href="my_playlists.php" class="back-link">
        ← Back to My Playlists
    </a>

    <div class="card">

        <h1>Edit Playlist ✏️</h1>

        <p>Change the name of your playlist.</p>

        <?php if ($error): ?>

            <div class="error">
                <?= htmlspecialchars($error) ?>
            </div>

        <?php endif; ?>

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
            >

            <input
                type="hidden"
                name="playlist_id"
                value="<?= (int)$playlist_id ?>"
            >

            <label for="playlist_name">Playlist Name</label>

            <input
                type="text"
                id="playlist_name"
                name="playlist_name"
                maxlength="150"
                value="<?= htmlspecialchars($playlist_name) ?>"
                required
            >

            <button type="submit">
                Save Changes
            </button>

        </form>

    </div>

</div>

</body>
</html>

