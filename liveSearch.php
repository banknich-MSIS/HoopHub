<?php
session_start();
require_once "db_connection.php"; // Include your database connection file

// Get the search query from the request
$query = isset($_GET["query"]) ? trim($_GET["query"]) : "";

// Initialize variables
$results = [];
$loggedInUserID = $_SESSION["user"]["userID"] ?? null;

if (!empty($query)) {
    // Prepare the SQL query
    $sql = "SELECT U.userID, U.userName, U.profilePicture, U.userTypeID, T.specialty
            FROM User U
            LEFT JOIN Trainer T ON U.userID = T.userID
            WHERE U.userName LIKE ?";
    $searchPattern = "%" . $query . "%";

    // Execute the query
    $stmt = mysqli_prepare($con, $sql);
    mysqli_stmt_bind_param($stmt, "s", $searchPattern);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    while ($row = mysqli_fetch_assoc($result)) {
        $results[] = $row;
    }
    mysqli_stmt_close($stmt);
}

// Generate HTML for the search results
if (!empty($results)) {
    foreach ($results as $user) {
        echo '<a class="user-result-link" href="viewProfile.php?userID=' . $user["userID"] . '">';
        echo '<div class="user-card">';
        echo '<img src="' . htmlspecialchars($user["profilePicture"]) . '" alt="Profile" class="profile-pic">';
        echo '<div class="user-info-search">';
        echo '<h2 class="username-search">' . htmlspecialchars($user["userName"]) . '</h2>';
        echo '<h3 class="user-type-search">';
        if ($user["userTypeID"] == 1) {
            echo "Player";
        } elseif ($user["userTypeID"] == 2) {
            echo "Trainer - " . (!empty($user["specialty"]) ? htmlspecialchars($user["specialty"]) : "No Specialty Listed");
        }
        echo '</h3>';
        echo '</div>';
        echo '</div>';
        echo '</a>';
    }
} else {
    echo "<p>No users found.</p>";
}

mysqli_close($con);
