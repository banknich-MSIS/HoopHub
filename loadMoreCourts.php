<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

// Get the current page number from the query string
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 10; // Number of courts per page
$offset = ($page - 1) * $limit; // Calculate the offset

// Fetch courts with pagination
$courtsQuery = "
    SELECT 
        c.courtID,
        c.name AS courtName,
        c.profilePicture,
        CONCAT(a.street, ', ', a.city, ', ', a.state, ' ', a.zip) AS full_address,
        COUNT(ap.userID) AS playerCount
    FROM 
        Court c
    JOIN 
        Address a ON c.addressID = a.addressID
    LEFT JOIN 
        ActivePlayers ap ON c.courtID = ap.courtID
    GROUP BY 
        c.courtID, c.name, c.profilePicture, a.street, a.city, a.state, a.zip
    ORDER BY 
        playerCount DESC
    LIMIT $limit OFFSET $offset
";

$courtsResult = mysqli_query($con, $courtsQuery);
if (!$courtsResult) {
    die("Database query failed: " . mysqli_error($con));
}
$courts = mysqli_fetch_all($courtsResult, MYSQLI_ASSOC);

$defaultImage = 'Images/Courts/basketballBackground.jpg';

// Output the courts
foreach ($courts as $court):
    $fullAddress = isset($court['full_address']) ? htmlspecialchars($court['full_address']) : 'Address not available';
    $courtImage = isset($court['profilePicture']) ? htmlspecialchars($court['profilePicture']) : $defaultImage;
    $courtID = isset($court['courtID']) ? $court['courtID'] : null;

    // Check if the current user is checked in
    $isCheckedIn = false;
    if (isset($_SESSION['userID'])) {
        $userID = $_SESSION['userID'];
        $checkInSQL = "SELECT * FROM ActivePlayers WHERE courtID = $courtID AND userID = $userID";
        $checkInResult = mysqli_query($con, $checkInSQL);
        if ($checkInResult) {
            $isCheckedIn = mysqli_num_rows($checkInResult) > 0;
        }
    }
?>
    <a href="courtDetails.php?courtID=<?php echo $courtID; ?>" class="court-card-link">
        <div class="court-card">
            <img src="<?php echo $courtImage; ?>" alt="Court Image" class="court-image">
            <div class="court-banner">
                <h2><?php echo htmlspecialchars($court['courtName']); ?></h2>
                <p><?php echo $fullAddress; ?></p>
                <p><strong>Players:</strong> <?php echo $court['playerCount']; ?></p>
                <?php if (isset($_SESSION['userID'])): ?>
                    <form id="checkInForm" action="activePlayer.php" method="POST" onclick="event.stopPropagation();">
                        <input type="hidden" name="courtID" value="<?php echo $courtID; ?>">
                        <button type="submit" name="action" value="<?php echo $isCheckedIn ? 'checkout' : 'checkin'; ?>" class="check-btn">
                            <?php echo $isCheckedIn ? 'Check Out' : 'Check In'; ?>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </a>
<?php endforeach; ?>

<!-- Load More Button -->
<?php if (count($courts) >= $limit): ?>
    <button id="load-more-button" data-page="<?php echo $page + 1; ?>">Load More</button>
<?php endif; ?>