<?php

session_start();

require_once __DIR__ . '/../config/database.php';

// Protect the page
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'listener') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = "";
$success = "";

// Handle playlist creation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $playlist_name = trim($_POST['playlist_name'] ?? '');
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $csrf_token)) {

        $error = "Invalid request. Please refresh the page and try again.";

    } elseif (empty($playlist_name)) {

        $error = "Please enter a playlist name.";

    } elseif (strlen($playlist_name) > 150) {

        $error = "Playlist name cannot exceed 150 characters.";

    } else {

        try {

            $sql = "INSERT INTO playlists (user_id, name)
                    VALUES (:user_id, :name)";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                ':user_id' => $user_id,
                ':name' => $playlist_name
            ]);

            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            header("Location: my_playlists.php?created=1");
            exit();

        } catch (PDOException $e) {

            error_log($e->getMessage());
            $error = "Something went wrong while creating your playlist.";

        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Create Playlist | VELORA</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>

        body {
            background: #10101c;
            color: white;
            font-family: 'DM Sans', sans-serif;
        }

        .create-container {
            max-width: 600px;
            margin: 70px auto;
            padding: 25px;
        }

        .create-box {
            background: #1b1b2b;
            padding: 40px;
            border-radius: 16px;
        }

        .create-box h1 {
            font-size: 30px;
            margin-bottom: 10px;
        }

        .subtitle {
            color: #aaa8bd;
            margin-bottom: 30px;
            line-height: 1.6;
        }

        .form-group {
            margin-bottom: 22px;
        }

        .form-group label {
            display: block;
            margin-bottom: 10px;
            font-weight: 600;
        }

        .form-group input {
            width: 100%;
            padding: 14px;
            border: 1px solid #39394f;
            border-radius: 9px;
            background: #10101c;
            color: white;
            font-family: inherit;
            font-size: 15px;
            box-sizing: border-box;
            outline: none;
        }

        .form-group input:focus {
            border-color: #8b5cf6;
        }

        .create-button {
            width: 100%;
            padding: 14px;
            background: #8b5cf6;
            color: white;
            border: none;
            border-radius: 9px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            font-family: inherit;
        }

        .create-button:hover {
            background: #7542e8;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 25px;
            color: #a78bfa;
            text-decoration: none;
        }

        .error-message {
            background: #42202b;
            color: #ffb4c0;
            padding: 13px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .success-message {
            background: #183b30;
            color: #a7f3d0;
            padding: 13px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        @media (max-width: 600px) {
            .create-container {
                margin: 30px auto;
            }

            .create-box {
                padding: 25px;
            }
        }

    </style>

</head>

<body>

<div class="create-container">

    <a href="my_playlists.php" class="back-link">
        ← Back to My Playlists
    </a>

    <div class="create-box">

        <h1>Create a Playlist 🎵</h1>

        <p class="subtitle">
            Give your playlist a name and start building your personal music collection.
        </p>

        <?php if (!empty($error)): ?>

            <div class="error-message">
                <?= htmlspecialchars($error) ?>
            </div>

        <?php endif; ?>

        <form method="POST" action="">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
            >

            <div class="form-group">

                <label for="playlist_name">
                    Playlist Name
                </label>

                <input
                    type="text"
                    id="playlist_name"
                    name="playlist_name"
                    placeholder="e.g. My Favourite Songs"
                    maxlength="150"
                    value="<?= htmlspecialchars($_POST['playlist_name'] ?? '') ?>"
                    required
                >

            </div>

            <button type="submit" class="create-button">
                + Create Playlist
            </button>

        </form>

    </div>

</div>

</body>
</html>