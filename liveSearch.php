<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

// Get search parameters
$searchQuery = isset($_POST["searchQuery"]) ? trim($_POST["searchQuery"]) : "";
$userType = isset($_POST["role"]) ? trim($_POST["role"]) : "player";
$userTypeID = ($userType == "trainer") ? 2 : 1;
$page = isset($_POST["page"]) ? intval($_POST["page"]) : 1;
$limit = 20; // Number of users per page
$offset = ($page - 1) * $limit;

// Initialize conditions for SQL query
$whereClauses = ["U.userTypeID = ?"];
$params = [$userTypeID];
$paramTypes = "i";

// Join Trainer table to get specialty information
$joinTrainer = "LEFT JOIN Trainer T ON U.userID = T.userID";

// Specialty Filter: If user selects multiple specialties, use IN (...)
if ($userTypeID == 2 && !empty($_POST['specialty'])) {
    $specialtyPlaceholders = implode(',', array_fill(0, count($_POST['specialty']), '?'));
    $whereClauses[] = "T.specialty IN ($specialtyPlaceholders)";

    // Bind each selected specialty dynamically
    $paramTypes .= str_repeat("s", count($_POST['specialty']));
    $params = array_merge($params, $_POST['specialty']);
}

// Name search: Match any name containing the search query (loose search)
if (!empty($searchQuery)) {
    $whereClauses[] = "U.userName LIKE ?";
    $paramTypes .= "s";
    $params[] = "%" . $searchQuery . "%";
}

// Final SQL Query with pagination and alphabetical order
$sql = "SELECT U.userID, U.userName, U.profilePicture, U.userTypeID, U.firstName, U.lastName, U.accountCreatedDate, T.specialty
        FROM User U
        $joinTrainer
        WHERE " . implode(" AND ", $whereClauses) . "
        ORDER BY U.userName ASC
        LIMIT ? OFFSET ?";
$paramTypes .= "ii"; // Add types for limit and offset
$params[] = $limit;
$params[] = $offset;

// Prepare & Execute Query
$stmt = mysqli_prepare($con, $sql);
if (!$stmt) {
    die("Failed to prepare statement: " . mysqli_error($con));
}

// Bind parameters dynamically
mysqli_stmt_bind_param($stmt, $paramTypes, ...$params);
if (!mysqli_stmt_execute($stmt)) {
    die("Failed to execute statement: " . mysqli_stmt_error($stmt));
}

$result = mysqli_stmt_get_result($stmt);
$results = [];
while ($row = mysqli_fetch_assoc($result)) {
    $results[] = $row;
}
mysqli_stmt_close($stmt);

// Fetch friendship status for each user
if (isset($_SESSION["user"]["userID"])) {
    $loggedInUserID = $_SESSION["user"]["userID"];
    foreach ($results as &$user) {
        $friendID = $user['userID'];

        // Query to check friendship status
        $sql = "SELECT status FROM Friendship 
                WHERE (userID1 = ? AND userID2 = ?) OR (userID1 = ? AND userID2 = ?)";
        $stmt = mysqli_prepare($con, $sql);
        mysqli_stmt_bind_param($stmt, "iiii", $loggedInUserID, $friendID, $friendID, $loggedInUserID);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);

        if (mysqli_stmt_num_rows($stmt) > 0) {
            mysqli_stmt_bind_result($stmt, $status);
            mysqli_stmt_fetch($stmt);
            $user['friendshipStatus'] = $status; // Store the status
        } else {
            $user['friendshipStatus'] = "none"; // No friendship exists
        }
        mysqli_stmt_close($stmt);
    }
}

// Close DB Connection
mysqli_close($con);

// Return only the results HTML
if (!empty($results)): ?>
    <?php foreach ($results as $user): ?>
        <?php
        // Define $friendshipStatus and $buttonText for each user
        $friendshipStatus = $user['friendshipStatus'] ?? "none";
        $buttonText = "Add Friend";
        $disabled = false;

        if ($friendshipStatus == "pending") {
            $buttonText = "Request Pending";
            $disabled = true;
        } elseif ($friendshipStatus == "accepted") {
            $buttonText = "Friend";
            $disabled = true;
        }
        ?>
        <div class="user-card" data-username="<?php echo htmlspecialchars(strtolower($user['userName'])); ?>">
            <!-- Profile Image (Left Column, Spanning Both Rows) -->
            <!-- <img src="< ?php echo htmlspecialchars($user['profilePicture']); ?>" alt="Profile" class="profile-pic-user-search"> -->
            <img src="<?php echo !empty($user['profilePicture']) ? htmlspecialchars($user['profilePicture']) : 'Images/Icons/profileIcon.svg'; ?>" alt="Profile" class="profile-pic-user-search">

            <!-- Username (Top-Right Column) -->
            <div class="username-search">
                <?php echo htmlspecialchars($user['userName']); ?>
            </div>

            <!-- Bottom Row Container -->
            <div class="bottom-row">
                <!-- User Info (Bottom-Left Column) -->
                <div class="user-info-search">
                    <h4 class="user-type-search">
                        <?php
                        if ($user['userTypeID'] == 1) {
                            // Display full name
                            echo htmlspecialchars($user['firstName'] . ' ' . $user['lastName']);
                            // Display "Member since" and the year from accountCreatedDate
                            if (!empty($user['accountCreatedDate'])) {
                                $accountCreatedYear = date("Y", strtotime($user['accountCreatedDate'])); // Extract year
                                echo "</h3><h4 class='member-since'>Member since " . $accountCreatedYear . "</h4>";
                            } else {
                                echo "</h3><h4 class='member-since'>Member since [Unknown]</h4>";
                            }
                        } elseif ($user['userTypeID'] == 2) {
                            if (!empty($user["specialty"])) {
                                echo "</h3><h4 class='specialty-search'>" . htmlspecialchars($user["specialty"]) . "</h4>";
                            } else {
                                echo "</h3><h4 class='specialty-search'>No Specialty Listed</h4>";
                            }
                        }
                        ?>
                    </h4>
                </div>

                <!-- Add Friend Button (Bottom-Right Column) -->
                <form class="user-search-request" method="POST" onsubmit="handleFriendRequest(event, <?php echo $user['userID']; ?>)">
                    <input type="hidden" name="friendID" value="<?php echo $user['userID']; ?>">
                    <input type="hidden" name="action" value="<?php echo ($friendshipStatus == "none" ? "send" : "cancel"); ?>">
                    <button type="submit" <?php echo ($disabled ? 'disabled' : ''); ?>><?php echo $buttonText; ?></button>
                </form>
            </div>
        </div>
    <?php endforeach; ?>
<?php else: ?>
<?php endif; ?>