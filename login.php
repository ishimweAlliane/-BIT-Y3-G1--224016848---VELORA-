<?php

session_start();

require_once __DIR__ . '/config/database.php';

$error = "";

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Process login
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Verify CSRF token
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {

        $error = "Invalid request. Please refresh the page and try again.";

    } else {

        $email = trim($_POST['email'] ?? "");
        $password = $_POST['password'] ?? "";

        if (empty($email) || empty($password)) {

            $error = "Please enter your email and password.";

        } else {

            try {

                // Find user using PDO
                $stmt = $pdo->prepare(
                    "SELECT user_id, username, email, password_hash, role
                     FROM users
                     WHERE email = :email"
                );

                $stmt->execute([
                    ':email' => $email
                ]);

                $user = $stmt->fetch();

                // Verify user and password
                if ($user && password_verify($password, $user['password_hash'])) {

                    // Regenerate session ID
                    session_regenerate_id(true);

                    // Store user information
                    $_SESSION['user_id'] = $user['user_id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['role'] = $user['role'];

                    // Redirect according to account type
                    if ($user['role'] === 'admin') {

                        header("Location: admin/dashboard.php");

                    } elseif ($user['role'] === 'artist') {

                        header("Location: artist/dashboard.php");

                    } else {

                        header("Location: user/dashboard.php");

                    }

                    exit();

                } else {

                    $error = "Incorrect email or password.";

                }

            } catch (PDOException $e) {

                $error = "Login failed. Please try again.";

                error_log($e->getMessage());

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

    <title>Login | VELORA</title>

    <link rel="stylesheet" href="assets/css/style.css">

</head>

<body class="auth-page">

    <div class="auth-container">

        <a href="index.php" class="auth-logo">
            VELORA<span>.</span>
        </a>

        <h1>Welcome Back</h1>

        <p class="auth-subtitle">
            Log in and continue discovering your sound.
        </p>


        <!-- Error Message -->
        <?php if (!empty($error)): ?>

            <div class="message error-message">
                <?= htmlspecialchars($error) ?>
            </div>

        <?php endif; ?>


        <!-- Login Form -->
        <form action="login.php" method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
            >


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
                    placeholder="Enter your password"
                    required
                >

            </div>


            <button type="submit" class="auth-button">
                Log In
            </button>

        </form>


        <p class="auth-footer">

            Don't have an account?

            <a href="register.php">Create Account</a>

        </p>


        <a href="index.php" class="back-home">
            ← Back to Home
        </a>

    </div>

</body>

</html>