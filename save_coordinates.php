<?php
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");

    if (!$con) {
        die("Couldn't connect to database: " . mysqli_connect_error());
    }

    $courtID = mysqli_real_escape_string($con, $_POST["courtID"]);
    $latitude = mysqli_real_escape_string($con, $_POST["latitude"]);
    $longitude = mysqli_real_escape_string($con, $_POST["longitude"]);

    $sql = "UPDATE Court SET latitude = '$latitude', longitude = '$longitude' WHERE courtID = '$courtID'";

    if (mysqli_query($con, $sql)) {
        echo "Coordinates updated successfully.";
    } else {
        echo "Error updating coordinates: " . mysqli_error($con);
    }

    mysqli_close($con);
}
?>
