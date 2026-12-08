<?php

session_start();

require_once __DIR__ . '/../config/database.php';

// Protect admin dashboard
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$username = htmlspecialchars($_SESSION['username']);

try {

    // Total registered users
    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
    $total_users = $stmt->fetchColumn();

    // Total artists
    $stmt = $pdo->query("SELECT COUNT(*) FROM artists");
    $total_artists = $stmt->fetchColumn();

    // Total listeners
    $stmt = $pdo->query("
        SELECT COUNT(*) FROM users
        WHERE role = 'listener'
    ");
    $total_listeners = $stmt->fetchColumn();

    // Total uploaded songs
    $stmt = $pdo->query("SELECT COUNT(*) FROM songs");
    $total_songs = $stmt->fetchColumn();

    // Total playlists
    $stmt = $pdo->query("SELECT COUNT(*) FROM playlists");
    $total_playlists = $stmt->fetchColumn();

    // Recently registered users
    $stmt = $pdo->query("
        SELECT username, email, role, created_at
        FROM users
        ORDER BY created_at DESC
        LIMIT 5
    ");

    $recent_users = $stmt->fetchAll();

    // Recently uploaded songs
    $stmt = $pdo->query("
        SELECT songs.title, artists.name AS artist_name, songs.uploaded_at
        FROM songs
        INNER JOIN artists
        ON songs.artist_id = artists.artist_id
        ORDER BY songs.uploaded_at DESC
        LIMIT 5
    ");

    $recent_songs = $stmt->fetchAll();

} catch (PDOException $e) {

    error_log($e->getMessage());
    die("Unable to load the admin dashboard.");

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard | VELORA</title>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #10101c;
            color: white;
            font-family: 'DM Sans', sans-serif;
        }

        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: 240px;
            height: 100vh;
            background: #181827;
            padding: 30px 20px;
        }

        .logo {
            font-size: 27px;
            font-weight: 800;
            color: white;
            text-decoration: none;
        }

        .logo span {
            color: #a78bfa;
        }

        .sidebar h4 {
            color: #77758d;
            margin-top: 40px;
            font-size: 12px;
            text-transform: uppercase;
        }

        .sidebar a.nav-link {
            display: block;
            color: #aaa8bd;
            padding: 13px;
            margin: 7px 0;
            border-radius: 8px;
            text-decoration: none;
            font-size: 14px;
        }

        .sidebar a.nav-link:hover,
        .sidebar a.active {
            background: #30264a;
            color: #c4b5fd;
        }

        .main-content {
            margin-left: 240px;
            padding: 40px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 35px;
        }

        .topbar h1 {
            margin: 0;
            font-size: 29px;
        }

        .topbar p {
            color: #aaa8bd;
        }

        .admin-badge {
            background: #30264a;
            color: #c4b5fd;
            padding: 10px 17px;
            border-radius: 20px;
            font-size: 13px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: #1b1b2b;
            padding: 25px;
            border-radius: 13px;
            border: 1px solid #29293d;
        }

        .stat-card .icon {
            font-size: 27px;
            margin-bottom: 15px;
        }

        .stat-card h3 {
            color: #aaa8bd;
            font-size: 14px;
            font-weight: 500;
        }

        .stat-card h2 {
            font-size: 32px;
            margin: 8px 0;
        }

        .section {
            background: #1b1b2b;
            padding: 25px;
            border-radius: 13px;
            margin-bottom: 30px;
        }

        .section h2 {
            margin-top: 0;
            margin-bottom: 20px;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 500px;
        }

        th, td {
            padding: 14px;
            text-align: left;
            border-bottom: 1px solid #303044;
            font-size: 14px;
        }

        th {
            color: #a78bfa;
        }

        td {
            color: #dddbea;
        }

        .role-badge {
            background: #30264a;
            color: #c4b5fd;
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 12px;
        }

        .empty-message {
            color: #aaa8bd;
        }

        .logout {
            margin-top: 40px !important;
            color: #ff9eaa !important;
        }

        @media (max-width: 850px) {

            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
            }

            .sidebar h4 {
                margin-top: 20px;
            }

            .main-content {
                margin-left: 0;
                padding: 25px 18px;
            }

        }

    </style>

</head>

<body>

<!-- SIDEBAR -->

<aside class="sidebar">

    <a href="../index.php" class="logo">
        VELORA<span>.</span>
    </a>

    <h4>Administration</h4>

    <a href="dashboard.php" class="nav-link active">
        📊 Dashboard
    </a>

    <a href="manage_users.php" class="nav-link">
        👥 Manage Users
    </a>

    <a href="manage_songs.php" class="nav-link">
        🎵 Manage Songs
    </a>

    <h4>Account</h4>

    <a href="../index.php" class="nav-link">
        🏠 Visit Website
    </a>

    <a href="../logout.php" class="nav-link logout">
        ↪ Logout
    </a>

</aside>


<!-- MAIN CONTENT -->

<main class="main-content">

    <div class="topbar">

        <div>
            <h1>Admin Dashboard</h1>

            <p>
                Welcome back, <?= $username ?>!
                Here's what's happening on VELORA.
            </p>
        </div>

        <span class="admin-badge">
            Administrator
        </span>

    </div>


    <!-- STATISTICS -->

    <div class="stats-grid">

        <div class="stat-card">
            <div class="icon">👥</div>
            <h3>Total Users</h3>
            <h2><?= (int)$total_users ?></h2>
        </div>

        <div class="stat-card">
            <div class="icon">🎤</div>
            <h3>Registered Artists</h3>
            <h2><?= (int)$total_artists ?></h2>
        </div>

        <div class="stat-card">
            <div class="icon">🎧</div>
            <h3>Listeners</h3>
            <h2><?= (int)$total_listeners ?></h2>
        </div>

        <div class="stat-card">
            <div class="icon">🎵</div>
            <h3>Total Songs</h3>
            <h2><?= (int)$total_songs ?></h2>
        </div>

        <div class="stat-card">
            <div class="icon">📀</div>
            <h3>Total Playlists</h3>
            <h2><?= (int)$total_playlists ?></h2>
        </div>

    </div>


    <!-- RECENT USERS -->

    <div class="section">

        <h2>Recently Registered Users</h2>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Registration Date</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (count($recent_users) > 0): ?>

                        <?php foreach ($recent_users as $user): ?>

                            <tr>

                                <td>
                                    <?= htmlspecialchars($user['username']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($user['email']) ?>
                                </td>

                                <td>
                                    <span class="role-badge">
                                        <?= htmlspecialchars(ucfirst($user['role'])) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= date('d M Y', strtotime($user['created_at'])) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="4" class="empty-message">
                                No users registered yet.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>


    <!-- RECENT SONGS -->

    <div class="section">

        <h2>Recently Uploaded Songs</h2>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>Song Title</th>
                        <th>Artist</th>
                        <th>Upload Date</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (count($recent_songs) > 0): ?>

                        <?php foreach ($recent_songs as $song): ?>

                            <tr>

                                <td>
                                    <?= htmlspecialchars($song['title']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($song['artist_name']) ?>
                                </td>

                                <td>
                                    <?= date('d M Y', strtotime($song['uploaded_at'])) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="3" class="empty-message">
                                No songs uploaded yet.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</main>

</body>
</html>