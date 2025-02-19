<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php"); // Redirect to login if not logged in
    exit();
}

// Connecting to the database
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

// Initial variables
$searchQuery = "";
$userType = "player";
$results = [];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $searchQuery = isset($_POST["searchQuery"]) ? trim($_POST["searchQuery"]) : "";
    $userType = isset($_POST["role"]) ? trim($_POST["role"]) : "player";
    $userTypeID = ($userType == "trainer") ? 2 : 1;

    // Debugging: Check POST Data
    echo "<pre>";
    print_r($_POST);
    echo "</pre>";

    // Query setup
    $whereClauses = ["U.userTypeID = ?"];
    $params = ["i", $userTypeID];

    // Specialty Filter for Trainers
    $joinTrainer = ""; // This will hold the JOIN condition if needed

    if ($userTypeID == 2 && !empty($_POST['specialty'])) {
        $specialtyCount = count($_POST['specialty']);
        $placeholders = implode(',', array_fill(0, $specialtyCount, '?'));

        // Instead of WHERE EXISTS, use INNER JOIN to ensure specialties are matched
        $joinTrainer = "INNER JOIN Trainer T ON U.userID = T.userID AND T.specialty IN ($placeholders)";

        $params[0] .= str_repeat("s", $specialtyCount);
        foreach ($_POST['specialty'] as $specialty) {
            $params[] = $specialty;
        }
    } else {
        // Use LEFT JOIN to include trainers even if they don't have a specialty
        $joinTrainer = "LEFT JOIN Trainer T ON U.userID = T.userID";
    }

    // Final SQL Query
    $sql = "SELECT U.userID, U.userName, U.profilePicture, U.userTypeID, 
            GROUP_CONCAT(DISTINCT T.specialty SEPARATOR ', ') AS specialty
            FROM User U
            $joinTrainer
            WHERE " . implode(" AND ", $whereClauses) . " 
            AND U.userName LIKE ?
            GROUP BY U.userID";

    // Prepare & Execute Query
    if ($stmt = mysqli_prepare($con, $sql)) {
        $params[0] .= "s";  // Add search query type
        $searchPattern = "%" . $searchQuery . "%";
        $params[] = &$searchPattern;

        // Use call_user_func_array() to dynamically bind parameters
        $bindParams = [];
        foreach ($params as $key => $value) {
            $bindParams[$key] = &$params[$key];
        }

        call_user_func_array([$stmt, 'bind_param'], $bindParams);

        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        while ($row = mysqli_fetch_assoc($result)) {
            $results[] = $row;
        }
        mysqli_stmt_close($stmt);
    } else {
        die("SQL Error: " . mysqli_error($con));
    }
}

// Close DB Connection
mysqli_close($con);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hoop Hub - Search</title>
    <link rel="icon" type="image/x-icon" href="Images\HoopHubLogo.PNG">
    <link href="styles.css" rel="stylesheet">
</head>
<body>
<!-- Header contains navbar with website links -->
<header>
<nav>
        <ul>
        <li><a href="home.php"><img src="Images\HoopHubLogo.PNG" alt="Logo" 
        style="width: 50px; height: auto; position: absolute; top: 15px; left: 15px;"></li></a>
            <li><a href="courtSearch.php">Find Courts</a></li>
            <li><a href="community.php">Community</a></li>
            <li><a href="userSearch.php">User Search</a></li>
            <li><a href="aboutUs.php">About Us</a></li>
            <!-- testing pages -->
            <li><a href="gameInvite.php">Game Invite</a></li>
            <li><a href="friendsList.php">Friends List</a></li>
            <li><a href="viewProfile.php"><img src="Images\profileIcon.svg" alt="ProfileIcon" 
            style="width: 50px; height: auto; position: absolute; top: 23px; right: 20px;"></a></li>
        </ul>
    </nav>
</header>

