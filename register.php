<?php

session_start();

require_once __DIR__ . '/config/database.php';

$error = "";
$success = "";

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Process registration
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Verify CSRF token
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {

        $error = "Invalid request. Please refresh the page and try again.";

    } else {

        // Get form information
        $username = trim($_POST['username'] ?? "");
        $email = trim($_POST['email'] ?? "");
        $password = $_POST['password'] ?? "";
        $confirm_password = $_POST['confirm_password'] ?? "";
        $role = $_POST['role'] ?? "";

        $artist_name = trim($_POST['artist_name'] ?? "");
        $genre = trim($_POST['genre'] ?? "");

        // Validate information
        if (
            empty($username) ||
            empty($email) ||
            empty($password) ||
            empty($confirm_password)
        ) {

            $error = "Please fill in all required fields.";

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

            $error = "Please enter a valid email address.";

        } elseif (strlen($password) < 8) {

            $error = "Your password must contain at least 8 characters.";

        } elseif ($password !== $confirm_password) {

            $error = "Passwords do not match.";

        } elseif (!in_array($role, ['listener', 'artist'], true)) {

            $error = "Please select a valid account type.";

        } elseif ($role === 'artist' && empty($artist_name)) {

            $error = "Please enter your artist name.";

        } else {

            // Hash password
            $password_hash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            try {

                // Start database transaction
                $pdo->beginTransaction();

                // Insert user
                $stmt = $pdo->prepare(
                    "INSERT INTO users
                    (username, email, password_hash, role)
                    VALUES (:username, :email, :password_hash, :role)"
                );

                $stmt->execute([
                    ':username' => $username,
                    ':email' => $email,
                    ':password_hash' => $password_hash,
                    ':role' => $role
                ]);

                // Get newly created user ID
                $user_id = $pdo->lastInsertId();

                // Create artist profile if account type is artist
                if ($role === 'artist') {

                    $artistStmt = $pdo->prepare(
                        "INSERT INTO artists
                        (user_id, name, genre)
                        VALUES (:user_id, :name, :genre)"
                    );

                    $artistStmt->execute([
                        ':user_id' => $user_id,
                        ':name' => $artist_name,
                        ':genre' => $genre
                    ]);

                }

                // Save database changes
                $pdo->commit();

                $success = "Your VELORA account has been created successfully!";

                // Generate fresh CSRF token
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            } catch (PDOException $e) {

                // Roll back transaction
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                // Handle duplicate email
                if (
                    $e->getCode() === '23000' &&
                    isset($e->errorInfo[1]) &&
                    (int) $e->errorInfo[1] === 1062
                ) {

                    $error = "This email address is already registered.";

                } else {

                    $error = "Registration failed. Please try again.";

                    error_log($e->getMessage());

                }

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

    <title>Create Account | VELORA</title>

    <link rel="stylesheet" href="assets/css/style.css">

</head>

<body class="auth-page">

    <div class="auth-container">

        <a href="index.php" class="auth-logo">
            VELORA<span>.</span>
        </a>

        <h1>Create your account</h1>

        <p class="auth-subtitle">
            Join VELORA and discover your sound.
        </p>

        <!-- Error Message -->
        <?php if (!empty($error)): ?>

            <div class="message error-message">
                <?= htmlspecialchars($error) ?>
            </div>

        <?php endif; ?>


        <!-- Success Message -->
        <?php if (!empty($success)): ?>

            <div class="message success-message">
                <?= htmlspecialchars($success) ?>
            </div>

        <?php endif; ?>


        <!-- Registration Form -->
        <form action="register.php" method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
            >

            <div class="form-group">

                <label for="username">Username</label>

                <input
                    type="text"
                    id="username"
                    name="username"
                    placeholder="Enter your username"
                    required
                >

            </div>


            <div class="form-group">

                <label for="email">Email Address</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Enter your email"
                    required
                >

            </div>


            <div class="form-group">

                <label for="password">Password</label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="At least 8 characters"
                    minlength="8"
                    required
                >

            </div>


            <div class="form-group">

                <label for="confirm_password">Confirm Password</label>

                <input
                    type="password"
                    id="confirm_password"
                    name="confirm_password"
                    placeholder="Enter your password again"
                    required
                >

            </div>


            <div class="form-group">

                <label for="role">Account Type</label>

                <select name="role" id="role" required>

                    <option value="listener">Listener</option>

                    <option value="artist">Artist</option>

                </select>

            </div>


            <!-- Artist Information -->
            <div id="artist-fields" class="artist-fields">

                <div class="form-group">

                    <label for="artist_name">Artist Name</label>

                    <input
                        type="text"
                        id="artist_name"
                        name="artist_name"
                        placeholder="Your stage name"
                    >

                </div>


                <div class="form-group">

                    <label for="genre">Music Genre</label>

                    <input
                        type="text"
                        id="genre"
                        name="genre"
                        placeholder="e.g. Afrobeat, R&B, Gospel"
                    >

                </div>

            </div>


            <button type="submit" class="auth-button">
                Create Account
            </button>

        </form>


        <p class="auth-footer">

            Already have an account?

            <a href="login.php">Log in</a>

        </p>


        <a href="index.php" class="back-home">
            ← Back to Home
        </a>

    </div>


    <!-- JavaScript -->
    <script>

        const roleSelect = document.getElementById("role");

        const artistFields = document.getElementById("artist-fields");

        const artistName = document.getElementById("artist_name");
        const password = document.getElementById("password");
        const confirmPassword = document.getElementById("confirm_password");


        function toggleArtistFields() {

            const isArtist = roleSelect.value === "artist";

            artistFields.style.display = isArtist ? "block" : "none";

            artistName.required = isArtist;

        }


        roleSelect.addEventListener("change", toggleArtistFields);

        toggleArtistFields();

        confirmPassword.addEventListener("input", function () {

    if (password.value !== confirmPassword.value) {
        confirmPassword.setCustomValidity("Passwords do not match.");
    } else {
        confirmPassword.setCustomValidity("");
    }

});

    </script>

</body>

</html>