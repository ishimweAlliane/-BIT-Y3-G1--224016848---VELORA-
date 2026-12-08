<?php
session_start();

require_once __DIR__ . '/../config/database.php';

// Protect the page
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'artist') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$error = "";
$success = "";

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Fetch current artist information
$stmt = $pdo->prepare("
    SELECT name, genre, bio
    FROM artists
    WHERE user_id = :user_id
");

$stmt->execute([':user_id' => $user_id]);

$artist = $stmt->fetch();

if (!$artist) {
    die("Artist profile not found.");
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Verify CSRF token
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $error = "Invalid request. Please refresh the page and try again.";
    } else {

        $name = trim($_POST['name'] ?? '');
        $genre = trim($_POST['genre'] ?? '');
        $bio = trim($_POST['bio'] ?? '');

        // Server-side validation
        if ($name === '') {
            $error = "Artist name is required.";
        } else {

            try {

                $updateStmt = $pdo->prepare("
                    UPDATE artists
                    SET name = :name,
                        genre = :genre,
                        bio = :bio
                    WHERE user_id = :user_id
                ");

                $updateStmt->execute([
                    ':name' => $name,
                    ':genre' => $genre,
                    ':bio' => $bio,
                    ':user_id' => $user_id
                ]);

                $success = "Your artist profile has been updated successfully!";

                // Refresh displayed values
                $artist['name'] = $name;
                $artist['genre'] = $genre;
                $artist['bio'] = $bio;

                // Generate a new CSRF token
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            } catch (PDOException $e) {
                $error = "Unable to update your profile. Please try again.";
            }
        }
    }
}

function escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Profile | VELORA</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        body {
            background: #10101b;
            color: white;
            font-family: 'DM Sans', sans-serif;
            padding: 35px;
        }

        .edit-container {
            max-width: 650px;
            margin: 40px auto;
            background: #1a1a2b;
            padding: 35px;
            border-radius: 18px;
            border: 1px solid #292940;
        }

        .back {
            color: #b99cff;
            text-decoration: none;
        }

        h1 {
            margin-bottom: 10px;
        }

        .subtitle {
            color: #aaa;
            margin-bottom: 30px;
        }

        label {
            display: block;
            margin: 20px 0 8px;
            color: #ddd;
        }

        input,
        textarea {
            width: 100%;
            padding: 13px;
            border-radius: 8px;
            border: 1px solid #383850;
            background: #10101b;
            color: white;
            font-family: inherit;
            font-size: 14px;
            box-sizing: border-box;
        }

        textarea {
            resize: vertical;
            min-height: 120px;
        }

        input:focus,
        textarea:focus {
            outline: none;
            border-color: #a78bfa;
        }

        button {
            margin-top: 25px;
            padding: 14px 25px;
            background: #8b5cf6;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 15px;
        }

        button:hover {
            background: #7455c9;
        }

        .message {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .error {
            background: #4a2029;
            color: #ffb5bd;
        }

        .success {
            background: #183d30;
            color: #a7f3d0;
        }
    </style>

</head>

<body>

    <a href="profile.php" class="back">← Back to Profile</a>

    <div class="edit-container">

        <h1>Edit Artist Profile</h1>

        <p class="subtitle">
            Update your artist information on VELORA.
        </p>

        <?php if ($error): ?>
            <div class="message error">
                <?= escape($error) ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="message success">
                <?= escape($success) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= escape($_SESSION['csrf_token']) ?>"
            >

            <label for="name">Artist Name</label>

            <input
                type="text"
                id="name"
                name="name"
                value="<?= escape($artist['name']) ?>"
                required
            >

            <label for="genre">Music Genre</label>

            <input
                type="text"
                id="genre"
                name="genre"
                value="<?= escape($artist['genre'] ?? '') ?>"
                placeholder="e.g. R&B, Afrobeat, Gospel"
            >

            <label for="bio">Artist Biography</label>

            <textarea
                id="bio"
                name="bio"
                placeholder="Tell listeners about yourself..."
            ><?= escape($artist['bio'] ?? '') ?></textarea>

            <button type="submit">
                Save Changes
            </button>

        </form>

    </div>

</body>
</html>