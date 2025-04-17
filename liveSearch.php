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
$limit = 50; // Number of users per page
$offset = ($page - 1) * $limit;

// Initialize conditions for SQL query
$whereClauses = ["U.userTypeID = ?"];
$params = [$userTypeID];
$paramTypes = "i";

// Join Trainer table to get specialty information
$joinTrainer = "LEFT JOIN (SELECT userID, GROUP_CONCAT(specialty) as specialties, 
                          MAX(experienceYears) as experienceYears 
                          FROM Trainer GROUP BY userID) T ON U.userID = T.userID";
$groupBy = "GROUP BY U.userID";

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
$sql = "SELECT DISTINCT U.userID, U.userName, U.profilePicture, U.userTypeID, 
               U.firstName, U.lastName, U.accountCreatedDate,
               (SELECT GROUP_CONCAT(specialty) FROM Trainer WHERE userID = U.userID) AS specialties,
               (SELECT MAX(experienceYears) FROM Trainer WHERE userID = U.userID) AS experienceYears
        FROM User U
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

// Enhanced friendship status check
if (isset($_SESSION["user"]["userID"])) {
    $loggedInUserID = $_SESSION["user"]["userID"];
    foreach ($results as &$user) {
        $friendID = $user['userID'];

        $sql = "SELECT status, userID1 FROM Friendship 
                WHERE (userID1 = ? AND userID2 = ?) OR (userID1 = ? AND userID2 = ?)";
        $stmt = mysqli_prepare($con, $sql);
        mysqli_stmt_bind_param($stmt, "iiii", $loggedInUserID, $friendID, $friendID, $loggedInUserID);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);

        if (mysqli_stmt_num_rows($stmt) > 0) {
            mysqli_stmt_bind_result($stmt, $status, $requestSender);
            mysqli_stmt_fetch($stmt);
            $user['friendshipStatus'] = $status;
            $user['requestSender'] = $requestSender;
        } else {
            $user['friendshipStatus'] = "none";
            $user['requestSender'] = null;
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
        $friendshipStatus = $user['friendshipStatus'] ?? "none";
        $requestSender = $user['requestSender'] ?? null;
        $isLoggedInUser = isset($_SESSION["user"]["userID"]) && $_SESSION["user"]["userID"] == $user['userID'];
        $isTrainer = $user['userTypeID'] == 2;
        $isFriend = $friendshipStatus == "accepted";
        $isPending = $friendshipStatus == "pending";
        $isRequestSentByMe = $isPending && $requestSender == ($_SESSION["user"]["userID"] ?? null);
        $isRequestReceived = $isPending && !$isRequestSentByMe;

        // Determine button state
        $buttonText = "Add Friend";
        $disabled = false;
        $action = "send";
        $buttonClass = "btn-primary";

        if ($isRequestSentByMe) {
            $buttonText = "Request Sent";
            $action = "cancel";
            $buttonClass = "btn-secondary";
        } elseif ($isRequestReceived) {
            $buttonText = "Accept Request";
            $action = "accept";
            $buttonClass = "btn-success";
        } elseif ($isFriend) {
            $buttonText = "Friends";
            $disabled = true;
            $action = "";
            $buttonClass = "btn-disabled";
        }
        ?>
        <div class="user-card" data-username="<?php echo htmlspecialchars(strtolower($user['userName'] ?? '')); ?>">
            <!-- Left Section - Profile Picture -->
            <div class="user-card-left">
                <a href="viewProfile.php?userID=<?php echo $user['userID']; ?>">
                    <img src="<?php echo !empty($user['profilePicture']) ? htmlspecialchars($user['profilePicture'] ?? '') : 'Images/Icons/blackpfp.svg'; ?>"
                        alt="Profile"
                        class="profile-pic-user-search">
                </a>
            </div>

            <!-- Right Section - All Other Content -->
            <div class="user-card-right">
                <a href="viewProfile.php?userID=<?php echo $user['userID']; ?>" class="user-card-link">
                    <div class="username-search-wrapper">
                        <div class="username-search"><?php echo htmlspecialchars($user['userName'] ?? ''); ?></div>
                    </div>

                    <div class="user-info-search">
                        <h4 class="user-type-search">
                            <?php
                            if ($user['userTypeID'] == 1) {
                                // Player display
                                echo htmlspecialchars(($user['firstName'] ?? '') . ' ' . ($user['lastName'] ?? ''));
                                if (!empty($user['accountCreatedDate'])) {
                                    $accountCreatedYear = date("Y", strtotime($user['accountCreatedDate']));
                                    echo "<span class='member-since'>Member since " . $accountCreatedYear . "</span>";
                                }
                            } elseif ($user['userTypeID'] == 2) {
                                // Trainer display
                                echo '<div class="trainer-info-container">';
                                if (!empty($user["specialty"])) {
                                    echo '<div class="trainer-specialty">' . htmlspecialchars($user["specialty"]) . '</div>';
                                } else {
                                    echo '<div class="trainer-specialty">No specialty listed</div>';
                                }
                                if (!empty($user["experienceYears"])) {
                                    $years = $user["experienceYears"];
                                    echo '<div class="trainer-experience">' . $years . ' year' . ($years != 1 ? 's' : '') . ' experience</div>';
                                }
                                echo '</div>';
                            }
                            ?>
                        </h4>
                    </div>
                </a>
            </div>

            <!-- Action Buttons Container -->
            <div class="user-card-actions">
                <?php if ($isTrainer && !$isLoggedInUser): ?>
                    <!-- Contact Trainer Button -->
                    <button class="contact-trainer-button"
                        data-trainer-id="<?php echo $user['userID']; ?>"
                        onclick="handleTrainerContact(event, <?php echo $user['userID']; ?>)">
                        <?php echo isset($_SESSION['user']) ? 'Contact' : 'Login to Contact'; ?>
                    </button>
                <?php endif; ?>

                <?php if (!$isTrainer && !$isLoggedInUser): ?>
                    <!-- Friend Request Button -->
                    <?php if (isset($_SESSION['user'])): ?>
                        <!-- Logged in user - show proper friend request button -->
                        <form class="user-search-request" method="POST" onsubmit="handleFriendRequest(event, <?php echo $user['userID']; ?>)">
                            <input type="hidden" name="friendID" value="<?php echo $user['userID']; ?>">
                            <input type="hidden" name="action" value="<?php echo $action; ?>">
                            <button type="submit" <?php echo ($disabled ? 'disabled' : ''); ?> class="<?php echo $buttonClass; ?>">
                                <?php echo $buttonText; ?>
                            </button>
                        </form>
                    <?php else: ?>
                        <!-- Not logged in - show button that triggers login popup -->
                        <button class="btn-primary" onclick="requireLogin(function() {
                            // After login, reload the page or refresh the search results
                            window.location.reload();
                        });">
                            Add Friend
                        </button>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
<?php else: ?>
    <p>No users found matching your criteria.</p>
<?php endif; ?>