<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

$loggedInUserID = $_SESSION['user']['userID']; // Assuming userID is stored in session

// Connect to database
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Database Connection Error: " . mysqli_connect_error());
}

// Fetch user's favorite courts
$sql = "SELECT C.courtID, C.courtName, C.location
        FROM Courts C
        JOIN UserFavorites UF ON C.courtID = UF.courtID
        WHERE UF.userID = ?";

$stmt = mysqli_prepare($con, $sql);
mysqli_stmt_bind_param($stmt, "i", $loggedInUserID);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$favorites = mysqli_fetch_all($result, MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

// Close the database connection
mysqli_close($con);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Favorite Courts</title>
    <link href="styles2.css" rel="stylesheet">
</head>
<body>

<header>
    <nav>
        <ul>
            <div class="hoopHubBtn">
                <li><a href="home.php">Home</a></li>
                <li><a href="courtSearch.php">Find Courts</a></li>
                <li><a href="myProfile.php">My Profile</a></li>
            </div>
        </ul>
    </nav>
</header>
<main class="main-content">
<!-- Favorite Courts Section -->
<div class="favorite-courts-container">
    <h2>Your Favorite Courts</h2>

    <?php if (count($favorites) > 0): ?>
        <ul class="favorite-courts-list">
            <?php foreach ($favorites as $court): ?>
                <li>
                    <h3><?php echo htmlspecialchars($court['courtName']); ?></h3>
                    <p><?php echo htmlspecialchars($court['location']); ?></p>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p>No favorite courts found.</p>
    <?php endif; ?>
</div>
    </main>

    <footer>
    <div class="banner"></div>
    <div class="footer-content">
        <div class="footer-column">
            <h3>Company</h3>
            <ul>
                <li><a href="aboutUs.php">About Us</a></li>
                <li><a href="#">Careers</a></li>
                <li><a href="#">Partnerships</a></li>
            </ul>
        </div>
        <div class="footer-column">
            <h3>Social</h3>
            <ul>
                <li><a href="#">Twitter</a></li>
                <li><a href="#">Facebook</a></li>
                <li><a href="#">Instagram</a></li>
            </ul>
        </div>
        <div class="footer-column">
            <h3>Resources</h3>
            <ul>
                <li><a href="#">Blog</a></li>
                <li><a href="#">FAQ's</a></li>
                <li><a href="#">Support</a></li>
            </ul>
        </div>
        <div class="footer-column">
            <h3>Legal</h3>
            <ul>
                <li><a href="#">Terms</a></li>
                <li><a href="#">Privacy</a></li>
            </ul>
        </div>
    </div>
    <div class="footer-bottom">
        <p>&copy; 2024 Hoop Hub. All rights reserved.</p>
    </div>
</footer>
</body>
</html>
