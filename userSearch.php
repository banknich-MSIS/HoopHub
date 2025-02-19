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

    // Debugging: Print POST data
    echo "<pre>POST Data: ";
    print_r($_POST);
    echo "</pre>";

    // Initialize conditions for SQL query
    $whereClauses = ["U.userTypeID = ?"];
    $params = ["i", $userTypeID];

    // Join Trainer table to get specialty information
    $joinTrainer = "LEFT JOIN Trainer T ON U.userID = T.userID";

    // Specialty Filter: Match ANY selected specialty
    if ($userTypeID == 2 && !empty($_POST['specialty'])) {
        $specialtyPlaceholders = implode(',', array_fill(0, count($_POST['specialty']), '?'));
        $whereClauses[] = "T.specialty IN ($specialtyPlaceholders)";

        // Bind the specialty filters dynamically
        $params[0] .= str_repeat("s", count($_POST['specialty']));
        foreach ($_POST['specialty'] as $specialty) {
            $params[] = $specialty;
        }
    }

    // Name search: Match any name containing the search query (loose search)
    $whereClauses[] = "U.userName LIKE ?";
    $params[0] .= "s";
    $searchPattern = "%" . $searchQuery . "%";
    $params[] = &$searchPattern;

    // Final SQL Query
    $sql = "SELECT U.userID, U.userName, U.profilePicture, U.userTypeID, T.specialty
            FROM User U
            $joinTrainer
            WHERE " . implode(" AND ", $whereClauses);

    // Debugging: Print SQL query before execution
    echo "<pre>SQL Query: $sql</pre>";

    // Debugging: Print parameters
    echo "<pre>Parameters: ";
    print_r($params);
    echo "</pre>";

    // Prepare & Execute Query
    if ($stmt = mysqli_prepare($con, $sql)) {
        // Use call_user_func_array to dynamically bind parameters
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

    // Debugging: Print query results
    echo "<pre>Query Results: ";
    print_r($results);
    echo "</pre>";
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
            <input type="text" name="searchQuery" id="searchInput" placeholder="Search For Other Users" 
                value="<?php echo htmlspecialchars($searchQuery); ?>">
            <button type="submit">🔍</button>
        </div>

        <div class="search-wrapper">
            <!-- Filter section -->
            <div class="filters">
                <h3>Filters</h3>

                <!-- Role filter (Players or Trainers) -->
                <label><input type="radio" name="role" value="player" 
                    <?php echo ($userType == "player") ? "checked" : ""; ?>> Players</label>
                <label><input type="radio" name="role" value="trainer" 
                    <?php echo ($userType == "trainer") ? "checked" : ""; ?>> Trainers</label>

                <!-- Trainer Specialty Filters (Visible when Trainer is selected) -->
                <div class="specialty-checkboxes">
                    <h4 class="trainer-only-label">Trainer Specialty (Only Applies to Trainers)</h4>

                    <?php
                    $specialties = [
                        "Skill Development",
                        "Strength and Conditioning",
                        "Position-Specific Training",
                        "Rehabilitation and Injury Prevention",
                        "Youth Development",
                        "Shooting Coaching"
                    ];
                    
                    foreach ($specialties as $specialty) {
                        $checked = (isset($_POST['specialty']) && in_array($specialty, $_POST['specialty'])) ? "checked" : "";
                        echo "<label><input type='checkbox' name='specialty[]' value='$specialty' $checked> $specialty</label>";
                    }
                    ?>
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
                                                echo "Trainer - " . (!empty($user["specialty"]) ? htmlspecialchars($user["specialty"]) : "No Specialty Listed");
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