<!-- Form for searching users and applying filters -->
<main id="main-content">
    <h1>Connect with players and trainers!</h1>
    
    <form method="POST">
        <!-- Search bar for entering usernames -->
        <div class="search-container">
            <input type="text" name="searchQuery" id="searchInput" placeholder="Search For Other Users" value="<?php echo htmlspecialchars($searchQuery); ?>">
            <button type="submit">🔍</button>
        </div>

        <div class="search-wrapper">
            <!-- Filter section -->
            <div class="filters">
                <h3>Filters</h3>

                <!-- Role filter (Players or Trainers) -->
                <label><input type="radio" name="role" value="player" <?php echo ($userType == "player") ? "checked" : ""; ?>> Players</label>
                <label><input type="radio" name="role" value="trainer" <?php echo ($userType == "trainer") ? "checked" : ""; ?>> Trainers</label>

                <!-- Trainer Specialty Filters (Always Visible) -->
                <div class="specialty-checkboxes">
                    <h4 class="trainer-only-label">Trainer Specialty (Only Applies to Trainers)</h4>
                    <label><input type="checkbox" name="specialty[]" value="Skill Development" <?php echo (isset($_POST['specialty']) && in_array('Skill Development', $_POST['specialty'])) ? "checked" : ""; ?>> Skill Development</label>
                    <label><input type="checkbox" name="specialty[]" value="Strength and Conditioning" <?php echo (isset($_POST['specialty']) && in_array('Strength and Conditioning', $_POST['specialty'])) ? "checked" : ""; ?>> Strength and Conditioning</label>
                    <label><input type="checkbox" name="specialty[]" value="Position-Specific Training" <?php echo (isset($_POST['specialty']) && in_array('Position-Specific Training', $_POST['specialty'])) ? "checked" : ""; ?>> Position-Specific Training</label>
                    <label><input type="checkbox" name="specialty[]" value="Rehabilitation and Injury Prevention" <?php echo (isset($_POST['specialty']) && in_array('Rehabilitation and Injury Prevention', $_POST['specialty'])) ? "checked" : ""; ?>> Rehabilitation and Injury Prevention</label>
                    <label><input type="checkbox" name="specialty[]" value="Youth Development" <?php echo (isset($_POST['specialty']) && in_array('Youth Development', $_POST['specialty'])) ? "checked" : ""; ?>> Youth Development</label>
                    <label><input type="checkbox" name="specialty[]" value="Shooting Coaching" <?php echo (isset($_POST['specialty']) && in_array('Shooting Coaching', $_POST['specialty'])) ? "checked" : ""; ?>> Shooting Coaching</label>
                </div>
            </div>

            <!-- Search results section -->
            <div class="results">
                <h3>Search Results</h3>
                <div id="resultsContainer">
                    <?php if (!empty($results)): ?>
                        <!-- Loop through each search result and display the user -->
                        <?php foreach ($results as $user): ?>
                            <div class='user-result'>
                                <!-- Display user's profile picture -->
                                <img src='<?php echo htmlspecialchars($user["profilePicture"]); ?>' alt='Profile' class='profile-pic'>
                                <div class='user-info'>
                                    <!-- Makes the username clickable so it goes to their profile! (viewProfile.php) -->
                                    <p class='username'>
                                        <a href='viewProfile.php?userID=<?php echo $user["userID"]; ?>'>
                                            <?php echo htmlspecialchars($user["userName"]); ?>
                                        </a>
                                    </p>
                                    <!-- Display user type (Player or Trainer) -->
                                    <p class='user-type'>
                                        <?php 
                                             if ($user["userTypeID"] == 1) {
                                                echo "Player";
                                            } elseif ($user["userTypeID"] == 2) {
                                                echo "Trainer - " . htmlspecialchars($user["specialty"]);
                                            } else {
                                                echo "Trainer";
                                            }
                                        ?>
                                    </p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p>No users found.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </form>
</main>

</body>
</html>