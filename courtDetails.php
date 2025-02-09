<?php
// Get the courtID from the URL query parameter
$courtID = $_GET['courtID'];

// Connect to the database
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

// Fetch court details from the database
$sql = "SELECT Court.*, Address.* FROM Court 
        JOIN Address ON Court.addressID = Address.addressID
        WHERE Court.courtID = $courtID";
$result = mysqli_query($con, $sql);

if ($row = mysqli_fetch_assoc($result)) {
    // Display court details
    echo "<h1>" . $row['name'] . "</h1>";
    echo "<p>Address: " . $row['street'] . ", " . $row['city'] . ", " . $row['state'] . " " . $row['zip'] . "</p>";
    echo "<p>Surface Type: " . $row['surfaceType'] . "</p>";
    echo "<p>Indoor/Outdoor: " . $row['indoorOutdoor'] . "</p>";
    echo "<p>Rim Size: " . $row['rimSize'] . "</p>";
    echo "<p>Court Size: " . $row['courtSize'] . "</p>";
    echo "<p>Lighting: " . $row['lightingAvailable'] . "</p>";
    echo "<p>Condition: " . $row['courtCondition'] . "</p>";
} else {
    echo "<p>No court found with that ID.</p>";
}
?>
