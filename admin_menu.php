<?php
session_start();
if (empty($_SESSION['admin_logged_in'])) {
    header("Location: admin_login.html");
    exit;
}

include 'dbconnect.php';
include 'admin_sidebar.php';  // sidebar, navigation, etc.

$stats = [
    'totalParticipants' => 0,
    'totalTeams' => 0,
    'merchandiseRegistrations' => 0,
    'totalUsers' => 0,
    'totalKills' => 0,
    'totalDeaths' => 0,
];

// Connect via PDO
try {
    $dsn = "mysql:host=$servername;port=$port;dbname=$database;charset=utf8mb4";
    $conn = new PDO($dsn, $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Fetch stats safely
    $stmt = $conn->query("SELECT COUNT(*) FROM participant");
    $stats['totalParticipants'] = (int)$stmt->fetchColumn();

    $stmt = $conn->query("SELECT COUNT(*) FROM team");
    $stats['totalTeams'] = (int)$stmt->fetchColumn();

    $stmt = $conn->query("SELECT COUNT(*) FROM merchandise");
    $stats['merchandiseRegistrations'] = (int)$stmt->fetchColumn();

    $stmt = $conn->query("SELECT COUNT(*) FROM user");
    $stats['totalUsers'] = (int)$stmt->fetchColumn();

    $stmt = $conn->query("SELECT SUM(kills) FROM participant");
    $stats['totalKills'] = (int)$stmt->fetchColumn();

    $stmt = $conn->query("SELECT SUM(deaths) FROM participant");
    $stats['totalDeaths'] = (int)$stmt->fetchColumn();

} catch (PDOException $e) {
    // Log the error
    error_log("Connection failed: " . $e->getMessage());
    die("Connection failed. Please try again later.");
}

// Check for participant ID in URL and load data for editing
$participant = null;
if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $stmt = $conn->prepare("SELECT * FROM participant WHERE id = :id");
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    $participant = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$participant) {
        echo "<p>Error: Participant not found!</p>";
        $participant = null; // Reset to prevent form display
    }
}

// Handle form submission for updating participant
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['id'])) {
    $id = $_POST['id'];
    $name = $_POST['name'];
    $team_id = $_POST['team_id'];
    $kills = $_POST['kills'];
    $deaths = $_POST['deaths'];

    try {
        $stmt = $conn->prepare("UPDATE participant SET name = ?, team_id = ?, kills = ?, deaths = ? WHERE id = ?");
        $stmt->execute([$name, $team_id, $kills, $deaths, $id]);
        echo "<p class='success-message'>Participant updated successfully!</p>";
    } catch (PDOException $e) {
        error_log("Update failed: " . $e->getMessage());
        echo "<p class='error-message'>Error updating participant.</p>";
    }
    header("Location: admin_menu.php?id=" . $id);
    exit;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - UK E-Sports League</title>
    <link href="style.css" rel="stylesheet" />
</head>
<body>
    <header>
        <h1><i class="fas fa-shield-alt"></i> Admin Dashboard</h1>
        <p>Welcome, Admin!</p>
        <a href="logout.php" class="logout-btn">Logout</a>
    </header>

    <aside>
        <?php include 'admin_sidebar.php'; ?>
    </aside>

    <main class="dashboard-content">
        <section class="stats-section">
            <h2><i class="fas fa-chart-line"></i> Overall Statistics</h2>
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Total Participants</h3>
                    <p><?= $stats['totalParticipants'] ?></p>
                </div>
                <div class="stat-card">
                    <h3>Total Teams</h3>
                    <p><?= $stats['totalTeams'] ?></p>
                </div>
                <div class="stat-card">
                    <h3>Merchandise Registrations</h3>
                    <p><?= $stats['merchandiseRegistrations'] ?></p>
                </div>
                <div class="stat-card">
                    <h3>Total Users</h3>
                    <p><?= $stats['totalUsers'] ?></p>
                </div>
                <div class="stat-card">
                    <h3>Total Kills</h3>
                    <p><?= $stats['totalKills'] ?></p>
                </div>
                <div class="stat-card">
                    <h3>Total Deaths</h3>
                    <p><?= $stats['totalDeaths'] ?></p>
                </div>
            </div>
        </section>

        <?php if ($participant): ?>
            <section class="edit-participant-section">
                <h2><i class="fas fa-edit"></i> Edit Participant: <?= htmlspecialchars($participant['name']) ?></h2>
                <form action="admin_menu.php" method="POST">
                    <input type="hidden" name="id" value="<?= htmlspecialchars($participant['id']) ?>">

                    <div class="form-group">
                        <label for="name">Name:</label>
                        <input type="text" name="name" id="name" value="<?= htmlspecialchars($participant['name']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="team_id">Team ID:</label>
                        <input type="number" name="team_id" id="team_id" value="<?= htmlspecialchars($participant['team_id']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="kills">Kills:</label>
                        <input type="number" name="kills" id="kills" value="<?= htmlspecialchars($participant['kills']) ?>" min="0">
                    </div>
                    <div class="form-group">
                        <label for="deaths">Deaths:</label>
                        <input type="number" name="deaths" id="deaths" value="<?= htmlspecialchars($participant['deaths']) ?>" min="0">
                    </div>

                    <button type="submit" class="btn btn-success">Save Changes</button>
                </form>
            </section>
        <?php else: ?>
            <p>No participant loaded. To edit, pass ?id=XXX in the URL.</p>
        <?php endif; ?>

    </main>
</body>
</html>