<?php
session_start();

require_once __DIR__ . '/../config/database.php';

// Protect admin page
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";
$error = "";

// Delete user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user'])) {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $error = "Invalid request. Please try again.";
    } else {
        $user_id = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);

        if (!$user_id) {
            $error = "Invalid user selected.";
        } elseif ($user_id == $_SESSION['user_id']) {
            $error = "You cannot delete your own admin account.";
        } else {
            try {
                // Prevent deletion of another admin account
                $check = $pdo->prepare(
                    "SELECT role FROM users WHERE user_id = :user_id"
                );

                $check->execute([':user_id' => $user_id]);
                $target = $check->fetch();

                if (!$target) {
                    $error = "User not found.";
                } elseif ($target['role'] === 'admin') {
                    $error = "Admin accounts cannot be deleted here.";
                } else {
                    $delete = $pdo->prepare(
                        "DELETE FROM users WHERE user_id = :user_id"
                    );

                    $delete->execute([':user_id' => $user_id]);

                    $message = "User deleted successfully.";
                }

            } catch (PDOException $e) {
                error_log($e->getMessage());
                $error = "Something went wrong while deleting the user.";
            }
        }
    }
}

// Fetch all users
$stmt = $pdo->query("
    SELECT user_id, username, email, role, created_at
    FROM users
    ORDER BY created_at DESC
");

$users = $stmt->fetchAll();

function escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Users | VELORA</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        body {
            background: #10101b;
            color: #fff;
            font-family: 'DM Sans', sans-serif;
            padding: 35px;
        }

        .container {
            max-width: 1150px;
            margin: auto;
        }

        .back {
            color: #b99cff;
            text-decoration: none;
        }

        h1 {
            margin-top: 25px;
            font-size: 32px;
        }

        .subtitle {
            color: #aaa;
            margin-bottom: 30px;
        }

        .message {
            background: #173d30;
            color: #8ff0c1;
            padding: 14px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .error {
            background: #4a2029;
            color: #ffaaaa;
            padding: 14px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .table-box {
            background: #1a1a2b;
            padding: 22px;
            border-radius: 16px;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
        }

        th, td {
            padding: 16px 12px;
            text-align: left;
            border-bottom: 1px solid #303047;
        }

        th {
            color: #b99cff;
        }

        td {
            color: #ddd;
        }

        .role {
            padding: 6px 12px;
            border-radius: 20px;
            background: #30264c;
            color: #cbb5ff;
            font-size: 12px;
        }

        .delete-btn {
            background: #8e3045;
            color: white;
            border: none;
            padding: 9px 14px;
            border-radius: 8px;
            cursor: pointer;
        }

        .delete-btn:hover {
            background: #b43e58;
        }

        .protected {
            color: #8ff0c1;
            font-size: 13px;
        }

        .empty {
            text-align: center;
            padding: 30px;
            color: #aaa;
        }

        @media(max-width: 600px) {
            body {
                padding: 15px;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <a href="dashboard.php" class="back">← Back to Dashboard</a>

    <h1>Manage Users</h1>

    <p class="subtitle">
        View and manage all registered VELORA accounts.
    </p>

    <?php if ($message): ?>
        <div class="message"><?= escape($message) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="error"><?= escape($error) ?></div>
    <?php endif; ?>

    <div class="table-box">

        <table>

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Joined</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

            <?php if (count($users) > 0): ?>

                <?php foreach ($users as $user): ?>

                    <tr>
                        <td><?= escape($user['user_id']) ?></td>

                        <td><?= escape($user['username']) ?></td>

                        <td><?= escape($user['email']) ?></td>

                        <td>
                            <span class="role">
                                <?= escape(ucfirst($user['role'])) ?>
                            </span>
                        </td>

                        <td>
                            <?= escape(date(
                                'd M Y',
                                strtotime($user['created_at'])
                            )) ?>
                        </td>

                        <td>

                            <?php if (
                                $user['user_id'] == $_SESSION['user_id'] ||
                                $user['role'] === 'admin'
                            ): ?>

                                <span class="protected">Protected</span>

                            <?php else: ?>

                                <form method="POST"
                                      onsubmit="return confirm('Are you sure you want to delete this user?');">

                                    <input type="hidden"
                                           name="csrf_token"
                                           value="<?= escape($_SESSION['csrf_token']) ?>">

                                    <input type="hidden"
                                           name="user_id"
                                           value="<?= escape($user['user_id']) ?>">

                                    <button type="submit"
                                            name="delete_user"
                                            class="delete-btn">
                                        Delete
                                    </button>

                                </form>

                            <?php endif; ?>

                        </td>
                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="6" class="empty">
                        No users found.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

</body>
</html>
