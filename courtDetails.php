<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Database connection
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

// Get the courtID from the URL
$courtID = isset($_GET['courtID']) ? $_GET['courtID'] : 0;

// UPDATED SQL QUERY TO INCLUDE AVERAGE RATING AND REVIEW COUNT
$sql = "
    SELECT c.name, CONCAT(a.street, ', ', a.city, ', ', a.state, ' ', a.zip) AS full_address,
           a.street, a.city, a.state, a.zip, 
           c.surfaceType, c.indoorOutdoor, c.rimSize, c.courtSize, c.lightingAvailable, c.courtCondition,
           IFNULL(AVG(r.rating), 0) AS averageRating, COUNT(r.reviewID) AS totalReviews
    FROM Court c
    JOIN Address a ON c.addressID = a.addressID
    LEFT JOIN Review r ON c.courtID = r.courtID
    WHERE c.courtID = $courtID;
";

$result = mysqli_query($con, $sql);

if (!$result) {
    die("Error with SQL query: " . mysqli_error($con));
}

$court = mysqli_fetch_assoc($result);
mysqli_close($con);

if (!$court) {
    die("Court not found.");
}

// STORES THE AVERAGE RATING AND REVIEW COUNT
$averageRating = number_format($court['averageRating'], 1);
$totalReviews = $court['totalReviews'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hoop Hub - Court Details</title>
    <link rel="icon" type="image/x-icon" href="Images/HoopHubLogo.PNG">
    <link href="styles.css" rel="stylesheet">
</head>
<body>
    <main>
        <div class="court-details-container">
            <div class="court-details-column-left">
                <div class="court-info">
                    <h1 class="court-name"><?php echo htmlspecialchars($court['name']); ?></h1>
                    <p class="court-address"><?php echo htmlspecialchars($court['full_address']); ?></p>
                    
                    <!-- UPDATED SECTION: DISPLAY AVERAGE RATING -->
                    <p class="avgReview">
                        <strong>Average Rating:</strong> <?php echo $averageRating; ?> ⭐ (<?php echo $totalReviews; ?> Reviews)
                    </p>
                    
                    <p><strong>Details:</strong> 
                        <?php 
                            $details = [];
                            $details[] = ($court['indoorOutdoor'] === 'indoor') ? 'Indoors' : 'Outdoors';
                            $courtSize = ($court['courtSize'] === 'full') ? 'Full Court' : (($court['courtSize'] === 'half') ? 'Half Court' : $court['courtSize']);
                            $surfaceType = ($court['surfaceType'] === 'wooden') ? 'Wood Floors' : $court['courtCondition'];
                            $details[] = $courtSize . " - " . $surfaceType;
                            if ($court['indoorOutdoor'] === 'outdoor' && !empty($court['lightingAvailable'])) {
                                $details[] = "Lighting Available";
                            }
                            echo htmlspecialchars(implode(", ", $details));
                        ?>
                    </p>
                </div>
            </div>    
        </div>
    </main>
</body>
</html>
